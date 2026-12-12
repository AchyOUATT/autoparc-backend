# Sources prioritaires — phase 3 (recherche ciblée)

Date : 10/12/2026, entre 09:52 et 10:30 environ (heure de Ouagadougou, UTC+0).
Détail source par source (30 colonnes) : `PRIORITY_SOURCES_PHASE3.csv` (38 sources). Échantillons : `global_sources/<source>/`. Script de génération : `global_work/phase3/build.py` (+ `rows.jsonl`).

**Rien n'a été modifié** en production, dans le dépôt, dans les fichiers d'origine ni dans les 26 fichiers NHTSA/EPA. Aucun compte créé, personne contacté. Seuls de petits échantillons ont été téléchargés (le plus gros : barème KRA, 705 Ko).

> Règle rappelée : aucune des sources ci-dessous ne prouve une compatibilité de pièce. Les registres et homologations **identifient** un véhicule (code châssis, code moteur, années, usine). Les catalogues d'équipementiers donnent au mieux un niveau `aftermarket_crossref` (ligne candidate). Aucune compatibilité n'est déduite d'une correspondance de modèle.

Priorité : **P1** = ouverte, réutilisable, directement utile ; **P2** = utile mais restreinte (licence absente, consultation seulement, couverture partielle) ; **P3** = marginale, échec ou non vérifiée.

## 1. Les 10 sources les plus utiles

