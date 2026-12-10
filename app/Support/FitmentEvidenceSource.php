<?php

namespace App\Support;

/**
 * Classe un document cité en preuve d'une COMPATIBILITÉ (une URL de
 * `evidence_sources`) selon trois axes distincts :
 *
 *  - son ORIGINE : qui le publie (constructeur, concessionnaire,
 *    équipementier, autorité réglementaire, base communautaire, distributeur) ;
 *  - sa NATURE : ce qu'il est (catalogue de pièces, guide d'application,
 *    bulletin technique, rappel, homologation, fiche produit…) ;
 *  - sa CAPACITÉ à démontrer qu'une pièce va sur un véhicule :
 *      can_prove     : document de la marque ou de son réseau dont l'objet est
 *                      précisément de dire quelle pièce va sur quel véhicule ;
 *      supports_only : indice (équipementier, distributeur, base
 *                      communautaire) : il peut orienter, jamais confirmer seul ;
 *      cannot_prove  : document réglementaire (bulletin technique ou rappel
 *                      publié par une autorité, décodeur VIN, consommation,
 *                      homologation, immatriculations) : son objet n'est pas
 *                      l'application d'une pièce, même quand il cite une
 *                      référence constructeur.
 *
 * La capacité ne REMPLACE PAS le niveau de preuve (`evidence_level`), qui reste
 * la classification actuelle et reste exigé (voir FitmentEvidence) : elle
 * empêche seulement qu'une ligne soit confirmée quand AUCUN de ses documents
 * n'est capable de le faire.
 *
 * La capacité vient de l'ORIGINE seulement : la `nature` est renseignée à titre
 * d'information et n'entre PAS encore dans la décision. Le garde-fou filtre
 * donc des hôtes connus ; il n'établit pas que la page citée documente
 * réellement le montage.
 *
 * Un domaine absent de la table n'est pas classé (`unclassified`) et ne
 * confirme PAS. Les lignes existantes dont aucune source n'est capable de
 * prouver ne sont conservées que par PreuvesHistoriques : une exception
 * attachée à des PREUVES IDENTIFIÉES (empreinte de la ligne entière), pas à un
 * domaine. Classer un domaine est une décision humaine documentée, jamais une
 * déduction.
 *
 * Règle de correspondance : l'hôte de l'URL est égal au domaine de l'entrée ou
 * en est un sous-domaine ; un préfixe de chemin, s'il est donné, affine la
 * nature. L'entrée la plus précise (domaine le plus long, puis chemin le plus
 * long) l'emporte.
 */
final class FitmentEvidenceSource
{
    // ── Origine ──────────────────────────────────────────────────────────
    public const ORIGIN_MANUFACTURER = 'manufacturer';

    public const ORIGIN_DEALER = 'dealer';

    public const ORIGIN_SUPPLIER = 'supplier';            // équipementier, fabricant de pièces

    public const ORIGIN_REGULATOR = 'regulator';          // autorité ou portail public

    public const ORIGIN_COMMUNITY = 'community';          // base communautaire

    public const ORIGIN_DISTRIBUTOR = 'distributor';      // revendeur, boutique

    public const ORIGIN_THIRD_PARTY_EPC = 'third_party_epc'; // reproduction d'un EPC par un tiers

    // ── Nature ───────────────────────────────────────────────────────────
    public const NATURE_EPC = 'epc';

    public const NATURE_PARTS_CATALOG = 'parts_catalog';

    public const NATURE_APPLICATION_GUIDE = 'application_guide';

    public const NATURE_PRODUCT_SHEET = 'product_sheet';

    public const NATURE_TECHNICAL_BULLETIN = 'technical_bulletin';

    public const NATURE_RECALL = 'recall';

    public const NATURE_COMPLAINT = 'complaint';

    public const NATURE_DEFECT_INVESTIGATION = 'defect_investigation';

    public const NATURE_VIN_DECODER = 'vin_decoder';

    public const NATURE_FUEL_ECONOMY = 'fuel_economy';

    public const NATURE_TYPE_APPROVAL = 'type_approval';

    public const NATURE_REGISTRATION_DATA = 'registration_data';

    public const NATURE_EMISSIONS_MONITORING = 'emissions_monitoring';

    public const NATURE_REGULATORY_DATA = 'regulatory_data';

