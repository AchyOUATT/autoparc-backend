# Audit technique des sources NHTSA / EPA / vPIC pour AutoParc

*Audit réalisé le 10/12/2026 (heure de Ouagadougou, UTC+0) sur les fichiers de `/workspace/autoparc-data/autoparc_sources/` (téléchargés le 10/12/2026 vers 01:09 UTC+0), en lecture seule. Aucune écriture n'a été faite en production, dans le dépôt `AchyOUATT/autoparc-backend` ni dans les fichiers d'origine.*

> **Avertissement.** Aucune donnée de ce dossier ne prouve qu'une pièce est compatible avec un véhicule. Toutes les références extraites ont le statut **« candidat non validé »**. Toutes les sources sont des données du **marché nord-américain** (États-Unis, et en partie le Canada). Aucune ne décrit le parc d'Afrique de l'Ouest.

## 1. Synthèse

| Indicateur | Valeur mesurée |
|---|---|
| Fichiers audités | 26, plus la sauvegarde vPIC (2 fichiers téléchargés en plus pour la restauration) |
| Enregistrements chargés (lignes de données) | 10 214 770 (rappels 330 795 · plaintes 2 275 517 · enquêtes 154 518 · TSB 5 949 771 · communications constructeur 1 240 807 · EPA 50 744 · marques vPIC 12 473 · variables vPIC 145) |
| Documents TSB distincts (NHTSA ID) | 262 445 |
| Références OEM candidates (occurrences / couples document×réf. uniques / références distinctes) | 14 079 / 12 203 / **4 453** (4 232 pièces, 41 outils, 193 autres) |
| Précision mesurée sur 249 cas évalués un par un | stricte **0,859** (IC Wilson 95 % : 0,811–0,897) ; tolérante 0,944 (0,908–0,966) ; pondérée par la population : 0,880 / 0,948 |
| Références OEM AutoParc (57) retrouvées dans les sources | **0** (1 seul faux positif en texte intégral) |
| vPIC | Restauré dans une instance PostgreSQL 18.6 locale isolée (port 55460) : 97 tables, 3 vues, 15 fonctions, 1,35 Go ; décodage VIN local identique à l'API publique sur les 2 exemples testés |

## 2. Inventaire des fichiers (version, taille, empreinte)

« Version » : NHTSA ne numérote pas ses fichiers. La version retenue est la date `Last-Modified` renvoyée par le serveur (relevée le 10/12/2026 par requête HEAD), avec la date de téléchargement et le SHA-256 du fichier local. Le fichier local et le fichier serveur ont la même taille quand le serveur l'indique. Je n'ai pas vérifié si le serveur a publié une nouvelle version entre le téléchargement et le relevé.