| # | Source | Données vérifiées | Licence | Prio |
|---|---|---|---|---|
| 1 | **Israël – véhicules radiés + poids lourds** (data.gov.il, `IL-MOT-HIST`) | Par véhicule : code modèle constructeur complet (KUN15L-PRPSHW, GUN125L-DTFSHW), **code moteur** (2KD, 2GD, OM501), année de fabrication, **usine d'origine** (Toyota Afrique du Sud, Thaïlande, Japon), date de radiation. Radiés depuis 2000 = générations de 10 à 25 ans. Poids lourds : Actros 3241 / OM501. | Licence data.gov.il : « usage commercial et non commercial permis », citation de la source, pas d'atteinte à la vie privée ni de croisement | P1 |
| 2 | **Israël – registre actif** (`IL-MOT-REG`) | Mêmes champs pour 6,5 M véhicules actifs (particuliers ≥1996, utilitaires ≤3,5 t ≥1998) ; 26 593 lignes « HILUX » | idem | P1 |
| 3 | **Israël – catalogue des modèles + quantités** (`IL-MOT-WLTP`) | Agrégé, sans donnée personnelle : code modèle × année de fabrication × cylindrée × puissance × 4x2/4x4 × carrosserie ; volumes actifs/inactifs | idem | P1 |
| 4 | **Tchéquie – registre RSV** (`CZ-RSV`) | VIN complet, **Typ motoru** (code moteur), type/variante/version CE, n° de réception, date de 1re immatriculation, véhicules importés | Données ouvertes (loi 106/1999 Sb.), conditions détaillées non relues | P1 |
| 5 | **France – ADEME 2001–2015** (`FR-ADEME-HIST`) | Version commerciale × **CNIT** (case D.2.1 de la carte grise française) × énergie × puissance, véhicules vendus en France 2001–2015 | Licence Ouverte (fr-lo) | P1 |
| 6 | **Japon – MLIT 燃費一覧 2004–2012** (`JP-MLIT-NENPI-PDF`, déjà sur la box) | 型式 + 原動機型式 des JDM 2003–2012, à extraire des PDF | PDL1.0 | P1 |
| 7 | **Kenya – barème KRA CRSP 2025** (`KE-KRA-CRSP`) | 5 279 versions, 3 437 « Model number » (codes JDM avec préfixe d'émissions, Hilux Afrique du Sud GUN125R/GUN126R), cylindrée, carburant, carrosserie | aucune licence trouvée | P2 |
| 8 | **Ouganda – URA Used Motor Vehicle Database** (`UG-URA-UMVD`) | Code modèle + année + pays d'origine + cylindrée (ex. Hiace TRH219W 2017, Pajero KS10GH) | aucune licence lue | P2 |
| 9 | **UE – Safety Gate** (`EU-SAFETYGATE`) | Rappels : code de type/réception, **dates de production**, pays d'usine | CC0 (XML) | P2 |
| 10 | **VIC filter Catalogue** (`EQ-VIC`) | Recherche officielle gratuite par véhicule, référence et **références croisées**, années 1975–2026, véhicules japonais | « All Rights Reserved » : consultation seulement | P2 |

Juste après : Japon – rappels MLIT (plages de châssis + dates de fabrication par 型式), GSO Mutabiq (versions « GCC spec »), catalogues KYB et DENSO Moyen-Orient/Afrique, TecDoc Moyen-Orient (consultation gratuite après inscription, reprise interdite).

**Découverte principale** : les jeux du ministère israélien des Transports sont la seule source ouverte trouvée qui associe, véhicule par véhicule, code châssis complet, code moteur, année de fabrication et usine pour les pick-up et utilitaires « monde » (Hilux sud-africains et thaïlandais, Hiace, L200, D-Max, Navara) **et** pour les générations anciennes. Ils comblent en partie le trou « Golfe / Thaïlande / Afrique du Sud » de la phase 2. Israël n'est pas un pays du Golfe : ces données décrivent les variantes vendues en Israël, pas les versions GCC.

## 2. Synthèse par marché

### 2.1 Afrique (priorité 1)
- **Afrique de l'Est, barèmes douaniers** : Kenya (KRA CRSP, Excel) et Ouganda (URA, PDF) publient les codes modèle réellement importés (occasions japonaises surtout). Licence non trouvée : à utiliser comme aide à l'identification, pas à republier. Tanzanie (TRA UMVVS) : HTTP 503, consultation seulement. Ghana (ICUMS) : consultation par VIN seulement.
- **Afrique de l'Ouest francophone** (Burkina, Côte d'Ivoire, Sénégal) et Maroc : **aucune donnée ouverte** marque × modèle × code. Les douanes évaluent par VIN, Argus/KBB ou SYDAM Auto. La NARSA (Maroc) ne publie que des statistiques.
- **Afrique du Sud** : le NRCS ne publie pas de registre d'homologation. La variante sud-africaine (Hilux, Fortuner, exportée en Afrique) n'apparaît en open data qu'indirectement, dans les registres israéliens (usine « טויוטה ד. אפרי ») et le barème kenyan (GUN125R).
- **Pièces** : seuls KYB et DENSO publient des catalogues dédiés Moyen-Orient/Afrique (PDF, contenu non lu, licence inconnue).

### 2.2 Moyen-Orient et Golfe (priorité 2)
- **Israël** : 3 sources P1 + rappels (CC BY), voir §1.
- **CCG** : GSO Mutabiq Fuel Economy Guide = versions « GCC spec » récentes (marque, modèle, année-modèle, code de variante, cylindrée, transmission), consultation seulement. SASO toujours inaccessible (phase 2). Arabie saoudite : rappels (recalls.sa), sans code. Les données d'immatriculation saoudiennes par marque/modèle ne sont vendues que par un acteur commercial (CarTrust, d'après un résultat de recherche).
- **Pièces** : TecDoc Moyen-Orient (EN/AR/FR), consultation gratuite après inscription, copie systématique interdite. PartSouq (catalogues OEM via un revendeur) : information « for customers information only », pas une preuve constructeur.