    public const NATURE_ENCYCLOPEDIA = 'encyclopedia';

    // ── Capacité ─────────────────────────────────────────────────────────
    public const CAN_PROVE = 'can_prove';

    public const SUPPORTS_ONLY = 'supports_only';

    public const CANNOT_PROVE = 'cannot_prove';

    public const UNCLASSIFIED = 'unclassified';

    /** Capacité de chaque origine : une seule source de vérité. */
    public const CAPACITY_BY_ORIGIN = [
        self::ORIGIN_MANUFACTURER => self::CAN_PROVE,
        self::ORIGIN_DEALER => self::CAN_PROVE,
        self::ORIGIN_SUPPLIER => self::SUPPORTS_ONLY,
        self::ORIGIN_DISTRIBUTOR => self::SUPPORTS_ONLY,
        self::ORIGIN_COMMUNITY => self::SUPPORTS_ONLY,
        // Une reproduction tierce d'EPC reprend le contenu du constructeur
        // mais n'en émane pas : appui, jamais suffisante seule pour une
        // confirmation nouvelle (avis Dot, PR #58).
        self::ORIGIN_THIRD_PARTY_EPC => self::SUPPORTS_ONLY,
        self::ORIGIN_REGULATOR => self::CANNOT_PROVE,
    ];

