<?php

namespace Tests\Feature;

use App\Services\VinDecodeService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Non-regression : semantique des champs moteur de NHTSA vPIC (DecodeVinValues).
 *
 * - vPIC ne renvoie aucune cle `EngineCode` : le champ moteur est `EngineModel`
 *   (« nom qu'un constructeur donne a une famille de moteurs », variable 18).
 * - `EngineModel` n'est pas toujours un code constructeur complet : il vaut
 *   « 2AR-FE » chez Toyota, « PE » (prefixe de famille) chez Mazda,
 *   « DOHC GDI THETA-II » (description) chez Hyundai. Il reste donc une
 *   indication non confirmee, jamais un `engine_code`.
 *
 * Reponses simulees, sans appel reseau ; VIN fictifs (le chiffre de controle
 * peut etre faux, ce qui n'est pas bloquant) et aucun VIN du garage.
 */
class VinDecodeEngineModelTest extends TestCase
{
    private const FAKE_VIN = 'JT2AB00X0E0000001';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function fakeVpic(array $row): void
    {
        Http::fake(['vpic.nhtsa.dot.gov/*' => Http::response([
            'Results' => [array_merge(['ModelYear' => '2014', 'ErrorCode' => '0', 'ErrorText' => '0 - VIN decoded clean.'], $row)],
        ])]);
    }

    public static function engineModels(): array
    {
        return [
            'code constructeur complet' => ['2AR-FE'],
            'prefixe de famille incomplet' => ['PE'],
            'description commerciale' => ['DOHC GDI THETA-II'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('engineModels')]
    public function test_enginemodel_est_une_indication_non_confirmee_jamais_un_code_moteur(string $engineModel): void
    {
        $this->fakeVpic(['EngineModel' => $engineModel]);

        $response = $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('engine_code', null)
            ->assertJsonPath('nhtsa.engine_code_nhtsa', null)
            ->assertJsonStructure(['nhtsa' => ['engine_code_nhtsa']])
            ->assertJsonPath('nhtsa.engine_model_nhtsa', $engineModel)
            ->assertJsonPath('nhtsa.engine_model_status', 'unconfirmed_indication');

        $warnings = implode(' ', $response->json('warnings'));
        $this->assertStringContainsString('Code moteur constructeur non identifié', $warnings);
        $this->assertStringContainsString("« {$engineModel} »", $warnings);
        $this->assertStringContainsString('non confirmée', $warnings);
    }

    public function test_les_autres_champs_moteur_vpic_sont_lus_avec_leur_vrai_nom_sans_devenir_un_code(): void
    {
        $this->fakeVpic([
            'EngineModel' => '  2AR-FE ',
            'EngineConfiguration' => 'In-Line',
            'EngineManufacturer' => 'Toyota',
            'DisplacementL' => '2.5',
            'DisplacementCC' => '2494.4',
            'EngineCylinders' => '4',
        ]);

        $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('engine_code', null)
            ->assertJsonPath('nhtsa.engine_model_nhtsa', '2AR-FE')
            ->assertJsonPath('nhtsa.engine_configuration', 'In-Line')
            ->assertJsonPath('nhtsa.engine_manufacturer', 'Toyota')
            ->assertJsonPath('nhtsa.displacement_l', 2.5)
            ->assertJsonPath('nhtsa.displacement_cc', 2494)
            ->assertJsonPath('nhtsa.cylinders', 4);
    }

    public function test_les_valeurs_vides_ou_non_applicables_ne_sont_pas_inventees(): void
    {
        $this->fakeVpic([
            'EngineModel' => '',
            'EngineConfiguration' => '   ',
            'EngineManufacturer' => 'Not Applicable',
            'DisplacementL' => '',
        ]);

        $response = $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('engine_code', null)
            ->assertJsonPath('nhtsa.engine_code_nhtsa', null)
            ->assertJsonStructure(['nhtsa' => ['engine_code_nhtsa']])
            ->assertJsonPath('nhtsa.engine_model_nhtsa', null)
            ->assertJsonPath('nhtsa.engine_model_status', null)
            ->assertJsonPath('nhtsa.engine_configuration', null)
            ->assertJsonPath('nhtsa.engine_manufacturer', null)
            ->assertJsonPath('nhtsa.displacement_l', null);

        $this->assertStringNotContainsString('NHTSA indique le modèle moteur', implode(' ', $response->json('warnings')));
    }

    public function test_champs_moteur_absents_ou_de_type_inattendu_restent_null(): void
    {
        $this->fakeVpic(['EngineModel' => ['2AR-FE'], 'DisplacementL' => 'abc']);

        $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('nhtsa.engine_model_nhtsa', null)
            ->assertJsonPath('nhtsa.displacement_l', null);
    }

    public function test_une_cle_enginecode_inexistante_chez_vpic_est_ignoree(): void
    {
        $this->fakeVpic(['EngineCode' => '2AR-FE', 'EngineModel' => '']);

        $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('engine_code', null)
            ->assertJsonPath('nhtsa.engine_code_nhtsa', null)
            ->assertJsonStructure(['nhtsa' => ['engine_code_nhtsa']])
            ->assertJsonPath('nhtsa.engine_model_nhtsa', null);
    }

    /**
     * Revue Dot (PR #56) : vpicDecimal() ne doit accepter que les chaînes
     * numériques, les entiers et les flottants finis.
     *
     * Le corps vPIC est fourni en JSON brut pour pouvoir porter un nombre
     * hors plage (1e400, décodé en INF) ou un booléen.
     */
    public static function displacementsVpic(): array
    {
        return [
            'chaine "2.5"' => ['"2.5"', 2.5],
            'entier 2' => ['2', 2],
            'flottant 1.8' => ['1.8', 1.8],
            'booleen true' => ['true', null],
            'booleen false' => ['false', null],
            'chaine "abc"' => ['"abc"', null],
            'chaine vide' => ['""', null],
            'nombre 1e400 (INF)' => ['1e400', null],
            'chaine "1e400" (INF)' => ['"1e400"', null],
            'nombre -1e400 (-INF)' => ['-1e400', null],
            'tableau' => ['["2.5"]', null],
            'null' => ['null', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('displacementsVpic')]
    public function test_displacement_l_n_accepte_que_des_nombres_finis(string $jsonValue, int|float|null $expected): void
    {
        Http::fake(['vpic.nhtsa.dot.gov/*' => Http::response(
            '{"Results":[{"ModelYear":"2014","ErrorCode":"0","ErrorText":"0 - VIN decoded clean.","DisplacementL":'.$jsonValue.'}]}',
            200,
            ['Content-Type' => 'application/json'],
        )]);

        $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('nhtsa.displacement_l', $expected);
    }

    /**
     * NAN ne peut pas figurer dans un corps JSON : appel direct de la méthode
     * privée pour couvrir ce cas, ainsi que les flottants INF et NAN.
     */
    public static function valeursDecimalDirectes(): array
    {
        return [
            'NAN' => [NAN, null],
            'INF' => [INF, null],
            '-INF' => [-INF, null],
            'true' => [true, null],
            'false' => [false, null],
            'tableau' => [[2.5], null],
            'null' => [null, null],
            'objet' => [new \stdClass, null],
            '"2.5"' => ['2.5', 2.5],
            ' 2.5 avec espaces ' => [' 2.5 ', 2.5],
            '2' => [2, 2.0],
            '1.8' => [1.8, 1.8],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('valeursDecimalDirectes')]
    public function test_vpicdecimal_rejette_les_types_non_numeriques_et_les_valeurs_non_finies(mixed $value, ?float $expected): void
    {
        $methode = new \ReflectionMethod(VinDecodeService::class, 'vpicDecimal');

        $this->assertSame($expected, $methode->invoke(new VinDecodeService, $value));
    }

    public function test_nhtsa_indisponible_ne_donne_aucune_indication_moteur(): void
    {
        Http::fake(['vpic.nhtsa.dot.gov/*' => Http::response([], 503)]);

        $this->getJson('/api/catalog/vin-decode/'.self::FAKE_VIN)
            ->assertOk()
            ->assertJsonPath('engine_code', null)
            ->assertJsonPath('nhtsa', null);
    }
}
