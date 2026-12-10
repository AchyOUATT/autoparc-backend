<?php

namespace Tests\Feature;

use App\Enums\FitmentSource;
use App\Models\Brand;
use App\Models\OemNumber;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\PartFitment;
use App\Models\User;
use App\Models\VehicleModel;
use App\Services\PartCompatibilityAssessment;
use App\Support\FitmentEvidence;
use App\Support\FitmentEvidenceSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Origine, nature et capacité des documents cités en preuve.
 *
 * Non-régression : un document réglementaire (NHTSA : TSB, MFR_COMMS,
 * rappels, vPIC ; EPA / fueleconomy.gov) ne confirme JAMAIS une
 * compatibilité, quel que soit le niveau déclaré ; une preuve constructeur
 * valide confirme toujours ; aftermarket_crossref reste candidate.
 */
class OrigineDesPreuvesTest extends TestCase
{
    use RefreshDatabase;

    /** Documents réglementaires : aucun ne démontre une compatibilité. */
    private const REGLEMENTAIRES = [
        'TSB NHTSA' => 'https://static.nhtsa.gov/odi/tsbs/2025/MC-11025859-0001.pdf',
        'MFR_COMMS NHTSA' => 'https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2020-2024.zip',
        'rappels NHTSA (fichier)' => 'https://static.nhtsa.gov/odi/ffdd/rcl/FLAT_RCL_POST_2010.zip',
        'rappels NHTSA (page)' => 'https://www.nhtsa.gov/recalls?vin=XXXXXXXXXXXXXXXXX',
        'vPIC' => 'https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValues/XXXXXXXXXXXXXXXXX?format=json',
        'EPA fueleconomy.gov' => 'https://www.fueleconomy.gov/feg/epadata/vehicles.csv.zip',
        'EPA' => 'https://www.epa.gov/compliance-and-fuel-economy-data',
    ];

    /** Fiche constructeur (Toyota Motor North America). */
    private const CONSTRUCTEUR = 'https://autoparts.toyota.com/products/product/replaceable-element-oil-filter-04152yzza1';

