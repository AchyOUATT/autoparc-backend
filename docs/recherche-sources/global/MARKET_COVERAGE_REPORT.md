# Couverture des marchés — sources internationales (phase 2)

Date : 10/12/2026 (heure de Ouagadougou, UTC+0). Données dans `/workspace/autoparc-data/global_sources/<source>/` (originaux en lecture seule + documentation), travail intermédiaire dans `global_work/`. Les 26 fichiers américains de la phase 1 (`autoparc_sources/`) sont seulement référencés.

## 1. Pourquoi cette phase : le parc burkinabè

D'après l'Annuaire statistique 2023 de l'INSD (tableaux 3.6.08 à 3.6.11, source DGTTM / DGESS Transport) :

- parc cumulé immatriculé fin 2023 : **586 523 automobiles**, dont **386 577 voitures particulières** et 57 510 camionnettes, plus 4,32 millions de deux-roues ;
- âge moyen d'une voiture particulière **à sa première immatriculation au Burkina : 12 ans**, stable de 2016 à 2023 (occasions importées) ;
- répartition par âge des voitures particulières en 2021 (241 343 véhicules ventilés) : 9 309 de 0 à 5 ans, 23 213 de 5 à 10 ans, 53 944 de 10 à 15 ans, 60 264 de 15 à 20 ans, 42 466 de 20 à 25 ans, 24 973 de 25 à 30 ans, 36 483 de 30 ans et plus. **90 % ont plus de 10 ans et 68 % plus de 15 ans** ;
- 19 848 premières mises en circulation de voitures particulières en 2023 (28 238 en 2022).

Aucune source burkinabè accessible ne donne la marque, le modèle ou l'année de fabrication : DGTTM (transports.gov.bf en maintenance, PDF du tableau de bord en 404), Douanes (douanes.bf : certificat TLS auto-signé, non contourné), data.gov.bf (réponse vide). Conséquence : pour AutoParc, ce sont les sources **historiques** (véhicules de 1995 à 2015) qui comptent, plus que les catalogues de véhicules neufs.

## 2. Couverture par source

| Source | Pays / marché | Statut | Volume utile | Période couverte | Nature de l'année | Codes moteur / châssis |
|---|---|---|---|---|---|---|
| EEA (voitures M1 + utilitaires N1) | UE-27 (+ IS, NO) | échec | non téléchargé (services AEE en HTTP 503) | voitures 2010–2025 (2025 provisoire), utilitaires depuis 2012, selon les métadonnées data.europa.eu | année de surveillance = 1re immatriculation dans l'UE | non vérifié |
| ADEME Car Labelling | France | téléchargé | 3 604 versions | catalogue courant | aucune | non |
| RDW | Pays-Bas | téléchargé (agrégé) | 9 667 851 véhicules agrégés (25 marques  voitures + utilitaires) sur 12 35 M | 1950–2026 | date de 1re admission (monde) | type/variante/exécution ; code moteur via TGK (12 marques) |
| ASTRA TARGA / TAS | Suisse | téléchargé | 212 052 homologations (M1 128 678, N1 43 401) | 1995–2026 | date d'homologation suisse | oui : engineType, code moteur frappé, variante (code châssis Toyota), masque VIN |
| Traficom | Finlande | téléchargé | 5 260 993 véhicules (2 632 274 M1) + 10,5 M versions WVTA | 1950–2026 | mise en service / 1re immatriculation ; WVTA : aucune | oui : code moteur (WVTA), variante/version, VIN 10 car. |
| VCA | Royaume-Uni | échec | documentation seule | — | — | — |
| MLIT 自動車燃費一覧 | Japon | téléchargé | 494 fichiers ; 46 655 lignes tabulaires | listes 2013–2026 en Excel (véhicules en vente 2012–2025) ; 2004–2012 en PDF | édition de la liste | oui : 型式 (code châssis) + 原動機型式 (code moteur) |
| KEA 표시연비 | Corée du Sud | téléchargé | 4 203 modèles | étiquettes en vigueur | aucune | non |
| MIIT | Chine | accès restreint | — | — | — | — |
| Green Vehicle Guide | Australie | accès restreint | — | — | — | — |
| SASO | Arabie saoudite / Golfe | échec | — | — | — | — |
| Thailand Eco Sticker | Thaïlande | accès restreint | — | — | — | — |
| Wikidata | mondial (collaboratif) | échec | — | — | production déclarée | codes de génération dans les libellés (non officiels) |
| INSD Burkina Faso | Burkina Faso | téléchargé (PDF) | 2 annuaires PDF | 2014–2023 | stock au 31/12 ; âge à l'immatriculation | non |
| RTMC / eNaTIS | Afrique du Sud | téléchargé (PDF) | 1 PDF (parc par classe et province) | sept. 2026 | date du relevé | non |
| NAAMSA | Afrique du Sud | téléchargé (PDF) | 1 rapport flash (ventes de novembre 2026) | nov. 2026 | mois de vente | non |

