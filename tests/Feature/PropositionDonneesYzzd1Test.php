<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\OemNumber;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\Trim;
use App\Models\VehicleModel;
use App\Support\Toyota90915Yzzd1AnciensModelesImport;
use App\Support\Toyota90915Yzzd1Import;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Vérifie le PROJET de migration de docs/propositions-non-appliquees/ (jamais
 * exécuté par `migrate`) : il n'écrit que ce que la proposition annonce, il est
 * idempotent, et son `down()` ne restaure que ce que `up()` a écrit.
 *
 * Le décor reproduit la production du 10/12/2026 : les 9 lignes et les 2 liens
 * sont ramenés aux valeurs lues en SELECT (docs/proposition-donnees-yzzd1/
 * valeurs-actuelles-prod-2026-12-10.json) avant chaque essai.
 */
class PropositionDonneesYzzd1Test extends TestCase
{
    use RefreshDatabase;

    private const PROJET = __DIR__.'/../../docs/propositions-non-appliquees/2026_12_10_000000_proposition_corriger_les_donnees_des_9_lignes_yzzd1.php';

    private const SNAPSHOT = __DIR__.'/../../docs/proposition-donnees-yzzd1/valeurs-actuelles-prod-2026-12-10.json';

    private Part $filtre;

    /** @var array<string, mixed> */
    private array $prod;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['toyota' => 'Toyota', 'lexus' => 'Lexus'] as $slug => $nom) {
            Brand::firstOrCreate(['slug' => $slug], ['name' => $nom, 'is_active' => true]);
        }
        $categorie = PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
        $this->filtre = Part::create([
            'sku' => '90915-YZZD1', 'name' => 'Filtre a huile visse 90915-YZZD1',
            'part_category_id' => $categorie->id, 'manufacturer_reference' => '90915-YZZD1',
            'type' => 'aftermarket', 'condition' => 'new', 'selling_price' => 3000, 'currency' => 'XOF',
            'stock_quantity' => 15, 'is_active' => true, 'is_available' => true,
        ]);

        // Les deux modèles que l'import des 9 premières générations attend déjà en base.
        foreach ([['toyota', 'camry-xv10', 'Camry', 'XV10'], ['lexus', 'rx-xu30', 'RX', 'XU30']] as [$marque, $slug, $nom, $generation]) {
            VehicleModel::firstOrCreate(
                ['brand_id' => Brand::where('slug', $marque)->value('id'), 'slug' => $slug],
                ['name' => $nom, 'generation' => $generation, 'is_active' => true],
            );
        }
        $rx = VehicleModel::where('slug', 'rx-xu30')->firstOrFail();
        foreach ([['330', 'RX 330', 1], ['400h', 'RX 400h', 2], ['350', 'RX 350', 3]] as [$code, $nom, $rang]) {
            Trim::firstOrCreate(['vehicle_model_id' => $rx->id, 'code' => $code], ['name' => $nom, 'rank' => $rang]);
        }

        Toyota90915Yzzd1AnciensModelesImport::run();
        Toyota90915Yzzd1Import::run();

        $this->prod = json_decode((string) file_get_contents(self::SNAPSHOT), true, 512, JSON_THROW_ON_ERROR);
        $this->ramenerALaProduction();
    }

    /** Ramène les 9 lignes et les 2 liens aux valeurs lues en production. */
    private function ramenerALaProduction(): void
    {
        foreach ($this->prod['part_fitments'] as $ligne) {
            $n = $this->ligne($ligne);
            $this->assertNotNull($n, 'Ligne introuvable dans le décor : '.$ligne['model_slug'].' '.$ligne['engine_code']);
            DB::table('part_fitments')->where('id', $n->id)->update([
                'evidence_level' => $ligne['evidence_level'],
                'evidence_sources' => json_encode($ligne['evidence_sources']),
                'notes' => $ligne['notes'],
                'year_to' => $ligne['year_to'],
                'month_from' => $ligne['month_from'],
                'month_to' => $ligne['month_to'],
                'market_codes' => null,
            ]);
        }
        foreach ($this->prod['oem_number_relations'] as $lien) {
            DB::table('oem_number_relations')
                ->where('from_oem_number_id', $this->numero($lien['from']))
                ->where('to_oem_number_id', $this->numero($lien['to']))
                ->update([
                    'kind' => $lien['kind'], 'evidence_level' => $lien['evidence_level'],
                    'sources' => json_encode($lien['sources']), 'source_note' => $lien['source_note'],
                    'verified_on' => $lien['verified_on'],
                ]);
        }
    }

    private function numero(string $numero): int
    {
        return (int) OemNumber::where('normalized_number', OemNumber::normalize($numero))->whereNull('brand_id')->value('id');
    }

    /** @param array<string, mixed> $ligne */
    private function ligne(array $ligne): ?object
    {
        return DB::table('part_fitments')->where([
            'part_id' => $this->filtre->id,
            'vehicle_model_id' => VehicleModel::where('slug', $ligne['model_slug'])->value('id'),
            'engine_code' => $ligne['engine_code'], 'chassis_code' => $ligne['chassis_code'],
            'year_from' => $ligne['year_from'],
        ])->first();
    }

    private function projet(): object
    {
        $projet = require self::PROJET;
        $this->assertInstanceOf(Migration::class, $projet);

        return $projet;
    }

    /** @return array<int, array<string, mixed>> */
    private function etat(): array
    {
        $etat = [];
        foreach ($this->prod['part_fitments'] as $ligne) {
            $etat[$ligne['id']] = (array) $this->ligne($ligne);
        }

        return $etat;
    }

    private function statut(string $slug, ?int $annee, ?string $moteur, ?int $mois = null): ?string
    {
        $criteres = array_filter([
            'vehicle_model_id' => VehicleModel::where('slug', $slug)->value('id'),
            'year' => $annee, 'engine_code' => $moteur, 'manufacturing_month' => $mois,
            'include_candidates' => 1,
        ], fn ($v) => $v !== null);

        foreach ($this->getJson('/api/catalog/compatible-parts?'.http_build_query($criteres))->assertOk()->json('data') as $piece) {
            if ((int) $piece['id'] === $this->filtre->id) {
                return $piece['compatibility_assessment']['status'];
            }
        }

        return null;
    }

    public function test_le_projet_n_est_pas_dans_les_migrations(): void
    {
        $this->assertFileExists(self::PROJET);
        $this->assertSame([], glob(base_path('database/migrations/*proposition*')) ?: []);
        $this->assertSame([], glob(base_path('database/migrations/*donnees_des_9_lignes*')) ?: []);
    }

    public function test_les_valeurs_avant_du_projet_sont_celles_de_la_production(): void
    {
        $rapport = $this->projet()->appliquer();

        $this->assertSame(9, $rapport['lignes_ecrites'], implode(' | ', $rapport['lignes_ignorees']));
        $this->assertSame([], $rapport['lignes_ignorees']);
        $this->assertSame(2, $rapport['relations_ecrites'], implode(' | ', $rapport['relations_ignorees']));
        $this->assertSame([], $rapport['relations_ignorees']);
    }

    public function test_up_n_ecrit_que_les_champs_annonces_et_ne_retire_aucun_lien(): void
    {
        $avant = $this->etat();
        $this->projet()->appliquer();
        $apres = $this->etat();

        foreach ($avant as $id => $ligne) {
            $this->assertSame($ligne['evidence_level'], $apres[$id]['evidence_level'], "niveau de preuve {$id}");
            $this->assertSame($ligne['source'], $apres[$id]['source'], "origine {$id}");
            $this->assertSame($ligne['market_codes'], $apres[$id]['market_codes'], "marché {$id} : aucun marché n'est posé");
            $this->assertSame($ligne['chassis_restricted'], $apres[$id]['chassis_restricted'], "châssis {$id}");
            $this->assertSame($ligne['year_from'], $apres[$id]['year_from'], "année de début {$id}");
            $this->assertSame($ligne['engine_code'], $apres[$id]['engine_code'], "moteur {$id}");

            $liensAvant = json_decode($ligne['evidence_sources'], true);
            $liensApres = json_decode($apres[$id]['evidence_sources'], true);
            $this->assertSame($liensAvant, array_slice($liensApres, 0, count($liensAvant)), "aucun lien existant retiré ni réordonné ({$id})");
            $this->assertGreaterThan(count($liensAvant), count($liensApres), "liens de montage ajoutés ({$id})");
            $this->assertSame(array_values(array_unique($liensApres)), $liensApres, "aucun doublon ({$id})");
        }

        // Seule la GS S160 change d'année de fin ; elle ne dépasse pas 2005.
        foreach ($avant as $id => $ligne) {
            $attendu = $id === 539 ? 2005 : $ligne['year_to'];
            $this->assertSame($attendu, $apres[$id]['year_to'], "année de fin {$id}");
        }
        $this->assertSame([8, 1], [$apres[539]['month_from'], $apres[539]['month_to']]);
        // 537 : pas de borne de fin mensuelle (le catalogue General prolonge le châssis) ; 541 : janvier = null.
        $this->assertNull($apres[537]['month_to']);
        $this->assertNull($apres[541]['month_from']);
    }

    public function test_les_notes_de_510_et_511_separent_90915_03002_de_90915_20001(): void
    {
        $this->projet()->appliquer();
        $apres = $this->etat();

        $this->assertStringContainsString('90915-03002 de 09/1991 (NAP) ou 06/1991 (JPP) à 04/1992 seulement', $apres[510]['notes']);
        $this->assertStringContainsString('seul 90915-20001, à partir de 04/1992 ; 90915-03002 ne concerne pas cette ligne', $apres[511]['notes']);
        foreach ([510, 511, 518, 536, 537, 538, 539, 540, 541] as $id) {
            $this->assertStringNotContainsString('non par la fiche officielle Toyota', $apres[$id]['notes'], "note {$id}");
            $this->assertStringContainsString('« Previous Version(s) »', $apres[$id]['notes'], "note {$id}");
        }
        // « Général » n'est jamais présenté comme un marché confirmé.
        foreach ([536, 537, 539] as $id) {
            $this->assertStringNotContainsString('marchés USA et Général', $apres[$id]['notes']);
            $this->assertStringContainsString('marché « Général » n\'est pas défini', $apres[$id]['notes']);
        }
    }

    public function test_les_liens_de_remplacement_sont_requalifies_sans_transmettre_de_compatibilite(): void
    {
        $this->projet()->appliquer();

        foreach (['90915-20001', '90915-20003'] as $ancien) {
            $lien = DB::table('oem_number_relations')
                ->where('from_oem_number_id', $this->numero($ancien))->where('to_oem_number_id', $this->numero('90915-YZZD1'))->get();
            $this->assertCount(1, $lien);
            $this->assertSame('manufacturer_supersession', $lien[0]->kind);
            $this->assertSame('manufacturer_official', $lien[0]->evidence_level);
            $sources = json_decode($lien[0]->sources, true);
            $this->assertSame('https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1', $sources[0]);
            $this->assertStringContainsString('parts.lexus.com', $sources[1]);

            // Un numéro remplacé ne transmet toujours aucune compatibilité.
            $this->assertTrue(OemNumber::find($this->numero($ancien))->isReplaced());
            $this->assertSame(0, DB::table('oem_number_fitments')->where('oem_number_id', $this->numero($ancien))->count());
        }
    }

    public function test_le_projet_est_idempotent(): void
    {
        $this->projet()->appliquer();
        $etat = $this->etat();
        $rapport = $this->projet()->appliquer();

        $this->assertSame(0, $rapport['lignes_ecrites']);
        $this->assertSame(9, $rapport['lignes_deja_a_jour']);
        $this->assertSame(0, $rapport['relations_ecrites']);
        $this->assertSame(2, $rapport['relations_deja_a_jour']);
        $this->assertSame($etat, $this->etat());
    }

    public function test_down_restaure_exactement_les_valeurs_de_production(): void
    {
        $avant = $this->etat();
        $this->projet()->appliquer();
        $rapport = $this->projet()->annuler();

        $this->assertSame(9, $rapport['lignes_ecrites']);
        $this->assertSame(2, $rapport['relations_ecrites']);
        foreach ($avant as $id => $ligne) {
            $apres = $this->etat()[$id];
            foreach (['evidence_sources', 'notes', 'year_to', 'month_from', 'month_to', 'market_codes', 'evidence_level'] as $champ) {
                $this->assertEquals($ligne[$champ] instanceof \Stringable ? (string) $ligne[$champ] : $ligne[$champ], $apres[$champ], "{$champ} {$id}");
            }
        }
        $relation = DB::table('oem_number_relations')->where('from_oem_number_id', $this->numero('90915-20001'))->first();
        $this->assertSame('distributor_replacement', $relation->kind);
        $this->assertSame('dealer_catalog', $relation->evidence_level);
    }

    public function test_down_ne_touche_pas_une_ligne_modifiee_depuis(): void
    {
        $this->projet()->appliquer();
        $cible = $this->prod['part_fitments'][0];
        DB::table('part_fitments')->where('id', $this->ligne($cible)->id)->update(['notes' => 'Corrigée à la main depuis.']);
        $ligneRelation = DB::table('oem_number_relations')->where('from_oem_number_id', $this->numero('90915-20003'))->first();
        DB::table('oem_number_relations')->where('id', $ligneRelation->id)->update(['source_note' => 'Modifiée à la main depuis.']);

        $rapport = $this->projet()->annuler();

        $this->assertSame(8, $rapport['lignes_ecrites']);
        $this->assertCount(1, $rapport['lignes_ignorees']);
        $this->assertSame('Corrigée à la main depuis.', $this->ligne($cible)->notes);
        $this->assertSame(1, $rapport['relations_ecrites']);
        $this->assertSame('Modifiée à la main depuis.', DB::table('oem_number_relations')->where('id', $ligneRelation->id)->value('source_note'));
    }

    public function test_up_ignore_une_ligne_dont_la_valeur_a_change(): void
    {
        $cible = $this->prod['part_fitments'][3];
        DB::table('part_fitments')->where('id', $this->ligne($cible)->id)->update(['year_to' => 2002]);

        $rapport = $this->projet()->appliquer();

        $this->assertSame(8, $rapport['lignes_ecrites']);
        $this->assertCount(1, $rapport['lignes_ignorees']);
        $this->assertSame(2002, (int) $this->ligne($cible)->year_to);
    }

    public function test_verdicts_hors_annees_bornes_inchanges_et_gs_s160_2005_limitee_a_janvier(): void
    {
        $avant = [
            'gs-2004' => $this->statut('gs-s160', 2004, '2JZ-GE'),
            'gs-2005' => $this->statut('gs-s160', 2005, '2JZ-GE'),
            'gs-2005-01' => $this->statut('gs-s160', 2005, '2JZ-GE', 1),
            'gs-2005-02' => $this->statut('gs-s160', 2005, '2JZ-GE', 2),
            'camry-1992' => $this->statut('camry-xv10', 1992, '3VZ-FE'),
            'camry-1996' => $this->statut('camry-xv10', 1996, '1MZ-FE'),
            'rx-2004' => $this->statut('rx-xu30', 2004, '3MZ-FE'),
        ];
        $this->assertSame('confirmed', $avant['gs-2004']);
        $this->assertNull($avant['gs-2005']);

        $this->projet()->appliquer();

        // Années qui ne sont pas des années-bornes : verdict inchangé.
        $this->assertSame('confirmed', $this->statut('gs-s160', 2004, '2JZ-GE'), 'GS 2004');
        $this->assertSame('confirmed', $this->statut('camry-xv10', 1992, '3VZ-FE'), 'Camry 1992');
        $this->assertSame($avant['rx-2004'], $this->statut('rx-xu30', 2004, '3MZ-FE'), 'RX 2004 (finition inconnue : verdict inchangé, quel qu\'il soit)');
        // GS S160 2005 : jamais confirmée sans mois ; janvier seulement ; février et au-delà : rien.
        $this->assertSame('candidate', $this->statut('gs-s160', 2005, '2JZ-GE'), 'mois inconnu : à vérifier, jamais confirmé');
        $this->assertSame('confirmed', $this->statut('gs-s160', 2005, '2JZ-GE', 1), 'GS 2005-01');
        $this->assertNull($this->statut('gs-s160', 2005, '2JZ-GE', 2));
        $this->assertNull($this->statut('gs-s160', 2005, '2JZ-GE', 12));
        // L'autre moteur de la même année reste exclu (V8 3UZ-FE) ; 2006 reste hors période.
        $this->assertNull($this->statut('gs-s160', 2005, '3UZ-FE', 1));
        $this->assertNull($this->statut('gs-s160', 2006, '2JZ-GE', 1));
    }

    public function test_impact_des_bornes_mensuelles_aux_annees_bornes_seulement(): void
    {
        // Avant : l'année seule suffit.
        $this->assertSame('confirmed', $this->statut('es-xv20', 1996, '1MZ-FE'));
        $this->assertSame('confirmed', $this->statut('es-xv20', 2001, '1MZ-FE'));
        $this->assertSame('confirmed', $this->statut('es-xv20', 1998, '1MZ-FE'));

        $this->projet()->appliquer();

        // Année intérieure : inchangée.
        $this->assertSame('confirmed', $this->statut('es-xv20', 1998, '1MZ-FE'));
        // Année de début (08/1996) : mois inconnu = à vérifier ; dans la borne = confirmé ; avant la borne = rien.
        $this->assertSame('candidate', $this->statut('es-xv20', 1996, '1MZ-FE'));
        $this->assertSame('confirmed', $this->statut('es-xv20', 1996, '1MZ-FE', 8));
        $this->assertNull($this->statut('es-xv20', 1996, '1MZ-FE', 7));
        // Année de fin (07/2001) : de même.
        $this->assertSame('candidate', $this->statut('es-xv20', 2001, '1MZ-FE'));
        $this->assertSame('confirmed', $this->statut('es-xv20', 2001, '1MZ-FE', 7));
        $this->assertNull($this->statut('es-xv20', 2001, '1MZ-FE', 8));
        // ES 300 XV30 (537) : pas de borne de fin mensuelle ; 2003 reste confirmé quel que soit le mois.
        $this->assertSame('confirmed', $this->statut('es-xv30', 2003, '1MZ-FE'));
        $this->assertSame('confirmed', $this->statut('es-xv30', 2003, '1MZ-FE', 12));
    }
}
