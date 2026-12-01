<?php

namespace Tests\Feature;

use App\Enums\FitmentSource;
use App\Models\Brand;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\PartFitment;
use App\Models\VehicleModel;
use App\Services\PartCompatibilityAssessment;
use App\Support\FitmentEvidence;
use App\Support\Toyota90915Yzze1PreuvesBoshoku as Yzze1;
use Database\Seeders\FiltresHuileBoutiqueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Première compatibilité documentée du filtre 90915-YZZE1 (01/12/2026).
 *
 * L'état de départ reproduit la production lue le 27/11/2026 : aucune ligne,
 * description « Remplace par le 90915-YZZN2 ».
 */
class Toyota90915Yzze1PreuvesBoshokuTest extends TestCase
{
    use RefreshDatabase;

    private Part $piece;

    private int $ct;

    protected function setUp(): void
    {
        parent::setUp();

        // Les migrations ont pu semer le filtre : on repart de l'état exact
        // de la production, construit ici.
        Part::withTrashed()->where('sku', Yzze1::SKU)->get()->each(function (Part $p) {
            $p->fitments()->delete();
            $p->forceDelete();
        });

        $lexus = Brand::firstOrCreate(['slug' => 'lexus'], ['name' => 'Lexus']);
        $this->ct = (int) VehicleModel::firstOrCreate(['slug' => 'ct-zwa10'], [
            'brand_id' => $lexus->id, 'name' => 'CT', 'generation' => 'ZWA10',
            'production_start' => 2010, 'production_end' => 2022, 'is_active' => true,
        ])->id;

        $categorie = PartCategory::firstOrCreate(['name' => 'Filtre à huile'], ['slug' => 'filtre-a-huile']);
        $this->piece = Part::create([
            'sku' => Yzze1::SKU,
            'name' => 'Filtre a huile visse 90915-YZZE1',
            'description' => Yzze1::DESCRIPTION_AVANT,
            'part_category_id' => $categorie->id,
            'type' => 'aftermarket',
            'condition' => 'new',
            'selling_price' => 3000,
            'stock_quantity' => 15,
            'is_active' => true,
        ])->refresh();
    }

    public function test_une_seule_ligne_candidate_et_aucun_critere_eliminatoire(): void
    {
        $rapport = Yzze1::run();

        $this->assertSame(1, $rapport['description_corrigee']);
        $this->assertSame(1, $rapport['fitments_ajoutes']);
        $this->assertSame([], $rapport['modeles_absents']);
        $this->assertSame(1, $this->piece->fitments()->count());

        $ligne = $this->ligne();
        $this->assertSame('2ZR-FXE', $ligne->engine_code);
        $this->assertSame(2018, $ligne->year_from);
        $this->assertNull($ligne->year_to);
        $this->assertSame(FitmentSource::Declared, $ligne->source);
        $this->assertSame(FitmentEvidence::AFTERMARKET_CROSSREF, $ligne->evidence_level);
        $this->assertSame(Yzze1::nouvelles()[0]['sources'], $ligne->evidence_sources);
        $this->assertSame(Yzze1::BOSHOKU_URL, $ligne->evidence_sources[0]);
        foreach ($ligne->evidence_sources as $url) {
            $this->assertMatchesRegularExpression('#^https://#', $url);
        }
        // Jamais de critère éliminatoire tiré d'une source non exhaustive.
        $this->assertNull($ligne->market_codes);
        $this->assertNull($ligne->month_from);
        $this->assertNull($ligne->month_to);
        $this->assertNull($ligne->chassis_code);
        $this->assertNull($ligne->chassis_restricted);
        $this->assertNull($ligne->trim_id);
        $this->assertNull($ligne->verified_by_id);
        $this->assertNull($ligne->verified_on);
        $this->assertFalse(FitmentEvidence::isDocumented($ligne));
        // La note dit ce que veut dire la fin ouverte, et d'où vient le début.
        foreach (['FIN OUVERTE = ABSENCE DE BORNE DOCUMENTEE', 'non une affirmation', 'annees d\'immatriculation',
            'miroir non officiel', 'Thailande', 'non pose', '2017-09', 'candidate'] as $attendu) {
            $this->assertStringContainsString($attendu, $ligne->notes);
        }
    }