| # | Fichier | URL officielle | Last-Modified serveur (UTC+0, Ouagadougou) | Octets (zip/fichier) | Octets décompressés | Lignes physiques | SHA-256 |
|---|---|---|---|---|---|---|---|
| 1 | `vehicles.csv.zip` | https://www.fueleconomy.gov/feg/epadata/vehicles.csv.zip | Fri, 20 Nov 2026 14:30:38 GMT | 2233015 | 21950673 | 50744 | `5aedc6ba26b38ffbfa7c5995a3c686b51af7151b7becc63e350a4d94ca4e25b4` |
| 2 | `FLAT_RCL_POST_2010.zip` | https://static.nhtsa.gov/odi/ffdd/rcl/FLAT_RCL_POST_2010.zip | Wed, 09 Dec 2026 08:04:14 GMT | 15165100 | 314759916 | 249085 | `96feae82c913f076fd34754c21df2170d05429e7035ed8240106c097b1ba6eb3` |
| 3 | `FLAT_RCL_PRE_2010.zip` | https://static.nhtsa.gov/odi/ffdd/rcl/FLAT_RCL_PRE_2010.zip | Wed, 09 Dec 2026 08:04:14 GMT | 7369839 | 83786559 | 81715 | `099706c635252c82b2dabba075c2d1ab9eb304e1d6d91e89bb44b64a38c12743` |
| 4 | `FLAT_CMPL.zip` | https://static.nhtsa.gov/odi/ffdd/cmpl/FLAT_CMPL.zip | Wed, 09 Dec 2026 10:17:18 GMT | 378758605 | 1631716017 | 2275517 | `7386ee27d532b2a2f48083d9594c0d26d69614d8f653b732ac5118b03d994202` |
| 5 | `FLAT_INV.zip` | https://static.nhtsa.gov/odi/ffdd/inv/FLAT_INV.zip | Wed, 09 Dec 2026 09:14:20 GMT | 4305273 | 390744474 | 154517 | `fc8a293b52f759166c2a9eadab928f9f142904c749fe56ec562884dc1983d249` |
| 6 | `RCL.txt` | https://static.nhtsa.gov/odi/ffdd/rcl/RCL.txt | Wed, 09 Dec 2026 08:04:14 GMT | 3053 | — | — | `3438cc7e4131efa401dfe6437dbe035607e092c129155dfb411d459d58802203` |
| 7 | `CMPL.txt` | https://static.nhtsa.gov/odi/ffdd/cmpl/CMPL.txt | Fri, 01 May 2026 13:46:45 GMT | 9982 | — | — | `84585b4ded99b0c45abc4a5dc86f85332ba0a6969d2d7d9b1247f10fc53e8f45` |
| 8 | `INV.txt` | https://static.nhtsa.gov/odi/ffdd/inv/INV.txt | Wed, 09 Dec 2026 09:14:20 GMT | 2057 | — | — | `04d3eef957004ff6d235ffbefe1ab270be27b72c1671ca5c3e8cfa96951bf8d2` |
| 9 | `TSBS.txt` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS.txt | Fri, 25 Sep 2026 10:57:23 GMT | 6018 | — | — | `40787d8b128e0749cc337d4616e1d0e773e60bcbfbdbede5e51076e27a1e9963` |
| 10 | `makes.json` | https://vpic.nhtsa.dot.gov/api/vehicles/GetAllMakes?format=json | non fourni (API dynamique) | 617047 | — | 12473 | `0191d62fdf5b31ce2041316e8a07e89235c341ef4d495bc6e16af1d0b284fd5b` |
| 11 | `variables.json` | https://vpic.nhtsa.dot.gov/api/vehicles/GetVehicleVariableList?format=json | non fourni (API dynamique) | 48044 | — | 145 | `0f301d977e499879783ed66205d93c16c508f53db0cdd9c3a2212e08a35190ce` |
| 12 | `MFR_COMMS_RECEIVED_1995-1999.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_1995-1999.zip | Wed, 09 Dec 2026 11:04:41 GMT | 647289 | 3443142 | 25362 | `ad215814f0a44a1219050d309507f8f2d56131e721f3029b3084ec5c8d909646` |
| 13 | `MFR_COMMS_RECEIVED_2000-2004.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2000-2004.zip | Wed, 09 Dec 2026 11:04:40 GMT | 1677579 | 8951529 | 57868 | `ccc229953ae449cbbb2a0abd265db3d5c493bcb853e7ffa24352d80f4cd19a59` |
| 14 | `MFR_COMMS_RECEIVED_2005-2009.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2005-2009.zip | Wed, 09 Dec 2026 11:04:40 GMT | 906035 | 5457434 | 32579 | `417af040c7ffbc0d595d46fa4dc18430d337c5418da9ce4a018d97f8127c7c8c` |
| 15 | `MFR_COMMS_RECEIVED_2010-2014.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2010-2014.zip | Wed, 09 Dec 2026 11:04:40 GMT | 2022052 | 17325971 | 70422 | `50e0be27fcc63045456b4386b1e135e9cee7e8cb0f6f38aea58afa25b71e5f17` |
| 16 | `MFR_COMMS_RECEIVED_2015-2019.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2015-2019.zip | Wed, 09 Dec 2026 11:05:12 GMT | 13126022 | 144516664 | 424232 | `7451fdc5d54f94c9762e512a424e95cb3ee2dd66b4127ef59edfb2d8f66c27bd` |
| 17 | `MFR_COMMS_RECEIVED_2020-2024.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2020-2024.zip | Wed, 09 Dec 2026 11:05:23 GMT | 11664329 | 126361840 | 430629 | `b1240c3a7c6442191873ecfe054938be20ac74e2e345ea8c931350ed9b15a3ed` |
| 18 | `MFR_COMMS_RECEIVED_2025-2026.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/MFR_COMMS_RECEIVED_2025-2026.zip | Wed, 09 Dec 2026 11:04:52 GMT | 6029599 | 99298164 | 199722 | `9194750ee241013061a72448a970f037349d754ecffe4e729b7163d793a944bf` |
| 19 | `TSBS_RECEIVED_1995-1999.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_1995-1999.zip | Wed, 09 Dec 2026 11:04:42 GMT | 1103203 | 12611626 | 57622 | `35d97024417014d85488720038784f136b1be63cda7819138847945e559f95a8` |
| 20 | `TSBS_RECEIVED_2000-2004.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2000-2004.zip | Wed, 09 Dec 2026 11:04:51 GMT | 2729424 | 29519053 | 124772 | `2340133585ff2dd33790644f0d8b948cc63d0d07eaf42ecebf1f8f1c77aef238` |
| 21 | `TSBS_RECEIVED_2005-2009.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2005-2009.zip | Wed, 09 Dec 2026 11:04:51 GMT | 1631522 | 24744964 | 87470 | `cf33da930da2768573a83f4b9f933ae4253a0a9a2418a193ba93a31007008423` |
| 22 | `TSBS_RECEIVED_2010-2014.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2010-2014.zip | Wed, 09 Dec 2026 11:05:13 GMT | 4460911 | 99143963 | 299469 | `05da9bb3bb0e2408bf60e5b6dc252c1f0a90d8960dc963d1fcc1a8d5b87bf4d6` |
| 23 | `TSBS_RECEIVED_2015-2019.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2015-2019.zip | Wed, 09 Dec 2026 11:11:06 GMT | 32926961 | 876237855 | 2090707 | `b76a485b6f1c5743d573e0e3073170368ed85b0b2baf2eec2520b106200150d5` |
| 24 | `TSBS_RECEIVED_2020-2024.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2020-2024.zip | Wed, 09 Dec 2026 11:11:17 GMT | 31778506 | 859196886 | 2404711 | `705e73d8c10545d58850de6cb82aa0bab722bf985edf2a990303de3a7ec9f876` |
| 25 | `TSBS_RECEIVED_2025-2026.zip` | https://static.nhtsa.gov/odi/ffdd/tsbs/TSBS_RECEIVED_2025-2026.zip | Wed, 09 Dec 2026 11:06:30 GMT | 13699119 | 455034225 | 885020 | `5206a69e0b763599aad71c69fe6e3a37d150a47fa3ac42fff35106bf24955b44` |

Fichiers vPIC (hors des 26 ; page officielle https://vpic.nhtsa.dot.gov/downloads/) :

| Fichier | Source | Octets | SHA-256 |
|---|---|---|---|
| `vPICList_lite_2026_11.backup` | https://vpic.nhtsa.dot.gov/downloads/ | 76704188 | `55c8a64d901583593169d4caf57bdaa8fd47fea9363d3aea8983ed867b614341` |
| `vPICList_lite_2026_11.custom.zip` | https://vpic.nhtsa.dot.gov/downloads/ | 70331920 | `9a1deb13f952c673a813b639bae9be92e7881cd4afdc8f274332d8cf3cd49f61` |

Formats :
- **FLAT_RCL / FLAT_CMPL / FLAT_INV / TSBS_RECEIVED** : texte délimité par des tabulations, sans en-tête ; décodage UTF-8 strict réussi sur tous les fichiers. Les champs sont décrits par les fichiers `RCL.txt`, `CMPL.txt`, `INV.txt` et `TSBS.txt`. RCL : 29 champs (dans PRE_2010, `MFR_COMP_PTNO` est vide sur 100 % des lignes). CMPL : 51 champs. INV : 11 champs. TSBS : 14 champs.
- **MFR_COMMS_RECEIVED** : CSV avec en-tête de 5 colonnes (`TSB/Document ID, Make, Model, Model Year, Concise Summary`). Le champ « Model Year » est une liste d'années séparées par des virgules. Il n'existe pas de dictionnaire officiel de ces fichiers : les types sont **observés, non documentés**.
- **vehicles.csv** (EPA/DOE) : CSV de 84 colonnes, clé `id`. Les descriptions viennent de https://www.fueleconomy.gov/feg/ws/index.shtml#vehicle (9 colonnes n'y sont pas décrites).
- **makes.json / variables.json** : réponses JSON de l'API vPIC (`GetAllMakes`, `GetVehicleVariableList`), sans date de version : ce sont des instantanés au 10/12/2026.
- **vPICList_lite_2026_11.backup** : dump PostgreSQL au format « custom », produit par pg_dump 18.3 depuis un serveur 17.6.

## 3. Fiche par jeu de données

Les comptes ci-dessous ont été mesurés par chargement intégral dans PostgreSQL (toutes les colonnes en TEXT, avec le fichier et la ligne d'origine) et vérifiés contre le nombre de lignes physiques. Le détail par colonne (type documenté, type observé, % de valeurs nulles, valeurs distinctes, longueurs, exemples) se trouve dans `DATA_DICTIONARY.csv`, et les chiffres complets dans `DATA_QUALITY_REPORT.json`.

### 3.1 Rappels — FLAT_RCL_PRE_2010 + FLAT_RCL_POST_2010 (`src.rcl`)
- **Lignes** : 330 795 (PRE 81 710, POST 249 085). 5 lignes du PRE_2010 étaient coupées par un saut de ligne dans un champ texte et ont été recollées (81 715 lignes physiques).
- **Clé primaire** : `RECORD_ID`, unique et non nulle. 0 doublon exact. 30 533 campagnes (`CAMPNO`) distinctes. Le grain est une ligne par campagne × marque × modèle × année × composant (`RCL_CMPT_ID`).
- **Couverture** : années modèles 1949–2027. `YEARTXT = 9999` (année inconnue) sur 30 868 lignes. 3 448 libellés de marque, dont des équipementiers (pneus, sièges enfants). Dates de rappel (`RCDATE`) du 19/01/1966 au 04/12/2026.
- **Références constructeur** : `MFR_COMP_PTNO` est vide dans 47,3 % des lignes. On y trouve 10 028 valeurs distinctes, parfois « N/A » ou des listes. Ce sont des numéros de composant déclarés par le constructeur dans le dossier de rappel (POST_2010 uniquement : 174 332 lignes renseignées). Ils désignent le composant **défectueux**, pas une pièce de rechange.
- **Qualité** : `BGMAN`/`ENDMAN` (période de fabrication concernée) manquent dans environ 57 % des lignes. `FMVSS` manque dans 74 % et `RPNO` dans 95 %. Les textes (`DESC_DEFECT`, `CONEQUENCE_DEFECT` (sic), `CORRECTIVE_ACTION`) font jusqu'à 1 982 caractères.

### 3.2 Plaintes — FLAT_CMPL (`src.cmpl`)
- **Lignes** : 2 275 517. **Clé** : `CMPLID`, unique. `ODINO` (1 638 559 valeurs distinctes) regroupe les lignes d'une même plainte (un véhicule ou composant par ligne). 0 doublon exact.
- **Couverture** : années modèles 1949–2027. Plaintes reçues (`DATEA`) du 03/01/1995 au 07/12/2026. 2 147 libellés de marque.
- **VIN** : `VIN` ne contient que 11 caractères au maximum dans le fichier (pas de numéro de série). Il manque dans 14,7 % des lignes.
- **Données personnelles ou sensibles** : `CITY`, `STATE`, `DEALER_NAME`, `DEALER_TEL`, `DEALER_CITY`, `DEALER_ZIP` et `CDESCR` (texte libre du plaignant, jusqu'à 2 048 caractères) **ne doivent pas être importés dans AutoParc**, car ils sont inutiles au catalogue. `VEHICLE_OPERATOR` est vide dans plus de 99,99 % des lignes.
- **Qualité** : champs techniques très peu remplis (`NUM_CYLS` 80 % nul, `DRIVE_TRAIN` 77 %, `FUEL_TYPE` 74 %, champs pneus et sièges > 99 %). Valeurs sentinelles : `FAILDATE = 19010101`, `DOT = "FILL IN"`, `DEALER_ZIP = 99999`.

### 3.3 Enquêtes — FLAT_INV (`src.inv`)
- **Lignes** : 154 518 pour 5 363 numéros d'action (`NHTSA_ACTION_NUMBER`, préfixes mesurés : PE 2 332, EA 1 934, DP 514, RQ 248, SQ 159, EQ 85, AQ 43, autres 48). Il n'y a pas de clé unique simple : le grain est action × marque × modèle × année × composant, et 1 363 lignes ont un véhicule vide.
- **Relations** : `CAMPNO` (renseigné à 81 %) correspond à `rcl.CAMPNO` pour 2 453 des 2 826 campagnes distinctes (86,8 %).
- **Couverture** : années modèles 1965–2027, enquêtes ouvertes du 10/03/1972 au 01/12/2026, 673 marques. `SUMMARY` fait jusqu'à 5 902 caractères.

### 3.4 Bulletins techniques — TSBS_RECEIVED 1995–2026 (`src.tsbs`)
- **Lignes** : 5 949 771, une par document × marque × modèle × année × composant. 262 445 documents (`NHTSA_ID_NUMBER`) et 200 701 identifiants constructeur (`TSB_DOCUMENT_ID`), car un même identifiant peut couvrir plusieurs documents ou révisions.
- **Doublons** : 44 986 lignes sont des **doublons exacts**, à dédoublonner avant tout usage.
- **Couverture** : années modèles 1955–2028 (9999 = non précisée). Ajouts au fichier du 05/01/1995 au 09/12/2026. 881 libellés de marque.
- **Qualité** : `MFR_COMPONENT_SYSTEM` et `MFR_COMPONENT_SUBSYSTEM` sont vides dans 99 % des lignes, et `REPLACEMENT_SERVICE_BULLETIN_NUMBER` dans 98,7 % (avec des valeurs parasites, par ex. `]'=.PPPPPPPP;`). Le résumé (`SUMMARY`) est tronqué à 4 000 caractères. **Le texte intégral des bulletins n'est pas dans ces fichiers** : seul le résumé y est.

