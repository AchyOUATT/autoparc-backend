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
use App\Support\MazdaKd4561J6x9aPreuvesRechange as Kd45;
use Database\Seeders\FiltresHuileBoutiqueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Preuves de rechange du filtre d'habitacle KD4561J6X 9A (05/12/2026).
 *
 * L'état de départ reproduit l'article saisi en production le 04/12/2026
 * et relu le 05/12/2026 : quatre lignes déclarées, sans preuve, position
 * « Habitacle », bornes d'origine (KE jusqu'à 2016, KF jusqu'à 2023).
 */
class MazdaKd4561J6x9aPreuvesRechangeTest extends TestCase
{
    use RefreshDatabase;

    /** Les quatre lignes telles qu'en production, avant qualification. */
    private const ORIGINE = [
        ['mazda3-bm', 2013, 2018],
        ['cx-5-ke', 2012, 2016],
        ['cx-5-kf', 2017, 2023],
        ['mazda6-gj', 2012, 2024],
    ];

    private Part $piece;

    /** @var array<string, int> */
    private array $modeles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Part::withTrashed()->where('sku', Kd45::SKU)->get()->each(function (Part $p) {
            $p->fitments()->delete();
            $p->forceDelete();
        });

        $mazda = Brand::firstOrCreate(['slug' => 'mazda'], ['name' => 'Mazda']);
        foreach ([
            'mazda3-bm' => ['Mazda 3', 'BM', 2013, 2018], 'mazda3-bp' => ['Mazda 3', 'BP', 2018, null],
            'mazda3-bl' => ['Mazda 3', 'BL', 2008, 2013], 'mazda6-gj' => ['Mazda 6', 'GJ', 2012, 2024],
            'cx-5-ke' => ['CX-5', 'KE', 2012, 2016], 'cx-5-kf' => ['CX-5', 'KF', 2017, null],
            'cx-3-dk' => ['CX-3', 'DK', 2015, null], 'mazda2-dj' => ['Mazda 2', 'DJ', 2014, null],
            'cx-30-dm' => ['CX-30', 'DM', 2019, null],
        ] as $slug => [$nom, $generation, $debut, $fin]) {
            $this->modeles[$slug] = (int) VehicleModel::firstOrCreate(['slug' => $slug], [
                'brand_id' => $mazda->id, 'name' => $nom, 'generation' => $generation,
                'production_start' => $debut, 'production_end' => $fin, 'is_active' => true,
            ])->id;
        }

