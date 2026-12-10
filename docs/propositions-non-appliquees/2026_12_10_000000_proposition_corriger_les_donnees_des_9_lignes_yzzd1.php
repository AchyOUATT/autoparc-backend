<?php

/*
 * PROJET DE MIGRATION — NON APPLIQUÉ, NON EXÉCUTABLE EN L'ÉTAT.
 *
 * Ce fichier vit volontairement dans docs/ et NON dans database/migrations :
 * `php artisan migrate` ne le voit pas. Il accompagne
 * docs/proposition-donnees-yzzd1.md et attend l'accord de Dot (relecteur) puis
 * de l'utilisateur. Pour l'appliquer un jour, il faudra le copier dans
 * database/migrations sous une nouvelle PR, après avoir retiré les champs ou
 * les blocs que Dot n'approuve pas (voir CHAMPS_LIGNES et BLOCS).
 *
 * Ce que fait up() (additif, idempotent, sans id codé en dur, sans email) :
 *  - bloc `lignes` : sur les 9 lignes part_fitments de 90915-YZZD1, ajoute des
 *    liens de montage à evidence_sources (AUCUN lien existant n'est retiré),
 *    corrige les notes, pose les bornes mensuelles étayées et la fin 01/2005
 *    de la GS S160 (JZS160 / 2JZ-GE). Ne touche NI evidence_level, NI source,
 *    NI market_codes, NI chassis_restricted, NI l'article, NI les prix.
 *  - bloc `relations` : requalifie les deux liens 90915-20001 / 90915-20003 →
 *    90915-YZZD1 de « remplacement distributeur » en « supersession
 *    constructeur », preuve des fiches officielles Toyota et Lexus. Aucune
 *    compatibilité n'est copiée : un numéro remplacé ne transmet jamais ses
 *    compatibilités (App\Support\OemFitmentInheritance).
 *
 * Règles de sûreté :
 *  - une ligne n'est écrite que si TOUS les champs actifs valent encore
 *    exactement leur valeur « avant » (tout ou rien par ligne) ; déjà « après »
 *    = rien à faire ; toute autre valeur = ligne ignorée et signalée ;
 *  - down() ne restaure une ligne que si TOUS les champs actifs valent encore
 *    exactement la valeur écrite par up() ;
 *  - la cible se trouve par SKU, slug du modèle, code moteur, châssis et année
 *    de début, jamais par id.
 */