### 2.3 Europe (priorité 3)
- **Tchéquie (RSV)** : la plus riche des sources européennes ouvertes (VIN complet + code moteur), à ajouter à RDW, Traficom et ASTRA (phase 2).
- **France** : ADEME 2001–2015 avec le CNIT, la clé de la carte grise française des occasions « France au revoir ».
- **Flux d'export** : RDW `export_indicator` (919 789 véhicules néerlandais exportés ; top : Golf, Polo, Clio, Sprinter, Yaris, Corolla, Vito) et DGT Espagne (radiations « Exportación » avec type/variante/version). Aucun des deux ne donne le pays de destination.
- **Allemagne** : KBA SV 4 (HSN/TSN), PDF, reproduction soumise à accord. **Rappels** : Safety Gate (CC0).
- **Échecs** : EEA (discodata toujours en 503 ; le portail répond en 200), VCA (HTTP 403), API CEPiK Pologne (pas de connexion depuis la box).

### 2.4 Japon (priorité 4)
- MLIT 燃費一覧 2004–2012 : déjà sur la box, à extraire (P1).
- Rappels MLIT : 型式, plages de numéros de châssis, dates de fabrication exactes, organe concerné (PDF un par un).
- Équipementiers japonais : VIC (recherche en ligne officielle, avec références croisées) ; Union Sangyo : catalogue « en préparation » (rien en ligne).

