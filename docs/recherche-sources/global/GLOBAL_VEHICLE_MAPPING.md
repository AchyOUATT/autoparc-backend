# Rapprochement des véhicules — sources internationales ↔ référentiel AutoParc

Généré le 10/12/2026 (heure de Ouagadougou, UTC+0) à partir des index `global_work/index/*.csv` et d'un export **en lecture seule** (SELECT) de la base de production `dpg-dacrpbsmqu1s73bkdjq0-a` (tables `vehicle_models`, `motorisations`, `part_fitments`), plus un clone en lecture seule du dépôt `autoparc-backend` (commit 96a074d). Aucune écriture, aucun commit, aucune PR.

> **Règle absolue : ce rapprochement ne déduit AUCUNE compatibilité de pièce.** Une correspondance de nom de modèle, de code moteur ou de code châssis entre une source et AutoParc dit seulement que le même véhicule existe dans les deux. Elle ne transfère jamais une application de pièce d'un marché à un autre, ni d'une génération à une autre. Les codes listés ici peuvent servir à *identifier* un véhicule (saisie au garage, décodage) ou à *prioriser* une recherche de preuve, jamais comme preuve.

## 1. Méthode

- **Marques** : normalisation des libellés (MERCEDES-BENZ/MERCEDES/ベンツ/メルセデス, alias coréens et japonais, 「トヨタ」→TOYOTA…), script `global_work/norm.py`.
- **Modèles** : comparaison par jetons, la marque retirée du libellé (`MAZDA 3` → `3`), avec les alias AutoParc (ex. Axela, Demio) et « Classe C » → `C`. Le libellé AutoParc le plus long gagne (Land Cruiser Prado avant Land Cruiser) ; `VERSO` et `CROSS` après le nom bloquent la correspondance (Corolla Verso ≠ Corolla). C'est un rapprochement de libellés **indicatif** : des faux positifs restent possibles (ex. « C » de Mercedes peut capter des C-Klasse Coupé).
- **Générations** : AutoParc stocke une ligne par génération avec des années de production. Pour les parcs RDW et Traficom (année de 1re admission / mise en service), on mesure la part des véhicules dont l'année ne tombe dans **aucune** génération AutoParc du même modèle : ce sont des générations manquantes probables, pas des erreurs.
- **Codes moteur** : comparaison sur la base du code (avant le premier « - » : `1KD-FTV` → `1KD`). **Codes châssis** : un code AutoParc est trouvé s'il est égal à un code de la source ou en est le préfixe suivi d'une lettre (`ZZE122` ↔ `ZZE122R`).
- **Natures d'année** (jamais mélangées) : RDW = date de 1re admission dans le monde ; Traficom parc = date de mise en service ; ASTRA = date d'homologation suisse ; MLIT = édition de la liste (véhicules en vente en décembre de l'année précédente) ; Wikidata = production déclarée ; EPA = année-modèle US ; AutoParc = années de production de la génération (`year_kind` model_year/unknown pour les motorisations NRCan).

## 2. Volumes rapprochés

| Source | Clés (marque+modèle) | Poids total | dont rapproché d'un modèle AutoParc | Années | Nature de l'année |
|---|---:|---:|---:|---|---|
| RDW (parc NL) | 53 352 | 9 667 851 | 5 049 343 (52 %) | 1950–2026 | date de 1re admission (datum_eerste_toelating) |
| Traficom (parc FI) | 26 443 | 2 120 170 | 1 263 953 (60 %) | 1950–2026 | date de mise en service (kayttoonottopvm) ; 1re immatriculation FI distincte |
| ASTRA (homol. CH) | 13 495 | 172 079 | 48 209 (28 %) | 1995–2026 | date d'homologation suisse (dateOfApproval) |
| Traficom WVTA | 2 073 | 245 160 | 119 896 (49 %) | — | aucune (homologations M1/N1 ; dates de publication non exploitées) |
| MLIT (JP) | 1 110 | 46 328 | 8 591 (19 %) | 2012–2025 | année de la liste MLIT (véhicules neufs en vente en décembre N-1) |
| ADEME (FR) | 178 | 3 604 | 800 (22 %) | — | aucune (catalogue courant du marché français) |
| KEA (KR) | 2 763 | 4 203 | 278 (7 %) | — | aucune (étiquettes en vigueur) |
| EPA (US  phase 1) | 1 563 | 50 744 | 10 148 (20 %) | 1984–2027 | année-modèle US |

Poids = nombre de véhicules (parcs RDW/Traficom), sinon nombre de lignes (homologations, versions, étiquettes). Le taux de rapprochement est bas par construction : AutoParc ne couvre que 345 générations, surtout récentes.

## 3. Modèles AutoParc : présence dans les sources US et internationales

| Marque | Modèles AutoParc | dans EPA (US) | dans au moins une source internationale | Présents à l'international mais absents des données US | Introuvables partout |
|---|---:|---:|---:|---|---|
| TOYOTA | 23 | 14 | 20 | Auris, Avensis, Fortuner, Hilux, Land Cruiser Prado, Solara | Corolla (Amérique du Nord), Rush, Vios |
| LEXUS | 11 | 11 | 11 | — | — |
| MAZDA | 12 | 11 | 12 | BT-50 | — |
| NISSAN | 10 | 2 | 10 | Almera, Micra, Navara, Note, Patrol, Qashqai, Tiida, X-Trail | — |
| HYUNDAI | 8 | 5 | 8 | Creta, i10, i20 | — |
| KIA | 10 | 8 | 10 | Picanto, Stonic | — |
| MITSUBISHI | 7 | 3 | 7 | ASX, L200, Pajero, Pajero Sport | — |
| MERCEDES-BENZ | 10 | 5 | 10 | Actros, Atego, Axor, Sprinter, Vito | — |
| PEUGEOT | 9 | 0 | 9 | 2008, 207, 208, 3008, 301, 307, 308, 5008, Partner | — |
| RENAULT | 8 | 0 | 8 | Captur, Clio, Duster, Kangoo, Koleos, Logan, Mégane, Symbol | — |
| SUZUKI | 6 | 2 | 5 | Alto, Jimny, S-Cross | Ertiga |
| HONDA | 10 | 5 | 8 | City, Civic Hybrid, Jazz | Civic e:HEV, ZR-V e:HEV |

Les modèles typiques de l'Afrique de l'Ouest (Hilux, Land Cruiser Prado, Fortuner, Navara, Patrol, L200, Pajero, Peugeot, Renault, Sprinter, Vito…) sont absents ou presque des données US de la phase 1, mais présents dans les sources européennes et japonaises. « Introuvables partout » : modèles de marchés émergents (Vios, Rush, Ertiga) qu'aucune source téléchargée ne couvre — c'est précisément le marché que les sources du Golfe (SASO), de Thaïlande et de Chine couvriraient, toutes restées inaccessibles.

## 4. Générations manquantes probables (parcs NL et FI)

Modèles AutoParc dont plus de 5 % du parc a une année hors de toutes les générations AutoParc. Les années hors générations indiquent les générations à ajouter en priorité (souvent les plus courantes en occasion importée).

### RDW — Pays-Bas (année de 1re admission)

| Modèle AutoParc | Véhicules | Hors générations | Part | Années hors | Générations AutoParc |
|---|---:|---:|---:|---|---|
| TOYOTA Yaris | 206 310 | 73 664 | 36 % | 1999-2010 | XP130 2011-2020; XP210 2020-; XP90- |
| RENAULT Mégane | 103 971 | 63 322 | 61 % | 1996-2014 | IV 2015- |
| SUZUKI Alto | 48 335 | 46 385 | 96 % | 1981-2014 |  2015- |
| RENAULT Clio | 167 955 | 39 684 | 24 % | 1990-2011 | IV 2012-2019; V 2019- |
| SUZUKI Swift | 96 134 | 39 110 | 41 % | 1985-2010 | ZC7 2011-2017; AZG 2017- |
| HYUNDAI i10 | 97 357 | 35 312 | 36 % | 2008-2012 | BA 2013- |
| NISSAN Qashqai | 111 888 | 28 905 | 26 % | 2007-2012 | J11 2013- |
| NISSAN Micra | 47 323 | 20 349 | 43 % | 1983-2009 | K13 2010-2017; K14 2017- |
| MAZDA Mazda 2 | 45 004 | 20 139 | 45 % | 1990-2013 | DJ 2014- |
| PEUGEOT 308 | 66 346 | 18 976 | 29 % | 2007-2012 |  2013- |
| HYUNDAI i20 | 44 871 | 17 908 | 40 % | 2008-2013 | IB 2014- |
| TOYOTA Auris | 57 196 | 16 176 | 28 % | 2007-2020 | E180 2012-2019 |
| PEUGEOT 3008 | 54 961 | 15 034 | 27 % | 2009-2015 |  2016- |
| TOYOTA Corolla | 62 168 | 14 687 | 24 % | 1967-2005 | E140 2006-2013; E180 2013-2019; E210 2019-; E110-; E120-; E100- |
| NISSAN Note | 24 318 | 12 982 | 53 % | 2005-2011 | E12 2012- |
| MERCEDES-BENZ Classe C | 76 173 | 12 445 | 16 % | 1979-2006 | W204 2007-2014; W205 2014- |
| TOYOTA RAV4 | 47 143 | 12 175 | 26 % | 2001-2011 | XA10 1994-2000; XA40 2012-2018; XA50 2018- |
| MERCEDES-BENZ Classe E | 40 268 | 11 078 | 28 % | 1974-2008 | W212 2009-2016; W213 2016- |
| HONDA Civic | 24 607 | 10 353 | 42 % | 1974-2006 | FN 2007-2011; FB 2011-2015; FC 2015- |
| MERCEDES-BENZ Vito | 60 735 | 8 338 | 14 % | 1996-2013 | W447 2014- |
| HYUNDAI Tucson | 43 430 | 7 783 | 18 % | 2004-2008 | LM 2009-2015; TL 2015-2020; NX4 2020- |
| PEUGEOT Partner | 49 636 | 7 703 | 16 % | 1996-2007 |  2008- |
| PEUGEOT 5008 | 26 787 | 6 708 | 25 % | 2009-2016 |  2017- |
| TOYOTA Avensis | 15 545 | 6 473 | 42 % | 1998-2019 | T270 2008-2018 |
| TOYOTA Prius | 28 595 | 6 472 | 23 % | 1999-2008 | XW30 2009-2015; XW50 2015- |
| MITSUBISHI Outlander | 35 495 | 6 068 | 17 % | 2003-2011 | GF 2012- |
| HONDA Jazz | 23 283 | 5 987 | 26 % | 1984-2007 | GE 2008-2013; GK 2013- |
| MERCEDES-BENZ ML / GLE | 8 573 | 5 874 | 68 % | 1997-2010 | W166 2011-2018 |
| NISSAN Almera | 5 536 | 5 533 | 100 % | 1995-2009 | N17 2011- |
| HONDA CR-V | 9 665 | 4 497 | 46 % | 1997-2010 | RM 2011-2016; RW 2016- |

### Traficom — Finlande (année de mise en service)

| Modèle AutoParc | Véhicules | Hors générations | Part | Années hors | Générations AutoParc |
|---|---:|---:|---:|---|---|
| TOYOTA Corolla | 100 073 | 43 053 | 43 % | 1967-2005 | E140 2006-2013; E180 2013-2019; E210 2019-; E110-; E120-; E100- |
| TOYOTA Avensis | 66 955 | 29 541 | 44 % | 1997-2026 | T270 2008-2018 |
| TOYOTA Yaris | 68 803 | 20 545 | 30 % | 1999-2010 | XP130 2011-2020; XP210 2020-; XP90- |
| NISSAN Qashqai | 57 622 | 16 501 | 29 % | 2007-2012 | J11 2013- |
| NISSAN Almera | 14 507 | 14 506 | 100 % | 1995-2009 | N17 2011- |
| MERCEDES-BENZ Classe E | 43 183 | 12 726 | 30 % | 1981-2008 | W212 2009-2016; W213 2016- |
| HONDA CR-V | 21 797 | 12 429 | 57 % | 1997-2010 | RM 2011-2016; RW 2016- |
| RENAULT Mégane | 13 724 | 11 159 | 81 % | 1996-2014 | IV 2015- |
| TOYOTA Auris | 36 702 | 10 851 | 30 % | 2007-2011 | E180 2012-2019 |
| MERCEDES-BENZ Classe C | 50 329 | 10 260 | 20 % | 1981-2006 | W204 2007-2014; W205 2014- |
| MERCEDES-BENZ Vito | 26 305 | 8 932 | 34 % | 1997-2013 | W447 2014- |
| HONDA Accord | 8 845 | 8 140 | 92 % | 1977-2011 | CR 2012-2017; CV 2017- |
| TOYOTA RAV4 | 34 362 | 7 448 | 22 % | 2001-2011 | XA10 1994-2000; XA40 2012-2018; XA50 2018- |
| NISSAN Micra | 13 367 | 7 089 | 53 % | 1983-2009 | K13 2010-2017; K14 2017- |
| HONDA Civic | 19 100 | 5 580 | 29 % | 1976-2006 | FN 2007-2011; FB 2011-2015; FC 2015- |
| HYUNDAI i20 | 15 250 | 5 075 | 33 % | 2009-2013 | IB 2014- |
| RENAULT Clio | 16 178 | 4 763 | 29 % | 1991-2011 | IV 2012-2019; V 2019- |
| NISSAN Note | 7 952 | 4 495 | 56 % | 2006-2011 | E12 2012- |
| MERCEDES-BENZ ML / GLE | 4 947 | 3 325 | 67 % | 1997-2010 | W166 2011-2018 |
| PEUGEOT 308 | 8 320 | 3 317 | 40 % | 2007-2012 |  2013- |
| TOYOTA Hilux | 16 702 | 3 308 | 20 % | 1972-2003 | AN10 2004-2015; AN120 2015- |
| PEUGEOT 3008 | 7 177 | 2 122 | 30 % | 2009-2015 |  2016- |
| MAZDA Mazda 2 | 4 285 | 2 106 | 49 % | 1971-2013 | DJ 2014- |
| MITSUBISHI Outlander | 14 933 | 1 911 | 13 % | 2003-2011 | GF 2012- |
| MITSUBISHI L200 | 3 973 | 1 563 | 39 % | 1987-2004 | KB 2005-2015; KL 2015- |
| HONDA Jazz | 5 058 | 1 354 | 27 % | 1984-2007 | GE 2008-2013; GK 2013- |
| NISSAN X-Trail | 5 122 | 1 303 | 25 % | 2001-2006 | T31 2007-2013; T32 2013- |
| MITSUBISHI Lancer | 2 723 | 1 200 | 44 % | 1980-2006 | CY 2007-2017 |
| MITSUBISHI Pajero | 1 779 | 1 150 | 65 % | 1983-2005 | V80 2006- |
| SUZUKI Swift | 3 413 | 1 132 | 33 % | 1986-2010 | ZC7 2011-2017; AZG 2017- |

## 5. Modèles fréquents absents d'AutoParc (candidats, sans aucune compatibilité)

Premier mot du modèle, pondéré par le parc. Ce sont des **candidats à ajouter au référentiel**, à valider selon leur présence réelle au Burkina Faso (aucune source burkinabè ne donne la répartition par modèle).

| Marque | RDW (NL) | Traficom (FI) |
|---|---|---|
| TOYOTA | AYGO (198 838), YARIS (51 640), C (46 334), VERSO (20 485), PROACE (19 501), COROLLA (16 035), STARLET (11 556), BZ (5 063) | HIACE (22 061), C (18 359), YARIS (15 459), PROACE (13 958), COROLLA (8 161), VERSO (7 658), AYGO (5 070), CARINA (3 858) |
| MAZDA | MX (16 441), CX (6 786), 323 (3 821), 626 (2 023), RX (1 012), MIATA (976), 121 (285), E (191) | 323 (1 912), 626 (1 418), CX (980), MX (884), B (449), RX (93), E (61) |
| NISSAN | JUKE (29 146), LEAF (12 405), PIXO (11 558), NV (5 950), PULSAR (3 735), PRIMASTAR (3 208), E (2 537), ARIYA (2 269) | PRIMERA (10 289), JUKE (5 320), LEAF (4 638), NV (3 782), PRIMASTAR (2 386), KING (2 321), PULSAR (1 945), SUNNY (1 277) |
| HYUNDAI | KONA (53 565), IX (30 336), I (23 485), IONIQ (21 812), GETZ (12 679), ATOS (12 551), INSTER (7 798), MATRIX (4 890) | I (15 612), IONIQ (7 632), KONA (5 364), GETZ (3 593), IX (2 288), BAYON (986), INSTER (627), H (590) |
| KIA | NIRO (90 153), EV (47 658), CEED (27 498), CEE (20 992), VENGA (18 417), XCEED (6 536), PROCEED (5 365), CARENS (4 299) | CEED (35 745), NIRO (10 721), EV (6 690), VENGA (3 799), XCEED (2 509), PROCEED (1 573), CARENS (1 245), PV (409) |
| MITSUBISHI | SPACE (35 226), COLT (28 325), GRANDIS (2 329), CARISMA (1 324), GALANT (838), L (826), CANTER (589), FB (333) | COLT (1 750), SPACE (1 099), CARISMA (932), GRANDIS (404), GALANT (239) |
| MERCEDES-BENZ | A (71 528), B (46 110), CLA (31 477), CITAN (18 809), GLA (18 125), AMG (10 905), SLK (9 712), V (9 314) | A (16 775), CLA (9 574), B (7 037), GLK (3 516), EQE (3 083), EQA (2 970), GLA (2 947) |
| PEUGEOT | 107 (101 359), 108 (56 931), 206 (44 472), EXPERT (31 859), BOXER (16 404), 508 (9 839), 205 (4 695), 106 (4 024) | 206 (7 820), 407 (3 813), EXPERT (3 733), BOXER (3 548), 508 (3 420), 406 (2 047), 107 (871), 306 (840) |
| RENAULT | TWINGO (105 588), TRAFIC (62 094), MASTER (50 478), SCENIC (19 636), KADJAR (17 167), ZOE (15 353), MODUS (12 954) | TRAFIC (9 185), MASTER (3 152), KADJAR (2 887), LAGUNA (2 639), TWINGO (1 284), ZOE (810), ARKANA (655) |
| SUZUKI | IGNIS (28 982), SX (27 921), SPLASH (14 637), CELERIO (12 867), WAGON (11 921), GRAND (6 216), BALENO (4 063), LIANA (1 497) | SX (4 022), GRAND (1 818), LIANA (522), IGNIS (462), SWACE (346), SJ (241), ACROSS (209) |
| HONDA | INSIGHT (4 201), FR (1 057), S (822), PRELUDE (796), LOGO (628), CR (583), CRX (580), E (500) | FR (608), INSIGHT (541), PRELUDE (165), STREAM (161), CR (116) |

Remarque : `YARIS`, `COROLLA` restent ici quand ils sont suivis de `CROSS`/`VERSO` (modèles distincts). `C` (Toyota) = C-HR. `CX`/`MX` (Mazda) = CX-30, CX-60, MX-5… Les Toyota HiAce, LC70/80, Hilux anciens, Peugeot 206/306/406/407 et Mercedes W202/W210 relevés dans le référentiel sont confirmés comme manquants.

## 6. Codes moteur et châssis du référentiel (fitments) retrouvés dans les sources

AutoParc n'a de codes moteur/châssis que dans ses fitments (148 lignes, surtout Toyota et Lexus). Ses motorisations (source NRCan, Canada) n'en ont **aucun**.

| Source | Toyota : codes moteur trouvés / 32 | Toyota : codes châssis trouvés / 72 | Lexus moteur | Lexus châssis |
|---|---|---|---|---|
| RDW (parc NL) | 23 | 9 | 13/13 | 4/11 |
| Traficom (parc FI) | 0 | 21 | 0/13 | 6/11 |
| ASTRA (homol. CH) | 25 | 11 | 13/13 | 4/11 |
| Traficom WVTA | 21 | 5 | 13/13 | 4/11 |
| MLIT (JP) | 13 | 0 | 9/13 | 0/11 |
| ADEME (FR) | 0 | 0 | 0/13 | 0/11 |
| KEA (KR) | 0 | 0 | 0/13 | 0/11 |
| EPA (US, phase 1) | 0 | 0 | 0/13 | 0/11 |

Codes moteur Toyota d'AutoParc introuvables dans toutes les sources : 1AR, 2JZ, 3MZ, 3UR, 3VZ.

Codes châssis Toyota d'AutoParc trouvés dans au moins une source : 23 ; introuvables : 49 — AE104, AE114, ASL30, AXLH40, AXLH45, GSL20, GSL23, GSL25, GSL33, MCL23, MCL25, MCU20, MCU23, MCX10, MCX20, MHU23, MHU28, MHU48, NCP95, NZE120, NZE121, NZE124, NZE141, NZE144, RZN140, RZN150, RZN161, RZN171, RZN180, RZN185, RZN191, RZN196, SXV15, SXV20W, TRN220, TRN225, TRN240, TRN245, TRN260, TRN265, TRN280, TRN285, VCK30, VCK40, VZN150, VZN160, VZN170, VZN195, ZZE124.

Les codes châssis introuvables sont surtout des variantes vendues hors d'Europe et hors du Japon récent (familles TRN/RZN/VZN des Hilux, Tacoma et 4Runner, NZE120/121/124 et NZE141/144 des Corolla à moteur 1NZ, GSL/MCU/MCV de modèles nord-américains). Aucune source européenne ne les homologue, et les listes MLIT tabulaires ne commencent qu'en 2012. Ce sont probablement des variantes répandues en Afrique de l'Ouest (non mesuré, faute de données burkinabè par modèle) : **aucune source ouverte téléchargée ne permet de les vérifier.**

### Codes moteur fréquents dans les sources mais absents d'AutoParc (Toyota)

- **RDW (parc NL)** : M15A (708096), 1KR (676584), 1NR (671790), 1ND (579563), 1ZR (403921), 2AD (317866), 1AD (201322), 8NR (163207), DV4TD (160200), HM01 (160200), 2NR (157257), 1SZ (157256)
- **ASTRA (homol. CH)** : YH01 (623), AH01 (402), BH01 (363), BH02 (363), M15A (358), HN05 (255), 1KR (181), 2AD (128), 1AZ (119), 3ZR (116), 1NR (104), 1ZR (93)
- **Traficom WVTA** : 2AD (3896), 1ZR (3744), 1AD (2792), 1NR (2448), 1CD (2095), 1ND (1959), M15A (1874), 1WW (1719), 3ZZ (1708), 8NR (1416), 4ZZ (1308), 1AZ (1245)
- **MLIT (JP)** : 8NR (4584), 4GR (4569), M15A (4555), 1KR (4551), 1NR (4551), 3SZ (4546), KF (4539), 1TR (4539), 2NR (4539), 3ZR (4539), 8AR (4539), B48B20B (4539)

- **NISSAN** (AutoParc : 0 code moteur) — RDW (parc NL) : K9K, HR16, MR16, HRA2, M9R, R9M, MR20, HR13 ; ASTRA (homol. CH) : M9R, M9T, M9TE7, M9TD7, M9TF7, F7, M9TB8, M9TC7 ; Traficom WVTA : M9T, M9R, E7, D7, G9U, A6, B6, H8 ; MLIT (JP) : MR20, HR12, VQ35, KR15, QR25, QR20, R06A, K6A
- **MITSUBISHI** (AutoParc : 0 code moteur) — RDW (parc NL) : H4D, E4, H4M, 4N14, 4J11, C6, 4B12, 4G63 ; ASTRA (homol. CH) : 4N14, 4D56, 4P10, 4B11, 4G63, 4M41, 3A92, 4B12 ; Traficom WVTA : H4D, E4, H4M, 4N14, 4J11, 4B11, H5F, C6 ; MLIT (JP) : VQ35, 3B20, 4J10, 4B10, 3G83, HR16, R06A, L8
- **MAZDA** (AutoParc : 0 code moteur) — RDW (parc NL) : PE, PY, SH, S5, P5, Y6, LF, ZJ ; ASTRA (homol. CH) : PE, SH, HF, LF, P5, RF, PY, R2 ; Traficom WVTA : LF, L3, PE, PY, SH, L8, RF, R2 ; MLIT (JP) : PE, PY, SH, P5, S5, K6A, L3, R06A
- **HYUNDAI** (AutoParc : 0 code moteur) — RDW (parc NL) : G4LA, G4FC, D4FC, G4FA, G4HG, G3LE, G3LA, G4LF ; ASTRA (homol. CH) : D4FB, G4LA, G4FC, D4EA, G4FA, D4FD, G4FJ, G4FD ; Traficom WVTA : D4FB, D4EA, G4FA, G4FC, D4CB, D4FC, D4FE, G4FD
- **KIA** (AutoParc : 0 code moteur) — RDW (parc NL) : G4LF, G3LD, G4HE, G4FC, G4FA, G3LC, G3LE, D4EA ; ASTRA (homol. CH) : D4FB, G4FC, EM16, G3LE, G4FD, D4FE, G4LH, G4FT ; Traficom WVTA : D4FB, G4FC, G4FA, D4EA, D4FC, D4FE, G3LC, G4LA
- **SUZUKI** (AutoParc : 0 code moteur) — RDW (parc NL) : K10C, M16A, K14D, K14C, M15A, M13A, Z13DT, K12C ; ASTRA (homol. CH) : K12C, K14D, K12D, K12B, Z12E, K14C, M16A, M13A ; Traficom WVTA : M16A, M13A, M15A, K10C, K14D, K14C, G13BB, K12C ; MLIT (JP) : K12C, MR20, K15C, R06A, R06D, M16A, K6A, K12B
- **HONDA** (AutoParc : 0 code moteur) — RDW (parc NL) : L13Z1, L15BA, N22A2, LEB8, L13B2, L12B2, L13A1, L13Z2 ; ASTRA (homol. CH) : P10A2, L15BA, N22B1, L13Z1, N16A1, L15BY, N22B2, K20C1 ; Traficom WVTA : N22A2, L13Z1, R18A2, N22B4, N16A1, L15BY, R18A1, R20A9 ; MLIT (JP) : L15B, LEB, E07Z, L15Z, R20A, K24A, LFB, LFC
- **MERCEDES-BENZ** (AutoParc : 0 code moteur) — RDW (parc NL) : EM6000, K9K, H5F, U8, H5H, E4, E6, B6 ; ASTRA (homol. CH) : OM654DE20LA, OM646DE22LA, OM651DE22LA, OM611DE22LA, 611DE22LA, OM646, OM612DE27LA, K9K ; Traficom WVTA : K9K, EM6001, H5F, EM6000, R9M502, R9M?503, R9N, EM6002 ; MLIT (JP) : 276M30, 654M, 270M20, 274M16, 254M20, 264M20, 656M, 275M60
- **PEUGEOT** (AutoParc : 0 code moteur) — RDW (parc NL) : 5F01, 9H05, YH01, BH01, HN05, 9H06, HN09, 1KR ; ASTRA (homol. CH) : YH01, AH01, YHY, HN05, YHZ, HNS, 4H03, EHZ ; Traficom WVTA : 9H05, 5F01, BH01, 9H06, 9H01, RH02, YH01, BH02 ; MLIT (JP) : 5F02, AH01, HN05, YH01, 5G06, 5G01, HN09, ZA03
- **RENAULT** (AutoParc : 0 code moteur) — RDW (parc NL) : K9K, K4M, H5F, D4F, H4D, B4, D7F, H4B ; ASTRA (homol. CH) : H5H, M9R, M9T, M9TD7, B4, M9TE7, E4, K9K ; Traficom WVTA : K9K, M9R, M9T, K4M, F4R, D7, D4F, B7 ; MLIT (JP) : H5H, H5F, H4M, H4B, K9K

## 7. Liens avec les données US (phase 1) et usage dans AutoParc

- **Clés de jointure possibles** : n° de réception CE (`typeApprovalNumber` ASTRA = `typegoedkeuringsnummer` RDW = `tyyppihyvaksyntanro` Traficom) ; code moteur ; code châssis/型式 ; préfixe VIN (ASTRA `chVinPrefix`, Traficom `valmistenumero2`, vPIC pour les VIN US). Aucune clé commune fiable avec l'EPA (pas de code moteur ni de réception).
- **Usage recommandé** : (1) enrichir `vehicle_models` avec les générations manquantes (années issues des sources officielles, nature d'année notée) ; (2) proposer au garage le code moteur à partir du couple modèle + cylindrée + années, comme suggestion à confirmer par l'utilisateur ; (3) relier un VIN non US à un code châssis via les masques VIN ASTRA/Traficom ; (4) prioriser la recherche de preuves de compatibilité sur les modèles et codes les plus fréquents.
- **Interdits** : poser `market_codes`, `month_from`/`month_to` ou un `evidence_level` à partir de ces sources ; transférer une application d'une génération ou d'un marché à l'autre ; considérer Wikidata comme une source officielle.

## 8. Limites

- Rapprochement par libellés : indicatif, non vérifié ligne à ligne.
- MLIT : noms commerciaux en katakana ; Wikidata étant indisponible (HTTP 429), ils ne sont **pas traduits** : le rapprochement de modèles MLIT est donc très sous-estimé (8 591 lignes sur 46 328 rapprochées, seulement par noms latins). Les codes moteur et châssis MLIT sont en revanche comparés directement. Éditions 2004–2012 en PDF seulement, conservées mais non analysées.
- RDW : codes moteur issus des tables TGK, limités aux 12 marques suivies ; Traficom WVTA : la catégorie (AJONEUVOLUOKKA) est codée en chiffres non documentés, toutes catégories gardées.
- Marque Traficom « VOLKSWAGEN, VW » non fusionnée avec VOLKSWAGEN (sans effet sur les 12 marques suivies).
- Aucune source burkinabè ne donne marque/modèle/année : la pertinence pour le Burkina est déduite de l'âge moyen du parc (INSD) et des marques suivies, pas mesurée.