    private VehicleModel $model;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();
        // Aucune tolérance de fixture : on éprouve la vraie règle de production.
        config(['preuves.domaines_de_test_capables' => []]);
        $brand = Brand::create(['name' => 'Toyota origine', 'slug' => 'toyota-origine-preuves']);
        $this->model = VehicleModel::create([
            'brand_id' => $brand->id, 'name' => 'Sienna', 'generation' => 'XL30', 'slug' => 'sienna-xl30-origine',
        ]);
        $this->agent = User::factory()->create(['role' => 'admin']);
    }

    private function part(array $preuve): Part
    {
        $categorie = PartCategory::firstOrCreate(['slug' => 'categorie-origine'], ['name' => 'Catégorie origine']);
        $part = Part::create([
            'name' => 'Filtre origine', 'part_category_id' => $categorie->id,
            'type' => 'aftermarket', 'condition' => 'new', 'selling_price' => 1000,
        ]);
        $part->fitments()->create(['vehicle_model_id' => $this->model->id, 'source' => FitmentSource::Declared, ...$preuve]);

        return $part->fresh();
    }

    /** Toutes les formes « fortes » d'une preuve, pour une liste d'URL. */
    private function niveauxForts(array $urls): array
    {
        return [
            'manufacturer_official' => ['evidence_level' => 'manufacturer_official', 'evidence_sources' => $urls],
            'manufacturer_epc' => ['evidence_level' => 'manufacturer_epc', 'evidence_sources' => $urls],
            'dealer_catalog' => ['evidence_level' => 'dealer_catalog', 'evidence_sources' => $urls],
            'human_verified' => ['evidence_level' => 'human_verified', 'evidence_sources' => $urls,
                'verified_by_id' => $this->agent->id, 'verified_on' => '2026-12-01'],
        ];
    }

    private function assess(Part $part): array
    {
        $svc = app(PartCompatibilityAssessment::class);

        return $svc->assess($part, $svc->withModelState(['vehicle_model_id' => $this->model->id, 'year' => 2015]));
    }

    private function liste(array $extra = []): array
    {
        return $this->getJson('/api/catalog/compatible-parts?'.http_build_query([
            'vehicle_model_id' => $this->model->id, 'year' => 2015, ...$extra,
        ]))->assertOk()->json('data');
    }

    // ── Classement ────────────────────────────────────────────────────

    public function test_classement_origine_nature_capacite(): void
    {
        $attendus = [
            self::REGLEMENTAIRES['TSB NHTSA'] => ['regulator', 'technical_bulletin', 'cannot_prove'],
            self::REGLEMENTAIRES['MFR_COMMS NHTSA'] => ['regulator', 'technical_bulletin', 'cannot_prove'],
            self::REGLEMENTAIRES['rappels NHTSA (fichier)'] => ['regulator', 'recall', 'cannot_prove'],
            self::REGLEMENTAIRES['rappels NHTSA (page)'] => ['regulator', 'recall', 'cannot_prove'],
            self::REGLEMENTAIRES['vPIC'] => ['regulator', 'vin_decoder', 'cannot_prove'],
            self::REGLEMENTAIRES['EPA fueleconomy.gov'] => ['regulator', 'fuel_economy', 'cannot_prove'],
            self::REGLEMENTAIRES['EPA'] => ['regulator', 'regulatory_data', 'cannot_prove'],
            'https://opendata.rdw.nl/resource/m9d7-ebf2.json' => ['regulator', 'registration_data', 'cannot_prove'],
            'https://www.wikidata.org/wiki/Q123' => ['community', 'encyclopedia', 'supports_only'],
            self::CONSTRUCTEUR => ['manufacturer', 'parts_catalog', 'can_prove'],
            'https://www.toyotapartsandservice.com/wp-content/uploads/2024/10/06_OilFilters2025_hi.pdf' => ['manufacturer', 'application_guide', 'can_prove'],
            'https://parts.markmazdascottsdale.com/p/Mazda_2016_CX-5/x.html' => ['dealer', 'parts_catalog', 'can_prove'],
            'https://www.mann-filter.com/en/catalog/search-results/product.html/cu24009_mann-filter.html' => ['supplier', 'product_sheet', 'supports_only'],
            'https://www.partoso.com/artikel/filtre' => ['distributor', 'product_sheet', 'supports_only'],
        ];
        foreach ($attendus as $url => [$origine, $nature, $capacite]) {
            $c = FitmentEvidenceSource::classify($url);
            $this->assertSame([$origine, $nature, $capacite], [$c['origin'], $c['nature'], $c['capacity']], $url);
        }

        // Reproductions tierces d'EPC : appui seulement (avis Dot, PR #58).
        foreach (['https://toyota-epc.aftermarketcatalog.com/vehicle/US/622430/info', 'https://www.toyodiy.com/parts/xref?s=90915-20003',
            'https://japan-parts.eu/toyota/us/2006/camry-nap/x'] as $url) {
            $c = FitmentEvidenceSource::classify($url);
            $this->assertSame(['third_party_epc', 'epc', 'supports_only'], [$c['origin'], $c['nature'], $c['capacity']], $url);
        }
        // Boutiques dont l'exploitant n'est pas vérifié : non classées, et
        // aucune tolérance par domaine (l'exception historique est par ligne).
        foreach (['https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html', 'https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html'] as $url) {
            $c = FitmentEvidenceSource::classify($url);
            $this->assertSame(['unclassified', null], [$c['capacity'], $c['origin']], $url);
        }
        // Tout autre domaine non classé : sans capacité.
        foreach (['https://exemple.test/catalogue-constructeur', 'https://nouveau-catalogue-inconnu.example/fiche', 'pas une url'] as $url) {
            $this->assertSame('unclassified', FitmentEvidenceSource::classify($url)['capacity'], $url);
        }
        $rover = FitmentEvidenceSource::classify('https://www.infrastructure.gov.au/infrastructure-transport-vehicles/vehicles/vehicle-design-regulation/vehicle-portals');
        $this->assertSame(['regulator', 'regulatory_data', 'cannot_prove'], [$rover['origin'], $rover['nature'], $rover['capacity']]);
    }

    public function test_le_domaine_se_lit_sur_l_hote_reel(): void
    {
        // Un nom qui RESSEMBLE à un domaine classé n'en est pas un…
        foreach (['https://nhtsa.gov.exemple.test/x', 'https://faux-nhtsa.gov/x', 'https://exemple.test/static.nhtsa.gov/odi/tsbs/a.pdf',
            'https://toyodiy.com.exemple.test/x', 'https://faux-toyodiy.com/x'] as $url) {
            $this->assertSame('unclassified', FitmentEvidenceSource::classify($url)['capacity'], $url);
        }
        // …et l'hôte réel l'emporte sur un nom d'utilisateur trompeur, la
        // casse et un point final.
        foreach (['https://autoparts.toyota.com@static.nhtsa.gov/odi/tsbs/a.pdf', 'HTTPS://STATIC.NHTSA.GOV./odi/tsbs/a.pdf'] as $url) {
            $this->assertSame('cannot_prove', FitmentEvidenceSource::classify($url)['capacity'], $url);
        }
    }

    // ── Verdicts ──────────────────────────────────────────────────────

    public function test_une_url_nhtsa_ou_epa_ne_confirme_jamais(): void
    {
        foreach (self::REGLEMENTAIRES as $document => $url) {
            foreach ($this->niveauxForts([$url]) as $niveau => $preuve) {
                $part = $this->part($preuve);
                $resultat = $this->assess($part);
                $cas = "{$document} / {$niveau}";
                $this->assertSame('candidate', $resultat['status'], $cas);
                $this->assertFalse($resultat['compatible'], $cas);
                $this->assertFalse($resultat['compatibility_ready'], $cas);
                $this->assertSame(['evidence'], $resultat['missing_criteria'], $cas);
                $this->assertSame('insufficient_evidence', $resultat['reason'], $cas);
                $this->assertFalse(FitmentEvidence::isDocumented($part->fitments->sole()), $cas);
            }
        }

        // Plusieurs documents réglementaires ensemble ne valent pas mieux.
        $this->assertSame('candidate', $this->assess($this->part([
            'evidence_level' => 'manufacturer_official', 'evidence_sources' => array_values(self::REGLEMENTAIRES),
        ]))['status']);

        // Le SQL des listes confirmées applique la même règle (avant la
        // pagination) ; la pièce reste visible comme candidate sur demande.
        $this->assertSame([], $this->liste());
        $candidates = $this->liste(['include_candidates' => 1]);
        $this->assertNotEmpty($candidates);
        foreach ($candidates as $piece) {
            $this->assertSame('candidate', $piece['compatibility_assessment']['status']);
        }
    }

    public function test_une_ligne_oem_appuyee_sur_nhtsa_ne_confirme_pas(): void
    {
        $categorie = PartCategory::firstOrCreate(['slug' => 'categorie-origine'], ['name' => 'Catégorie origine']);
        $part = Part::create([
            'name' => 'Filtre OEM', 'part_category_id' => $categorie->id,
            'type' => 'oem', 'condition' => 'new', 'selling_price' => 1000,
        ]);
        $oem = OemNumber::create(['number' => '04152-ORIG1']);
        $part->oemNumbers()->attach($oem->id, ['is_primary' => true]);
        $oem->fitments()->create(['vehicle_model_id' => $this->model->id,
            'evidence_level' => 'manufacturer_epc', 'evidence_sources' => [self::REGLEMENTAIRES['TSB NHTSA']]]);

        $this->assertSame('candidate', $this->assess($part->fresh())['status']);
        $this->assertSame([], $this->liste());

        // La même ligne avec un document constructeur confirme.
        $oem->fitments()->sole()->update(['evidence_sources' => [self::REGLEMENTAIRES['TSB NHTSA'], self::CONSTRUCTEUR]]);
        $this->assertSame('confirmed', $this->assess($part->fresh())['status']);
        $this->assertCount(1, $this->liste());
    }

    public function test_une_preuve_constructeur_valide_confirme_toujours(): void
    {
        $cas = [
            'constructeur seul' => [self::CONSTRUCTEUR],
            // Un document réglementaire en plus n'enlève rien.
            'constructeur et TSB NHTSA' => [self::REGLEMENTAIRES['TSB NHTSA'], self::CONSTRUCTEUR],
            // Jeux de sources réels de lignes confirmées en production (lus
            // en SELECT le 10/12/2026) : aucun ne doit basculer.
            'Sienna XL30, 04152-YZZA1' => [
                'https://www.toyotapartsandservice.com/wp-content/uploads/2024/10/06_OilFilters2025_hi.pdf',
                'https://toyota-epc.aftermarketcatalog.com/vehicle/US/622430/info',
                'https://toyota-epc.aftermarketcatalog.com/vehicle/US/622430/f/151714B?pnc=04152',
                'https://autoparts.toyota.com/products/product/replaceable-element-oil-filter-04152yzza1',
            ],
        ];
        foreach ($cas as $nom => $urls) {
            foreach ($this->niveauxForts($urls) as $niveau => $preuve) {
                $part = $this->part($preuve);
                $this->assertSame('confirmed', $this->assess($part)['status'], "{$nom} / {$niveau}");
                $this->assertTrue(FitmentEvidence::isDocumented($part->fitments->sole()), "{$nom} / {$niveau}");
            }
        }
        $this->assertCount(count($cas) * 4, $this->liste());
    }

    public function test_un_domaine_inconnu_nouveau_ne_confirme_plus(): void
    {
        $inconnus = ['https://nouveau-catalogue-inconnu.example/fiche', 'https://exemple.test/catalogue-constructeur'];
        foreach ($this->niveauxForts($inconnus) as $niveau => $preuve) {
            $part = $this->part($preuve);
            $resultat = $this->assess($part);
            $this->assertSame(['candidate', 'insufficient_evidence', ['evidence']], [$resultat['status'], $resultat['reason'], $resultat['missing_criteria']], $niveau);
            $this->assertFalse(FitmentEvidence::isDocumented($part->fitments->sole()), $niveau);
        }
        $this->assertSame([], $this->liste());

        // Inconnu + reproduction tierce d'EPC : un appui ne suffit pas à une
        // ligne nouvelle (les seules exceptions sont PreuvesHistoriques).
        $this->assertSame('candidate', $this->assess($this->part([
            'evidence_level' => 'dealer_catalog',
            'evidence_sources' => [$inconnus[0], 'https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info'],
        ]))['status']);

        // API : refus d'un niveau fort qui ne s'appuie que sur un domaine inconnu.
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $categorie = PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
        $corps = fn (array $ligne) => [
            'name' => 'Filtre inconnu', 'part_category_id' => $categorie->id, 'type' => 'aftermarket',
            'condition' => 'new', 'selling_price' => 1000,
            'fitments' => [['vehicle_model_id' => $this->model->id] + $ligne],
        ];
        $this->postJson('/api/parts', $corps(['evidence_level' => 'dealer_catalog', 'evidence_sources' => [$inconnus[0]]]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        $this->postJson('/api/oem-numbers', ['number' => '04152-ORIG4', 'fitments' => [[
            'vehicle_model_id' => $this->model->id, 'evidence_level' => 'manufacturer_epc', 'evidence_sources' => [$inconnus[0]],
        ]]])->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        // Une reproduction tierce d'EPC seule non plus : 422, sans
        // rétrogradation silencieuse…
        $this->postJson('/api/parts', $corps(['evidence_level' => 'dealer_catalog', 'evidence_sources' => ['https://www.toyodiy.com/parts/xref?s=90915-20003']]))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        // …l'appelant choisit un niveau qui reste candidat.
        $this->postJson('/api/parts', $corps(['evidence_level' => 'aftermarket_crossref', 'evidence_sources' => ['https://www.toyodiy.com/parts/xref?s=90915-20003']]))
            ->assertCreated();
    }

    public function test_le_registre_australien_rover_ne_confirme_pas(): void
    {
        $rover = 'https://www.infrastructure.gov.au/infrastructure-transport-vehicles/vehicles/vehicle-design-regulation/vehicle-portals';
        foreach ($this->niveauxForts([$rover]) as $niveau => $preuve) {
            $resultat = $this->assess($this->part($preuve));
            $this->assertSame(['candidate', 'insufficient_evidence'], [$resultat['status'], $resultat['reason']], $niveau);
        }
        $this->assertSame([], $this->liste());
        $this->assertNotEmpty($this->liste(['include_candidates' => 1]));

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $categorie = PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
        $this->postJson('/api/parts', [
            'name' => 'Filtre ROVER', 'part_category_id' => $categorie->id, 'type' => 'aftermarket',
            'condition' => 'new', 'selling_price' => 1000,
            'fitments' => [['vehicle_model_id' => $this->model->id, 'evidence_level' => 'manufacturer_official', 'evidence_sources' => [$rover]]],
        ])->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
    }

    public function test_donnees_heritees_sans_url_http_verdict_liste_et_api_concordent(): void
    {
        // Tableau JSON non vide mais sans aucune URL http(s) : passe le
        // pré-filtre SQL (tableau non vide) mais n'est pas documenté.
        $heritages = [
            'texte libre' => ['catalogue papier'],
            'ftp' => ['ftp://exemple.test/catalogue'],
            'objets' => [['url' => 'https://exemple.test/x']],
        ];
        foreach ($heritages as $cas => $sources) {
            $part = $this->part(['evidence_level' => 'manufacturer_epc', 'evidence_sources' => $sources]);
            $ligne = $part->fitments->sole();

            $this->assertFalse(FitmentEvidence::isDocumented($ligne), $cas);
            $this->assertSame('candidate', $this->assess($part)['status'], $cas);
            $this->assertSame([(int) $ligne->id], FitmentEvidence::idsWithoutConfirmingSource(PartFitment::class, $this->model->id), $cas);
            $this->assertSame([], $this->liste(), $cas);
            $candidates = collect($this->liste(['include_candidates' => 1]))->keyBy('id');
            $this->assertSame('candidate', $candidates[$part->id]['compatibility_assessment']['status'], $cas);
            $this->assertFalse($candidates[$part->id]['fitments'][0]['evidence_documented'] ?? false, $cas);

            $part->forceDelete();
        }
    }

    public function test_aftermarket_crossref_reste_candidate(): void
    {
        foreach ([[self::CONSTRUCTEUR], [self::REGLEMENTAIRES['TSB NHTSA']], ['https://www.mann-filter.com/en/catalog/x.html']] as $urls) {
            $resultat = $this->assess($this->part(['evidence_level' => 'aftermarket_crossref', 'evidence_sources' => $urls]));
            $this->assertSame('candidate', $resultat['status'], $urls[0]);
            $this->assertSame('insufficient_evidence', $resultat['reason'], $urls[0]);
        }
        $this->assertSame([], $this->liste());
    }

    public function test_equipementier_distributeur_ou_communaute_seuls_ne_confirment_pas(): void
    {
        $indices = [
            'https://www.mann-filter.com/en/catalog/search-results/product.html/cu24009_mann-filter.html',
            'https://www.tb-filter.toyota-boshoku.com/en/wp-content/uploads/2023/12/231227-TBAS-lineup-table_OIL.pdf',
            'https://www.allfourx4.com.au/Genuine-Oil-Filter/',
            'https://fr.wikipedia.org/wiki/Toyota_Sienna',
        ];
        foreach ($this->niveauxForts($indices) as $niveau => $preuve) {
            $this->assertSame('candidate', $this->assess($this->part($preuve))['status'], $niveau);
        }
        $this->assertSame([], $this->liste());
    }

    // ── Écriture par l'API ────────────────────────────────────────────

    public function test_l_api_refuse_un_niveau_fort_appuye_seulement_sur_un_document_reglementaire(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);
        $categorie = PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
        $corps = fn (array $ligne) => [
            'name' => 'Filtre écrit', 'part_category_id' => $categorie->id, 'type' => 'aftermarket',
            'condition' => 'new', 'selling_price' => 1000,
            'fitments' => [['vehicle_model_id' => $this->model->id] + $ligne],
        ];

        foreach (['manufacturer_official', 'manufacturer_epc', 'dealer_catalog'] as $niveau) {
            $this->postJson('/api/parts', $corps(['evidence_level' => $niveau, 'evidence_sources' => [self::REGLEMENTAIRES['vPIC'], self::REGLEMENTAIRES['EPA fueleconomy.gov']]]))
                ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        }
        $this->postJson('/api/parts', $corps(['evidence_level' => 'human_verified', 'evidence_sources' => [self::REGLEMENTAIRES['TSB NHTSA']], 'verified_on' => '2026-12-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');
        $this->assertSame(0, PartFitment::count());

        // Avec un document constructeur en plus : accepté, et confirmé.
        $id = $this->postJson('/api/parts', $corps(['evidence_level' => 'manufacturer_official', 'evidence_sources' => [self::REGLEMENTAIRES['TSB NHTSA'], self::CONSTRUCTEUR]]))
            ->assertCreated()->json('data.id');
        $this->assertTrue(FitmentEvidence::isDocumented(PartFitment::where('part_id', $id)->sole()));

        // Un niveau qui ne confirme pas peut citer un bulletin NHTSA : il
        // reste candidat.
        $id = $this->postJson('/api/parts', $corps(['evidence_level' => 'aftermarket_crossref', 'evidence_sources' => [self::REGLEMENTAIRES['TSB NHTSA']]]))
            ->assertCreated()->json('data.id');
        $this->assertSame('candidate', $this->assess(Part::findOrFail($id))['status']);
    }

    public function test_l_api_oem_refuse_aussi_un_document_reglementaire_seul(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/oem-numbers', ['number' => '04152-ORIG2', 'fitments' => [[
            'vehicle_model_id' => $this->model->id, 'evidence_level' => 'manufacturer_epc',
            'evidence_sources' => [self::REGLEMENTAIRES['rappels NHTSA (page)']],
        ]]])->assertUnprocessable()->assertJsonValidationErrors('fitments.0.evidence_sources');

        $this->postJson('/api/oem-numbers', ['number' => '04152-ORIG3', 'fitments' => [[
            'vehicle_model_id' => $this->model->id, 'evidence_level' => 'manufacturer_epc',
            'evidence_sources' => [self::CONSTRUCTEUR],
        ]]])->assertCreated();
    }
}