### 2.5 Corée du Sud (priorité 5)
- Rappels TS (CSV, aucune restriction) : constructeur, modèle, période de production.
- API 자동차종합정보 : code moteur par immatriculation, mais sur inscription, avec une licence « 출처표시, 변경금지 » (pas d'œuvre dérivée) : peu exploitable.

### 2.6 Thaïlande (priorité 6)
- DLT : premières immatriculations par marque et modèle (CSV, « Open Data Common »), ex. Hilux Revo 46 230 pick-up en 2567 (2024). Sans code.
- Eco Sticker : demande d'accès en cours auprès de l'OIE.

### 2.7 Chine (priorité 7)
- MIIT et SAMR (rappels) : consultation seulement ; une page d'annonce testée redirige vers l'accueil, donc contenu non vérifié. Faible priorité pour un parc âgé.

## 3. Synthèse par type de donnée

| Donnée recherchée | Meilleures sources ouvertes trouvées | Lacune |
|---|---|---|
| Codes moteur constructeur | Israël (registre actif, radiés, poids lourds), Tchéquie RSV, MLIT (JP), ASTRA/Traficom/RDW (phase 2) | Golfe, Afrique |
| Codes châssis | Israël (code modèle complet), KRA Kenya, URA Ouganda, MLIT, rappels MLIT, Safety Gate, CZ (type/variante/version) | Golfe, Thaïlande (données officielles) |
| Générations et variantes | Israël (code + année de fabrication), ADEME 2001–2015, CZ, MLIT | — |
| Périodes de fabrication | Israël (année de fabrication par véhicule), rappels (Safety Gate, MLIT, Israël, Corée) | dates exactes de début et de fin de série : aucune source exhaustive |
| Marchés de destination | Israël (usine d'origine), Safety Gate (pays d'origine), GSO (GCC spec) | ventilation par marché : aucune source exhaustive |
| Références OEM | aucune source ouverte ; catalogues équipementiers (consultation) ; PartSouq (non officiel) | **lacune totale en open data** |
| Compatibilités de pièces | catalogues équipementiers (VIC, Sakura, KYB, DENSO, NGK, MANN) = aftermarket_crossref, consultation seulement | aucune donnée ouverte réutilisable |
| Équivalences entre équipementiers | VIC (Cross reference Search), Sakura (multi-références), TecDoc ME | réutilisation interdite (TecDoc) ou sans licence |

## 4. Partenariats ou accès gratuits possibles (aucun contact pris)

| Piste | Ce qui est possible | Source |
|---|---|---|
| OIE Thaïlande | demande d'accès en cours | phase 2 |
| Sakura Filter | sous-catalogues PDF « For Sub-Catalog requests, please contact your Account Officer » | sakurafilter.com/download |
| KYB Middle East & Africa, DENSO MEA | catalogues PDF publics ; demander une autorisation de réutilisation | kybme.com, denso.ae |
| TecDoc Moyen-Orient | consultation gratuite après inscription (pas de reprise de données) | autoscommunity.com, 10/11/2022 ; FAQ TecAlliance |
| MANN-FILTER | contenu produit pour partenaires via loadbee (communiqué 2020, non relu) | mann-filter.com |
| KRA (Kenya), URA (Ouganda) | demander les conditions de réutilisation des barèmes | — |
| DGTTM / DGD Burkina | extrait agrégé marque × modèle × année (déjà proposé en phase 2) | — |
| data.go.kr (Corée) | inscription gratuite pour l'API (licence sans modification) | data.go.kr |
| VCA (Royaume-Uni), GVG (Australie) | voir phase 2 | — |

Aucun programme « développeur », académique ou startup gratuit n'a été trouvé chez les équipementiers consultés. Leurs données structurées passent par TecDoc (contrat payant, étude séparée).

## 5. Limites et éléments non vérifiés

- **Licences non trouvées** : KRA, URA, GSO Mutabiq, KYB, DENSO, Sakura. **Non relues en détail** : CZ RSV (conditions NKOD), DLT Thaïlande (« Open Data Common » : titre seulement), DGT Espagne, MANN (citation via un résultat de recherche), KBA SV 4 (via un résultat de recherche).
- **Contenu non lu** : catalogues NGK (44,7 Mo), KYB (19,3 et 17 Mo) et DENSO (PDF non téléchargés à cause de la taille) ; résultats de recherche VIC et Sakura non testés (formulaires) ; Bosch et MAHLE connus seulement par des résultats de recherche ; annonces de rappel chinoises non vérifiées ; ICUMS Ghana non testé.
- **Données individuelles** : les registres israéliens et tchèque contiennent VIN, plaque et n° moteur. Les échantillons locaux israéliens ont été expurgés. Toute exploitation doit se faire en agrégat (modèle × code moteur × années), sans croisement (clause de la licence data.gov.il).
- **Qualité** : saisie libre (codes moteur mal orthographiés, libellés en hébreu, thaï, japonais) ; barème KRA avec doublons et valeurs aberrantes (GVW 315).
- **Natures d'année** à ne pas mélanger : Israël = année de fabrication ; CZ = 1re immatriculation ; ADEME = édition annuelle ; KRA = sans année ; URA = année-modèle déclarée ; rappels = période de production.
- **Hors périmètre demandé, non explorés** : Australie (RAV, rappels ACCC) et Nouvelle-Zélande (registre NZTA), deux marchés où circulent beaucoup de Land Cruiser 70, Hilux, D-Max, Ranger et d'occasions japonaises.
- **Wikidata** : de nouveau accessible (HTTP 200 vers 10:05, UTC+0) ; le script de phase 2 peut être relancé.

## 6. Pages qui demandent un navigateur

NEEDS_BROWSER: https://www.vehicle-certification-agency.gov.uk/fuel-consumption-co2/alternative-download-option/ (fetches failed; no browser has tried it yet)
NEEDS_BROWSER: https://www.mann-filter.com/en/catalog-region-selection.html (fetches failed; no browser has tried it yet)
NEEDS_BROWSER: https://partsouq.com/ (fetches failed; no browser has tried it yet)
NEEDS_BROWSER: https://umvvs.tra.go.tz/ (fetches failed; no browser has tried it yet)
NEEDS_BROWSER: https://www.samrdprc.org.cn/qczh/qczhgg1/202308/t20230808_109820.html (fetches failed; no browser has tried it yet)
NEEDS_BROWSER: https://www2.eiken-kk.co.jp/filtersearch/en/?t=q (formulaire de recherche ; résultats non testés)
NEEDS_BROWSER: https://www.sakurafilter.com/products (recherche expirée après 30 s par curl)
