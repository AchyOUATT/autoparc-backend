<?php

namespace App\Support;

use App\Enums\FitmentSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Compatibilités du filtre à huile enregistré sous le SKU PE01-14-302
 * (05/12/2026). Voir docs/compatibilites-mazda-pe01-14-302.md.
 *
 * L'article a été créé à la main en production le 05/12/2026 (« Filtre à
 * huile Mazda », SKU PE01-14-302, aucune ligne, aucun numéro d'origine, pas
 * de description). Le produit acheté est un filtre générique (annonce
 * Alibaba, Qinghe County Cheyi Automotive Parts) dont la boîte porte
 * « B6Y1-14-302A » et le filtre « B6Y1 14 302 ». Mazda ne relie pas
 * B6Y1-14-302(A) et PE01-14-302 : ce sont deux numéros d'origine distincts,
 * aux applications différentes ; seules des tables d'équivalence de
 * fabricants de filtres les rapprochent.
 *
 * Applications retenues : celles que le catalogue de pièces officiel de
 * Mazda USA (parts.mazdausa.com) donne pour le numéro exact PE01-14-302,
 * recoupées par des sites de concessionnaires Mazda américains (même
 * catalogue) :
 *  - Mazda3 : années-modèles 2012-2016 (BL 2012-2013, BM jusqu'à 2016) ;
 *  - Mazda6 : années-modèles 2014-2016 (GJ) ;
 *  - CX-5 : années-modèles 2013-2016 (KE).
 *
 * Niveau `aftermarket_crossref` sur toutes les lignes, donc CANDIDATES :
 * l'article vendu est un filtre générique marqué B6Y1-14-302A, pas la pièce
 * Mazda PE01-14-302 ; le rattacher aux applications du numéro Mazda relève
 * d'une équivalence de fabricant de filtres, jamais d'une preuve
 * constructeur.
 *
 * Jamais posés ici : marché (catalogue des États-Unis seulement, non
 * exhaustif), mois, châssis, code moteur (le catalogue donne la cylindrée,
 * pas le code ; les restrictions de moteur sont écrites dans la note),
 * niveau confirmable, relation entre numéros d'origine. Aucune application
 * n'est reprise du 1WPE-14-302, des PE01-14-302A/B ni du B6Y1-14-302A : un
 * remplacement ou une ressemblance ne transfère pas les applications.
 *
 * Début laissé ouvert quand le catalogue américain commence avec la mise en
 * vente aux États-Unis (BM, KE, GJ, vendus plus tôt sur d'autres marchés) :
 * absence de couverture, pas une borne. Fin à 2016 pour BM, KE et GJ : le
 * même catalogue donne ensuite d'autres numéros (PE01-14-302A/B,
 * 1WPE-14-302), et un ancien numéro ne gagne pas les applications de ses
 * remplaçants. Fin ouverte sur la BL = absence de borne documentée (la
 * génération s'arrête en 2013).
 *
 * Cible par SKU, catégorie et slug, jamais par id. Ne fait RIEN si aucun
 * article plateforme actif ne porte le SKU, ou s'il y en a plusieurs. Les
 * saisies de l'utilisateur (nom, prix, stock, description vide…) ne sont pas
 * touchées. `rollback()` ne supprime une ligne que si TOUS ses champs valent
 * encore ce que `run()` a écrit.
 */
final class MazdaPe0114302Compatibilites
{
    public const SKU = 'PE01-14-302';

    /** Catalogue officiel Mazda USA, fiche générale du numéro (« Fits CX-5, Mazda3, Mazda6 »). */
    public const MAZDA_USA = 'https://parts.mazdausa.com/p/Mazda__/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html';

    private const BASE = 'https://parts.mazdausa.com/p/';

    private const SUFFIXE = '/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html';

    private const MOTEURS_HORS_PE = 'Les autres moteurs du modele ne sont pas couverts par ce numero';

    /**
     * Lignes ajoutées.
     *
     * @return list<array{model_slug: string, year_from: ?int, year_to: ?int, sources: list<string>, note: string}>
     */
    public static function nouvelles(): array
    {
        return [
            [
                'model_slug' => 'mazda3-bl', 'year_from' => 2012, 'year_to' => null,
                'sources' => [
                    self::MAZDA_USA,
                    self::mazdaUsa('Mazda__Mazda3'),
                    self::mazdaUsa('Mazda_2012_Mazda3-20L-AT-2WD'),
                    self::mazdaUsa('Mazda_2013_Mazda3'),
                ],
                'note' => "Catalogue officiel Mazda USA (parts.mazdausa.com, consulte le 05/12/2026 via l'index de recherche, le site refusant les lectures automatiques) : PE01-14-302 « Fits Mazda3 (2012 - 2016) », pages 2012 Mazda3 2.0L AT 2WD et 2013 Mazda3 « CONFIRM THIS FITS ». Annees-modeles americaines. La page 2012 ne precise pas le moteur au-dela de la cylindree 2.0 L : a verifier par VIN ; les autres cylindrees de la BL (1.6 / 2.3 / 2.5 L) ne sont pas couvertes par cette source. Code moteur non pose. Debut 2012 = premiere annee-modele listee pour ce numero (« 2012 - 2016 ») ; une BL construite en 2011 pour l'annee-modele 2012 sort de la plage (annee de fabrication). FIN OUVERTE = ABSENCE DE BORNE DOCUMENTEE (la generation s'arrete en 2013), et non une affirmation de compatibilite illimitee. Marche (Etats-Unis) non pose : source non exhaustive. ".self::fin(),
            ],
            [
                'model_slug' => 'mazda3-bm', 'year_from' => null, 'year_to' => 2016,
                'sources' => [
                    self::MAZDA_USA,
                    self::mazdaUsa('Mazda__Mazda3'),
                    'https://parts.markmazdascottsdale.com/p/Mazda_2015_Mazda3'.self::SUFFIXE,
                    'https://parts.markmazdascottsdale.com/p/Mazda_2016_Mazda3'.self::SUFFIXE,
                ],
                'note' => "Catalogue officiel Mazda USA (parts.mazdausa.com, consulte le 05/12/2026 via l'index de recherche) : PE01-14-302 « Fits Mazda3 (2012 - 2016) » ; pages 2015 et 2016 Mazda3 du concessionnaire Mark Mazda (Scottsdale, meme catalogue). Annees-modeles americaines ; la BM y est vendue a partir de l'annee-modele 2014. Moteurs essence SKYACTIV-G 2.0 et 2.5 L (cylindrees du catalogue, code moteur non pose). ".self::MOTEURS_HORS_PE.'. DEBUT OUVERT : le catalogue americain commence avec la mise en vente de la BM aux Etats-Unis ; absence de couverture, pas une borne. Fin 2016 = derniere annee-modele listee pour ce numero exact ; Mazda USA donne ensuite PE01-14-302A/B puis 1WPE-14-302, qui remplacent le PE01-14-302 sans lui transferer leurs applications. Marche (Etats-Unis) non pose : source non exhaustive. '.self::fin(),
            ],
            [
                'model_slug' => 'mazda6-gj', 'year_from' => null, 'year_to' => 2016,
                'sources' => [
                    self::MAZDA_USA,
                    self::mazdaUsa('Mazda_2014_Mazda6'),
                    self::mazdaUsa('Mazda_2015_Mazda6'),
                    'https://parts.bobpenkhusmazda.com/p/Mazda__Mazda6'.self::SUFFIXE,
                    'https://parts.markmazdascottsdale.com/p/Mazda__Mazda6'.self::SUFFIXE,
                ],
                'note' => "Catalogue officiel Mazda USA (parts.mazdausa.com, consulte le 05/12/2026 via l'index de recherche) : PE01-14-302, pages 2014 et 2015 Mazda6 « CONFIRM THIS FITS » (la page 2014 porte la plage de production 00000000-20130819) ; concessionnaires Bob Penkhus Mazda et Mark Mazda (meme catalogue) : « Fits Mazda6 (2014 - 2016) ». Annees-modeles americaines ; moteur essence 2.5 L (cylindree listee par le catalogue americain, code moteur non pose). ".self::MOTEURS_HORS_PE." (2.0 L, Diesel SKYACTIV-D et 2.5 L Turbo hors Etats-Unis ou posterieurs : non couverts par cette source). DEBUT OUVERT : la GJ est vendue des 2012 hors Etats-Unis ; le catalogue americain commence a l'annee-modele 2014 ; absence de couverture, pas une borne. Fin 2016 = derniere annee-modele listee pour ce numero exact ; Mazda USA donne ensuite PE01-14-302A/B puis 1WPE-14-302, sans transfert d'applications. Marche (Etats-Unis) non pose : source non exhaustive. ".self::fin(),
            ],
            [
                'model_slug' => 'cx-5-ke', 'year_from' => null, 'year_to' => 2016,
                'sources' => [
                    self::MAZDA_USA,
                    'https://parts.mazdausa.com/t/Mazda_2013_CX-5/cartridge-oil-filter.html',
                    self::mazdaUsa('Mazda_2015_CX-5'),
                    'https://parts.markmazdascottsdale.com/p/Mazda_2016_CX-5'.self::SUFFIXE,
                    self::mazdaUsa('Mazda_2016_'),
                ],
                'note' => "Catalogue officiel Mazda USA (parts.mazdausa.com, consulte le 05/12/2026 via l'index de recherche) : PE01-14-302 liste pour la CX-5 2013 (versions Sport, Touring, Grand Touring) et 2015 « CONFIRM THIS FITS » ; page 2016 CX-5 du concessionnaire Mark Mazda (meme catalogue). Annee-modele 2014 non consultee page par page. Annees-modeles americaines ; moteurs essence SKYACTIV-G 2.0 et 2.5 L (cylindrees du catalogue, code moteur non pose). ".self::MOTEURS_HORS_PE." (Diesel SKYACTIV-D 2.2 L hors Etats-Unis : non couvert par cette source). DEBUT OUVERT : la KE est vendue des 2012 hors Etats-Unis ; le catalogue americain commence a l'annee-modele 2013 ; absence de couverture, pas une borne. Fin 2016 = derniere annee-modele listee (fin de la KE aux Etats-Unis ; la CX-5 2017 y prend le PE01-14-302B). Marche (Etats-Unis) non pose : source non exhaustive. ".self::fin(),
            ],
        ];
    }

    /** @return array<string, int|list<string>> */
    public static function run(): array
    {
        $rapport = [
            'fitments_ajoutes' => 0,
            'fitments_deja_presents' => 0,
            'modeles_absents' => [],
            'piece_trouvee' => 0,
        ];
        if (! self::schemaPret()) {
            return $rapport;
        }
        // Filet : le niveau posé ici ne doit jamais confirmer.
        if (in_array(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT, true)) {
            throw new RuntimeException('aftermarket_crossref est devenu confirmable : compatibilites PE01-14-302 refusees.');
        }

        return DB::transaction(function () use ($rapport): array {
            $partId = self::piece();
            if ($partId === null) {
                return $rapport;
            }
            $rapport['piece_trouvee'] = 1;

            foreach (self::nouvelles() as $cible) {
                $modele = self::modele($cible['model_slug'], $rapport);
                if ($modele === null) {
                    continue;
                }
                // Une ligne déjà saisie pour ce modèle (à la main ou par une
                // version précédente) n'est ni doublée ni modifiée.
                if (DB::table('part_fitments')->where('part_id', $partId)->where('vehicle_model_id', $modele)->exists()) {
                    $rapport['fitments_deja_presents']++;

                    continue;
                }
                DB::table('part_fitments')->insert([
                    'part_id' => $partId,
                    'vehicle_model_id' => $modele,
                    'engine_code' => null,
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
        $rapport = ['fitments_supprimes' => 0];
        if (! self::schemaPret()) {
            return $rapport;
        }

        return DB::transaction(function () use ($rapport): array {
            $partId = self::piece();
            if ($partId === null) {
                return $rapport;
            }
            $absents = [];
            foreach (self::nouvelles() as $cible) {
                $modele = self::modele($cible['model_slug'], $absents);
                if ($modele === null) {
                    continue;
                }
                $lignes = DB::table('part_fitments')->where('part_id', $partId)
                    ->where('vehicle_model_id', $modele)->orderBy('id')->lockForUpdate()->get();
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

    public static function mazdaUsa(string $vehicule): string
    {
        return self::BASE.$vehicule.self::SUFFIXE;
    }

    private static function fin(): string
    {
        return "Article vendu : filtre generique dont la boite porte B6Y1-14-302A ; Mazda ne relie pas B6Y1-14-302(A) et PE01-14-302 (numeros distincts, applications differentes), seules des tables d'equivalence de fabricants de filtres les rapprochent. Niveau aftermarket_crossref : ligne candidate, a verifier par VIN et par moteur.";
    }

    private static function schemaPret(): bool
    {
        return Schema::hasTable('part_fitments') && Schema::hasTable('part_categories') && Schema::hasColumns('part_fitments', [
            'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to',
            'chassis_code', 'chassis_restricted', 'verified_by_id', 'verified_on',
        ]);
    }

    /**
     * L'unique article plateforme non supprimé portant le SKU, rangé dans
     * une catégorie de filtre à huile ; sinon null (rien n'est fait).
     */
    private static function piece(): ?int
    {
        $pieces = DB::table('parts')->where('sku', self::SKU)
            ->whereNull('owner_partner_account_id')
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->limit(2)
            ->get(['id', 'part_category_id']);
        if ($pieces->count() !== 1) {
            return null;
        }
        $piece = $pieces->first();
        $categorie = DB::table('part_categories')->where('id', $piece->part_category_id)->first(['name', 'slug']);
        if ($categorie === null || ! self::estFiltreAHuile($categorie->name, $categorie->slug)) {
            return null;
        }

        return (int) $piece->id;
    }

    private static function estFiltreAHuile(?string $nom, ?string $slug): bool
    {
        return in_array($slug, ['filtre-huile', 'filtre-a-huile'], true)
            || mb_strtolower(trim((string) $nom)) === 'filtre à huile';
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
            && self::estVide($ligne->engine_code)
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