        $this->piece = Part::create($this->saisie())->refresh();
        foreach (self::ORIGINE as [$slug, $de, $a]) {
            $this->piece->fitments()->create([
                'vehicle_model_id' => $this->modeles[$slug],
                'year_from' => $de,
                'year_to' => $a,
                'position' => Kd45::POSITION,
                'source' => FitmentSource::Declared,
            ]);
        }
    }

    public function test_quatre_lignes_candidates_ke_et_kf_rebornes_bm_et_gj_inchanges(): void
    {
        $rapport = Kd45::run();

        $this->assertSame(1, $rapport['piece_trouvee']);
        $this->assertSame(4, $rapport['fitments_qualifies']);
        $this->assertSame(2, $rapport['bornes_portees']);
        $this->assertSame(0, $rapport['fitments_deja_qualifies']);
        $this->assertSame([], $rapport['modeles_absents']);
        $this->assertSame(4, $this->piece->fitments()->count());

        $attendu = ['mazda3-bm' => [2013, 2018], 'cx-5-ke' => [2012, 2017], 'cx-5-kf' => [2017, 2025], 'mazda6-gj' => [2012, 2024]];
        foreach ($attendu as $slug => [$debut, $fin]) {
            $ligne = $this->ligne($slug);
            $this->assertSame($debut, $ligne->year_from, $slug);
            $this->assertSame($fin, $ligne->year_to, $slug);
            $this->assertSame(Kd45::POSITION, $ligne->position, $slug);
            $this->assertNull($ligne->engine_code, $slug);
            $this->assertSame(FitmentSource::Declared, $ligne->source);
            $this->assertSame(FitmentEvidence::AFTERMARKET_CROSSREF, $ligne->evidence_level);
            $this->assertSame(Kd45::sources(), $ligne->evidence_sources);
            $this->assertSame(Kd45::MANN, $ligne->evidence_sources[0]);
            foreach ($ligne->evidence_sources as $url) {
                $this->assertMatchesRegularExpression('#^https://#', $url);
            }
            $this->assertNull($ligne->market_codes, $slug);
            $this->assertNull($ligne->month_from);
            $this->assertNull($ligne->month_to);
            $this->assertNull($ligne->chassis_code);
            $this->assertNull($ligne->chassis_restricted);
            $this->assertNull($ligne->trim_id);
            $this->assertNull($ligne->verified_by_id);
            $this->assertNull($ligne->verified_on);
            $this->assertFalse(FitmentEvidence::isDocumented($ligne));
            foreach (['rechange achete en Chine', 'KD45-61-J6X', 'KD4561J6X 9A', 'MANN CU 24 009',
                'jamais confirme', 'Marche non pose', 'verifier par VIN'] as $mot) {
                $this->assertStringContainsString($mot, $ligne->notes, $slug.' : '.$mot);
            }
        }
        $this->assertStringContainsString('fin 2018 de cette ligne', $this->ligne('mazda3-bm')->notes);
        $this->assertStringContainsString('Fin portee de 2016 a 2017', $this->ligne('cx-5-ke')->notes);
        $this->assertStringContainsString('Fin portee de 2023 a 2025', $this->ligne('cx-5-kf')->notes);
        $this->assertStringContainsString('Bornes 2012-2024 inchangees', $this->ligne('mazda6-gj')->notes);
        $this->assertStringContainsString('BDGF-61-J6X', $this->ligne('cx-5-kf')->notes);
        $this->assertSame(0, $this->piece->fitments()->whereIn('vehicle_model_id', [
            $this->modeles['cx-3-dk'], $this->modeles['mazda2-dj'], $this->modeles['cx-30-dm'],
            $this->modeles['mazda3-bp'], $this->modeles['mazda3-bl'],
        ])->count());
    }

    public function test_verdicts_candidats_dans_la_nouvelle_plage_exclus_hors_plage(): void
    {
        Kd45::run();
        $evaluation = app(PartCompatibilityAssessment::class);
        $verdict = function (string $slug, ?int $annee, ?string $marche = null, ?string $moteur = null) use ($evaluation): array {
            $criteres = ['vehicle_model_id' => $this->modeles[$slug], 'year' => $annee, 'engine_code' => $moteur];
            if ($marche !== null) {
                $criteres['specification_market'] = $marche;
            }

            return $evaluation->assess($this->piece->fresh(), $evaluation->withModelState($criteres));
        };

        $candidats = [
            'mazda3-bm' => [2013, 2018],
            'cx-5-ke' => [2012, 2016, 2017],
            'cx-5-kf' => [2017, 2023, 2024, 2025],
            'mazda6-gj' => [2012, 2024],
        ];
        foreach ($candidats as $slug => $annees) {
            foreach ($annees as $annee) {
                foreach ([null, 'USA', 'EU', 'JP', 'AFR'] as $marche) {
                    $v = $verdict($slug, $annee, $marche);
                    $this->assertSame('candidate', $v['status'], "$slug $annee ".($marche ?? '-'));
                    $this->assertSame('insufficient_evidence', $v['reason'], "$slug $annee");
                }
            }
        }

        foreach ([['mazda3-bm', 2019], ['cx-5-ke', 2018], ['cx-5-kf', 2016], ['cx-5-kf', 2026], ['mazda6-gj', 2011]] as [$slug, $annee]) {
            $this->assertSame('excluded', $verdict($slug, $annee)['status'], "$slug $annee");
        }
        // Le véhicule 4 du garage (CX-5 KF 2014) reste exclu : hors plage, non modifié.
        $this->assertSame('excluded', $verdict('cx-5-kf', 2014)['status']);
        $this->assertSame(['year'], $verdict('cx-5-kf', 2014)['excluded_criteria']);

        foreach (['cx-3-dk' => 2016, 'mazda2-dj' => 2016, 'cx-30-dm' => 2020, 'mazda3-bp' => 2020, 'mazda3-bl' => 2012] as $slug => $annee) {
            $this->assertSame('unknown', $verdict($slug, $annee)['status'], $slug);
        }

        $this->assertSame(0, $this->piece->fitments()->whereIn('evidence_level', FitmentEvidence::SUFFICIENT)->count());
    }

    public function test_les_saisies_de_l_article_ne_sont_pas_touchees(): void
    {
        DB::table('parts')->where('id', $this->piece->id)->update(['updated_at' => '2026-12-05 00:29:46']);
        $avant = (array) DB::table('parts')->where('id', $this->piece->id)->first();

        Kd45::run();

        $this->assertSame($avant, (array) DB::table('parts')->where('id', $this->piece->id)->first());
        $this->assertSame('Filtre à air d\'habitacle', $this->piece->fresh()->name);
        $this->assertSame(Kd45::SKU, $this->piece->fresh()->sku);
        $this->assertSame('7000.00', (string) $this->piece->fresh()->selling_price);
        $this->assertSame(15, $this->piece->fresh()->stock_quantity);
    }

    public function test_rien_n_est_fait_si_l_article_est_absent_supprime_partenaire_ou_hors_categorie(): void
    {
        $empreinte = $this->empreintesLignes();
        $this->piece->delete();
        $this->assertSame(0, Kd45::run()['piece_trouvee']);
        $this->piece->restore();
        $this->assertSame($empreinte, $this->empreintesLignes());

        $autre = PartCategory::firstOrCreate(['slug' => 'filtre-huile'], ['name' => 'Filtre à huile']);
        $this->piece->update(['part_category_id' => $autre->id]);
        $this->assertSame(0, Kd45::run()['piece_trouvee']);
        $this->assertSame($empreinte, $this->empreintesLignes());

        $this->piece->update(['part_category_id' => $this->categorie()->id]);
        $user = User::factory()->create(['role' => 'partner']);
        $compte = PartnerAccount::create(['user_id' => $user->id, 'company_name' => 'Garage', 'contact_name' => 'Responsable',
            'phone' => '0000'.$user->id, 'status' => 'approved']);
        $this->piece->update(['owner_partner_account_id' => $compte->id]);
        $this->assertSame(0, Kd45::run()['piece_trouvee']);
        $this->assertSame($empreinte, $this->empreintesLignes());
    }

    public function test_le_niveau_pose_n_est_pas_confirmable(): void
    {
        $this->assertNotContains(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT);
    }

    public function test_rejouer_ne_change_rien(): void
    {
        Kd45::run();
        $avant = $this->instantane();

        $rapport = Kd45::run();

        $this->assertSame(0, $rapport['fitments_qualifies']);
        $this->assertSame(0, $rapport['bornes_portees']);
        $this->assertSame(4, $rapport['fitments_deja_qualifies']);
        $this->assertSame($avant, $this->instantane());
    }

    public function test_la_migration_est_reversible_a_l_identique(): void
    {
        $avant = $this->instantaneSansDates();
        $migration = $this->migration();

        $migration->up();
        $this->assertSame(2017, $this->ligne('cx-5-ke')->year_to);
        $this->assertSame(2025, $this->ligne('cx-5-kf')->year_to);
        $migration->up();
        $this->assertSame(4, $this->piece->fitments()->count());

        $migration->down();
        $this->assertSame($avant, $this->instantaneSansDates());
        $this->assertSame(2016, $this->ligne('cx-5-ke')->year_to);
        $this->assertSame(2023, $this->ligne('cx-5-kf')->year_to);
        $migration->down();
        $this->assertSame($avant, $this->instantaneSansDates());
    }

    public function test_une_ligne_deja_portee_sans_preuve_est_enrichie_sans_changer_les_annees(): void
    {
        $this->ligne('cx-5-ke')->update(['year_to' => 2017]);
        $this->ligne('cx-5-kf')->update(['year_to' => 2025]);

        $rapport = Kd45::run();

        $this->assertSame(4, $rapport['fitments_qualifies']);
        $this->assertSame(0, $rapport['bornes_portees']);
        $this->assertSame(2017, $this->ligne('cx-5-ke')->year_to);
        $this->assertSame(2025, $this->ligne('cx-5-kf')->year_to);
        $this->assertSame(FitmentEvidence::AFTERMARKET_CROSSREF, $this->ligne('cx-5-ke')->evidence_level);
    }

    public function test_le_put_qui_recrée_les_ids_n_empeche_ni_la_qualification_ni_le_retour(): void
    {
        $idsInitiaux = $this->piece->fitments()->orderBy('id')->pluck('id')->all();
        // Comme PUT /api/parts/{id} : les lignes d'origine sont recréées avec
        // de nouveaux ids, même contenu (années d'origine, sans preuve).
        $this->recreerLesLignes(self::ORIGINE);
        $idsApresPut = $this->piece->fitments()->orderBy('id')->pluck('id')->all();
        $this->assertNotEquals($idsInitiaux, $idsApresPut);

        $rapport = Kd45::run();
        $this->assertSame(4, $rapport['fitments_qualifies']);
        $this->assertSame(2, $rapport['bornes_portees']);
        $this->assertSame($idsApresPut, $this->piece->fitments()->orderBy('id')->pluck('id')->all());
        $this->assertSame(2017, $this->ligne('cx-5-ke')->year_to);
        $this->assertSame(2025, $this->ligne('cx-5-kf')->year_to);

        // Second PUT, après qualification : ids à nouveau changés, contenu inchangé.
        $apres = [];
        foreach (Kd45::cibles() as $cible) {
            $apres[] = [$cible['model_slug'], $cible['year_from'], $cible['year_to'], $cible['note'], $cible['sources']];
        }
        $this->recreerLesLignesQualifiees($apres);
        $idsApresPut = $this->piece->fitments()->orderBy('id')->pluck('id')->all();

        $retour = Kd45::rollback();
        $this->assertSame(4, $retour['fitments_retablis']);
        $this->assertSame(2, $retour['bornes_retablies']);
        $this->assertSame($idsApresPut, $this->piece->fitments()->orderBy('id')->pluck('id')->all());
        $this->assertSame(2016, $this->ligne('cx-5-ke')->year_to);
        $this->assertSame(2023, $this->ligne('cx-5-kf')->year_to);
        $this->assertNull($this->ligne('cx-5-ke')->evidence_level);
        $this->assertNull($this->ligne('mazda3-bm')->notes);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function editionsManuelles(): array
    {
        return [
            'source ajoutée' => [['evidence_sources' => [Kd45::MANN, 'https://exemple.test/vin']]],
            'niveau promu' => [['evidence_level' => FitmentEvidence::DEALER_CATALOG]],
            'note complétée' => [['notes' => 'Verifie par VIN.']],
            'marché posé' => [['market_codes' => ['USA']]],
            'mois posés' => [['month_from' => 2, 'month_to' => 2]],
            'châssis posé' => [['chassis_code' => 'KE']],
            'moteur posé' => [['engine_code' => 'PE-VPS']],
            'début posé' => [['year_from' => 2013]],
            'fin déjà autre' => [['year_to' => 2018]],
        ];
    }

    /** @param  array<string, mixed>  $edition */
    #[DataProvider('editionsManuelles')]
    public function test_down_ne_retablit_pas_une_ligne_retouchee(array $edition): void
    {
        $migration = $this->migration();
        $migration->up();
        $ligne = $this->ligne('cx-5-ke');
        $ligne->update($edition);
        $champs = ['engine_code', 'year_from', 'year_to', 'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to', 'chassis_code', 'notes', 'position'];
        $figee = $ligne->fresh()->only($champs);

        $migration->down();

        $this->assertSame($figee, PartFitment::findOrFail($ligne->id)->only($champs), 'ligne retouchée : intacte');
        $this->assertSame(2018, $this->ligne('mazda3-bm')->year_to);
        $this->assertNull($this->ligne('mazda3-bm')->evidence_level);
    }

    public function test_up_ne_touche_pas_une_ligne_retouchee_avant_qualification(): void
    {
        $this->ligne('cx-5-ke')->update(['notes' => 'Saisie manuelle.']);
        $figee = $this->ligne('cx-5-ke')->only(['year_to', 'notes', 'evidence_level']);

        $rapport = Kd45::run();

        $this->assertSame(3, $rapport['fitments_qualifies']);
        $this->assertSame(1, $rapport['bornes_portees']);
        $this->assertSame($figee, $this->ligne('cx-5-ke')->fresh()->only(['year_to', 'notes', 'evidence_level']));
        $this->assertSame(2016, $this->ligne('cx-5-ke')->year_to);
    }

    public function test_le_seeder_des_filtres_ne_touche_pas_l_article(): void
    {
        Kd45::run();
        $attendu = $this->instantane();

        $this->seed(FiltresHuileBoutiqueSeeder::class);

        $this->assertSame($attendu, $this->instantane());
    }

    /** @return array<string, mixed> */
    private function saisie(): array
    {
        return [
            'sku' => Kd45::SKU,
            'name' => 'Filtre à air d\'habitacle',
            'description' => null,
            'part_category_id' => $this->categorie()->id,
            'condition' => 'new',
            'selling_price' => 7000,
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
        return PartCategory::firstOrCreate(['slug' => 'filtre-habitacle'], ['name' => 'Filtre habitacle']);
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_070000_qualifier_les_preuves_de_rechange_du_filtre_habitacle_kd45_61_j6x_9a.php');
    }

    private function ligne(string $slug): PartFitment
    {
        return $this->piece->fitments()->where('vehicle_model_id', $this->modeles[$slug])->firstOrFail();
    }

    /** @param  list<array{0: string, 1: int, 2: int}>  $lignes */
    private function recreerLesLignes(array $lignes): void
    {
        $this->piece->fitments()->delete();
        foreach ($lignes as [$slug, $de, $a]) {
            $this->piece->fitments()->create([
                'vehicle_model_id' => $this->modeles[$slug],
                'year_from' => $de,
                'year_to' => $a,
                'position' => Kd45::POSITION,
                'source' => FitmentSource::Declared,
            ]);
        }
    }

    /** @param  list<array{0: string, 1: int, 2: int, 3: string, 4: list<string>}>  $lignes */
    private function recreerLesLignesQualifiees(array $lignes): void
    {
        $this->piece->fitments()->delete();
        foreach ($lignes as [$slug, $de, $a, $note, $sources]) {
            $this->piece->fitments()->create([
                'vehicle_model_id' => $this->modeles[$slug],
                'year_from' => $de,
                'year_to' => $a,
                'position' => Kd45::POSITION,
                'source' => FitmentSource::Declared,
                'evidence_level' => FitmentEvidence::AFTERMARKET_CROSSREF,
                'evidence_sources' => $sources,
                'notes' => $note,
            ]);
        }
    }

    /** @return list<string> */
    private function empreintesLignes(): array
    {
        return DB::table('part_fitments')->orderBy('vehicle_model_id')->orderBy('year_from')
            ->get()->map(fn ($l) => json_encode((array) $l, JSON_UNESCAPED_UNICODE))->all();
    }

    /** @return array{piece: array<string, mixed>, lignes: list<array<string, mixed>>} */
    private function instantane(): array
    {
        return [
            'piece' => (array) DB::table('parts')->where('id', $this->piece->id)->first(),
            'lignes' => DB::table('part_fitments')->orderBy('id')->get()->map(fn ($l) => (array) $l)->all(),
        ];
    }

    /**
     * Comme instantane(), sans dates ni ids : le PUT et le retour arrière
     * changent les identifiants et les horodatages, pas le contenu utile.
     *
     * @return array{piece: array<string, mixed>, lignes: list<array<string, mixed>>}
     */
    private function instantaneSansDates(): array
    {
        $sans = fn (array $ligne): array => collect($ligne)->except(['id', 'created_at', 'updated_at'])->all();

        return [
            'piece' => $sans((array) DB::table('parts')->where('id', $this->piece->id)->first()),
            'lignes' => collect(DB::table('part_fitments')->orderBy('vehicle_model_id')->orderBy('year_from')->get())
                ->map(fn ($l) => $sans((array) $l))->values()->all(),
        ];
    }
}
