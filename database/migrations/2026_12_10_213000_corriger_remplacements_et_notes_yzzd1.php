<?php

/**
 * Notes et remplacements OEM seulement. Aucun lien de preuve de montage,
 * aucune borne de production, aucun niveau de montage et aucun marché changé.
 * Les cibles absentes, ambiguës ou dont la valeur a dérivé sont ignorées.
 */

use App\Models\OemNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public const SKU = '90915-YZZD1';

    private const LIGNES = [
        [
            'cle' => [
                'model_slug' => 'camry-xv10',
                'engine_code' => '3VZ-FE',
                'chassis_code' => 'VCV10',
                'year_from' => 1991,
            ],
            'avant' => 'Camry V6 3.0 l 3VZ-FE, châssis VCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : VCV10L NAP 09/1991-09/1993 ; catalogue 281450 JPP 06/1991-08/1993. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 des SXV10/VCV10/MCV10 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Le schéma EPC porte l\'ancien numéro : 90915-20001 / 90915-20003 (et 90915-03002) sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne remonte pas avant 1997. Les 3VZ-FE des autres marchés ne sont pas posés. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Camry V6 3.0 l 3VZ-FE, châssis VCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : VCV10L NAP 09/1991-09/1993 ; catalogue 281450 JPP 06/1991-08/1993. EPC Amérique du Nord : pour VCV10 3VZ-FE, le groupe 15601 donne 90915-03002 du début de la variante (09/1991 NAP ; 06/1991 JPP) jusqu’à 04/1992, puis 90915-20001 (reproductions EPC : https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601 et https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. Le catalogue PDF Toyota ne remonte pas avant 1997. Les 3VZ-FE des autres marchés ne sont pas posés. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'camry-xv10',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV10',
                'year_from' => 1993,
            ],
            'avant' => 'Camry V6 3.0 l 1MZ-FE, châssis MCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : MCV10L NAP 09/1993-07/1996 ; catalogue 281450 JPP 08/1993-08/1996. EPC Amérique du Nord : filtre 90915-20001 / 90915-03002 au schéma 15-02 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20001). Le schéma EPC porte l\'ancien numéro : 90915-20001 / 90915-20003 (et 90915-03002) sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Camry V6 3.0 l 1MZ-FE, châssis MCV10, marché Amérique du Nord (USA). Période EPC Toyota (catalogue 283450, https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/info) : MCV10L NAP 09/1993-07/1996 ; catalogue 281450 JPP 08/1993-08/1996. EPC Amérique du Nord : pour MCV10 1MZ-FE, le groupe 15601 donne 90915-20001 ; 90915-03002 n’est pas retenu pour cette ligne (reproductions EPC : https://toyota-epc.aftermarketcatalog.com/vehicle/US/283450/g/15601 et https://toyota-epc.aftermarketcatalog.com/vehicle/US/281450/g/15601). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. Le 4 cylindres 5S-FE (SXV10) est exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'rx-xu30',
                'engine_code' => '3MZ-FE',
                'chassis_code' => 'MCU33/MCU38',
                'year_from' => 2003,
            ],
            'avant' => 'Lexus RX 330, 3.3 l V6 3MZ-FE, châssis MCU33/MCU38, marché USA. Période EPC Toyota (catalogue 521420, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info) : MCU33L/MCU38L 02/2003-01/2006 ; catalogue 523410 09/2003-02/2006. EPC Amérique du Nord : 90915-20003 au schéma 15-02 des RX330/350 MCU3# (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html (90915-20003 remplacé par 90915-YZZD1). Le catalogue PDF Toyota ne couvre pas Lexus. La RX 350 (2GR-FE, GSU3#) est exclue. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus RX 330, 3.3 l V6 3MZ-FE, châssis MCU33/MCU38, marché USA. Période EPC Toyota (catalogue 521420, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521420/info) : MCU33L/MCU38L 02/2003-01/2006 ; catalogue 523410 09/2003-02/2006. EPC Amérique du Nord : 90915-20003 au schéma 15-02 des RX330/350 MCU3# (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; https://www.lexuspartsnow.com/oem-lexus-rx330-oil_filter.html (90915-20003 remplacé par 90915-YZZD1). La fiche Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) liste 90915-20003 comme ancienne référence de 90915-YZZD1 ; elle ne confirme pas le montage sur cette variante. Le catalogue PDF Toyota ne couvre pas Lexus. La RX 350 (2GR-FE, GSU3#) est exclue. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'es-xv20',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV20',
                'year_from' => 1996,
            ],
            'avant' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV20, marchés USA et Général. Période EPC Toyota US (catalogue 284460, https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info) : MCV20L 08/1996-07/2001. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (08/1996-07/1999) puis 90915-20003 (08/1999-) sur le MCV20L-BTPGKA (https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne couvre pas Lexus. Le 2MZ-FE japonais (Windom) n\'est pas couvert : exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV20, catalogue États-Unis ; « General » est un catalogue, pas un marché établi. Période EPC Toyota US (catalogue 284460, https://toyota-epc.aftermarketcatalog.com/vehicle/US/284460/info) : MCV20L 08/1996-07/2001. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (08/1996-07/1999) puis 90915-20003 (08/1999-) sur le MCV20L-BTPGKA (https://www.toyodiy.com/parts/p_U_2000_LEXUS_ES300_MCV20L-BTPGKA_1502.html). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. Le catalogue PDF Toyota ne couvre pas Lexus. Le 2MZ-FE japonais (Windom) n\'est pas couvert : exclu. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'es-xv30',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCV30',
                'year_from' => 2001,
            ],
            'avant' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV30, marchés USA et Général. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV30L 07/2001-07/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le MCV30L-BEAGKA (https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus ES 300 V6 3.0 l 1MZ-FE, châssis MCV30, catalogue États-Unis ; « General » est un catalogue, pas un marché établi. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV30L 07/2001-07/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le MCV30L-BEAGKA (https://www.toyodiy.com/parts/p_U_2002_LEXUS_ES300~330_MCV30L-BEAGKA_1502.html). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. La fin varie selon le catalogue (États-Unis et General) ; aucune borne structurée n’est modifiée ici. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'es-xv30',
                'engine_code' => '3MZ-FE',
                'chassis_code' => 'MCV31',
                'year_from' => 2003,
            ],
            'avant' => 'Lexus ES 330 V6 3.3 l 3MZ-FE, châssis MCV31, marché USA. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV31L 07/2003-03/2006. Filtre au schéma 15-02 de l\'EPC : 90915-20003 pour ES300/330 MCV3# 07/2001-02/2006 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; MCV31L-BEAGKA, https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus ES 330 V6 3.3 l 3MZ-FE, châssis MCV31, marché USA. Période EPC Toyota US (catalogue 282470, https://toyota-epc.aftermarketcatalog.com/vehicle/US/282470/info) : MCV31L 07/2003-03/2006. Filtre au schéma 15-02 de l\'EPC : 90915-20003 pour ES300/330 MCV3# 07/2001-02/2006 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003) ; MCV31L-BEAGKA, https://www.lexuspartsnow.com/oem-lexus-es330-oil_filter.html. La fiche Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) liste 90915-20003 comme ancienne référence de 90915-YZZD1 ; elle ne confirme pas le montage sur cette variante. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'gs-s160',
                'engine_code' => '2JZ-GE',
                'chassis_code' => 'JZS160',
                'year_from' => 1997,
            ],
            'avant' => 'Lexus GS 300 3.0 l 2JZ-GE, châssis JZS160, marchés USA et Général. Période EPC Toyota US (catalogue 332490, https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info) : JZS160L 08/1997-12/2004. Filtre au schéma 15-02 de l\'EPC : 90915-20001 au groupe « (9708- ) 2JZGE » du JZS160L-BEAQFA (https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html) ; 90915-20003 pour JZS160 au marché Général (https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Le millésime 2005 a été fabriqué jusqu\'en 12/2004. Les V8 GS 400 / 430 (UZS16#) et le 2JZ-GTE de l\'Aristo japonaise sont exclus. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus GS 300 3.0 l 2JZ-GE, châssis JZS160, catalogue États-Unis ; « General » est un catalogue, pas un marché établi. Période EPC Toyota US (catalogue 332490, https://toyota-epc.aftermarketcatalog.com/vehicle/US/332490/info) : JZS160L, début 08/1997 ; les reproductions d’EPC lues donnent un appui jusqu’en 01/2005, sans confirmation constructeur du montage. Filtre au schéma 15-02 de l\'EPC : 90915-20001 au groupe « (9708- ) 2JZGE » du JZS160L-BEAQFA (https://www.toyodiy.com/parts/p_U_199708_LEXUS_GS300~400~430_JZS160L-BEAQFA_1502.html) ; 90915-20003 pour JZS160 au marché Général (https://www.toyodiy.com/parts/xref?mG=on&s=90915-20003). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. La borne structurée est inchangée par cette correction de note. Les V8 GS 400 / 430 (UZS16#) et le 2JZ-GTE de l\'Aristo japonaise sont exclus. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'is-xe10',
                'engine_code' => '2JZ-GE',
                'chassis_code' => 'JCE10',
                'year_from' => 2000,
            ],
            'avant' => 'Lexus IS 300 3.0 l 2JZ-GE, châssis JCE10, marché USA. Période EPC Toyota US (catalogue 242410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info) : JCE10L 05/2000-07/2005. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le JCE10L-AEAVFA (https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html) et pour IS300 JCE10 05/2000-06/2005 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. L\'IS 200 (GXE10, 1G-FE) est exclu. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus IS 300 3.0 l 2JZ-GE, châssis JCE10, marché USA. Période EPC Toyota US (catalogue 242410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/242410/info) : JCE10L 05/2000-07/2005. Filtre au schéma 15-02 de l\'EPC : 90915-20003 sur le JCE10L-AEAVFA (https://www.toyodiy.com/parts/p_U_200403_LEXUS_IS300_JCE10L-AEAVFA_1502.html) et pour IS300 JCE10 05/2000-06/2005 (https://www.toyodiy.com/parts/xref?mU=on&s=90915-20003). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. L\'IS 200 (GXE10, 1G-FE) est exclu. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
        [
            'cle' => [
                'model_slug' => 'rx-xu10',
                'engine_code' => '1MZ-FE',
                'chassis_code' => 'MCU10/MCU15',
                'year_from' => 1998,
            ],
            'avant' => 'Lexus RX 300 V6 3.0 l 1MZ-FE, châssis MCU10 (traction) / MCU15 (intégrale), marché USA. Période EPC Toyota US (catalogue 521410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info) : MCU10L/MCU15L 01/1998-02/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (01/1998-07/1999) puis 90915-20003 (08/1999-) sur le MCU10L-AWPGKA (https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html). 90915-20001 / 90915-20003 sont remplacés par 90915-YZZD1 — remplacement attesté par les catalogues de distribution Toyota (https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html), non par la fiche officielle Toyota. Les 4 cylindres du Harrier japonais ne sont pas couverts. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
            'apres' => 'Lexus RX 300 V6 3.0 l 1MZ-FE, châssis MCU10 (traction) / MCU15 (intégrale), marché USA. Période EPC Toyota US (catalogue 521410, https://toyota-epc.aftermarketcatalog.com/vehicle/US/521410/info) : MCU10L/MCU15L 01/1998-02/2003. Filtre au schéma 15-02 de l\'EPC : 90915-20001 (01/1998-07/1999) puis 90915-20003 (08/1999-) sur le MCU10L-AWPGKA (https://www.toyodiy.com/parts/p_U_1999_LEXUS_RX300_MCU10L-AWPGKA_1502.html). La fiche officielle Toyota (https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1) cite 90915-20001, 90915-20003 et 90915-03002 comme anciennes références de 90915-YZZD1 : cela atteste un remplacement entre références, pas le montage sur cette variante. La fiche distributeur intitulée « 4Runner » dans les sources ne prouve pas le montage de ce filtre sur le véhicule de cette ligne. Les 4 cylindres du Harrier japonais ne sont pas couverts. Le catalogue PDF Toyota ne couvre pas Lexus. Bornes annuelles : contrôler le VIN, le code moteur et la date de fabrication aux bornes.',
        ],
    ];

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
        $this->journaliser('up', $this->appliquer());
    }

    public function down(): void
    {
        $this->journaliser('down', $this->annuler());
    }

    /** @param array<string, mixed> $rapport */
    private function journaliser(string $sens, array $rapport): void
    {
        $niveau = $rapport['lignes_ignorees'] !== [] || $rapport['relations_ignorees'] !== []
            ? 'warning'
            : 'notice';
        Log::log($niveau, 'Migration YZZD1 : notes et remplacements OEM.', ['sens' => $sens] + $rapport);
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

        $this->parcourirLesLignes($depuis, $vers, $rapport);
        $this->parcourirLesRelations($depuis, $vers, $rapport);

        return $rapport;
    }

    /** @param array<string, mixed> $rapport */
    private function parcourirLesLignes(string $depuis, string $vers, array &$rapport): void
    {
        if (! Schema::hasTable('part_fitments') || ! Schema::hasColumn('part_fitments', 'notes')) {
            return;
        }
        $parts = DB::table('parts')->where('sku', self::SKU)->whereNull('owner_partner_account_id')->whereNull('deleted_at')->limit(2)->get();
        if ($parts->count() !== 1) {
            $rapport['lignes_ignorees'][] = self::SKU.($parts->isEmpty() ? ' (pièce absente)' : ' (pièce ambiguë)');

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

            if ($actuelle->notes === $ligne[$vers]) {
                $rapport['lignes_deja_a_jour']++;

                continue;
            }
            if ($actuelle->notes !== $ligne[$depuis]) {
                $rapport['lignes_ignorees'][] = $etiquette.' (valeur différente de la valeur attendue)';

                continue;
            }

            DB::table('part_fitments')->where('id', $actuelle->id)->update([
                'notes' => $ligne[$vers],
                'updated_at' => now(),
            ]);
            $rapport['lignes_ecrites']++;
        }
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
