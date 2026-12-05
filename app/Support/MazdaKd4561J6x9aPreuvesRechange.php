<?php

namespace App\Support;

use App\Enums\FitmentSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Preuves de rechange du filtre d'habitacle enregistré sous le SKU
 * « KD4561J6X 9A » (05/12/2026). Voir
 * docs/compatibilites-mazda-kd45-61-j6x-9a.md.
 *
 * L'article a été créé à la main en production le 04/12/2026 (« Filtre à
 * air d'habitacle », SKU KD4561J6X 9A, catégorie Filtre habitacle). Les
 * quatre compatibilités ont été saisies par l'utilisateur, toutes
 * déclarées, sans niveau, sans source et sans note : Mazda 3 BM 2013-2018,
 * CX-5 KE 2012-2016, CX-5 KF 2017-2023, Mazda 6 GJ 2012-2024, position
 * « Habitacle ». Le produit vendu est une pièce de rechange achetée en
 * Chine, pas un Mazda d'origine : aucun niveau constructeur,
 * concessionnaire ou EPC n'est possible. Niveau maximal
 * `aftermarket_crossref`, donc CANDIDATES.
 *
 * Sources : catalogues de fabricants de filtres de rechange qui citent
 * explicitement l'OE Mazda KD45-61-J6X (et KD4561J6X 9A pour MANN,
 * Hengst et Blue Print) — MANN CU 24 009, Bosch M 5019, Hengst E3903LI,
 * Blue Print ADM52531, Mahle LA 1139. Aucune ne documente le filtre
 * chinois précis : l'application est celle de la référence OE visée.
 *
 * Décisions validées le 05/12/2026 : fin du CX-5 KE portée de 2016 à
 * 2017 (MANN, Bosch, Hengst, TecDoc jusqu'à 02/2017) ; fin du CX-5 KF
 * portée de 2023 à 2025 (MANN jusqu'à 08/2025 ; Mazda USA, le CX-5 2026
 * prenant BDGF-61-J6X). Bornes de la BM (2013-2018) et de la GJ
 * (2012-2024) inchangées. Aucune ligne ajoutée ni retirée. Aucun marché,
 * mois, châssis ni code moteur posé (sources non exhaustives : TecDoc
 * Europe/Asie, Mazda USA pour les États-Unis) : ils restent dans les
 * notes.
 *
 * Cible par SKU, catégorie, slug, années et position, jamais par id
 * (`PUT /api/parts/{id}` recrée les lignes et change leurs ids). Ne fait
 * RIEN si aucun article plateforme actif ne porte le SKU, ou s'il y en a
 * plusieurs. Les saisies de l'article (nom, prix, stock, SKU…) ne sont
 * pas touchées. `rollback()` ne remet un champ que s'il vaut encore
 * exactement ce que `run()` a écrit.
 */
final class MazdaKd4561J6x9aPreuvesRechange
{
    public const SKU = 'KD4561J6X 9A';

    public const POSITION = 'Habitacle';

    public const MANN = 'https://www.mann-filter.com/en/catalog/search-results/product.html/cu24009_mann-filter.html';

    public const BOSCH_PDF = 'https://image.systemit.cz/files/product/0030_1987435019IN00WHCOB800.PDF';

    public const HENGST = 'https://www.partoso.com/artikel/hengst-e3903li-innenraumfilter-pollenfilter-filter-9c3790196e5e';

    public const BLUEPRINT = 'https://www.autovaux.co.uk/blue-print-cabin-filter-adm52531';

    public const TUTTO = 'https://www.tutto-parts.com/224712-filtre-habitacle-pour-mazda-3-6-6-break-cx-5-van-kd45-61-j6x-kd4561j6x9a.html';

    public const MAHLE_PDF = 'https://www.mahle-aftermarket.com/media/local-media-north-america/pdfs-&-thumbnails/catalogs-and-literature/filters/top-mahle-cabin-air-filter-listing-fi-3-1125.pdf';

    /**
     * Lignes existantes, identifiées par slug, années de saisie et position.
     *
     * @return list<array{model_slug: string, year_from: int, year_to_avant: int, year_to: int, sources: list<string>, note: string}>
     */
    public static function cibles(): array
    {
        $sources = self::sources();

        return [
            [
                'model_slug' => 'mazda3-bm', 'year_from' => 2013, 'year_to_avant' => 2018, 'year_to' => 2018,
                'sources' => $sources,
                'note' => self::noteCommune().' Dates MANN en annees de fabrication Europe : 09/2013 -> 05/2019 (BM hayon et BN berline). Mazda USA : 2014-2018. La fin 2018 de cette ligne (generation du referentiel) n\'est pas modifiee.',
            ],
            [
                'model_slug' => 'cx-5-ke', 'year_from' => 2012, 'year_to_avant' => 2016, 'year_to' => 2017,
                'sources' => $sources,
                'note' => self::noteCommune().' MANN 02/2012 -> 02/2017 ; Bosch et TecDoc des 11/2011. Fin portee de 2016 a 2017 (documentee). Debut 2012 inchange.',
            ],
            [
                'model_slug' => 'cx-5-kf', 'year_from' => 2017, 'year_to_avant' => 2023, 'year_to' => 2025,
                'sources' => $sources,
                'note' => self::noteCommune().' MANN 11/2016 -> 08/2025 ; le CX-5 2026 passe a BDGF-61-J6X (Mazda USA). Fin portee de 2023 a 2025. Debut 2017 inchange.',
            ],
            [
                'model_slug' => 'mazda6-gj', 'year_from' => 2012, 'year_to_avant' => 2024, 'year_to' => 2024,
                'sources' => $sources,
                'note' => self::noteCommune().' MANN 02/2013 -> ouvert (2.2 D et 2.5 des 03/2018) ; TecDoc -> 12/2024 ; Mazda USA 2014-2021. Bornes 2012-2024 inchangees.',
            ],
        ];
    }

    /** @return list<string> */
    public static function sources(): array
    {
        return [self::MANN, self::BOSCH_PDF, self::HENGST, self::BLUEPRINT, self::TUTTO, self::MAHLE_PDF];
    }

    public static function noteCommune(): string
    {
        return 'Filtre de rechange achete en Chine ; application deduite de la reference OE KD45-61-J6X / KD4561J6X 9A citee par MANN CU 24 009, Bosch M 5019, Hengst E3903LI, Blue Print ADM52531. Aucune source ne documente ce filtre precis : candidat (aftermarket_crossref, jamais confirme), a verifier par VIN et par mesure (MANN 235 x 214 x 28 mm, Hengst 236 x 214 x 29, Bosch 235 x 213 x 30, Blue Print 223 x 201 x 17). Marche non pose : sources europeennes et asiatiques (TecDoc) ; Mazda USA pour les Etats-Unis.';
    }

    /** @return array<string, int|list<string>> */
    public static function run(): array
    {
        $rapport = [
            'fitments_qualifies' => 0,
            'fitments_deja_qualifies' => 0,
            'bornes_portees' => 0,
            'modeles_absents' => [],
            'piece_trouvee' => 0,
        ];
        if (! self::schemaPret()) {
            return $rapport;
        }
        if (in_array(FitmentEvidence::AFTERMARKET_CROSSREF, FitmentEvidence::SUFFICIENT, true)) {
            throw new RuntimeException('aftermarket_crossref est devenu confirmable : preuves de rechange KD45-61-J6X 9A refusees.');
        }

        return DB::transaction(function () use ($rapport): array {
            $partId = self::piece();
            if ($partId === null) {
                return $rapport;
            }
            $rapport['piece_trouvee'] = 1;

            foreach (self::cibles() as $cible) {
                $modele = self::modele($cible['model_slug'], $rapport);
                if ($modele === null) {
                    continue;
                }
                foreach (self::lignes($partId, $modele, $cible) as $ligne) {
                    if (self::dejaQualifiee($ligne, $cible)) {
                        $rapport['fitments_deja_qualifies']++;

                        continue;
                    }
                    if (! self::saisieIntacte($ligne, $cible)) {
                        continue;
                    }
                    $patch = [
                        'evidence_level' => FitmentEvidence::AFTERMARKET_CROSSREF,
                        'evidence_sources' => self::json($cible['sources']),
                        'notes' => $cible['note'],
                        'updated_at' => now(),
                    ];
                    if (! self::memeValeur($ligne->year_to, $cible['year_to'])) {
                        $patch['year_to'] = $cible['year_to'];
                        $rapport['bornes_portees']++;
                    }
                    DB::table('part_fitments')->where('id', $ligne->id)->update($patch);
                    $rapport['fitments_qualifies']++;
                }
            }
            $rapport['modeles_absents'] = array_values(array_unique($rapport['modeles_absents']));

            return $rapport;
        });
    }

    /** @return array<string, int> */
    public static function rollback(): array
    {
        $rapport = ['fitments_retablis' => 0, 'bornes_retablies' => 0];
        if (! self::schemaPret()) {
            return $rapport;
        }

        return DB::transaction(function () use ($rapport): array {
            $partId = self::piece();
            if ($partId === null) {
                return $rapport;
            }
            $absents = [];
            foreach (self::cibles() as $cible) {
                $modele = self::modele($cible['model_slug'], $absents);
                if ($modele === null) {
                    continue;
                }
                foreach (self::lignes($partId, $modele, $cible) as $ligne) {
                    if (! self::dejaQualifiee($ligne, $cible)) {
                        continue;
                    }
                    $patch = [
                        'evidence_level' => null,
                        'evidence_sources' => null,
                        'notes' => null,
                        'updated_at' => now(),
                    ];
                    if ($cible['year_to'] !== $cible['year_to_avant']) {
                        $patch['year_to'] = $cible['year_to_avant'];
                        $rapport['bornes_retablies']++;
                    }
                    DB::table('part_fitments')->where('id', $ligne->id)->update($patch);
                    $rapport['fitments_retablis']++;
                }
            }

            return $rapport;
        });
    }

    private static function schemaPret(): bool
    {
        return Schema::hasTable('part_fitments') && Schema::hasTable('part_categories') && Schema::hasColumns('part_fitments', [
            'evidence_level', 'evidence_sources', 'market_codes', 'month_from', 'month_to',
            'chassis_code', 'chassis_restricted', 'verified_by_id', 'verified_on', 'position',
        ]);
    }

    /**
     * L'unique article plateforme non supprimé portant le SKU, rangé dans
     * une catégorie de filtre d'habitacle ; sinon null (rien n'est fait).
     */
    private static function piece(): ?int
    {
        $pieces = DB::table('parts')->where('sku', self::SKU)
            ->whereNull('owner_partner_account_id')
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->limit(2)
            ->get(['id', 'part_category_id']);
        if ($pieces->count() > 1) {
            throw new RuntimeException('Preuves de rechange KD45-61-J6X 9A refusees : plusieurs articles plateforme portent ce SKU.');
        }
        if ($pieces->count() !== 1) {
            return null;
        }
        $piece = $pieces->first();
        $categorie = DB::table('part_categories')->where('id', $piece->part_category_id)->first(['name', 'slug']);
        if ($categorie === null || ! self::estFiltreHabitacle($categorie->name, $categorie->slug)) {
            return null;
        }

        return (int) $piece->id;
    }

    private static function estFiltreHabitacle(?string $nom, ?string $slug): bool
    {
        $slug = mb_strtolower(trim((string) $slug));
        $nom = mb_strtolower(trim((string) $nom));

        return in_array($slug, ['filtre-habitacle', 'filtre-a-air-d-habitacle', 'filtre-d-habitacle'], true)
            || str_contains($nom, 'habitacle');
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
     * Lignes du modèle dont les années sont encore celles de la saisie ou
     * déjà celles visées (ids ignorés : le PUT les recrée).
     *
     * @param  array{year_from: int, year_to_avant: int, year_to: int}  $cible
     * @return iterable<object>
     */
    private static function lignes(int $partId, int $modele, array $cible): iterable
    {
        $annees = array_values(array_unique([$cible['year_to_avant'], $cible['year_to']]));

        return DB::table('part_fitments')->where('part_id', $partId)
            ->where('vehicle_model_id', $modele)
            ->where(function ($q) use ($cible) {
                $q->where('year_from', $cible['year_from'])->orWhereRaw('year_from = ?', [$cible['year_from']]);
            })
            ->whereIn('year_to', $annees)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * La ligne vaut encore exactement l'état saisi (prête à être enrichie),
     * avec la fin d'origine ou déjà portée.
     *
     * @param  array{year_from: int, year_to_avant: int, year_to: int}  $cible
     */
    private static function saisieIntacte(object $ligne, array $cible): bool
    {
        $finConnue = self::memeValeur($ligne->year_to, $cible['year_to_avant'])
            || self::memeValeur($ligne->year_to, $cible['year_to']);

        return $ligne->source === FitmentSource::Declared->value
            && self::estVide($ligne->evidence_level)
            && self::liste($ligne->evidence_sources) === []
            && self::estVide($ligne->notes)
            && self::memeValeur($ligne->year_from, $cible['year_from'])
            && $finConnue
            && self::champsNonTouches($ligne);
    }

    /**
     * La ligne vaut encore exactement ce que `run()` a écrit.
     *
     * @param  array{year_from: int, year_to: int, sources: list<string>, note: string}  $cible
     */
    private static function dejaQualifiee(object $ligne, array $cible): bool
    {
        return $ligne->source === FitmentSource::Declared->value
            && $ligne->evidence_level === FitmentEvidence::AFTERMARKET_CROSSREF
            && self::liste($ligne->evidence_sources) === $cible['sources']
            && $ligne->notes === $cible['note']
            && self::memeValeur($ligne->year_from, $cible['year_from'])
            && self::memeValeur($ligne->year_to, $cible['year_to'])
            && self::champsNonTouches($ligne);
    }

    private static function champsNonTouches(object $ligne): bool
    {
        return self::estVide($ligne->engine_code)
            && $ligne->trim_id === null && $ligne->engine_type_id === null && $ligne->drivetrain_id === null
            && $ligne->position === self::POSITION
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
