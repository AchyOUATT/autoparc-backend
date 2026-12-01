# Filtre 90915-YZZE1 : première compatibilité documentée (01/12/2026)

Migration `2026_12_01_171500_poser_la_premiere_compatibilite_documentee_du_filtre_90915_yzze1`,
classe `App\Support\Toyota90915Yzze1PreuvesBoshoku`, rejouée à la fin de
`FiltresHuileBoutiqueSeeder`.

## 1. En bref

- **Constat.** La 90915-YZZE1 est en rayon depuis le 02/10/2026 (migration
  `2026_10_02_000005`) avec **zéro compatibilité** : le seeder la classait
  « en attente de vérification moteur par moteur ». Copie de production du
  27/11/2026 : article plateforme actif, numéro d'origine `90915-YZZE1`
  (principal), aucune ligne, aucune relation entre numéros, aucune archive,
  pas de dimensions, description « Visse, compact. Remplace par le
  90915-YZZN2 sur certains catalogues de service. ».
- **Une seule ligne ajoutée** : Lexus CT ZWA10 (`ct-zwa10`), moteur
  **2ZR-FXE**, **2018 → fin ouverte**, niveau `aftermarket_crossref`, donc
  **candidate** (jamais confirmée).
- **Fin ouverte = absence de borne documentée**, pas une compatibilité sans
  limite de date (écrit dans la note de la ligne).