### 3.5 Communications constructeur — MFR_COMMS_RECEIVED 1995–2026 (`src.mfr_comms`)
- **Lignes** : 1 240 807, avec 115 doublons exacts. 262 429 documents.
- **Relation** : `TSB/Document ID` correspond à `tsbs.NHTSA_ID_NUMBER` pour 262 428 documents. Le résumé est identique à celui du TSB pour 244 890 d'entre eux (93,3 %). **C'est une vue condensée des mêmes documents** (années regroupées en liste), pas une seconde source indépendante. Les candidats OEM des deux jeux se recouvrent donc presque entièrement.
- `Model Year` est une liste textuelle d'années, jusqu'à 274 caractères.

### 3.6 EPA / DOE — vehicles.csv (`src.epa_vehicles`)
- **Lignes** : 50 744. **Clé** : `id`, unique. Années 1984–2027, 146 marques.
- **Contenu** : consommations et émissions selon les cycles américains, cylindrée (`displ`), cylindres, transmission (`trany`), `eng_dscr` (court descripteur libre, 36,5 % nul), `baseModel`, `VClass`.
- **Codes** : aucun code moteur constructeur structuré. `eng_dscr` ne contient que 2 des 49 codes moteur AutoParc. Pas de code châssis.
- **Qualité** : valeurs sentinelles `-1` (`co2`, `feScore`, `ghgScore`) et `0` pour « sans objet ». Les dates `createdOn`/`modifiedOn` sont du texte au format Java (`Tue Jan 01 00:00:00 EST 2013`).
- AutoParc utilise déjà NRCan (Canada) et non l'EPA pour les consommations (`motorisations`, voir `AUTOPARC_MAPPING.md`).

