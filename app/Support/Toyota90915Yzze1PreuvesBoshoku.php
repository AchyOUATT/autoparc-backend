<?php

namespace App\Support;

use App\Enums\FitmentSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Première compatibilité documentée du filtre plateforme 90915-YZZE1
 * (01/12/2026). Voir docs/compatibilites-toyota-90915-yzze1.md.
 *
 * Une seule source nomme la 90915-YZZE1 pour un véhicule précis : Toyota
 * Boshoku (équipementier d'origine), lineup 12/2023 et table de compatibilité
 * Thaïlande, « Lexus CT 2018~2019 2ZR-FXE : 90915-TA001 / 90915-YZZE1,
 * OS-002 ». Le miroir NON officiel de l'EPC Toyota (groupe 15601) confirme le
 * passage de la CT ZWA10 au filtre vissé 90915-10003 à partir de 2017-09, sans
 * citer la YZZE1.
 *
 * - Une ligne ajoutée : ct-zwa10, 2ZR-FXE, 2018 → fin ouverte, niveau
 *   `aftermarket_crossref`, donc CANDIDATE. Fin ouverte = absence de borne
 *   documentée, pas une compatibilité illimitée.
 * - La description ne dit plus « remplacé par le 90915-YZZN2 » (aucune source
 *   consultée ne l'établit) et nomme la seule application relevée.
 *
 * Jamais posés ici : marché (la table est celle de la Thaïlande, non
 * exhaustive), mois, châssis, niveau confirmable, relation entre numéros
 * d'origine. Aucune application n'est reprise des numéros équivalents
 * (90915-TA001, 90915-10003, 90915-YZZN2, 90915-YZZJ1…) ni des listes de
 * revendeurs : une équivalence ne transfère pas les applications.
 *
 * Cible par clés stables (SKU, slug, moteur, années), jamais par id. Le
 * `rollback()` ne supprime la ligne que si TOUS ses champs valent encore ce
 * que `run()` a écrit, et ne rétablit la description que si elle vaut encore
 * exactement le texte posé.
 *
 * Rejoué à la fin de FiltresHuileBoutiqueSeeder, dont le `fitments()->delete()`
 * effacerait sinon la ligne ajoutée.
 */
final class Toyota90915Yzze1PreuvesBoshoku
{
    public const SKU = '90915-YZZE1';

    /** Lineup Toyota Boshoku 12/2023 (PDF ; le document ne nomme pas de marché). */
    public const BOSHOKU_URL = 'https://www.tb-filter.toyota-boshoku.com/en/wp-content/uploads/2023/12/231227-TBAS-lineup-table_OIL.pdf';

    /** Recherche des tables de compatibilité Toyota Boshoku (région Thailand, marque LEXUS). */
    public const BOSHOKU_TABLES = 'https://www.tb-filter.toyota-boshoku.com/ps/tbfdb/user/search/';

    /** Miroir non officiel de l'EPC Toyota, groupe 15601 (filtre à huile). */
    public const EPC = 'https://toyota-epc.aftermarketcatalog.com/vehicle/';

    /** Table d'interchangeabilité du miroir EPC pour ce numéro. */
    public const EPC_HISTORIQUE = 'https://toyota-epc.aftermarketcatalog.com/tools/history?number=90915-YZZE1';

    private const SUFFIXE_EPC = '/g/15601';

    /** Description lue sur la copie de production du 27/11/2026 (texte du seeder). */
    public const DESCRIPTION_AVANT = 'Visse, compact. Remplace par le 90915-YZZN2 sur certains catalogues de service.';

    public const DESCRIPTION_APRES = "Visse. Seule application relevee sous ce numero : Lexus CT 200h 2ZR-FXE, immatriculations 2018~2019, d'apres Toyota Boshoku (lineup 12/2023 et table Thailande ; filtre OS-002, equivalent du 90915-TA001). L'EPC (miroir non officiel) donne pour cette CT le 90915-10003 a partir de 09/2017. Les listes de revendeurs (Corolla, Yaris, Vios...) ne sont pas reprises : une equivalence de numero ne vaut pas compatibilite. Verifier par VIN et par moteur.";

    /**
     * Couples génération × moteur ajoutés.
     *
     * @return list<array{model_slug: string, engine_code: string, year_from: ?int, year_to: ?int, sources: list<string>, note: string}>
     */
    public static function nouvelles(): array
    {
        return [
            [
                'model_slug' => 'ct-zwa10', 'engine_code' => '2ZR-FXE', 'year_from' => 2018, 'year_to' => null,
                'sources' => [self::BOSHOKU_URL, self::BOSHOKU_TABLES, self::epc('GR', '232310'), self::epc('EU', '232510'), self::EPC_HISTORIQUE],
                'note' => "Toyota Boshoku (equipementier d'origine) : lineup 12/2023 (PDF, marche non precise) et table de compatibilite Thailande (recherche en ligne, region Thailand, marque LEXUS, consultee le 01/12/2026) : Lexus CT 2018~2019 (annees d'immatriculation), 2ZR-FXE, 90915-TA001 / 90915-YZZE1, filtre OS-002 ; la meme table donne pour 2011~2018 la cartouche 04152-40060 / 04152-YZZA7. EPC Toyota, miroir non officiel, groupe 15601 : CT ZWA10 en 90915-10003 de 2017-09 a 2021-05 / 2021-08 (marche general, catalogue 232310) et de 2017-09 a 2020-09 (Europe, catalogue 232510) ; le miroir ne cite le 90915-YZZE1 que dans sa table d'interchangeabilite (alternative 90915-YZZJ1, 2020-06). Debut 2018 = premiere annee d'immatriculation que Boshoku donne pour ce numero. Le miroir EPC place le passage de la cartouche au filtre visse en 2017-09 : 2017 est une annee de transition, laissee a la ligne cartouche 04152-YZZA6 (2011-2017) ; une CT construite de 09 a 12/2017 n'est donc pas proposee ici (mois non poses, source non exhaustive). FIN OUVERTE = ABSENCE DE BORNE DOCUMENTEE (Boshoku s'arrete a 2019, le miroir EPC a 2020-09 ou 2021-08 selon le marche), et non une affirmation que la YZZE1 convient sans limite de date. Marche (Thailande) non pose : source non exhaustive. Aucune application reprise des numeros equivalents. Niveau aftermarket_crossref : ligne candidate, a verifier par VIN.",
            ],
        ];
    }

    /** @return array<string, int|list<string>> */
    public static function run(): array
    {
        $rapport = [
            'description_corrigee' => 0,
            'fitments_ajoutes' => 0,
            'fitments_deja_presents' => 0,
            'modeles_absents' => [],
        ];
        if (! self::schemaPret()) {
            return $rapport;
        }
        // Filet : le niveau posé ici ne doit jamais confirmer.
        if (in_array(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT, true)) {
            throw new RuntimeException('aftermarket_crossref est devenu confirmable : qualification YZZE1 refusée.');
        }

        return DB::transaction(function () use ($rapport): array {
            $piece = self::piecePlateforme();
            if ($piece === null) {
                return $rapport;
            }
            $partId = (int) $piece->id;

            $rapport['description_corrigee'] = self::remplacerDescription($partId, self::DESCRIPTION_AVANT, self::DESCRIPTION_APRES);

            foreach (self::nouvelles() as $cible) {
                $modele = self::modele($cible['model_slug'], $rapport);
                if ($modele === null) {
                    continue;
                }
                $existe = DB::table('part_fitments')->where('part_id', $partId)
                    ->where('vehicle_model_id', $modele)->where('engine_code', $cible['engine_code'])->exists();
                if ($existe) {
                    $rapport['fitments_deja_presents']++;

                    continue;
                }
                DB::table('part_fitments')->insert([
                    'part_id' => $partId,
                    'vehicle_model_id' => $modele,
                    'engine_code' => $cible['engine_code'],
                    'year_from' => $cible['year_from'],
                    'year_to' => $cible['year_to'],
                    'source' => FitmentSource::Declared->value,
                    'evidence_level' => FitmentEvidence::AFTERMARKET_CROSSREF,
                    'evidence_sources' => self::json($cible['sources']),
                    'notes' => $cible['note'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $rapport['fitments_ajoutes']++;
            }

            $rapport['modeles_absents'] = array_values(array_unique($rapport['modeles_absents']));

            return $rapport;
        });
    }

    /** @return array<string, int> */
    public static function rollback(): array
    {
        $rapport = ['description_retablie' => 0, 'fitments_supprimes' => 0];
        if (! self::schemaPret()) {
            return $rapport;
        }

        return DB::transaction(function () use ($rapport): array {
            $piece = self::piecePlateforme();
            if ($piece === null) {
                return $rapport;
            }
            $partId = (int) $piece->id;
            $absents = [];

            $rapport['description_retablie'] = self::remplacerDescription($partId, self::DESCRIPTION_APRES, self::DESCRIPTION_AVANT);

            foreach (self::nouvelles() as $cible) {
                $modele = self::modele($cible['model_slug'], $absents);
                if ($modele === null) {
                    continue;
                }
                $lignes = DB::table('part_fitments')->where('part_id', $partId)
                    ->where('vehicle_model_id', $modele)
                    ->where('engine_code', $cible['engine_code'])
                    ->orderBy('id')->lockForUpdate()->get();
                foreach ($lignes as $ligne) {
                    if (! self::intacte($ligne, $cible)) {
                        continue;
                    }
                    DB::table('part_fitments')->where('id', $ligne->id)->delete();
                    $rapport['fitments_supprimes']++;
                }
            }

            return $rapport;
        });
    }

    public static function epc(string $marche, string $catalogue): string
    {
        return self::EPC.$marche.'/'.$catalogue.self::SUFFIXE_EPC;
    }

    private static function schemaPret(): bool
    {
        return Schema::hasTable('part_fitments') && Schema::hasColumns('part_fitments', [
            'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to',
            'chassis_code', 'chassis_restricted', 'verified_by_id', 'verified_on',
        ]);
    }

    private static function piecePlateforme(): ?object
    {
        $pieces = DB::table('parts')->where('sku', self::SKU)
            ->whereNull('owner_partner_account_id')
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->limit(2)
            ->get();
        if ($pieces->count() > 1) {
            throw new RuntimeException('Qualification 90915-YZZE1 refusée : plusieurs articles plateforme portent ce SKU.');
        }

        return $pieces->first();
    }

    private static function remplacerDescription(int $partId, string $de, string $vers): int
    {
        return (int) DB::table('parts')->where('id', $partId)->where('description', $de)
            ->update(['description' => $vers, 'updated_at' => now()]);
    }

    /** @param  array<string, mixed>  $rapport */
    private static function modele(string $slug, array &$rapport): ?int
    {
        $id = DB::table('vehicle_models')->where('slug', $slug)->value('id');
        if ($id === null) {
            $rapport['modeles_absents'][] = $slug;

            return null;
        }

        return (int) $id;
    }

    /**
     * La ligne vaut encore exactement ce que `run()` a écrit.
     *
     * @param  array{year_from: ?int, year_to: ?int, sources: list<string>, note: string}  $cible
     */
    private static function intacte(object $ligne, array $cible): bool
    {
        return $ligne->source === FitmentSource::Declared->value
            && $ligne->evidence_level === FitmentEvidence::AFTERMARKET_CROSSREF
            && self::liste($ligne->evidence_sources) === $cible['sources']
            && $ligne->notes === $cible['note']
            && self::memeValeur($ligne->year_from, $cible['year_from'])
            && self::memeValeur($ligne->year_to, $cible['year_to'])
            && $ligne->trim_id === null && $ligne->engine_type_id === null && $ligne->drivetrain_id === null
            && self::estVide($ligne->position)
            && self::estVide($ligne->chassis_code) && $ligne->chassis_restricted === null
            && self::liste($ligne->market_codes) === []
            && $ligne->month_from === null && $ligne->month_to === null
            && $ligne->verified_by_id === null && $ligne->verified_on === null;
    }

    private static function memeValeur(mixed $a, mixed $b): bool
    {
        return ($a === null ? null : (int) $a) === ($b === null ? null : (int) $b);
    }

    /** @param  list<string>  $valeurs */
    private static function json(array $valeurs): string
    {
        return json_encode($valeurs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function estVide(mixed $valeur): bool
    {
        return $valeur === null || $valeur === '';
    }

    /** @return list<mixed> */
    private static function liste(mixed $valeur): array
    {
        if ($valeur === null || $valeur === '' || $valeur === 'null') {
            return [];
        }
        if (is_string($valeur)) {
            $valeur = json_decode($valeur, true);
        }

        return is_array($valeur) ? array_values($valeur) : [];
    }
}