- **Description corrigée** : elle ne dit plus « remplacé par le 90915-YZZN2 »
  (aucune source consultée ne l'établit) et nomme la seule application
  relevée.
- Aucun marché, mois, châssis, niveau confirmable, relation entre numéros ni
  dimension n'est posé. **Aucune application n'est reprise d'un numéro
  équivalent** (90915-TA001, 90915-10003, 90915-YZZN2, 90915-YZZJ1…) ni des
  listes de revendeurs.

## 2. Sources (consultées le 01/12/2026)

| # | Source | Nature | Ce qu'elle dit exactement | Usage |
|---|---|---|---|---|
| S1 | [Toyota Boshoku, lineup des filtres à huile, mis à jour en 12/2023](https://www.tb-filter.toyota-boshoku.com/en/wp-content/uploads/2023/12/231227-TBAS-lineup-table_OIL.pdf) | Catalogue de l'équipementier d'origine, vendu sous sa marque. Années = **années d'immatriculation**. Le PDF ne nomme pas de marché. | Ligne « LEXUS CT 2018~2019 2ZR-FXE HV 1.8L 90915-TA001 / 90915-YZZE1 OS-002 » ; ligne précédente « CT 2011~2018 2ZR-FXE 04152-40060 / 04152-YZZA7 OK-001 ». **C'est la seule ligne du PDF qui cite la YZZE1.** | Source principale, `aftermarket_crossref` |
| S2 | [Toyota Boshoku, recherche des tables de compatibilité](https://www.tb-filter.toyota-boshoku.com/ps/tbfdb/user/search/) (formulaire ; région, marque) | Même éditeur ; base en ligne par pays (Chine, France, Allemagne, Thaïlande, Royaume-Uni, États-Unis, Cambodge, Indonésie, Malaisie, Philippines, Singapour, Taïwan). | **Thaïlande, LEXUS** : mêmes deux lignes CT que S1 (« 2018~2019 2ZR-FXE 90915-TA001 / 90915-YZZE1 OS-002 »). Voir § 3.2 pour les autres pays. | Recoupement de S1, `aftermarket_crossref` ; marché **non posé** |
| S3 | EPC Toyota, groupe 15601, **miroir non officiel** : [CT ZWA10 marché général, catalogue 232310](https://toyota-epc.aftermarketcatalog.com/vehicle/GR/232310/g/15601), [Europe, catalogue 232510](https://toyota-epc.aftermarketcatalog.com/vehicle/EU/232510/g/15601) | **Non officiel** (le site se dit indépendant de Toyota). | Général : « 90915-10003, 5ZR-FXE ZWA10, 2017-09 → 2021-05 » et « 90915-10003, 2ZR-FXE ZWA10 ; 5ZR-FXE ZWA10, 2017-09 → 2021-08 ». Europe : « 90915-10003, 2ZRFXE, 5ZRFXE, ZWA10, 2017-09 → 2020-09 ». **Le numéro 90915-YZZE1 n'y figure pas.** | Recoupement de la **période** et du passage au filtre vissé ; jamais `manufacturer_epc` |
| S4 | [Miroir EPC, table d'interchangeabilité du 90915-YZZE1](https://toyota-epc.aftermarketcatalog.com/tools/history?number=90915-YZZE1) (marché général) | Non officiel | « 90915-YZZE1 → alternative 90915-YZZJ1, destination 01, 2020-06 ». La recherche par numéro « 90915-YZZE1 » ne trouve **aucune application** dans les quatre jeux (Europe, général, États-Unis, Japon). | Information seulement |
| S5 | Revendeurs : [PartsHat](https://partshat.com/product/toyota-genuine-90915-yzze1-oil-filter/), [Spares Expert](https://sparesexpert.com/product/90915-yzze1-oil-filter-toyota-universal-4-cylinders/), [Speero](https://speero.net/spare-parts/engine-trans/90915YZZE1?lang=en), [Prime Filters (PK)](https://primefilters.pk/product/toyota-genuine-oil-filter-90915-yzze1), [Rainbow Auto Parts](https://autopartsmaker.com/toyota-oil-filters/), [Tununue](https://tununue.com/products/487/oem-toyota-genuine-oil-filter-element-90915-yzze1-corolla-18l-2zr-fe-20l-3zr-fe), [ToyotaDXB](https://toyotadxb.com/spare-parts/toyota/oil-filter-65-72-90915yzze1/) | Revendeurs, listes non sourcées | Listes larges et contradictoires : de la Corolla AE/EE des années 1980 aux C-HR, Lexus NX ZGZ (cartouche chez Boshoku) ou Chaser ; Speero « Yaris 2018-2022, Corolla 2008-2010 » ; Tununue « Corolla 2ZR-FE / 3ZR-FE ». | **Non retenus** (§ 3.3) |
| S6 | [Toyota Indus, liste des filtres à huile](https://direct.toyota-indus.com/periodic-maintenance/maintenance-parts/oil-filter.html) ; [Toyota US](https://autoparts.toyota.com/) | Distributeur Toyota (Pakistan) ; boutique Toyota US | La YZZE1 **n'apparaît pas** dans la liste de filtres de Toyota Indus consultée (qui vend la 90915-YZZN2 et la 90915-YZZE2). Aucune fiche trouvée sur la boutique Toyota US (une URL directe testée répond 404 ; recherche non concluante). | Constat d'absence |

Copies locales et empreintes SHA-256 de S1, S2 (Thaïlande / LEXUS) et S3 :
`/workspace/verif/yzze1/src/` et `empreintes-sources.txt` (box).

## 3. Compatibilités

### 3.1 Ligne posée (1)

| Modèle (Boshoku) | Génération (réf.) | Châssis (EPC, informatif) | Moteur | Marché de la source | Période en base | Période des sources | Sources | Niveau | Verdict |
|---|---|---|---|---|---|---|---|---|---|
| Lexus CT | `ct-zwa10` (2010–2022) | ZWA10 | 2ZR-FXE | Thaïlande (S2) ; non précisé (S1) ; **non posé** | **2018 → fin ouverte** | S1/S2 2018~2019 (immatriculation) ; S3 90915-10003 de 2017-09 à 2020-09 (EU) / 2021-08 (général) | S1, S2, S3, S4 | `aftermarket_crossref` | **candidate** |

Bornes :

- **Début 2018** : première année d'immatriculation que Boshoku donne **pour
  ce numéro**. Le miroir EPC place le passage de la cartouche au filtre vissé
  en 2017-09 : 2017 est une année de transition. Elle reste à la ligne
  cartouche 04152-YZZA6 déjà en base (2011–2017), et le test
  `test_aucun_carter_ne_recoit_un_visse_et_une_cartouche_la_meme_annee`
  interdit de proposer les deux la même année. Une CT construite de 09 à
  12/2017 n'est donc **pas** proposée ici (point ouvert § 6).
- **Fin ouverte** : Boshoku s'arrête à 2019, le miroir EPC à 2020-09 (Europe)
  ou 2021-08 (général, fin du catalogue). Les sources divergent ; aucune ne
  date la fin de la YZZE1. L'année 2023, après la génération du référentiel,
  ressort aussi « candidate » dans la matrice de test : cas théorique.

### 3.2 Documenté mais non posé

| Modèle | Moteur | Source | Motif |
|---|---|---|---|
| Lexus CT ZWA10 | 5ZR-FXE | S3 seul (90915-10003, pas la YZZE1) | Absent de Boshoku ; un numéro équivalent ne transfère pas l'application. Exclu par le moteur. |
| Corolla (Cambodge, Indonésie, Malaisie, Philippines, Singapour, Taïwan) | « - » | S2 : « 90915-TA001 / 90915-YZZE1 / 90915-YZZN1 », OS-001, **sans année ni moteur** | Rien à poser sans génération ni moteur. |
| 60 lignes Toyota/Lexus en **Chine** (Corolla, Levin, RAV4, Camry, Vios, Yaris, C-HR, Lexus NX/RX/UX…, de 2004 à aujourd'hui) | divers (1ZR, 2ZR, M15, M20, A25, T24…) | S2 : colonne « Genuine part number » = la **même liste de 14 numéros** pour chaque ligne (« 90915-TA001 / 90080-91058 / 90915-10003 / … / 90915-YZZE1 / 90915-YZZF2 / … / 90915-YZZN2 »), filtre OS-001 | C'est la liste des numéros que le filtre Boshoku OS-001 remplace, pas le numéro Toyota du véhicule ; elle mélange des filtres que Toyota distingue (YZZN1, YZZN2, YZZF2…). Reprendre ces lignes reviendrait à transférer des applications par équivalence. |

### 3.3 Revendeurs (S5) : rien de retenu

Leurs listes ne citent aucune source, se contredisent entre elles et
contredisent Boshoku (Lexus NX ZGZ, C-HR NGX10/ZGX11 donnés en YZZE1 alors
que Boshoku les met en cartouche ou en YZZN2). Ils ne servent ni de source
de ligne ni de recoupement.

## 4. Remplacements et équivalences

- Boshoku (S1, S2) met **le même 90915-TA001** en face de la YZZE1 (CT) et de
  la 90915-YZZN2 (Vios, Corolla Altis, Yaris, Sienta en Thaïlande). Ce n'est
  **pas** un remplacement YZZE1 → YZZN2 : la description ne le dit plus.
- Le miroir EPC (S4) donne 90915-YZZJ1 comme alternative
  d'approvisionnement de la YZZE1 (2020-06), et 90915-TA001 ↔ 90915-10003
  comme chaîne de remplacement.
- **Aucune relation `oem_number_relations` n'est créée** et aucune
  application n'est reprise de ces numéros.

## 5. Spécifications physiques

Non posées. Seuls des revendeurs en donnent, et elles divergent (Spares
Expert : hauteur 75, diamètre 65, filetage 3/4"-16 UNF, joint 54 × 62 ;
ToyotaDXB : « 65*72 »). Aucune source constructeur ou équipementier n'a été
trouvée.

## 6. Points ouverts

1. **CT de 09 à 12/2017** : filtre vissé selon le miroir EPC, mais ni
   proposés pour la YZZE1 (début 2018) ni réellement couverts par la
   cartouche. Les mois ne sont pas posés (source non exhaustive).
2. **Fin de la ligne** : à dater sur un EPC officiel (par VIN).
3. **CT 5ZR-FXE** : seul le miroir EPC le cite, sous le 90915-10003.
4. **Accès officiel à l'EPC Toyota** : indispensable pour relever le niveau
   (`manufacturer_epc`) ou poser marché, mois ou châssis.
5. **Autres références vissées « famille 1 »** (90915-YZZF2, 90915-YZZN2…) :
   toujours sans compatibilité ; la même méthode s'applique, numéro par numéro.

## 7. Vérifications

- Tests dédiés : `tests/Feature/Toyota90915Yzze1PreuvesBoshokuTest.php`
  (18 cas : ligne unique candidate, aucun critère éliminatoire, verdicts par
  année / moteur / marché, description, aucune relation ni héritage,
  idempotence, retour arrière exact, retour arrière qui épargne une ligne ou
  une description retouchée, rejeu du seeder).
- Tests existants mis à jour **sans assouplissement** : la YZZE1 sort des
  listes « sans compatibilité » de `FiltresHuileBoutiqueTest`, avec une
  assertion qui exige sa seule ligne Boshoku, non confirmable, et qui vérifie
  que `catalog:backfill-fitments` n'y touche pas. Les comptes de lignes
  attendues (`FiltresHuileBoutiqueTest`, `GenerationsTacomaYarisTest`)
  passent de 103 à 104, le second en lisant la définition de la classe.
- Diff de verdicts sur la copie de production du 27/11/2026 : voir la PR.