### 3.7 vPIC API — makes.json, variables.json
- `makes.json` : 12 473 marques (`Make_ID` et `Make_Name` uniques), y compris des carrossiers et fabricants de remorques.
- `variables.json` : 145 variables de décodage (`ID`, `Name`, `DataType` ∈ {lookup, int, string, decimal}, `GroupName`, description HTML).

### 3.8 Base vPIC (`vPICList_lite_2026_11`)
- **Restauration** : réussie en 11 s, 0 erreur, dans une instance PostgreSQL 18.6 dédiée (port 55460, socket local, pas d'écoute TCP, répertoire `work/pg18-vpic`). L'instance déjà présente sur 55418 n'a pas été touchée.
- **Inventaire** : 97 tables, 3 vues (`vncsabodytype`, `vncsamake`, `vncsamodel`), 15 fonctions, 184 index, 96 clés primaires, 15 clés étrangères. Taille 1,35 Go.
- **Tables principales** : `wmiyearvalidchars` 8,8 M lignes, `pattern` 1,69 M, `vehiclespecpattern` 233 k, `wmi_vinschema` 41 885, `model`/`make_model` 32 444, `vinschema` 25 374, `manufacturer` 23 203, `wmi` 13 048, `make` 12 426.
- **Fonctions** : `spvindecode(vin, includeprivate, year, includeall, nooutput)` décode un VIN. `spvindecodemultiple(varchar[])` fait la même chose **en lot, limité à 100 VIN par appel** (erreur explicite au-delà). On trouve aussi `fvincheckdigit`, `fvinmodelyear2`, `fvinwmi`, `spvindecode_errorcode`, etc. Le détail est dans `DATA_DICTIONARY.csv` (lignes `vpic.*`).
- **Relations** : `wmi` → `wmi_vinschema` → `vinschema` → `pattern` (élément, clé, valeur) → tables de référence (`make`, `model`, `bodystyle`…). Le code moteur (« Engine Model », élément 18), la série (34, 110) et la finition (38, 109) sont des valeurs libres saisies par le constructeur.
- **Couverture** : schémas VIN 1980–2039. 11 799 WMI ont un pays, dont 10 331 aux États-Unis. Ne couvre que les véhicules déclarés à NHTSA pour le marché américain : **les VIN de véhicules japonais d'importation (numéros de châssis JDM) ou européens ne sont pas décodables**.
- **Tests de décodage** (VIN anonymisés : 11 premiers caractères conservés, le reste masqué) :
  - Exemples publics de la documentation NHTSA : `5UXWX7C5*BA` donne BMW X3 2011 xDrive35i (erreur 6, VIN incomplet). `5YJSA3DS*EF` donne Tesla Model S 2014 (erreurs 5, 6, 14). Le décodage local et l'API publique (`DecodeVinValues`) donnent un résultat **identique, champ par champ**.
  - Cas synthétiques invalides : codes d'erreur 6, 7, 11 et 400 renvoyés comme attendu. Un numéro de châssis au format JDM est rejeté (erreurs 6, 7, 11, 400).
  - 6 VIN du garage AutoParc (lus par SELECT, non reproduits ici) : 5 décodés proprement (code 0) et 1 avec les erreurs 1 et 400 (caractère de contrôle faux ou caractère invalide). La marque, le modèle et l'année concordent avec AutoParc dans les 6 cas. vPIC fournit en plus le code moteur (par ex. `2AR-FE`, `2ZR-FE`, `PE`) et la série (`ASV50L`, `ZRE172L`). Deux incohérences de génération sont détaillées dans `AUTOPARC_MAPPING.md`.
- **Performances** (machine de travail, sans réglage) : environ 0,1 s par VIN via un appel psql isolé, 60 ms par VIN en séquence dans une même session (16,6 VIN/s), 70 ms par VIN en lot de 60. Ces mesures ont été faites sur un seul poste et ne sont pas transposables telles quelles à Render.

## 4. Relations entre fichiers

| De | Vers | Clé | Taux de correspondance mesuré |
|---|---|---|---|
| `mfr_comms.tsb_document_id` | `tsbs.nhtsa_id_number` | ID NHTSA du document | 262 428 / 262 429 |
| `inv.campno` | `rcl.campno` | numéro de campagne NHTSA | 2 453 / 2 826 (86,8 %) |
| `tsbs.mfr_internal_campaign_id…` | `rcl.campno` | — | 0 (identifiants constructeur, pas NHTSA) |
| `cmpl.odino` | (interne) | regroupement des lignes d'une plainte | — |
| `rcl/cmpl/inv/tsbs` (marque, modèle, année) | `vpic.make`/`vpic.model` | **libellé texte, pas d'identifiant commun** | non mesuré exactement ; les libellés diffèrent (par ex. « MERCEDES-BENZ » / « Mercedes-Benz », modèles avec suffixes) |
| `cmpl.vin` (11 car.) | vPIC | décodage d'un VIN partiel possible | non testé à grande échelle |
| `epa.id` | autres | aucune clé partagée | — |

Il n'y a **aucun identifiant véhicule commun** entre NHTSA, l'EPA et AutoParc. Tout rapprochement repose sur des libellés et des années. Il est donc approximatif et ne distingue pas les générations.

## 5. Couverture par rapport au référentiel AutoParc (production, lu par SELECT)

Référentiel AutoParc au 10/12/2026 : 33 marques et 345 modèles ou générations. La correspondance se fait par nom de marque et de modèle (normalisés), sans distinguer les générations.

| Jeu | Modèles AutoParc avec ≥1 ligne (toutes années) | … dans les années de production AutoParc | Total modèles |
|---|---|---|---|
| epa_vehicles | 79 | 66 | 345 |
| rcl | 175 | 160 | 345 |
| cmpl | 186 | 177 | 345 |
| inv | 154 | 113 | 345 |
| tsbs | 183 | 176 | 345 |
| mfr_comms | 183 | 176 | 345 |
| vpic | 181 | — | 345 |

Volumes par marque (lignes brutes dont la marque correspond) :

| Marque AutoParc | EPA | Rappels (RCL) | Plaintes (CMPL) | Enquêtes (INV) | TSB lignes | MFR_COMMS lignes | Modèles vPIC (nom) |
|---|---|---|---|---|---|---|---|
| Apsonic | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| BMW | 2739 | 5275 | 41735 | 9882 | 215449 | 144659 | 265 |
| Caterpillar | 0 | 57 | 12 | 24 | 1146 | 934 | 21 |
| Chevrolet | 4620 | 6199 | 254864 | 3951 | 854496 | 616846 | 124 |
| Citroën | 0 | 6 | 0 | 0 | 0 | 0 | 1 |
| Daihatsu | 17 | 9 | 15 | 8 | 0 | 0 | 3 |
| Fiat | 84 | 126 | 1910 | 19 | 4425 | 3215 | 12 |
| Ford | 3979 | 16785 | 388881 | 10433 | 128903 | 98179 | 149 |
| Honda | 1249 | 10787 | 129381 | 16625 | 41562 | 33880 | 359 |
| Hyundai | 1128 | 1769 | 79632 | 9837 | 37556 | 26419 | 38 |
| Isuzu | 434 | 762 | 5699 | 260 | 13957 | 10227 | 46 |
| JCB | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Jeep | 1183 | 1753 | 126501 | 1634 | 62866 | 46841 | 24 |
| John Deere | 0 | 26 | 14 | 35 | 36 | 35 | 18 |
| Kia | 918 | 1499 | 63671 | 12796 | 30866 | 20062 | 25 |
| Land Rover | 413 | 2793 | 6732 | 208 | 63505 | 45698 | 12 |
| Lexus | 787 | 5891 | 15564 | 2075 | 89471 | 65823 | 18 |
| Mazda | 1166 | 908 | 30284 | 7306 | 88015 | 60196 | 28 |
| McCormick | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Mercedes-Benz | 2132 | 47264 | 34252 | 2010 | 228819 | 183006 | 62 |
| Mitsubishi | 1152 | 1587 | 14538 | 2361 | 30857 | 17884 | 32 |
| Nissan | 1758 | 3502 | 98525 | 3344 | 68631 | 47500 | 44 |
| Opel | 0 | 25 | 6 | 0 | 1466 | 1018 | 6 |
| Peugeot | 98 | 64 | 17 | 4 | 4 | 4 | 4 |
| Renault | 56 | 78 | 80 | 24 | 0 | 0 | 5 |
| Sinotruk | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| SsangYong | 0 | 0 | 1 | 0 | 0 | 0 | 0 |
| Subaru | 1066 | 1987 | 35532 | 4754 | 90814 | 63879 | 26 |
| Suzuki | 515 | 683 | 6591 | 115 | 2168 | 1672 | 181 |
| TVS | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Toyota | 2681 | 10215 | 141963 | 6332 | 150298 | 113954 | 58 |
| Volkswagen | 1374 | 1920 | 50637 | 901 | 232077 | 167459 | 40 |
| Yamaha | 0 | 623 | 2585 | 60 | 588 | 516 | 271 |

Lecture :
- **Aucune donnée** pour les deux-roues et engins africains ou indiens (Apsonic, TVS), ni pour Sinotruk, JCB, McCormick et SsangYong. Presque rien pour Peugeot, Renault, Citroën et Opel, qui ne sont pas (ou plus) vendus aux États-Unis.
- Les années modèles américaines ne sont pas les années de commercialisation africaines ou japonaises. Une Corolla du marché US ne garantit pas les mêmes pièces qu'une Corolla importée d'Europe ou du Japon.

Codes véhicule :

| Codes AutoParc | n | dans vPIC (Engine Model / Series / Trim) | dans texte TSB | dans EPA eng_dscr | dans texte rappels |
|---|---|---|---|---|---|
| engine_codes | 49 | 41 | 30 | 2 | 6 |
| chassis_codes | 80 | 4 | 0 | 0 | 0 |
| generation_codes | 120 | 17 | 46 | 0 | 20 |

- Codes moteur AutoParc absents de vPIC : `1006-60T`, `1GD-FTV`, `1KD-FTV`, `2GD-FTV`, `2KD-FTV`, `2NZ-FE`, `2SZ-FE`, `5L-E`. Ce sont essentiellement les **diesels Toyota (KD, GD) et des moteurs non vendus aux États-Unis**, qui sont pourtant courants à Ouagadougou.
- Codes châssis : 4 sur 80 seulement dans vPIC, aucun ailleurs. Les mentions de codes de génération dans les textes TSB sont surtout du **bruit** : des chaînes de type `[A-Z]{1,3}\d{2,4}` qui coïncident avec d'autres sigles.

## 6. Références OEM dans les TSB et communications constructeur

Méthode, script et tests : `tools/oem_extractor.py`, `tools/run_extraction.py`, `tools/test_oem_extractor.py` (22 tests). Évaluation : `annexes/EVALUATION_EXTRACTION.csv` et `annexes/evaluation_metrics.json`. Détails dans `tools/README.md`.

- **Extraction** : regex par famille de formats constructeur (Toyota/Nissan/Hyundai-Kia 5-5, Honda 5-3-3, Mazda 4-2-3, Ford 4-5-2, Mopar 8 chiffres + 2 lettres, Subaru, Mercedes A…, BMW 11 chiffres, VAG 3-3-3, outils Kent-Moore, GM 8 chiffres). S'y ajoutent les marqueurs explicites (`P/N`, `PART NO`…) et des filtres de faux positifs (dates, téléphones, normes SAE, VIN, numéros de série). L'identifiant du document lui-même est exclu.
- **Résultat** : 7 682 documents sur 524 870 (3 830 TSB et 3 852 communications) contiennent au moins un candidat. 14 079 occurrences, 12 203 couples (document, référence) et **4 453 références distinctes** : 4 232 pièces, 41 outils, 193 autres (logiciels, publications, kits de test).
- **Rôle** (selon le contexte) : 1 433 « nouvelle », 200 « ancienne », 12 446 « non précisé ». Les rôles ne sont attribués que lorsque la phrase le dit (« replaced by », « new part number », « supersedes »…). Aucun lien ancienne → nouvelle n'est créé.
- **Évaluation manuelle** : 249 cas tirés au hasard (graine 20261210), stratifiés par famille de formats (au moins 8 par famille) et répartis entre les marques. Chaque cas a été jugé sur son contexte : référence exacte (Y), partielle ou tronquée (P), ou pas une référence (N). Résultat : 214 Y, 21 P, 14 N, soit une **précision stricte de 0,859** (IC 95 % 0,811–0,897) et tolérante de 0,944. Le type pièce/outil/autre est juste dans 94,9 % des cas.
- **Par famille** : BMW, GM, Subaru et Kent-Moore 1,0 ; Mopar 0,974 ; marqueurs explicites 0,936 ; Honda 0,75 ; Mercedes 0,722 ; Ford 0,706 ; Toyota 5-5 0,429 ; Mazda 0,375 ; VAG 0,25 (strict). **Les familles Toyota, Mazda et VAG ne sont pas fiables.**
- **Erreurs typiques** : année collée au modèle (« 2015-2016CR-VS »), plages de numéros de série, identifiants de communication Chrysler, suffixes tronqués, logiciels classés comme pièces, mots collés.
- **Références AutoParc** : aucune des 57 références OEM de production n'apparaît parmi les candidats, ni dans `rcl.MFR_COMP_PTNO`. La recherche en texte intégral a donné 1 seul résultat (26560145), un faux positif : des numéros GM adjacents dans le PIP5124.

## 7. Limites et résultats non vérifiés

1. L'évaluation a été faite par **un seul évaluateur, qui est aussi l'auteur de l'extracteur**. Les règles ont été ajustées après un premier coup d'œil sur un autre échantillon (graine 7), ce qui crée un léger biais optimiste. **Le rappel n'a pas été mesuré.**
2. Être une « référence exacte » dans le texte ne dit rien de la compatibilité : la référence peut concerner un autre marché, une autre motorisation ou une plage de VIN précise.
3. La couverture AutoParc a été calculée par correspondance de noms, sans tenir compte des générations ni des marchés. Les taux sont des **ordres de grandeur**.
4. Les versions des fichiers sont datées par le `Last-Modified` serveur, pas par une version officielle. Je n'ai pas vérifié si NHTSA modifie ses fichiers dans la journée.
5. Les types des fichiers MFR_COMMS et EPA sont observés et non documentés (pas de dictionnaire officiel trouvé pour MFR_COMMS).
6. Seuls 2 VIN publics ont servi à comparer le vPIC local et l'API. L'écart possible entre la version locale (novembre 2026) et l'API en ligne n'a pas été mesuré au-delà.
7. Le statut juridique des résumés rédigés par les constructeurs n'est pas vérifié (voir `LICENSE_REVIEW.md`).
8. Les performances ont été mesurées sur la machine d'audit uniquement.