    /**
     * Table des domaines classés : [domaine, préfixe de chemin|null, origine,
     * nature, éditeur]. Chaque entrée correspond à un site relu ; ne pas en
     * ajouter par analogie de nom.
     *
     * Volontairement NON classées (et donc sans capacité) : les boutiques en
     * ligne dont l'exploitant (concessionnaire ou non) n'a pas été vérifié
     * (toyotapartsdeal.com, lexuspartsnow.com, toyotapartsnow.com…). Les
     * lignes existantes qui reposent sur elles relèvent de PreuvesHistoriques,
     * pas d'une tolérance par domaine.
     *
     * @var list<array{0: string, 1: ?string, 2: string, 3: string, 4: string}>
     */
    public const DOMAINS = [
        // Autorités et portails publics : jamais une preuve de compatibilité.
        ['nhtsa.gov', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/tsbs/', self::ORIGIN_REGULATOR, self::NATURE_TECHNICAL_BULLETIN, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/ffdd/tsbs/', self::ORIGIN_REGULATOR, self::NATURE_TECHNICAL_BULLETIN, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/rcl/', self::ORIGIN_REGULATOR, self::NATURE_RECALL, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/ffdd/rcl/', self::ORIGIN_REGULATOR, self::NATURE_RECALL, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/recalls', self::ORIGIN_REGULATOR, self::NATURE_RECALL, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/ffdd/cmpl/', self::ORIGIN_REGULATOR, self::NATURE_COMPLAINT, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/inv/', self::ORIGIN_REGULATOR, self::NATURE_DEFECT_INVESTIGATION, 'NHTSA (États-Unis)'],
        ['nhtsa.gov', '/odi/ffdd/inv/', self::ORIGIN_REGULATOR, self::NATURE_DEFECT_INVESTIGATION, 'NHTSA (États-Unis)'],
        ['nhtsa.dot.gov', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'NHTSA (États-Unis)'],
        ['vpic.nhtsa.dot.gov', null, self::ORIGIN_REGULATOR, self::NATURE_VIN_DECODER, 'NHTSA vPIC (États-Unis)'],
        ['fueleconomy.gov', null, self::ORIGIN_REGULATOR, self::NATURE_FUEL_ECONOMY, 'EPA / DOE (États-Unis)'],
        ['epa.gov', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'EPA (États-Unis)'],
        ['ademe.fr', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'ADEME (France)'],
        ['data.gouv.fr', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'data.gouv.fr (France)'],
        ['rdw.nl', null, self::ORIGIN_REGULATOR, self::NATURE_REGISTRATION_DATA, 'RDW (Pays-Bas)'],
        ['traficom.fi', null, self::ORIGIN_REGULATOR, self::NATURE_REGISTRATION_DATA, 'Traficom (Finlande)'],
        ['astra.admin.ch', null, self::ORIGIN_REGULATOR, self::NATURE_TYPE_APPROVAL, 'OFROU / ASTRA (Suisse)'],
        ['vehicle-certification-agency.gov.uk', null, self::ORIGIN_REGULATOR, self::NATURE_TYPE_APPROVAL, 'VCA (Royaume-Uni)'],
        ['carfueldata.vehicle-certification-agency.gov.uk', null, self::ORIGIN_REGULATOR, self::NATURE_FUEL_ECONOMY, 'VCA (Royaume-Uni)'],
        ['eea.europa.eu', null, self::ORIGIN_REGULATOR, self::NATURE_EMISSIONS_MONITORING, 'Agence européenne pour l\'environnement'],
        ['data.europa.eu', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'data.europa.eu (UE)'],
        ['mlit.go.jp', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'MLIT (Japon)'],
        ['data.go.kr', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'data.go.kr (Corée)'],
        ['greenvehicleguide.gov.au', null, self::ORIGIN_REGULATOR, self::NATURE_FUEL_ECONOMY, 'Green Vehicle Guide (Australie)'],
        ['ecosticker.go.th', null, self::ORIGIN_REGULATOR, self::NATURE_FUEL_ECONOMY, 'ECO Sticker, OIE (Thaïlande)'],
        ['saso.gov.sa', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'SASO (Arabie saoudite)'],
        ['infrastructure.gov.au', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'ROVER, Department of Infrastructure (Australie)'],
        ['miit-eidc.org.cn', null, self::ORIGIN_REGULATOR, self::NATURE_REGULATORY_DATA, 'MIIT EIDC (Chine)'],
        ['natis.gov.za', null, self::ORIGIN_REGULATOR, self::NATURE_REGISTRATION_DATA, 'eNaTIS (Afrique du Sud)'],

        // Bases communautaires : indices seulement.
        ['wikipedia.org', null, self::ORIGIN_COMMUNITY, self::NATURE_ENCYCLOPEDIA, 'Wikipédia'],
        ['wikidata.org', null, self::ORIGIN_COMMUNITY, self::NATURE_ENCYCLOPEDIA, 'Wikidata'],

        // Constructeurs : sites officiels de pièces de la marque.
        ['toyotapartsandservice.com', null, self::ORIGIN_MANUFACTURER, self::NATURE_APPLICATION_GUIDE, 'Toyota Motor North America'],
        ['autoparts.toyota.com', null, self::ORIGIN_MANUFACTURER, self::NATURE_PARTS_CATALOG, 'Toyota Motor North America'],
        ['parts.lexus.com', null, self::ORIGIN_MANUFACTURER, self::NATURE_PARTS_CATALOG, 'Lexus (Toyota Motor North America)'],
        ['parts.mazdausa.com', null, self::ORIGIN_MANUFACTURER, self::NATURE_PARTS_CATALOG, 'Mazda North American Operations'],

        // Concessionnaires de la marque.
        ['parts.markmazdascottsdale.com', null, self::ORIGIN_DEALER, self::NATURE_PARTS_CATALOG, 'Mark Mazda Scottsdale (concessionnaire Mazda)'],
        ['parts.bobpenkhusmazda.com', null, self::ORIGIN_DEALER, self::NATURE_PARTS_CATALOG, 'Bob Penkhus Mazda (concessionnaire Mazda)'],
        ['nunawadingtoyotaparts.com.au', null, self::ORIGIN_DEALER, self::NATURE_PARTS_CATALOG, 'Nunawading Toyota (concessionnaire Toyota)'],

        // Équipementiers et fabricants de pièces : correspondances de rechange.
        ['tb-filter.toyota-boshoku.com', null, self::ORIGIN_SUPPLIER, self::NATURE_APPLICATION_GUIDE, 'Toyota Boshoku'],
        ['mann-filter.com', null, self::ORIGIN_SUPPLIER, self::NATURE_PRODUCT_SHEET, 'MANN-FILTER'],
        ['mahle-aftermarket.com', null, self::ORIGIN_SUPPLIER, self::NATURE_APPLICATION_GUIDE, 'MAHLE Aftermarket'],
        ['cusco.co.jp', null, self::ORIGIN_SUPPLIER, self::NATURE_APPLICATION_GUIDE, 'CUSCO'],

        // Reproductions d'EPC par des tiers : appui seulement.
        ['toyota-epc.aftermarketcatalog.com', null, self::ORIGIN_THIRD_PARTY_EPC, self::NATURE_EPC, 'Reproduction tierce de l\'EPC Toyota'],
        ['toyodiy.com', null, self::ORIGIN_THIRD_PARTY_EPC, self::NATURE_EPC, 'Reproduction tierce de l\'EPC Toyota'],
        ['japan-parts.eu', null, self::ORIGIN_THIRD_PARTY_EPC, self::NATURE_EPC, 'Reproduction tierce d\'EPC'],

        // Distributeurs et boutiques en ligne.
        ['partoso.com', null, self::ORIGIN_DISTRIBUTOR, self::NATURE_PRODUCT_SHEET, 'Partoso'],
        ['autovaux.co.uk', null, self::ORIGIN_DISTRIBUTOR, self::NATURE_PRODUCT_SHEET, 'Autovaux'],
        ['tutto-parts.com', null, self::ORIGIN_DISTRIBUTOR, self::NATURE_PRODUCT_SHEET, 'Tutto Parts'],
        ['allfourx4.com.au', null, self::ORIGIN_DISTRIBUTOR, self::NATURE_PRODUCT_SHEET, 'All Four X4'],
        ['milneroffroad.com', null, self::ORIGIN_DISTRIBUTOR, self::NATURE_PRODUCT_SHEET, 'Milner Offroad'],
    ];

    /**
     * Classement d'une URL. `capacity` vaut `unclassified` (et les autres
     * champs null) pour un domaine absent de la table ou une URL illisible.
     *
     * @return array{host: ?string, origin: ?string, nature: ?string, publisher: ?string, capacity: string}
     */
    public static function classify(string $url): array
    {
        $host = self::host($url);
        $vide = ['host' => $host, 'origin' => null, 'nature' => null, 'publisher' => null, 'capacity' => self::UNCLASSIFIED];
        if ($host === null) {
            return $vide;
        }
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?? '/'));