    public function test_verdicts_candidats_sur_la_periode_et_exclus_hors_periode_ou_moteur(): void
    {
        Yzze1::run();
        $evaluation = app(PartCompatibilityAssessment::class);

        foreach (range(2018, 2022) as $annee) {
            foreach ([null, 'EU', 'JP', 'AFR', 'TH'] as $marche) {
                $criteres = ['vehicle_model_id' => $this->ct, 'year' => $annee, 'engine_code' => '2ZR-FXE'];
                if ($marche !== null) {
                    $criteres['specification_market'] = $marche;
                }
                $verdict = $evaluation->assess($this->piece->fresh(), $evaluation->withModelState($criteres));
                $this->assertSame('candidate', $verdict['status'], $annee.' '.($marche ?? '-'));
                $this->assertSame('insufficient_evidence', $verdict['reason']);
            }
        }

        // Avant 2018 : la CT prend une cartouche (Boshoku, EPC) ; 2017, année
        // de transition, reste à la ligne cartouche 04152-YZZA6.
        foreach ([2011, 2016, 2017] as $annee) {
            $verdict = $evaluation->assess($this->piece->fresh(), $evaluation->withModelState(
                ['vehicle_model_id' => $this->ct, 'year' => $annee, 'engine_code' => '2ZR-FXE']));
            $this->assertSame('excluded', $verdict['status'], (string) $annee);
        }

        // Un autre moteur n'hérite de rien.
        $verdict = $evaluation->assess($this->piece->fresh(), $evaluation->withModelState(
            ['vehicle_model_id' => $this->ct, 'year' => 2019, 'engine_code' => '1NZ-FE']));
        $this->assertSame('excluded', $verdict['status']);
    }

    public function test_la_description_ne_dit_plus_remplace_par_la_yzzn2(): void
    {
        Yzze1::run();

        $description = $this->piece->fresh()->description;
        $this->assertSame(Yzze1::DESCRIPTION_APRES, $description);
        $this->assertStringNotContainsString('Remplace par', $description);
        foreach (['Lexus CT 200h 2ZR-FXE', 'Toyota Boshoku', 'miroir non officiel', 'ne vaut pas compatibilite', 'Verifier par VIN et par moteur'] as $attendu) {
            $this->assertStringContainsString($attendu, $description);
        }
    }

    public function test_aucune_relation_ni_application_reprise_d_un_numero_equivalent(): void
    {
        $vios = VehicleModel::firstOrCreate(['slug' => 'vios'], [
            'brand_id' => Brand::firstOrCreate(['slug' => 'toyota'], ['name' => 'Toyota'])->id,
            'name' => 'Vios', 'is_active' => true,
        ]);
        $yzzn2 = Part::create([
            'sku' => '90915-YZZN2-TEST', 'name' => 'YZZN2 test', 'part_category_id' => $this->piece->part_category_id,
            'type' => 'aftermarket', 'condition' => 'new', 'selling_price' => 3000, 'stock_quantity' => 1, 'is_active' => true,
        ]);
        $yzzn2->fitments()->create([
            'vehicle_model_id' => $vios->id, 'engine_code' => '1NZ-FE', 'source' => FitmentSource::Declared,
            'evidence_level' => FitmentEvidence::MANUFACTURER_OFFICIAL, 'evidence_sources' => ['https://exemple.test/epc'],
        ]);
        $relations = DB::table('oem_number_relations')->count();
        $numeros = DB::table('oem_numbers')->count();
        $pivots = DB::table('oem_number_part')->count();

        Yzze1::run();

        $this->assertSame($relations, DB::table('oem_number_relations')->count());
        $this->assertSame($numeros, DB::table('oem_numbers')->count());
        $this->assertSame($pivots, DB::table('oem_number_part')->count());
        $this->assertSame(0, $this->piece->fitments()->where('vehicle_model_id', $vios->id)->count());
        $this->assertSame(0, $this->piece->fitments()->whereIn('evidence_level', FitmentEvidence::SUFFICIENT)->count());
        $this->assertSame(1, $yzzn2->fitments()->count());
    }

    public function test_le_niveau_pose_n_est_pas_confirmable(): void
    {
        $this->assertNotContains(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT);
    }

    public function test_rejouer_ne_change_rien(): void
    {
        Yzze1::run();
        $avant = $this->instantane();

        $rapport = Yzze1::run();

        $this->assertSame(0, $rapport['description_corrigee']);
        $this->assertSame(0, $rapport['fitments_ajoutes']);
        $this->assertSame(1, $rapport['fitments_deja_presents']);
        $this->assertSame($avant, $this->instantane());
    }

    public function test_la_migration_est_reversible_a_l_identique(): void
    {
        $avant = $this->instantane();
        $migration = $this->migration();

        $migration->up();
        $this->assertSame(1, $this->piece->fitments()->count());
        $migration->up();
        $this->assertSame(1, $this->piece->fitments()->count());

        $migration->down();
        $this->assertSame($avant, $this->instantane());
        $migration->down();
        $this->assertSame($avant, $this->instantane());
    }

    public function test_une_description_reprise_a_la_main_n_est_ni_ecrasee_ni_retablie(): void
    {
        $this->piece->update(['description' => 'Description reprise a la main.']);

        $this->assertSame(0, Yzze1::run()['description_corrigee']);
        $this->assertSame('Description reprise a la main.', $this->piece->fresh()->description);

        $this->assertSame(0, Yzze1::rollback()['description_retablie']);
        $this->assertSame('Description reprise a la main.', $this->piece->fresh()->description);

        // Après up(), une description retouchée n'est pas remise à l'ancienne.
        $this->piece->update(['description' => Yzze1::DESCRIPTION_AVANT]);
        Yzze1::run();
        $this->piece->update(['description' => Yzze1::DESCRIPTION_APRES.' Corrige.']);
        $this->assertSame(0, Yzze1::rollback()['description_retablie']);
        $this->assertSame(Yzze1::DESCRIPTION_APRES.' Corrige.', $this->piece->fresh()->description);
    }

