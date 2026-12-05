<?php

namespace Tests\Feature;

use App\Enums\FitmentSource;
use App\Models\Brand;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\PartFitment;
use App\Models\PartnerAccount;
use App\Models\User;
use App\Models\VehicleModel;
use App\Services\PartCompatibilityAssessment;
use App\Support\FitmentEvidence;
use App\Support\MazdaPe0114302Compatibilites as Pe01;
use Database\Seeders\FiltresHuileBoutiqueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Compatibilités du filtre enregistré sous le SKU PE01-14-302 (05/12/2026).
 *
 * L'état de départ reproduit l'article créé à la main en production le
 * 05/12/2026 : « Filtre à huile Mazda », catégorie Filtre à huile, aucune
 * ligne, aucun numéro d'origine, ni description, ni référence fabricant.
 */
class MazdaPe0114302CompatibilitesTest extends TestCase
{
    use RefreshDatabase;

    private Part $piece;

    /** @var array<string, int> */
    private array $modeles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Part::withTrashed()->where('sku', Pe01::SKU)->get()->each(function (Part $p) {
            $p->fitments()->delete();
            $p->forceDelete();
        });

        $mazda = Brand::firstOrCreate(['slug' => 'mazda'], ['name' => 'Mazda']);
        foreach ([
            'mazda3-bl' => ['Mazda 3', 'BL', 2008, 2013], 'mazda3-bm' => ['Mazda 3', 'BM', 2013, 2018],
            'mazda3-bp' => ['Mazda 3', 'BP', 2018, null], 'mazda6-gj' => ['Mazda 6', 'GJ', 2012, 2024],
            'mazda6-gh' => ['Mazda 6', 'GH', 2008, 2012], 'cx-5-ke' => ['CX-5', 'KE', 2012, 2016],
            'cx-5-kf' => ['CX-5', 'KF', 2017, null], 'cx-3-dk' => ['CX-3', 'DK', 2015, null],
            'mazda2-dj' => ['Mazda 2', 'DJ', 2014, null],
        ] as $slug => [$nom, $generation, $debut, $fin]) {
            $this->modeles[$slug] = (int) VehicleModel::firstOrCreate(['slug' => $slug], [
                'brand_id' => $mazda->id, 'name' => $nom, 'generation' => $generation,
                'production_start' => $debut, 'production_end' => $fin, 'is_active' => true,
            ])->id;
        }