        $meilleure = null;
        $score = [-1, -1];
        foreach (self::DOMAINS as [$domaine, $prefixe, $origine, $nature, $editeur]) {
            if ($host !== $domaine && ! str_ends_with($host, '.'.$domaine)) {
                continue;
            }
            if ($prefixe !== null && ! str_starts_with($path, $prefixe)) {
                continue;
            }
            $s = [strlen($domaine), $prefixe === null ? 0 : strlen($prefixe)];
            if ($s > $score) {
                $score = $s;
                $meilleure = [$origine, $nature, $editeur];
            }
        }
        if ($meilleure === null) {
            // Domaine de fixture des tests uniquement (config/preuves.php,
            // vide en production).
            foreach (self::testDomains() as $domaine) {
                if ($host === $domaine || str_ends_with($host, '.'.$domaine)) {
                    return ['host' => $host, 'origin' => null, 'nature' => null, 'publisher' => null, 'capacity' => self::CAN_PROVE];
                }
            }

            return $vide;
        }

        return [
            'host' => $host,
            'origin' => $meilleure[0],
            'nature' => $meilleure[1],
            'publisher' => $meilleure[2],
            'capacity' => self::CAPACITY_BY_ORIGIN[$meilleure[0]],
        ];
    }

    /**
     * L'URL peut-elle porter une confirmation NOUVELLE ? Oui seulement pour un
     * document capable de prouver (constructeur, concessionnaire). Les preuves
     * historiques identifiées passent par PreuvesHistoriques.
     */
    public static function canSupportConfirmation(string $url): bool
    {
        return self::classify($url)['capacity'] === self::CAN_PROVE;
    }

    /**
     * Domaines de fixture des tests, traités comme capables de prouver
     * (config `preuves.domaines_de_test_capables`, vide en production).
     *
     * @return list<string>
     */
    private static function testDomains(): array
    {
        $extra = function_exists('config') ? (array) config('preuves.domaines_de_test_capables', []) : [];

        return array_map('strtolower', $extra);
    }

    /**
     * URL d'une liste qui peuvent porter une confirmation.
     *
     * @param  list<string>  $urls
     * @return list<string>
     */
    public static function confirmingUrls(array $urls): array
    {
        return array_values(array_filter($urls, fn (string $url) => self::canSupportConfirmation($url)));
    }

    /** Hôte en minuscules, sans point final ; null si l'URL n'en a pas. */
    private static function host(string $url): ?string
    {
        $host = parse_url(trim($url), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }

        return rtrim(strtolower($host), '.');
    }
}