    public function test_un_couple_deja_present_n_est_pas_double_ni_retire(): void
    {
        $this->piece->fitments()->create([
            'vehicle_model_id' => $this->ct, 'engine_code' => '2ZR-FXE', 'year_from' => 2018, 'year_to' => 2019,
            'source' => FitmentSource::Declared, 'notes' => 'Saisie manuelle.',
        ]);
        $avant = $this->instantane();

        $rapport = Yzze1::run();
        $this->assertSame(0, $rapport['fitments_ajoutes']);
        $this->assertSame(1, $rapport['fitments_deja_presents']);
        $this->assertSame(1, $this->piece->fitments()->count());

        Yzze1::rollback();
        $this->assertSame($avant, $this->instantane());
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function editionsManuelles(): array
    {
        return [
            'source ajoutée' => [['evidence_sources' => [Yzze1::BOSHOKU_URL, 'https://exemple.test/vin']]],
            'niveau promu' => [['evidence_level' => FitmentEvidence::MANUFACTURER_EPC]],
            'note complétée' => [['notes' => 'Verifie par VIN.']],
            'marché posé' => [['market_codes' => ['TH']]],
            'mois posés' => [['month_from' => 9, 'month_to' => 12]],
            'châssis posé' => [['chassis_code' => 'ZWA10']],
            'début corrigé' => [['year_from' => 2017]],
            'fin posée' => [['year_to' => 2019]],
        ];
    }

    /** @param  array<string, mixed>  $edition */
    #[DataProvider('editionsManuelles')]
    public function test_down_ne_retire_pas_une_ligne_retouchee(array $edition): void
    {
        $migration = $this->migration();
        $migration->up();
        $ligne = $this->ligne();
        $ligne->update($edition);
        $champs = ['engine_code', 'year_from', 'year_to', 'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to', 'chassis_code', 'notes'];
        $figee = $ligne->fresh()->only($champs);

        $migration->down();

        $this->assertSame($figee, PartFitment::findOrFail($ligne->id)->only($champs), 'ligne retouchée : intacte');
        $this->assertSame(1, $this->piece->fitments()->count());
        $this->assertSame(Yzze1::DESCRIPTION_AVANT, $this->piece->fresh()->description);
    }

    public function test_le_seeder_rejoue_conserve_la_ligne_et_la_description(): void
    {
        Yzze1::run();
        $attendu = $this->instantaneSansIds();

        $this->seed(FiltresHuileBoutiqueSeeder::class);
        $this->assertSame($attendu, $this->instantaneSansIds());
        $this->assertSame(Yzze1::DESCRIPTION_APRES, $this->piece->fresh()->description);

        $this->seed(FiltresHuileBoutiqueSeeder::class);
        $this->assertSame($attendu, $this->instantaneSansIds());
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_01_171500_poser_la_premiere_compatibilite_documentee_du_filtre_90915_yzze1.php');
    }

    private function ligne(): PartFitment
    {
        return $this->piece->fitments()->where('vehicle_model_id', $this->ct)->where('engine_code', '2ZR-FXE')->firstOrFail();
    }

    /** @return array{description: ?string, lignes: list<array<string, mixed>>} */
    private function instantane(): array
    {
        return [
            'description' => $this->piece->fresh()->description,
            'lignes' => $this->piece->fresh()->fitments()->orderBy('id')->get()
                ->map(fn (PartFitment $f) => ['id' => $f->id] + $this->champs($f))->all(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function instantaneSansIds(): array
    {
        $this->piece = Part::where('sku', Yzze1::SKU)->firstOrFail();

        return $this->piece->fitments()->get()
            ->map(fn (PartFitment $f) => $this->champs($f))
            ->sortBy(fn ($l) => $l['vehicle_model_id'].'|'.$l['engine_code'].'|'.$l['year_from'])
            ->values()->all();
    }

    /** @return array<string, mixed> */
    private function champs(PartFitment $f): array
    {
        return [
            'vehicle_model_id' => $f->vehicle_model_id,
            'engine_code' => $f->engine_code,
            'year_from' => $f->year_from,
            'year_to' => $f->year_to,
            'evidence_level' => $f->evidence_level,
            'evidence_sources' => $f->evidence_sources,
            'notes' => $f->notes,
            'market_codes' => $f->market_codes,
            'month_from' => $f->month_from,
            'month_to' => $f->month_to,
            'chassis_code' => $f->chassis_code,
            'source' => $f->source?->value,
        ];
    }
}