        $this->piece = Part::create($this->saisie())->refresh();
    }

    public function test_quatre_lignes_candidates_sans_critere_eliminatoire(): void
    {
        $rapport = Pe01::run();

        $this->assertSame(1, $rapport['piece_trouvee']);
        $this->assertSame(4, $rapport['fitments_ajoutes']);
        $this->assertSame([], $rapport['modeles_absents']);
        $this->assertSame(4, $this->piece->fitments()->count());

        $attendu = ['mazda3-bl' => [2012, null], 'mazda3-bm' => [null, 2016], 'mazda6-gj' => [null, 2016], 'cx-5-ke' => [null, 2016]];
        foreach ($attendu as $slug => [$debut, $fin]) {
            $ligne = $this->ligne($slug);
            $this->assertSame($debut, $ligne->year_from, $slug);
            $this->assertSame($fin, $ligne->year_to, $slug);
            $this->assertNull($ligne->engine_code, $slug);
            $this->assertSame(FitmentSource::Declared, $ligne->source);
            $this->assertSame(FitmentEvidence::AFTERMARKET_CROSSREF, $ligne->evidence_level);
            $this->assertSame(Pe01::MAZDA_USA, $ligne->evidence_sources[0]);
            foreach ($ligne->evidence_sources as $url) {
                $this->assertMatchesRegularExpression('#^https://#', $url);
                $this->assertMatchesRegularExpression('#^https://(parts\.mazdausa\.com|parts\.[a-z]+mazda[a-z]*\.com)/#', $url);
            }
            // Jamais de critère éliminatoire tiré d'une source non exhaustive.
            $this->assertNull($ligne->market_codes, $slug);
            $this->assertNull($ligne->month_from);
            $this->assertNull($ligne->month_to);
            $this->assertNull($ligne->chassis_code);
            $this->assertNull($ligne->chassis_restricted);
            $this->assertNull($ligne->trim_id);
            $this->assertNull($ligne->verified_by_id);
            $this->assertNull($ligne->verified_on);
            $this->assertFalse(FitmentEvidence::isDocumented($ligne));
            foreach (['Mazda USA', 'Annees-modeles americaines', 'non pose : source non exhaustive', 'B6Y1-14-302A',
                'ne relie pas', 'candidate', 'verifier par VIN'] as $mot) {
                $this->assertStringContainsString($mot, $ligne->notes, $slug.' : '.$mot);
            }
        }
        $this->assertStringContainsString('FIN OUVERTE = ABSENCE DE BORNE DOCUMENTEE', $this->ligne('mazda3-bl')->notes);
        $this->assertStringContainsString('non une affirmation', $this->ligne('mazda3-bl')->notes);
        foreach (['mazda3-bm', 'mazda6-gj', 'cx-5-ke'] as $slug) {
            $this->assertStringContainsString('DEBUT OUVERT', $this->ligne($slug)->notes);
            $this->assertStringContainsString('absence de couverture, pas une borne', $this->ligne($slug)->notes);
        }
    }

    public function test_verdicts_candidats_dans_la_plage_exclus_hors_plage_inconnus_ailleurs(): void
    {
        Pe01::run();
        $evaluation = app(PartCompatibilityAssessment::class);
        $verdict = function (string $slug, ?int $annee, ?string $marche = null, ?string $moteur = null) use ($evaluation): array {
            $criteres = ['vehicle_model_id' => $this->modeles[$slug], 'year' => $annee, 'engine_code' => $moteur];
            if ($marche !== null) {
                $criteres['specification_market'] = $marche;
            }

            return $evaluation->assess($this->piece->fresh(), $evaluation->withModelState($criteres));
        };

        $candidats = ['mazda3-bl' => [2012, 2013], 'mazda3-bm' => [2013, 2014, 2016], 'mazda6-gj' => [2012, 2013, 2014, 2016],
            'cx-5-ke' => [2012, 2013, 2016]];
        foreach ($candidats as $slug => $annees) {
            foreach ($annees as $annee) {
                foreach ([null, 'USA', 'EU', 'JP', 'AFR', 'GCC'] as $marche) {
                    foreach ([null, 'PE-VPS', 'SH-VPTS'] as $moteur) {
                        $v = $verdict($slug, $annee, $marche, $moteur);
                        $this->assertSame('candidate', $v['status'], "$slug $annee ".($marche ?? '-').' '.($moteur ?? '-'));
                    }
                }
            }
        }

        // Hors plage documentée : exclu (la BL avant l'année-modèle 2012 ; la
        // BM, la GJ et la KE après 2016, où Mazda donne d'autres numéros).
        foreach (['mazda3-bl' => 2011, 'mazda3-bm' => 2017, 'mazda6-gj' => 2017, 'cx-5-ke' => 2017] as $slug => $annee) {
            $this->assertSame('excluded', $verdict($slug, $annee)['status'], "$slug $annee");
        }

        // Générations sans ligne : inconnu, jamais exclu ni confirmé.
        foreach (['cx-5-kf' => 2018, 'mazda3-bp' => 2020, 'mazda6-gh' => 2010, 'cx-3-dk' => 2018, 'mazda2-dj' => 2016] as $slug => $annee) {
            $this->assertSame('unknown', $verdict($slug, $annee)['status'], $slug);
        }

        // Rien n'est confirmé, quel que soit le véhicule.
        $this->assertSame(0, $this->piece->fitments()->whereIn('evidence_level', FitmentEvidence::SUFFICIENT)->count());
    }

    public function test_les_saisies_de_l_article_ne_sont_pas_touchees(): void
    {
        DB::table('parts')->where('id', $this->piece->id)->update(['updated_at' => '2026-12-05 00:02:45']);
        $avant = (array) DB::table('parts')->where('id', $this->piece->id)->first();

        Pe01::run();

        $this->assertSame($avant, (array) DB::table('parts')->where('id', $this->piece->id)->first());
        $this->assertNull($this->piece->fresh()->description);
        $this->assertNull($this->piece->fresh()->manufacturer_reference);
    }

    public function test_rien_n_est_fait_si_l_article_est_absent_supprime_partenaire_ou_hors_categorie(): void
    {
        $this->piece->delete();
        $this->assertSame(0, Pe01::run()['piece_trouvee']);
        $this->assertSame(0, PartFitment::count());
        $this->piece->restore();

        $autre = PartCategory::firstOrCreate(['slug' => 'capteur-test'], ['name' => 'Capteur test']);
        $this->piece->update(['part_category_id' => $autre->id]);
        $this->assertSame(0, Pe01::run()['piece_trouvee']);
        $this->assertSame(0, PartFitment::count());

        $this->piece->update(['part_category_id' => $this->categorie()->id]);
        $user = User::factory()->create(['role' => 'partner']);
        $compte = PartnerAccount::create(['user_id' => $user->id, 'company_name' => 'Garage', 'contact_name' => 'Responsable',
            'phone' => '0000'.$user->id, 'status' => 'approved']);
        $this->piece->update(['owner_partner_account_id' => $compte->id]);
        $this->assertSame(0, Pe01::run()['piece_trouvee']);
        $this->assertSame(0, PartFitment::count());

        $this->piece->forceDelete();
        $this->assertSame(0, Pe01::run()['piece_trouvee']);
        $this->assertSame(0, Pe01::rollback()['fitments_supprimes']);
        $this->assertSame(0, PartFitment::count());
    }

    public function test_aucune_relation_ni_application_reprise_d_un_numero_remplacant_ou_ressemblant(): void
    {
        // Un article B6Y1-14-302A (numéro de la boîte) avec ses propres
        // applications ne transmet rien au PE01-14-302.
        $b6y1 = Part::create(['sku' => 'B6Y1-14-302A-TEST', 'name' => 'B6Y1 test'] + array_diff_key($this->saisie(), ['sku' => 1, 'name' => 1]));
        $b6y1->fitments()->create([
            'vehicle_model_id' => $this->modeles['mazda2-dj'], 'source' => FitmentSource::Declared,
            'evidence_level' => FitmentEvidence::MANUFACTURER_OFFICIAL, 'evidence_sources' => ['https://exemple.test/epc'],
        ]);
        $compteurs = fn () => [DB::table('oem_number_relations')->count(), DB::table('oem_numbers')->count(), DB::table('oem_number_part')->count()];
        $avant = $compteurs();

        Pe01::run();

        $this->assertSame($avant, $compteurs());
        $this->assertSame(0, $this->piece->fitments()->where('vehicle_model_id', $this->modeles['mazda2-dj'])->count());
        foreach (['cx-5-kf', 'mazda3-bp', 'cx-3-dk'] as $slug) {
            $this->assertSame(0, $this->piece->fitments()->where('vehicle_model_id', $this->modeles[$slug])->count(), $slug);
        }
        $this->assertSame(1, $b6y1->fitments()->count());
    }

    public function test_le_niveau_pose_n_est_pas_confirmable(): void
    {
        $this->assertNotContains(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT);
    }

    public function test_rejouer_ne_change_rien(): void
    {
        Pe01::run();
        $avant = $this->instantane();

        $rapport = Pe01::run();

        $this->assertSame(0, $rapport['fitments_ajoutes']);
        $this->assertSame(4, $rapport['fitments_deja_presents']);
        $this->assertSame($avant, $this->instantane());
    }

    public function test_la_migration_est_reversible_a_l_identique(): void
    {
        $avant = $this->instantane();
        $migration = $this->migration();

        $migration->up();
        $this->assertSame(4, $this->piece->fitments()->count());
        $migration->up();
        $this->assertSame(4, $this->piece->fitments()->count());

        $migration->down();
        $this->assertSame($avant, $this->instantane());
        $migration->down();
        $this->assertSame($avant, $this->instantane());
    }

    public function test_une_ligne_deja_saisie_pour_un_modele_n_est_ni_doublee_ni_retiree(): void
    {
        $this->piece->fitments()->create([
            'vehicle_model_id' => $this->modeles['cx-5-ke'], 'year_from' => 2013, 'year_to' => 2016,
            'source' => FitmentSource::Declared, 'notes' => 'Saisie manuelle.',
        ]);
        $avant = $this->instantane();

        $rapport = Pe01::run();
        $this->assertSame(3, $rapport['fitments_ajoutes']);
        $this->assertSame(1, $rapport['fitments_deja_presents']);
        $this->assertSame(1, $this->piece->fitments()->where('vehicle_model_id', $this->modeles['cx-5-ke'])->count());

        Pe01::rollback();
        $this->assertSame($avant, $this->instantane());
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function editionsManuelles(): array
    {
        return [
            'source ajoutée' => [['evidence_sources' => [Pe01::MAZDA_USA, 'https://exemple.test/vin']]],
            'niveau promu' => [['evidence_level' => FitmentEvidence::DEALER_CATALOG]],
            'note complétée' => [['notes' => 'Verifie par VIN.']],
            'marché posé' => [['market_codes' => ['USA']]],
            'mois posés' => [['month_from' => 9, 'month_to' => 12]],
            'châssis posé' => [['chassis_code' => 'KE']],
            'moteur posé' => [['engine_code' => 'PY-VPS']],
            'début posé' => [['year_from' => 2012]],
            'fin retirée' => [['year_to' => null]],
        ];
    }

    /** @param  array<string, mixed>  $edition */
    #[DataProvider('editionsManuelles')]
    public function test_down_ne_retire_pas_une_ligne_retouchee(array $edition): void
    {
        $migration = $this->migration();
        $migration->up();
        $ligne = $this->ligne('cx-5-ke');
        $ligne->update($edition);
        $champs = ['engine_code', 'year_from', 'year_to', 'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to', 'chassis_code', 'notes'];
        $figee = $ligne->fresh()->only($champs);

        $migration->down();

        $this->assertSame($figee, PartFitment::findOrFail($ligne->id)->only($champs), 'ligne retouchée : intacte');
        $this->assertSame(1, $this->piece->fitments()->count());
    }

    public function test_le_seeder_des_filtres_ne_touche_pas_l_article(): void
    {
        Pe01::run();
        $attendu = $this->instantane();

        $this->seed(FiltresHuileBoutiqueSeeder::class);

        $this->assertSame($attendu, $this->instantane());
    }

    /** @return array<string, mixed> */
    private function saisie(): array
    {
        return [
            'sku' => Pe01::SKU,
            'name' => 'Filtre à huile Mazda',
            'description' => null,
            'part_category_id' => $this->categorie()->id,
            'condition' => 'new',
            'cost_price' => 500,
            'selling_price' => 3000,
            'currency' => 'XOF',
            'vat_rate' => 18,
            'stock_quantity' => 15,
            'stock_alert_threshold' => 5,
            'storage_location' => 'Ouagadougou, Bobo Dioulasso',
            'is_active' => true,
            'is_available' => true,
        ];
    }

    private function categorie(): PartCategory
    {
        return PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_010000_poser_les_compatibilites_du_filtre_mazda_pe01_14_302.php');
    }

    private function ligne(string $slug): PartFitment
    {
        return $this->piece->fitments()->where('vehicle_model_id', $this->modeles[$slug])->firstOrFail();
    }

    /** @return array{piece: array<string, mixed>, lignes: list<array<string, mixed>>} */
    private function instantane(): array
    {
        return [
            'piece' => (array) DB::table('parts')->where('id', $this->piece->id)->first(),
            'lignes' => DB::table('part_fitments')->orderBy('id')->get()->map(fn ($l) => (array) $l)->all(),
        ];
    }
}
