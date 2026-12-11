<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\OemNumber;
use App\Models\Part;
use App\Models\PartCategory;
use App\Models\Trim;
use App\Models\VehicleModel;
use App\Support\PreuvesHistoriques;
use App\Support\Toyota90915Yzzd1AnciensModelesImport;
use App\Support\Toyota90915Yzzd1Import;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RemplacementsEtNotesYzzd1Test extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = __DIR__.'/../../database/migrations/2026_12_10_213000_corriger_remplacements_et_notes_yzzd1.php';

    private Part $filtre;

    protected function setUp(): void
    {
        parent::setUp();
        config(['preuves.domaines_de_test_capables' => []]);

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
    }

    private function migration(): Migration
    {
        return require self::MIGRATION;
    }

    /** @return array<int, array<string, mixed>> */
    private function lignes(): array
    {
        return DB::table('part_fitments')->where('part_id', $this->filtre->id)->orderBy('id')->get()
            ->mapWithKeys(fn ($ligne) => [$ligne->id => (array) $ligne])->all();
    }

    /**
     * La réponse peut afficher les notes, qui changent volontairement.
     * On compare les verdicts, les identifiants et les totaux par page.
     */
    private function compatibilites(): array
    {
        $cas = [
            ['camry-xv10', '3VZ-FE', 'VCV10', 1992, null, null],
            ['camry-xv10', '1MZ-FE', 'MCV10', 1993, 8, 'USA'],
            ['rx-xu30', '3MZ-FE', 'MCU33', 2004, null, null],
            ['es-xv20', '1MZ-FE', 'MCV20', 1998, null, 'USA'],
            ['es-xv30', '1MZ-FE', 'MCV30', 2002, null, null],
            ['es-xv30', '3MZ-FE', 'MCV31', 2005, null, 'AUS'],
            ['gs-s160', '2JZ-GE', 'JZS160', 2004, null, null],
            ['gs-s160', '2JZ-GE', 'JZS160', 2005, 1, null],
            ['is-xe10', '2JZ-GE', 'JCE10', 2004, null, null],
            ['rx-xu10', '1MZ-FE', 'MCU10', 2001, null, null],
        ];
        $resultat = [];
        foreach ($cas as [$slug, $moteur, $chassis, $annee, $mois, $marche]) {
            $modele = VehicleModel::where('slug', $slug)->firstOrFail();
            $commun = array_filter([
                'vehicle_model_id' => $modele->id, 'year' => $annee,
                'engine_code' => $moteur, 'chassis_code' => $chassis,
                'manufacturing_month' => $mois, 'specification_market' => $marche, 'per_page' => 1,
            ], fn ($valeur) => $valeur !== null);
            foreach ([0, 1] as $candidats) {
                foreach ([1, 2] as $page) {
                    $rep = $this->getJson('/api/catalog/compatible-parts?'.http_build_query($commun + [
                        'include_candidates' => $candidats, 'page' => $page,
                    ]))->assertOk()->json();
                    $resultat[$slug.'-'.$moteur.'-'.$annee][$candidats][$page] = [
                        'pieces' => array_map(fn ($piece) => [
                            $piece['id'], $piece['compatibility_assessment']['status'],
                        ], $rep['data']),
                        'total' => $rep['meta']['total'] ?? $rep['total'],
                    ];
                }
            }
        }

        return $resultat;
    }

    private function relation(string $ancien): object
    {
        $num = OemNumber::where('normalized_number', OemNumber::normalize($ancien))->whereNull('brand_id')->firstOrFail();
        $ref = OemNumber::where('normalized_number', OemNumber::normalize('90915-YZZD1'))->whereNull('brand_id')->firstOrFail();

        return DB::table('oem_number_relations')
            ->where('from_oem_number_id', $num->id)->where('to_oem_number_id', $ref->id)->sole();
    }

    public function test_les_notes_et_remplacements_ne_changent_pas_les_verdicts_ni_la_pagination(): void
    {
        $migration = $this->migration();
        $avant = $this->lignes();
        $historique = $this->filtre->fitments->filter(fn ($ligne) => PreuvesHistoriques::conserve($ligne))->pluck('id')->sort()->values()->all();
        $this->assertCount(9, $historique);
        $verdicts = $this->compatibilites();
        $this->assertContains([$this->filtre->id, 'confirmed'], $verdicts['camry-xv10-3VZ-FE-1992'][0][1]['pieces']);
        $oemFitments = DB::table('oem_number_fitments')->orderBy('id')->get()->all();
        $rapport = $migration->appliquer();
        $this->assertSame(9, $rapport['lignes_ecrites'], implode(' | ', $rapport['lignes_ignorees']));
        $this->assertSame(2, $rapport['relations_ecrites'], implode(' | ', $rapport['relations_ignorees']));
        $this->assertSame($verdicts, $this->compatibilites());
        $this->assertEquals($oemFitments, DB::table('oem_number_fitments')->orderBy('id')->get()->all());
        $this->assertSame($historique, $this->filtre->fresh()->fitments->filter(fn ($ligne) => PreuvesHistoriques::conserve($ligne))->pluck('id')->sort()->values()->all());

        $apres = $this->lignes();
        $this->assertSame(array_keys($avant), array_keys($apres));
        $notes = 0;
        foreach ($avant as $id => $ligne) {
            $notes += (int) ($ligne['notes'] !== $apres[$id]['notes']);
            foreach ($ligne as $champ => $valeur) {
                if (! in_array($champ, ['notes', 'updated_at'], true)) {
                    $this->assertSame($valeur, $apres[$id][$champ], "Champ modifié : {$id}.{$champ}");
                }
            }
        }
        $this->assertSame(9, $notes);
        foreach (['90915-20001', '90915-20003'] as $ancien) {
            $relation = $this->relation($ancien);
            $this->assertSame('manufacturer_supersession', $relation->kind);
            $this->assertSame('manufacturer_official', $relation->evidence_level);
            $this->assertContains(
                'https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1',
                json_decode($relation->sources, true, 512, JSON_THROW_ON_ERROR),
            );
        }

        $second = $migration->appliquer();
        $this->assertSame(0, $second['lignes_ecrites']);
        $this->assertSame(0, $second['relations_ecrites']);
        $this->assertSame($apres, $this->lignes());
    }

    public function test_saut_des_notes_modifiees_et_retour_arriere_conditionnel(): void
    {
        $ligne = $this->filtre->fitments()->where('engine_code', '3VZ-FE')->sole();
        DB::table('part_fitments')->where('id', $ligne->id)->update(['notes' => 'Note modifiée avant migration.']);
        $migration = $this->migration();
        $rapport = $migration->appliquer();
        $this->assertSame(8, $rapport['lignes_ecrites']);
        $this->assertSame(2, $rapport['relations_ecrites']);

        $autre = $this->filtre->fitments()->where('chassis_code', 'MCV10')->sole();
        DB::table('part_fitments')->where('id', $autre->id)->update(['notes' => 'Note modifiée après migration.']);
        $annulation = $migration->annuler();
        $this->assertSame(7, $annulation['lignes_ecrites']);
        $this->assertSame(2, $annulation['relations_ecrites']);
        $this->assertSame('Note modifiée avant migration.', $ligne->fresh()->notes);
        $this->assertSame('Note modifiée après migration.', $autre->fresh()->notes);
    }

    public function test_up_journalise_le_rapport_si_la_piece_et_une_relation_sont_ignorees(): void
    {
        DB::table('parts')->where('id', $this->filtre->id)->update(['deleted_at' => now()]);
        $relation = $this->relation('90915-20001');
        DB::table('oem_number_relations')->where('id', $relation->id)
            ->update(['source_note' => 'Correction extérieure préservée.']);
        Log::spy();

        $this->migration()->up();

        Log::shouldHaveReceived('log')->once()->withArgs(fn ($niveau, $message, $rapport) =>
            $niveau === 'warning'
            && $message === 'Migration YZZD1 : notes et remplacements OEM.'
            && $rapport['sens'] === 'up'
            && $rapport['lignes_ecrites'] === 0
            && $rapport['lignes_ignorees'] === ['90915-YZZD1 (pièce absente)']
            && $rapport['relations_ecrites'] === 1
            && count($rapport['relations_ignorees']) === 1
        );
        $this->assertSame('Correction extérieure préservée.', $this->relation('90915-20001')->source_note);
    }
}