use App\Models\OemNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public const SKU = '90915-YZZD1';

    /** Blocs appliqués. Retirer un bloc pour ne pas le proposer. */
    public const BLOCS = ['lignes', 'relations'];

    /**
     * Champs de part_fitments touchés. Retirer un champ pour ne pas le proposer
     * (par exemple `month_from` et `month_to` si les bornes mensuelles ne sont
     * pas approuvées ; `year_to` ne concerne que la GS S160, id observé 539).
     */
    public const CHAMPS_LIGNES = ['evidence_sources', 'notes', 'year_to', 'month_from', 'month_to'];

    /**
     * Les 9 lignes part_fitments de 90915-YZZD1 (valeurs lues en SELECT sur la production le 10/12/2026).
     * `id_observe` n'est qu'un repère de lecture : la cible est trouvée par la clé stable `cle`, jamais par id.
     *
     * @var list<array<string, mixed>>
     */
    private const LIGNES = [
        [
            'id_observe' => 510,
            'cle' => [
                'model_slug' => 'camry-xv10',
                'engine_code' => '3VZ-FE',
                'chassis_code' => 'VCV10',
                'year_from' => 1991,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Camry V6 3.0 l 3VZ-FE, châssis VCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : VCV10L NAP 09/1991-09/1993 ; catalogue 281450 JPP 06/1991-08/1993. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 des SXV10/VCV10/MCV10 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Le schéma EPC porte l\'ancien numéro : 90915-20001 / 90915-20003 (et 90915-03002) sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne remonte pas avant 1997. Les 3VZ-FE des autres marchés ne sont pas posés. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 1993,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/info',
                ],
                'notes' => 'Camry V6 3.0 l 3VZ-FE, châssis VCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : VCV10L NAP 09/1991-09/1993 ; catalogue 281450 JPP 06/1991-08/1993. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 des SXV10/VCV10/MCV10 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601 ; https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601), pour le VCV10 3VZ-FE : 90915-03002 de 09/1991 (NAP) ou 06/1991 (JPP) à 04/1992 seulement, puis 90915-20001 à partir de 04/1992. Catalogue 281450 (JPP) : https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/info. 90915-03002 et 90915-20001 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Le catalogue PDF Toyota ne remonte pas avant 1997. Les 3VZ-FE des autres marchés ne sont pas posés. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 1993,
                'month_from' => 6,
                'month_to' => 9,
            ],
        ],
        [
            'id_observe' => 511,
            'cle' => [
                'model_slug' => 'camry-xv10',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV10',
                'year_from' => 1993,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Camry V6 3.0 l 1MZ-FE, châssis MCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : MCV10L NAP 09/1993-07/1996 ; catalogue 281450 JPP 08/1993-08/1996. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Le schéma EPC porte l\'ancien numéro : 90915-20001 / 90915-20003 (et 90915-03002) sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 1996,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/info',
                ],
                'notes' => 'Camry V6 3.0 l 1MZ-FE, châssis MCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : MCV10L NAP 09/1993-07/1996 ; catalogue 281450 JPP 08/1993-08/1996. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601 ; https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601), pour le MCV10 1MZ-FE : seul 90915-20001, à partir de 04/1992 ; 90915-03002 ne concerne pas cette ligne (VCV10 3VZ-FE seulement, jusqu\'en 04/1992). Catalogue 281450 (JPP) : https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/info. 90915-20001 figure parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 1996,
                'month_from' => 8,
                'month_to' => 8,
            ],
        ],
        [
            'id_observe' => 518,
            'cle' => [
                'model_slug' => 'rx-xu30',
                'engine_code' => '3MZ-FE',
                'chassis_code' => 'MCU33/MCU38',
                'year_from' => 2003,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html',
                ],
                'notes' => 'Lexus RX 330, 3.3 l V6 3MZ-FE, châssis MCU33/MCU38, marché USA. Période EPC Toyota (catalogue 521420, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info) : MCU33L/MCU38L 02/2003-01/2006 ; catalogue 523410 09/2003-02/2006. EPC Amérique du Nord : 90915-20003 au schéma 15-02 des RX330/350 MCU3# (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html (90915-20003 remplacé par 90915-YZZD1). Le catalogue PDF Toyota ne couvre pas Lexus. La RX 350 (2GR-FE, GSU3#) est exclue. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2006,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/523410/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/523410/info',
                ],
                'notes' => 'Lexus RX 330, 3.3 l V6 3MZ-FE, châssis MCU33/MCU38, marché USA. Période EPC Toyota (catalogue 521420, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info) : MCU33L/MCU38L 02/2003-01/2006 ; catalogue 523410 09/2003-02/2006. EPC Amérique du Nord : 90915-20003 au schéma 15-02 des RX330/350 MCU3# (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html (90915-20003 remplacé par 90915-YZZD1). Au schéma EPC États-Unis, groupe 15601 : 90915-20003 sur le MCU3# 3MZ-FE dès 02/2003 (catalogue 521420 JPP : https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/g/15601) et dès 09/2003 (catalogue 523410 NAP : https://toyota-epc.aftermarketcatalog.com/vehicle/US/523410/g/15601 ; période : https://toyota-epc.aftermarketcatalog.com/vehicle/US/523410/info). 90915-20003 figure parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. Le catalogue PDF Toyota ne couvre pas Lexus. La RX 350 (2GR-FE, GSU3#) est exclue. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2006,
                'month_from' => 2,
                'month_to' => 2,
            ],
        ],
        [
            'id_observe' => 536,
            'cle' => [
                'model_slug' => 'es-xv20',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV20',
                'year_from' => 1996,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info',
                    'https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV20, marchés USA et Général. Période EPC Toyota US (catalogue 284460, https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info) : MCV20L 08/1996-07/2001. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (08/1996-07/1999) puis 90915-20003 (08/1999-) sur le MCV20L-BTPGKA (https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne couvre pas Lexus. Le 2MZ-FE japonais (Windom) n\'est pas couvert : exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2001,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info',
                    'https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/GR/284360/g/15601',
                ],
                'notes' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV20, catalogue EPC États-Unis ; le catalogue « General » (284360 : https://toyota-epc.aftermarketcatalog.com/vehicle/GR/284360/g/15601) donne les mêmes références et les mêmes dates, mais le marché « Général » n\'est pas défini et aucun marché n\'est posé dans market_codes. Période EPC Toyota US (catalogue 284460, https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info) : MCV20L 08/1996-07/2001. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (08/1996-07/1999) puis 90915-20003 (08/1999-) sur le MCV20L-BTPGKA (https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html). 90915-20001 et 90915-20003 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Le catalogue PDF Toyota ne couvre pas Lexus. Le 2MZ-FE japonais (Windom) n\'est pas couvert : exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2001,
                'month_from' => 8,
                'month_to' => 7,
            ],
        ],
        [
            'id_observe' => 537,
            'cle' => [
                'model_slug' => 'es-xv30',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV30',
                'year_from' => 2001,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info',
                    'https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV30, marchés USA et Général. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV30L 07/2001-07/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le MCV30L-BEAGKA (https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2003,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info',
                    'https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/GR/282370/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/GR/282370/info',
                ],
                'notes' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV30, catalogue EPC États-Unis ; le catalogue « General » (282370 : https://toyota-epc.aftermarketcatalog.com/vehicle/GR/282370/g/15601) donne 90915-20003 dès 07/2001 pour le MCV30 mais prolonge ce châssis jusqu\'en 03/2006 (onglet « Model variants », https://toyota-epc.aftermarketcatalog.com/vehicle/GR/282370/info) : la borne de fin 2003 reste celle du catalogue États-Unis (MCV30L 07/2003) et aucune borne de fin mensuelle n\'est posée. Le marché « Général » n\'est pas défini et aucun marché n\'est posé dans market_codes. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV30L 07/2001-07/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le MCV30L-BEAGKA (https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html). 90915-20001 et 90915-20003 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2003,
                'month_from' => 7,
                'month_to' => null,
            ],
        ],
        [
            'id_observe' => 538,
            'cle' => [
                'model_slug' => 'es-xv30',
                'engine_code' => '3MZ-FE',
                'chassis_code' => 'MCV31',
                'year_from' => 2003,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html',
                ],
                'notes' => 'Lexus ES 330 V6 3.3 l 3MZ-FE, châssis MCV31, marché USA. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV31L 07/2003-03/2006. Filtre au schéma 15-02 de l\'EPC : 90915-20003 pour ES300/330 MCV3# 07/2001-02/2006 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; MCV31L-BEAGKA, https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2006,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/g/15601',
                ],
                'notes' => 'Lexus ES 330 V6 3.3 l 3MZ-FE, châssis MCV31, marché USA. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV31L 07/2003-03/2006. Filtre au schéma 15-02 de l\'EPC : 90915-20003 pour ES300/330 MCV3# 07/2001-02/2006 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; MCV31L-BEAGKA, https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html. Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/g/15601) : 90915-20003 sur le MCV31 3MZ-FE de 07/2003 à 06/2004, puis sans fin de ligne (« Current »). 90915-20003 figure parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2006,
                'month_from' => 7,
                'month_to' => 3,
            ],
        ],
        [
            'id_observe' => 539,
            'cle' => [
                'model_slug' => 'gs-s160',
                'engine_code' => '2JZ-GE',
                'chassis_code' => 'JZS160',
                'year_from' => 1997,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info',
                    'https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html',
                    'https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Lexus GS 300 3.0 l 2JZ-GE, châssis JZS160, marchés USA et Général. Période EPC Toyota US (catalogue 332490, https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info) : JZS160L 08/1997-12/2004. Filtre au schéma 15-02 de l\'EPC : 90915-20001 au groupe « (9708- ) 2JZGE » du JZS160L-BEAQFA (https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html) ; 90915-20003 pour JZS160 au marché Général (https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le millésime 2005 a été fabriqué jusqu\'en 12/2004. Les V8 GS 400 / 430 (UZS16#) et le 2JZ-GTE de l\'Aristo japonaise sont exclus. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2004,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info',
                    'https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html',
                    'https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/g/15601',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/GR/332290/g/15601',
                ],
                'notes' => 'Lexus GS 300 3.0 l 2JZ-GE, châssis JZS160, catalogue EPC États-Unis ; le catalogue « General » (332290 : https://toyota-epc.aftermarketcatalog.com/vehicle/GR/332290/g/15601) donne les mêmes lignes et les mêmes dates, mais le marché « Général » n\'est pas défini et aucun marché n\'est posé dans market_codes. Période EPC Toyota US (catalogue 332490, https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info) : JZS160L 08/1997-01/2005 (onglet « Model variants » du catalogue États-Unis, relu le 10/12/2026 ; la valeur 12/2004 écrite auparavant n\'a pas de source retrouvée). Filtre au schéma 15-02 de l\'EPC : 90915-20001 au groupe « (9708- ) 2JZGE » du JZS160L-BEAQFA (https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html) ; 90915-20003 pour JZS160 au marché Général (https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003). 90915-20001 et 90915-20003 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/g/15601) : 90915-20001 sur le JZS160 2JZ-GE de 08/1997 à 08/1999, puis 90915-20003 de 08/1999 à 01/2005 (ligne « Superseded / ended 2005-01 »). 01/2005 est à la fois la fin de production du JZS160L et la fin d\'application de 90915-20003 sur JZS160 / 2JZ-GE, aux États-Unis comme au catalogue General ; rien n\'est établi au-delà de 01/2005 et la borne ne vaut que pour cette ligne (JZS160, 2JZ-GE). Les V8 GS 400 / 430 (UZS16#) et le 2JZ-GTE de l\'Aristo japonaise sont exclus. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2005,
                'month_from' => 8,
                'month_to' => 1,
            ],
        ],
        [
            'id_observe' => 540,
            'cle' => [
                'model_slug' => 'is-xe10',
                'engine_code' => '2JZ-GE',
                'chassis_code' => 'JCE10',
                'year_from' => 2000,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info',
                    'https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Lexus IS 300 3.0 l 2JZ-GE, châssis JCE10, marché USA. Période EPC Toyota US (catalogue 242410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info) : JCE10L 05/2000-07/2005. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le JCE10L-AEAVFA (https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html) et pour IS300 JCE10 05/2000-06/2005 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. L\'IS 200 (GXE10, 1G-FE) est exclu. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2005,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info',
                    'https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html',
                    'https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/g/15601',
                ],
                'notes' => 'Lexus IS 300 3.0 l 2JZ-GE, châssis JCE10, marché USA. Période EPC Toyota US (catalogue 242410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info) : JCE10L 05/2000-07/2005. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le JCE10L-AEAVFA (https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html) et pour IS300 JCE10 05/2000-06/2005 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003). 90915-20001 et 90915-20003 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. L\'IS 200 (GXE10, 1G-FE) est exclu. Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/g/15601) : 90915-20003 sur le JCE10 2JZ-GE dès 05/2000. La fin du JCE10 est 07/2005 au catalogue 242410 (onglet « Model variants »), contre 06/2005 dans la recherche inverse toyodiy citée plus haut (non relue le 10/12/2026) : la borne mensuelle retient la plus tardive. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2005,
                'month_from' => 5,
                'month_to' => 7,
            ],
        ],
        [
            'id_observe' => 541,
            'cle' => [
                'model_slug' => 'rx-xu10',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCU10/MCU15',
                'year_from' => 1998,
            ],
            'avant' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info',
                    'https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                ],
                'notes' => 'Lexus RX 300 V6 3.0 l 1MZ-FE, châssis MCU10 (traction) / MCU15 (intégrale), marché USA. Période EPC Toyota US (catalogue 521410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info) : MCU10L/MCU15L 01/1998-02/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (01/1998-07/1999) puis 90915-20003 (08/1999-) sur le MCU10L-AWPGKA (https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Les 4 cylindres du Harrier japonais ne sont pas couverts. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2003,
                'month_from' => null,
                'month_to' => null,
            ],
            'apres' => [
                'evidence_sources' => [
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info',
                    'https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html',
                    'https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html',
                    'https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/g/15601',
                ],
                'notes' => 'Lexus RX 300 V6 3.0 l 1MZ-FE, châssis MCU10 (traction) / MCU15 (intégrale), marché USA. Période EPC Toyota US (catalogue 521410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info) : MCU10L/MCU15L 01/1998-02/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (01/1998-07/1999) puis 90915-20003 (08/1999-) sur le MCU10L-AWPGKA (https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html). 90915-20001 et 90915-20003 figurent parmi les « Previous Version(s) » de 90915-YZZD1 sur les fiches officielles Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) et Lexus (https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html), lues le 10/12/2026 ; ces fiches ne listent aucun véhicule : elles documentent le lien entre références, pas le montage sur ce châssis. La page toyotapartsdeal.com « 4runner » (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html) ne liste que des 4Runner : elle atteste le remplacement des références, pas un montage Camry ou Lexus. Les 4 cylindres du Harrier japonais ne sont pas couverts. Au schéma EPC États-Unis, groupe 15601 (https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/g/15601), MCU1# 1MZ-FE : 90915-20001 de 01/1998 à 08/1999, puis 90915-20003 dès 08/1999. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
                'year_to' => 2003,
                'month_from' => null,
                'month_to' => 2,
            ],
        ],
    ];

    /**
     * Les deux liens de remplacement distributeur (valeurs lues en SELECT sur la production le 10/12/2026).
     *
     * @var list<array<string, mixed>>
     */
    private const RELATIONS = [
        [
            'de' => '90915-20001',
            'vers' => '90915-YZZD1',
            'avant' => [
                'kind' => 'distributor_replacement',
                'evidence_level' => 'dealer_catalog',
                'sources' => [
                    'https://www.toyotapartsdeal.com/oem/toyota~filter~sub~assy~oil~90915-20001.html',
                    'https://www.toyotapartsdeal.com/parts-list/2006-toyota-highlander-jpp_hybrid/engine_fuel_tool/oil_filter.html',
                    'https://www.toyotapartsnow.com/oem/toyota~filter-oil~90915-yzzd1',
                    'https://parts.frontiertoyota.com/oem-parts/toyota-oil-filter-90915yzzd1',
                    'https://toyotaparts.nucar.com/parts/toyota-oil-filter-90915yzzd1',
                ],
                'source_note' => 'Absent de la fiche officielle Toyota ; remplacement déclaré par les catalogues de distribution Toyota.',
                'verified_on' => '2026-11-26',
            ],
            'apres' => [
                'kind' => 'manufacturer_supersession',
                'evidence_level' => 'manufacturer_official',
                'sources' => [
                    'https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1',
                    'https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html',
                    'https://www.toyotapartsdeal.com/oem/toyota~filter~sub~assy~oil~90915-20001.html',
                    'https://www.toyotapartsdeal.com/parts-list/2006-toyota-highlander-jpp_hybrid/engine_fuel_tool/oil_filter.html',
                    'https://www.toyotapartsnow.com/oem/toyota~filter-oil~90915-yzzd1',
                    'https://parts.frontiertoyota.com/oem-parts/toyota-oil-filter-90915yzzd1',
                    'https://toyotaparts.nucar.com/parts/toyota-oil-filter-90915yzzd1',
                ],
                'source_note' => 'Nommé « Previous Version » par la fiche officielle Toyota et par parts.lexus.com (pages lues le 10/12/2026 ; ces fiches ne listent aucun véhicule). Remplacement aussi déclaré par des catalogues de distribution Toyota (sources suivantes).',
                'verified_on' => '2026-12-10',
            ],
        ],
        [
            'de' => '90915-20003',
            'vers' => '90915-YZZD1',
            'avant' => [
                'kind' => 'distributor_replacement',
                'evidence_level' => 'dealer_catalog',
                'sources' => [
                    'https://www.toyotapartsdeal.com/oem/toyota~filter~sub~assy~oil~90915-20001.html',
                    'https://www.toyotapartsdeal.com/parts-list/2006-toyota-highlander-jpp_hybrid/engine_fuel_tool/oil_filter.html',
                    'https://www.toyotapartsnow.com/oem/toyota~filter-oil~90915-yzzd1',
                    'https://parts.frontiertoyota.com/oem-parts/toyota-oil-filter-90915yzzd1',
                    'https://toyotaparts.nucar.com/parts/toyota-oil-filter-90915yzzd1',
                ],
                'source_note' => 'Absent de la fiche officielle Toyota ; remplacement déclaré par les catalogues de distribution Toyota.',
                'verified_on' => '2026-11-26',
            ],
            'apres' => [
                'kind' => 'manufacturer_supersession',
                'evidence_level' => 'manufacturer_official',
                'sources' => [
                    'https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1',
                    'https://parts.lexus.com/p/Lexus_2007_RX-400h/Engine-Oil-Filter/69396229/90915YZZD1.html',
                    'https://www.toyotapartsdeal.com/oem/toyota~filter~sub~assy~oil~90915-20001.html',
                    'https://www.toyotapartsdeal.com/parts-list/2006-toyota-highlander-jpp_hybrid/engine_fuel_tool/oil_filter.html',
                    'https://www.toyotapartsnow.com/oem/toyota~filter-oil~90915-yzzd1',
                    'https://parts.frontiertoyota.com/oem-parts/toyota-oil-filter-90915yzzd1',
                    'https://toyotaparts.nucar.com/parts/toyota-oil-filter-90915yzzd1',
                ],
                'source_note' => 'Nommé « Previous Version » par la fiche officielle Toyota et par parts.lexus.com (pages lues le 10/12/2026 ; ces fiches ne listent aucun véhicule). Remplacement aussi déclaré par des catalogues de distribution Toyota (sources suivantes).',
                'verified_on' => '2026-12-10',
            ],
        ],
    ];

    public function up(): void
    {
        $this->appliquer();
    }

    public function down(): void
    {
        $this->annuler();
    }

    /** @return array<string, mixed> */
    public function appliquer(): array
    {
        return DB::transaction(fn () => $this->parcourir('avant', 'apres'));
    }

    /** @return array<string, mixed> */
    public function annuler(): array
    {
        return DB::transaction(fn () => $this->parcourir('apres', 'avant'));
    }

    /**
     * Écrit `$vers` sur chaque cible qui vaut exactement `$depuis`.
     *
     * @return array{lignes_ecrites: int, lignes_deja_a_jour: int, lignes_ignorees: list<string>, relations_ecrites: int, relations_deja_a_jour: int, relations_ignorees: list<string>}
     */
    private function parcourir(string $depuis, string $vers): array
    {
        $rapport = [
            'lignes_ecrites' => 0, 'lignes_deja_a_jour' => 0, 'lignes_ignorees' => [],
            'relations_ecrites' => 0, 'relations_deja_a_jour' => 0, 'relations_ignorees' => [],
        ];

        if (in_array('lignes', self::BLOCS, true)) {
            $this->parcourirLesLignes($depuis, $vers, $rapport);
        }
        if (in_array('relations', self::BLOCS, true)) {
            $this->parcourirLesRelations($depuis, $vers, $rapport);
        }

        return $rapport;
    }

    /** @param array<string, mixed> $rapport */
    private function parcourirLesLignes(string $depuis, string $vers, array &$rapport): void
    {
        if (! Schema::hasTable('part_fitments') || ! Schema::hasColumn('part_fitments', 'evidence_sources')) {
            return;
        }
        $parts = DB::table('parts')->where('sku', self::SKU)->whereNull('owner_partner_account_id')->whereNull('deleted_at')->limit(2)->get();
        if ($parts->count() !== 1) {
            return;
        }
        $partId = (int) $parts->first()->id;

        foreach (self::LIGNES as $ligne) {
            $cle = $ligne['cle'];
            $modeleId = DB::table('vehicle_models')->where('slug', $cle['model_slug'])->value('id');
            $etiquette = $cle['model_slug'].' '.$cle['engine_code'].' '.$cle['chassis_code'].' '.$cle['year_from'];
            if ($modeleId === null) {
                $rapport['lignes_ignorees'][] = $etiquette.' (modèle absent)';

                continue;
            }
            $cibles = DB::table('part_fitments')->where([
                'part_id' => $partId, 'vehicle_model_id' => $modeleId, 'source' => 'declared',
                'engine_code' => $cle['engine_code'], 'chassis_code' => $cle['chassis_code'], 'year_from' => $cle['year_from'],
            ])->lockForUpdate()->limit(2)->get();
            if ($cibles->count() !== 1) {
                $rapport['lignes_ignorees'][] = $etiquette.' (ligne absente ou ambiguë)';

                continue;
            }
            $actuelle = $cibles->first();

            if ($this->ligneVaut($actuelle, $ligne[$vers])) {
                $rapport['lignes_deja_a_jour']++;

                continue;
            }
            if (! $this->ligneVaut($actuelle, $ligne[$depuis])) {
                $rapport['lignes_ignorees'][] = $etiquette.' (valeur différente de la valeur attendue)';

                continue;
            }

            $patch = ['updated_at' => now()];
            foreach (self::CHAMPS_LIGNES as $champ) {
                $valeur = $ligne[$vers][$champ];
                $patch[$champ] = $champ === 'evidence_sources' ? json_encode($valeur) : $valeur;
            }
            DB::table('part_fitments')->where('id', $actuelle->id)->update($patch);
            $rapport['lignes_ecrites']++;
        }
    }

    /** @param array<string, mixed> $attendu */
    private function ligneVaut(object $ligne, array $attendu): bool
    {
        foreach (self::CHAMPS_LIGNES as $champ) {
            $courant = $ligne->{$champ} ?? null;
            $voulu = $attendu[$champ];
            if ($champ === 'evidence_sources') {
                $courant = is_string($courant) ? json_decode($courant, true) : $courant;
                if (! is_array($courant) || array_values($courant) !== $voulu) {
                    return false;
                }

                continue;
            }
            if ($champ === 'notes') {
                if ($courant !== $voulu) {
                    return false;
                }

                continue;
            }
            if (($courant === null ? null : (int) $courant) !== $voulu) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $rapport */
    private function parcourirLesRelations(string $depuis, string $vers, array &$rapport): void
    {
        if (! Schema::hasTable('oem_number_relations')) {
            return;
        }

        foreach (self::RELATIONS as $relation) {
            $de = $this->numero($relation['de']);
            $a = $this->numero($relation['vers']);
            if ($de === null || $a === null) {
                $rapport['relations_ignorees'][] = $relation['de'].' (numéro absent)';

                continue;
            }
            $lignes = DB::table('oem_number_relations')->where('from_oem_number_id', $de)->where('to_oem_number_id', $a)->lockForUpdate()->get();
            // Une seule relation par couple et par nature (contrainte d'unicité) ; deux natures = état inattendu.
            if ($lignes->count() !== 1) {
                $rapport['relations_ignorees'][] = $relation['de'].' (relation absente ou ambiguë)';

                continue;
            }
            $actuelle = $lignes->first();

            if ($this->relationVaut($actuelle, $relation[$vers])) {
                $rapport['relations_deja_a_jour']++;

                continue;
            }
            if (! $this->relationVaut($actuelle, $relation[$depuis])) {
                $rapport['relations_ignorees'][] = $relation['de'].' (valeur différente de la valeur attendue)';

                continue;
            }

            $valeur = $relation[$vers];
            DB::table('oem_number_relations')->where('id', $actuelle->id)->update([
                'kind' => $valeur['kind'],
                'evidence_level' => $valeur['evidence_level'],
                'sources' => json_encode($valeur['sources']),
                'source_note' => $valeur['source_note'],
                'verified_on' => $valeur['verified_on'],
                'updated_at' => now(),
            ]);
            $rapport['relations_ecrites']++;
        }
    }

    private function numero(string $numero): ?int
    {
        $id = DB::table('oem_numbers')->where('normalized_number', OemNumber::normalize($numero))->whereNull('brand_id')->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @param array<string, mixed> $attendu */
    private function relationVaut(object $relation, array $attendu): bool
    {
        $sources = is_string($relation->sources) ? json_decode($relation->sources, true) : $relation->sources;

        return $relation->kind === $attendu['kind']
            && $relation->evidence_level === $attendu['evidence_level']
            && is_array($sources) && array_values($sources) === $attendu['sources']
            && $relation->source_note === $attendu['source_note']
            && substr((string) $relation->verified_on, 0, 10) === $attendu['verified_on'];
    }
};