## 3. Couverture géographique utile pour le Burkina Faso

- **Europe (NL, FI, CH, FR)** : bien couverte, avec un historique long (RDW et Traficom : véhicules encore en circulation mis en route depuis les années 1970 ; ASTRA : homologations depuis 1995). L'Europe est l'une des origines des occasions importées en Afrique de l'Ouest (part non mesurée faute de données douanières). Ces sources contiennent les codes moteur et les variantes européennes.
- **Japon** : MLIT couvre les véhicules neufs du marché japonais depuis 2004 (Excel depuis l'édition 2013) avec le 型式 et le code moteur. Utile pour les occasions japonaises (Toyota, Nissan, Mazda, Mitsubishi, Suzuki, Honda), mais seulement pour les modèles JDM.
- **Corée** : KEA ne donne que les modèles courants, sans année ni code moteur.
- **Golfe, Asie du Sud-Est, Chine, Australie** : non couverts (SASO en échec, Thaïlande et MIIT en accès restreint, GVG sous contrat). Ce sont pourtant les marchés des variantes « monde » (Hilux TRN/KUN, Corolla NZE, Land Cruiser 70, Hiace, Pajero, L200, Navara D22/D40) très présentes en Afrique de l'Ouest. **C'est le principal trou de couverture.**
- **Afrique** : seulement des agrégats (INSD, eNaTIS par classe, NAAMSA ventes neuves) ; aucune donnée marque/modèle/année ouverte.
- **États-Unis (phase 1)** : EPA en année-modèle US ; mauvais reflet du parc ouest-africain (voir `GLOBAL_VEHICLE_MAPPING.md`, §3).

## 4. Couverture historique

| Source | Début | Fin | Remarque |
|---|---|---|---|
| RDW (parc) | 1950 | 2026 | véhicules encore immatriculés ; les années anciennes sont sous-représentées (casse) |
| Traficom (parc) | 1950 | 2026 | idem ; parc âgé (moyenne finlandaise élevée) |
| ASTRA | 1995 | 2026 | homologations suisses, toutes générations depuis 1995 |
| MLIT | 2004 | 2026 | Excel 2013–2026, PDF 2004–2012 |
| EPA (phase 1) | 1984 | 2027 | années-modèles US |
| ADEME, KEA | — | 2026 | catalogues courants seulement |
| Wikidata | — | — | dates de production déclarées, collaboratives |

## 5. Volumes et espace disque

| Dossier | Taille |
|---|---|
| global_sources/ademe | 1.2M |
| global_sources/astra | 429M |
| global_sources/eea | 24K |
| global_sources/insd_bf | 11M |
| global_sources/kea | 384K |
| global_sources/mlit | 156M |
| global_sources/naamsa_za | 376K |
| global_sources/natis_za | 120K |
| global_sources/rdw | 196M |
| global_sources/traficom | 1.6G |
| global_sources/vca | 728K |
| **global_sources (total)** | **2.4G** |
| global_work (index, agrégats, clone en lecture seule, venv) | 130M |

Gros fichiers volontairement **non** téléchargés : registre RDW complet (16,9 M lignes, remplacé par des agrégats serveur), ASTRA `json-Files-*.zip` (859 Mo, redondant avec le CSV) et `STNR-eDatenblatt` (858 Mo, données COC par véhicule), fichiers annuels EEA (plusieurs Go chacun, données individuelles ; à agréger en flux quand le service reviendra).

## 6. Sources en échec ou à accès restreint — démarche

| Source | Statut | Constat | Démarche |
|---|---|---|---|
| EEA | échec | Services AEE (datahub, sdi.eea.europa.eu, discodata) en « Temporary disruption » (HTTP 503 / délai dépassé) le 2026-12-10. Métadonnées récupérées via data.europa.eu. Relancer plus tard ; ne pas stocker les fichiers annuels individuels : agréger à la volée. | voir LICENSE_REVIEW_GLOBAL.md |
| VCA | échec | La page officielle de téléchargement renvoie HTTP 302 vers « / » (accueil). La VCA indique « Due to technical issues, the latest version of the data is not currently available ». Démarche : écrire à fuel@vca.gov.uk. | voir LICENSE_REVIEW_GLOBAL.md |
| MIIT | accès restreint | MIIT / 装备工业发展中心 : 道路机动车辆生产企业及产品公告 en consultation interactive (requêtes par modèle) ; aucun export en masse ni licence publiée. 燃料消耗量 : yhgscx.miit.gov.cn, consultation seule. Démarche : demande officielle au MIIT-EIDC ou abonnement. | voir LICENSE_REVIEW_GLOBAL.md |
| Green Vehicle Guide | accès restreint | Green Vehicle Guide : export CSV seulement par recherche ; l'accès en masse (Third Party Web Service) exige d'accepter le Third Party User Licence Agreement (gvg@infrastructure.gov.au). | voir LICENSE_REVIEW_GLOBAL.md |
| SASO | échec | Page Open Data inaccessible (URLError: <urlopen error [SSL: UNEXPECTED_EOF_WHILE_READING] EOF occurred in violation of protocol (_ssl.c:1029)>). D'après l'annuaire public, SASO publie « Fuel Economy Labels for vehicles » et une API (inscription probable). | voir LICENSE_REVIEW_GLOBAL.md |
| Thailand Eco Sticker | accès restreint | Eco Sticker (OIE) : portail de consultation JavaScript ; data.go.th répond HTTP 403 depuis la machine de collecte ; aucun jeu structuré ni licence trouvé. | voir LICENSE_REVIEW_GLOBAL.md |
| Wikidata | échec | Échec : le service de requêtes WDQS répond HTTP 429 (« limitation agressive à 1 requête/min », Retry-After 1000 s) lors des 3 essais (01:57, 02:20, 03:20 UTC). Aucune donnée téléchargée. Relancer : python3 telecharger_sources_v3.py --only wikidata (une requête combinée, pause 61 s). | voir LICENSE_REVIEW_GLOBAL.md |
| Burkina Faso (DGTTM, Douanes, data.gov.bf) | échec | site DGTTM en maintenance, PDF du tableau de bord en 404 ; douanes.bf certificat auto-signé ; data.gov.bf réponse vide | demande écrite DGTTM / DGD pour un extrait agrégé marque × modèle × année |
| Green Transport (Afrique du Sud) | inexistant (en ligne) | page NAAMSA /ecelabels en 404 ; aucun jeu d'étiquetage trouvé | — |

## 7. État final et éléments partiels

- **RDW** : complet pour les 25 marques suivies (agrégats) ; codes moteur TGK pour 12 marques seulement. Registre individuel volontairement non téléchargé.
- **MLIT** : listes tabulaires H25–R8 (2013–2026) analysées ; PDF H16–H24 (2004–2012) téléchargés mais **non analysés** (partiel). Les noms katakana ne sont pas traduits (Wikidata indisponible).
- **Wikidata** : échec (HTTP 429 persistant sur WDQS), aucune donnée.
- **EEA, VCA, SASO** : échec ; **MIIT, GVG, Thaïlande** : accès restreint.
