<?php

namespace Tests\Feature;

use App\Enums\FitmentSource;
use App\Models\Brand;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\Trim;
use App\Models\User;
use App\Models\VehicleModel;
use App\Services\PartCompatibilityAssessment;
use App\Support\FitmentEvidence;
use App\Support\PreuvesHistoriques;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Exception historique attachée à des PREUVES IDENTIFIÉES, pas à un domaine
 * (avis Dot sur la PR #58, point 1).
 *
 * Les lignes recréées ici reproduisent à l'identique deux lignes de
 * production lues en SELECT le 10/12/2026 (90915-YZZD1 : Camry XV10 VCV10
 * 3VZ-FE 1991-1993, et RX XU30 « RX 330 » MCU33/MCU38 3MZ-FE 2003-2006) : la
 * pièce par sa référence, le modèle par son slug, la finition par son nom,
 * jamais par un identifiant de base.
 */
class PreuvesHistoriquesTest extends TestCase
{
    use RefreshDatabase;

    private const SOURCES_CAMRY = [
        'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info',
        'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001',
        'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
    ];

    private const LIGNE_CAMRY = [
        'chassis_code' => 'VCV10', 'engine_code' => '3VZ-FE', 'year_from' => 1991, 'year_to' => 1993,
        'evidence_level' => 'dealer_catalog', 'evidence_sources' => self::SOURCES_CAMRY,
    ];

    /** Véhicule décrit : la ligne porte un châssis et un moteur. */
    private const VCV10 = ['engine_code' => '3VZ-FE', 'chassis_code' => 'VCV10'];

    /** Fiche d'un catalogue de concessionnaire identifié (classé can_prove). */
    private const CONCESSIONNAIRE = 'https://www.nunawadingtoyotaparts.com.au/genuine/toyota-oil-filter-90915-yzzd1';

    private VehicleModel $camry;

    private Brand $toyota;

    protected function setUp(): void
    {
        parent::setUp();
        // Pas de domaine de fixture : la vraie règle de production.
        config(['preuves.domaines_de_test_capables' => []]);
        $this->toyota = Brand::create(['name' => 'Toyota', 'slug' => 'toyota-historique']);
        $this->camry = $this->modele('camry-xv10', 'Camry', 'XV10');
    }

    private function modele(string $slug, string $nom, string $generation): VehicleModel
    {
        return VehicleModel::create(['brand_id' => $this->toyota->id, 'name' => $nom, 'generation' => $generation, 'slug' => $slug]);
    }

    private function piece(string $sku, VehicleModel $modele, array $ligne): Part
    {
        $categorie = PartCategory::firstOrCreate(['slug' => 'filtre-huile-hist'], ['name' => 'Filtre à huile']);
        $part = Part::create([
            'sku' => $sku, 'name' => 'Filtre à huile '.$sku, 'part_category_id' => $categorie->id,
            'type' => 'oem', 'condition' => 'new', 'selling_price' => 1000,
        ]);
        $part->fitments()->create(['vehicle_model_id' => $modele->id, 'source' => FitmentSource::Declared] + $ligne);

        return $part->fresh();
    }

    private function verdict(Part $part, VehicleModel $modele, int $annee, array $vehicule = []): array
    {
        $svc = app(PartCompatibilityAssessment::class);
        $vehicule += $annee < 2000 ? self::VCV10 : [];

        return $svc->assess($part->fresh(), $svc->withModelState(['vehicle_model_id' => $modele->id, 'year' => $annee] + $vehicule));
    }

    /** @return list<int> */
    private function liste(VehicleModel $modele, int $annee, array $extra = []): array
    {
        return array_column($this->getJson('/api/catalog/compatible-parts?'.http_build_query([
            'vehicle_model_id' => $modele->id, 'year' => $annee, ...self::VCV10, ...$extra,
        ]))->assertOk()->json('data'), 'id');
    }

    private function corps(Part $part, array $fitments): array
    {
        return [
            'sku' => $part->sku, 'name' => $part->name, 'part_category_id' => $part->part_category_id,
            'type' => $part->type, 'condition' => $part->condition, 'selling_price' => 1000,
            'fitments' => $fitments,
        ];
    }

    // ── 1. Preuve historique inchangée : conservée ────────────────────

    public function test_une_preuve_historique_inchangee_est_conservee(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        $ligne = $part->fitments->sole();

        $this->assertTrue(PreuvesHistoriques::conserve($ligne));
        $this->assertTrue(FitmentEvidence::isDocumented($ligne));
        $this->assertSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);

        // Avec une finition identifiée par son nom (ligne RX 330).
        $rx = $this->modele('rx-xu30', 'RX', 'XU30');
        $trim = Trim::create(['vehicle_model_id' => $rx->id, 'name' => 'RX 330', 'slug' => 'rx-330-hist']);
        $part->fitments()->create(['vehicle_model_id' => $rx->id, 'trim_id' => $trim->id, 'source' => FitmentSource::Declared,
            'chassis_code' => 'MCU33/MCU38', 'engine_code' => '3MZ-FE', 'year_from' => 2003, 'year_to' => 2006,
            'evidence_level' => 'dealer_catalog', 'evidence_sources' => [
                'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info',
                'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                'https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html',
            ]]);
        $this->assertTrue(PreuvesHistoriques::conserve($part->fresh()->fitments->firstWhere('vehicle_model_id', $rx->id)));

        // Réédition par l'API : un PUT supprime et recrée les lignes. Renvoyée
        // à l'identique (y compris telle que la ressource la restitue :
        // chassis_restricted false, market_codes vide), la ligne reste admise…
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $camry = ['vehicle_model_id' => $this->camry->id, 'chassis_restricted' => false, 'market_codes' => []] + self::LIGNE_CAMRY;
        $rxLigne = $part->fresh()->fitments->firstWhere('vehicle_model_id', $rx->id)
            ->only(['vehicle_model_id', 'trim_id', 'chassis_code', 'engine_code', 'year_from', 'year_to', 'evidence_level', 'evidence_sources']);
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$camry, $rxLigne]))->assertOk();
        $this->assertNotSame($ligne->id, $part->fresh()->fitments->firstWhere('vehicle_model_id', $this->camry->id)->id);
        $this->assertSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);
        $this->assertSame('confirmed', $this->verdict($part, $rx, 2004, ['engine_code' => '3MZ-FE', 'chassis_code' => 'MCU33', 'trim_id' => $trim->id])['status']);

        // …de même par un éditeur qui ignore les clés de preuve (conservées).
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [
            ['vehicle_model_id' => $this->camry->id, 'chassis_code' => 'VCV10', 'engine_code' => '3VZ-FE', 'year_from' => 1991, 'year_to' => 1993],
            $rxLigne,
        ]))->assertOk();
        $this->assertSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);
        $this->assertSame([$part->id], $this->liste($this->camry, 1992));
    }

    // ── 2. Nouvelle ligne ou preuve remplacée : non admise ────────────

    public function test_une_nouvelle_ligne_ou_une_preuve_remplacee_sur_le_meme_domaine_n_est_pas_admise(): void
    {
        $es = $this->modele('es-xv20', 'ES', 'XV20');
        $variantes = [
            // Mêmes URL, autre référence de pièce.
            'autre pièce' => ['AUTRE-YZZD1', $this->camry, self::LIGNE_CAMRY],
            // Mêmes URL, autre modèle.
            'autre modèle' => ['90915-YZZD1', $es, self::LIGNE_CAMRY],
            // Preuve REMPLACÉE sur le même domaine (/info → /g/15601).
            'URL remplacée, même domaine' => ['90915-YZZD1', $this->camry, ['evidence_sources' => [
                'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601',
                self::SOURCES_CAMRY[1], self::SOURCES_CAMRY[2],
            ]] + self::LIGNE_CAMRY],
            // Une URL ajoutée, retirée, ou les URL réordonnées.
            'URL ajoutée' => ['90915-YZZD1', $this->camry, ['evidence_sources' => [...self::SOURCES_CAMRY, 'https://www.toyodiy.com/parts/xref?s=90915-20003']] + self::LIGNE_CAMRY],
            'URL retirée' => ['90915-YZZD1', $this->camry, ['evidence_sources' => array_slice(self::SOURCES_CAMRY, 0, 2)] + self::LIGNE_CAMRY],
            'URL réordonnées' => ['90915-YZZD1', $this->camry, ['evidence_sources' => array_reverse(self::SOURCES_CAMRY)] + self::LIGNE_CAMRY],
            // Bornes, châssis ou niveau modifiés.
            'borne modifiée' => ['90915-YZZD1', $this->camry, ['year_to' => 1994] + self::LIGNE_CAMRY],
            'châssis modifié' => ['90915-YZZD1', $this->camry, ['chassis_code' => 'VCV10/MCV10'] + self::LIGNE_CAMRY],
            'mois ajouté' => ['90915-YZZD1', $this->camry, ['month_to' => 9] + self::LIGNE_CAMRY],
            'niveau modifié' => ['90915-YZZD1', $this->camry, ['evidence_level' => 'manufacturer_epc'] + self::LIGNE_CAMRY],
        ];
        foreach ($variantes as $cas => [$sku, $modele, $ligne]) {
            $part = $this->piece($sku, $modele, $ligne);
            $this->assertFalse(PreuvesHistoriques::conserve($part->fitments->sole()), $cas);
            $resultat = $this->verdict($part, $modele, 1992);
            $this->assertSame(['candidate', 'insufficient_evidence'], [$resultat['status'], $resultat['reason']], $cas);
            $part->fitments()->delete();
            $part->forceDelete();
        }

        // Une reproduction tierce d'EPC n'est qu'un appui : avec la fiche
        // d'un concessionnaire identifié, la ligne nouvelle confirme.
        $part = $this->piece('AUTRE-YZZD1', $es, ['evidence_sources' => [...self::SOURCES_CAMRY, self::CONCESSIONNAIRE]] + self::LIGNE_CAMRY);
        $this->assertSame('confirmed', $this->verdict($part, $es, 1992)['status']);
    }

    public function test_l_api_refuse_une_preuve_historique_modifiee_sans_retrograder(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $base = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;

        // PUT qui remplace l'URL sur le même domaine : 422, la ligne n'est pas
        // rétrogradée en silence et reste telle quelle en base.
        $remplacee = ['evidence_sources' => ['https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601', self::SOURCES_CAMRY[1]]] + $base;
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$remplacee]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        $this->assertTrue(PreuvesHistoriques::conserve($part->fresh()->fitments->sole()));

        // PUT qui ajoute une NOUVELLE ligne avec les mêmes URL : 422.
        $es = $this->modele('es-xv20', 'ES', 'XV20');
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$base, ['vehicle_model_id' => $es->id] + self::LIGNE_CAMRY]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.1.evidence_sources')
            ->assertJsonMissingValidationErrors('fitments.0.evidence_sources');

        // Création d'une autre pièce avec une ligne identique : 422.
        $this->postJson('/api/parts', ['sku' => 'AUTRE-YZZD1'] + array_diff_key($this->corps($part, [$base]), ['sku' => 1]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');

        // L'appelant choisit lui-même un niveau qui reste candidat : admis.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [['evidence_level' => 'aftermarket_crossref'] + $remplacee]))->assertOk();
        $this->assertSame('candidate', $this->verdict($part, $this->camry, 1992)['status']);
        // L'exception ne revient pas en remettant un niveau fort sur une autre preuve.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$remplacee]))->assertUnprocessable();
    }

    // ── Revue de Dot sur cf7d296 : « ligne historique encore en place » ─

    public function test_une_ligne_historique_supprimee_puis_recreee_n_est_pas_admise_au_niveau_fort(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $historique = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;
        $autre = ['vehicle_model_id' => $this->camry->id, 'chassis_code' => 'MCV10', 'engine_code' => '1MZ-FE',
            'year_from' => 1993, 'year_to' => 1996, 'evidence_level' => 'aftermarket_crossref', 'evidence_sources' => self::SOURCES_CAMRY];

        // Encore en place : la réédition à l'identique est admise.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique]))->assertOk();

        // Un éditeur la retire (PUT sans elle) : elle disparaît, le verdict aussi.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$autre]))->assertOk();
        $this->assertSame(0, $part->fresh()->fitments()->where('chassis_code', 'VCV10')->count());
        $this->assertNotSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);

        // La renvoyer ensuite, à l'identique, ne la fait PAS revenir au niveau fort.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique, $autre]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        $this->assertSame(0, $part->fresh()->fitments()->where('chassis_code', 'VCV10')->count());

        // Même chose si la ligne a été retirée hors API : suppression directe.
        $part->fitments()->create(['source' => FitmentSource::Declared] + $historique);
        $this->assertTrue(PreuvesHistoriques::conserve($part->fresh()->fitments->firstWhere('chassis_code', 'VCV10')));
        $part->fitments()->where('chassis_code', 'VCV10')->delete();
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique]))->assertUnprocessable();
    }

    public function test_une_ligne_requalifiee_ne_retrouve_pas_le_niveau_fort(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $historique = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;

        // La ligne en place est requalifiée (niveau candidat, ou bornes) : elle
        // n'est plus l'empreinte historique.
        $part->fitments()->sole()->update(['evidence_level' => 'aftermarket_crossref']);
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');

        $part->fitments()->sole()->update(['evidence_level' => 'dealer_catalog', 'year_to' => 1994]);
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique]))->assertUnprocessable();
        $this->assertSame('candidate', $this->verdict($part, $this->camry, 1992)['status']);
    }

    public function test_la_creation_et_les_autres_ecritures_n_heritent_pas_de_l_exception(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $historique = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;

        // Création, même avec la référence et la ligne de l'historique, une
        // fois la pièce d'origine disparue.
        $corps = $this->corps($part, [$historique]);
        $part->fitments()->delete();
        $part->forceDelete();
        $this->postJson('/api/parts', $corps)->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');

        // Mise à jour d'UNE AUTRE pièce, sans ligne historique en place.
        $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        $autre = $this->piece('AUTRE-YZZD9', $this->modele('es-xv20', 'ES', 'XV20'), ['evidence_level' => 'aftermarket_crossref', 'evidence_sources' => self::SOURCES_CAMRY]);
        $this->putJson("/api/parts/{$autre->id}", $this->corps($autre, [$historique]))->assertUnprocessable();

        // Changer la référence de la pièce en même temps : l'empreinte change.
        $pieceHistorique = Part::where('sku', '90915-YZZD1')->firstOrFail();
        $this->putJson("/api/parts/{$pieceHistorique->id}", ['sku' => 'RENOMMEE-YZZD1'] + $this->corps($pieceHistorique, [$historique]))
            ->assertUnprocessable();

        // Numéros OEM : jamais d'exception.
        $this->postJson('/api/oem-numbers', ['number' => '90915-YZZD1', 'fitments' => [$historique]])
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
    }

    public function test_des_doublons_ne_multiplient_pas_l_exception(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $historique = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;

        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$historique, $historique]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.1.evidence_sources')
            ->assertJsonMissingValidationErrors('fitments.0.evidence_sources');
        $this->assertCount(1, $part->fresh()->fitments);
    }

    // ── 3. Verdict et liste paginée cohérents ─────────────────────────

    public function test_le_verdict_et_la_liste_paginee_restent_coherents(): void
    {
        $historique = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        $modifiee = $this->piece('AUTRE-YZZD1', $this->camry, ['year_to' => 1994] + self::LIGNE_CAMRY);
        $remplacee = $this->piece('AUTRE-YZZD2', $this->camry, ['evidence_sources' => [
            'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601', self::SOURCES_CAMRY[1], self::SOURCES_CAMRY[2],
        ]] + self::LIGNE_CAMRY);

        $verdicts = [];
        foreach ([$historique, $modifiee, $remplacee] as $p) {
            $verdicts[$p->id] = $this->verdict($p, $this->camry, 1992)['status'];
        }
        $this->assertSame([$historique->id => 'confirmed', $modifiee->id => 'candidate', $remplacee->id => 'candidate'], $verdicts);

        // Liste confirmée : exactement les pièces confirmées, filtrées AVANT
        // la pagination (une page d'une pièce ne contient pas une candidate).
        $this->assertSame([$historique->id], $this->liste($this->camry, 1992));
        $page = $this->getJson('/api/catalog/compatible-parts?'.http_build_query([
            'vehicle_model_id' => $this->camry->id, 'year' => 1992, ...self::VCV10, 'per_page' => 1,
        ]))->assertOk();
        $this->assertSame([$historique->id], array_column($page->json('data'), 'id'));
        $this->assertSame(1, $page->json('meta.total') ?? $page->json('total'));

        // Avec les candidates : chaque pièce porte le statut du verdict.
        $tout = $this->getJson('/api/catalog/compatible-parts?'.http_build_query([
            'vehicle_model_id' => $this->camry->id, 'year' => 1992, ...self::VCV10, 'include_candidates' => 1,
        ]))->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(array_keys($verdicts), array_column($tout, 'id'));
        foreach ($tout as $piece) {
            $this->assertSame($verdicts[$piece['id']], $piece['compatibility_assessment']['status'], (string) $piece['id']);
        }
    }

    // ── Revue de Dot sur 1ef739b : contrôle sur les lignes FINALES ─────

    public function test_des_doublons_avec_les_champs_de_preuve_omis_ne_multiplient_pas_l_exception(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        // Éditeur qui ignore les clés de preuve : la conservation les recopie
        // depuis la ligne en place, sur CHACUNE des deux lignes envoyées.
        $sans = ['vehicle_model_id' => $this->camry->id, 'chassis_code' => 'VCV10', 'engine_code' => '3VZ-FE', 'year_from' => 1991, 'year_to' => 1993];

        // Réédition normale avec les champs omis : admise, preuve conservée.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$sans]))->assertOk();
        $this->assertTrue(PreuvesHistoriques::conserve($part->fresh()->fitments->sole()));
        $this->assertSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);
        $avant = $part->fitments()->orderBy('id')->get()->map->getAttributes()->all();

        // Deux lignes identiques sans les clés de preuve : 422 sur la seconde.
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$sans, $sans]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.1.evidence_sources')
            ->assertJsonMissingValidationErrors('fitments.0.evidence_sources');

        // Le refus laisse les lignes en place, à l'identique.
        $this->assertSame($avant, $part->fitments()->orderBy('id')->get()->map->getAttributes()->all());
        $this->assertSame('confirmed', $this->verdict($part, $this->camry, 1992)['status']);

        // Même chose si une seule des deux lignes omet les clés de preuve.
        $explicite = ['vehicle_model_id' => $this->camry->id] + self::LIGNE_CAMRY;
        $this->putJson("/api/parts/{$part->id}", $this->corps($part, [$explicite, $sans]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.1.evidence_sources');
        $this->assertSame($avant, $part->fitments()->orderBy('id')->get()->map->getAttributes()->all());
    }

    public function test_le_refus_apres_conservation_annule_aussi_la_modification_de_la_piece(): void
    {
        $part = $this->piece('90915-YZZD1', $this->camry, self::LIGNE_CAMRY);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $sans = ['vehicle_model_id' => $this->camry->id, 'chassis_code' => 'VCV10', 'engine_code' => '3VZ-FE', 'year_from' => 1991, 'year_to' => 1993];

        $this->putJson("/api/parts/{$part->id}", ['name' => 'Nom modifié'] + $this->corps($part, [$sans, $sans]))
            ->assertUnprocessable();
        $this->assertSame($part->name, $part->fresh()->name);
        $this->assertCount(1, $part->fresh()->fitments);
    }
}
