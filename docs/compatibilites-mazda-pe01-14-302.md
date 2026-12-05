# Filtre à huile Mazda enregistré sous PE01-14-302 : compatibilités (05/12/2026)

Migration `2026_12_05_010000_poser_les_compatibilites_du_filtre_mazda_pe01_14_302`,
classe `App\Support\MazdaPe0114302Compatibilites`, tests
`tests/Feature/MazdaPe0114302CompatibilitesTest.php`.

## 1. En bref

- **Ce qui a été saisi** (production, lecture seule du 05/12/2026) : article
  plateforme créé le 05/12/2026 à 00:02 (heure de Ouagadougou), nom
  « Filtre à huile Mazda », **SKU `PE01-14-302`**, catégorie « Filtre à huile »,
  état neuf, prix de revient 500 XOF, prix de vente 3 000 XOF, TVA 18 %,
  stock 15 (alerte à 5), emplacement « Ouagadougou, Bobo Dioulasso ».
  Description, référence fabricant, fabricant, type, dimensions et poids
  **vides**. **Aucune** compatibilité, **aucun** numéro d'origine rattaché,
  aucune relation.
- **Le produit acheté n'est pas marqué PE01-14-302** : la photo de l'annonce
  (Alibaba, Qinghe County Cheyi Automotive Parts) montre une boîte
  « OIL FILTER B6Y1-14-302A » et un filtre gravé « B6Y1 14 302 » ; le titre
  cite « B6Y1-14-302 PE01-14-302 » et une liste de modèles non sourcée.
  L'annonce n'est pas une preuve.
- **Mazda ne relie pas les deux numéros** : B6Y1-14-302A et PE01-14-302 sont
  deux numéros d'origine distincts, chacun avec sa propre chaîne de
  remplacement et ses propres applications (§ 2). Seules des tables
  d'équivalence de fabricants de filtres les rapprochent.
- **4 lignes ajoutées, toutes candidates** (`aftermarket_crossref`) : les
  applications du **numéro exact PE01-14-302** dans le catalogue officiel de
  Mazda USA, rattachées aux générations du référentiel : Mazda3 BL et BM,
  Mazda6 GJ, CX-5 KE (§ 3).
- Aucun marché, mois, châssis, code moteur, niveau confirmable, relation
  entre numéros ni dimension n'est posé. **Aucune application n'est reprise**
  du 1WPE-14-302, des PE01-14-302A/B ni du B6Y1-14-302A.
- **Les saisies de l'article ne sont pas modifiées** (nom, prix, stock,
  description vide…). La migration ne fait rien si l'article est absent,
  supprimé, rattaché à un partenaire ou hors catégorie filtre à huile.

## 2. Relation entre les numéros

| Numéro | Ce que disent les catalogues Mazda | Source |
|---|---|---|
| PE01-14-302 | « CARTRIDGE, OIL FILTER » ; « Supersession(s) : PE01-14-302B-MV ; 1WPE-14-302 » ; « Fits CX-5, Mazda3, Mazda6 » | M1 |
| PE01-14-302A, PE01-14-302B | Versions suivantes du même numéro ; listées avec PE01-14-302 en « Alternate Part Number(s) » (page 2013 CX-5) | M1, M5 |
| 1WPE-14-302 | Numéro actuel ; « Replaces : PE01-14-302B, PE01-14-302, PE01-14-302A » ; applications 2012-2025 (Mazda3, Mazda6, CX-3, CX-30, CX-5, CX-50, MX-5) | R1, D3 |
| B6Y1-14-302A | « Replaces : B631-14-302A, B6Y1-14-302, B6Y1-14-302-9A, B631-14-302, B6Y1-14-302A-CA, FE3R-14-302, N350-14-302 » ; applications Mazda2 2011-2014 1.5 L, 323, 626, GLC, Miata 1990-2005, MX-3, MX-6, Protegé, RX-7 | R2, D4 |
| B6Y1-14-302 | Remplacé par B6Y1-14-302A | R2, D4 |

**Aucune chaîne Mazda ne passe de B6Y1 à PE01 ni l'inverse.** Les
équivalences entre les deux viennent uniquement de fabricants de filtres
(ex. FRAM TG6607 liste B6Y1-14-302, B6Y1-14-302A, PE01-14-302, 1WPE-14-302…,
voir A1) : c'est une équivalence de filtre de rechange, pas une preuve
d'application. Un remplacement (PE01-14-302 → 1WPE-14-302) ne donne pas non
plus à l'ancien numéro les applications du nouveau.

## 3. Compatibilités

### 3.1 Lignes posées (4)

| Génération (réf.) | Applications du numéro exact (Mazda USA, années-modèles US) | Période en base | Moteurs (note, non posés) | Niveau | Verdict |
|---|---|---|---|---|---|
| Mazda 3 BL `mazda3-bl` (2008–2013) | 2012–2013 (page 2012 Mazda3 2.0L) | **2012 → fin ouverte** | 2.0 L ; autres cylindrées non couvertes | `aftermarket_crossref` | candidate |
| Mazda 3 BM `mazda3-bm` (2013–2018) | 2014–2016 (« Fits Mazda3 (2012 - 2016) ») | **début ouvert → 2016** | 2.0 et 2.5 L essence | `aftermarket_crossref` | candidate |
| Mazda 6 GJ `mazda6-gj` (2012–2024) | 2014–2016 (« Fits Mazda6 (2014 - 2016) », production 00000000-20130819 sur la page 2014) | **début ouvert → 2016** | 2.5 L essence | `aftermarket_crossref` | candidate |
| CX-5 KE `cx-5-ke` (2012–2016) | 2013, 2015, 2016 (2014 non consulté page par page) | **début ouvert → 2016** | 2.0 et 2.5 L essence | `aftermarket_crossref` | candidate |

Bornes :

- **Débuts ouverts (BM, GJ, KE)** : le catalogue américain commence avec la
  mise en vente aux États-Unis (BM et GJ en année-modèle 2014, KE en 2013),
  alors que ces générations sont vendues plus tôt ailleurs (dès 2012 pour la
  GJ et la KE). C'est une **absence de couverture, pas une borne** : la
  poser exclurait à tort des véhicules d'autres marchés.
- **Début 2012 sur la BL** : première année-modèle listée pour ce numéro
  (« 2012 - 2016 »). Une BL construite en 2011 pour l'année-modèle 2012 sort
  de la plage (la base compare l'année de fabrication).
- **Fins 2016 (BM, GJ, KE)** : dernière année-modèle listée pour ce numéro
  exact ; Mazda USA donne ensuite PE01-14-302A/B puis 1WPE-14-302. Un ancien
  numéro ne gagne pas les applications de ses remplaçants : une BM, une GJ ou
  une KE de 2017 et après est donc **exclue** pour cet article.
- **Fin ouverte sur la BL** : absence de borne documentée (la génération
  s'arrête en 2013), et non une affirmation de compatibilité illimitée.
- **Code moteur non posé** : le catalogue donne la cylindrée, pas le code
  (PE-VPS, PY-VPS…). Le poser serait une extrapolation ; la restriction est
  écrite dans la note, à vérifier par VIN.
- **Marché non posé** : la source ne couvre que les États-Unis.

### 3.2 Non retenu

| Candidat | Raison |
|---|---|
| CX-3 DK, CX-30 DM, CX-50 VA, MX-5, Mazda3 BP, Mazda6 GJ ≥ 2017, CX-5 KF | Listés pour PE01-14-302A/B ou 1WPE-14-302 seulement, pas pour le numéro exact saisi. Un remplacement ne transfère pas les applications. Les véhicules du parc (CX-5 KF 2018 et 2019, CX-9 TC 2018) restent donc « inconnu ». |
| Mazda2, 323, 626, Miata/MX-5 NA-NB, MX-3, MX-6, Protegé, RX-7 | Applications du B6Y1-14-302A (numéro de la boîte), pas du PE01-14-302. De plus, aucune de ces générations n'existe dans le référentiel (Mazda2 DE absent, seul le DJ est présent). |
| Liste de l'annonce Alibaba (Mazda 2, 3, 6, Axela, CX-3, CX-5, CX-30, MX-5) | Vendeur générique, liste non sourcée. |
| Listes Amazon / revendeurs de filtres | Non sourcées, souvent formulées « compatible with ». |
| Dimensions, filetage, joint | Aucune source constructeur consultée ne les donne pour ce numéro ; non posés. |
| Relation PE01-14-302 → 1WPE-14-302 dans `oem_number_relations` | Documentée par Mazda (M1), mais l'article n'a aucun numéro d'origine rattaché ; à décider séparément. |

## 4. Sources (consultées le 05/12/2026)

| # | Source | Nature | Contenu exact relevé | Usage |
|---|---|---|---|---|
| M1 | [Mazda USA, PE01-14-302](https://parts.mazdausa.com/p/Mazda__/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | **Catalogue officiel de Mazda USA** (domaine mazdausa.com). Le site refuse les lectures automatiques (403) : contenu lu via l'index du moteur de recherche. | « Part Number : PE01-14-302 », « Supersession(s) : PE01-14-302B-MV; 1WPE-14-302; PE0114302 », « Fits CX-5, Mazda3, Mazda6 » | Toutes les lignes |
| M2 | [Mazda USA, Mazda3](https://parts.mazdausa.com/p/Mazda__Mazda3/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2012 Mazda3 2.0L AT 2WD](https://parts.mazdausa.com/p/Mazda_2012_Mazda3-20L-AT-2WD/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2013 Mazda3](https://parts.mazdausa.com/p/Mazda_2013_Mazda3/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | Idem | « Fits Mazda3 (2012 - 2016) » ; pages 2012 et 2013 « CONFIRM THIS FITS » | BL, BM |
| M3 | [Mazda USA, 2014 Mazda6](https://parts.mazdausa.com/p/Mazda_2014_Mazda6/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2015 Mazda6](https://parts.mazdausa.com/p/Mazda_2015_Mazda6/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | Idem | « CONFIRM THIS FITS YOUR 2014 Mazda Mazda6 », « #23802 Required: 1 … 00000000-20130819 » ; 2015 « CONFIRM THIS FITS » | GJ |
| M4 | [Mazda USA, 2015 CX-5](https://parts.mazdausa.com/p/Mazda_2015_CX-5/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2016 Mazda](https://parts.mazdausa.com/p/Mazda_2016_/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | Idem | « CONFIRM THIS FITS YOUR 2015 Mazda CX-5 » ; « CONFIRM THIS FITS YOUR 2016 Mazda » | KE |
| M5 | [Mazda USA, CARTRIDGE,OIL FILTER – 2013 CX-5](https://parts.mazdausa.com/t/Mazda_2013_CX-5/cartridge-oil-filter.html) | Idem | « 3 Parts fit your selection » : PE01-14-302 (« This part fits: Touring, Sport, GRAND TOUR, BASE »), PE01-14-302A, PE01-14-302B | KE |
| D1 | [Bob Penkhus Mazda, Mazda6](https://parts.bobpenkhusmazda.com/p/Mazda__Mazda6/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [Mark Mazda, Mazda6](https://parts.markmazdascottsdale.com/p/Mazda__Mazda6/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | Sites de concessionnaires Mazda américains, même plateforme et même catalogue que M1 ; lus via l'index de recherche (403). | « Fits Mazda6 (2014 - 2016) » | GJ |
| D2 | Mark Mazda : [2015 Mazda3](https://parts.markmazdascottsdale.com/p/Mazda_2015_Mazda3/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2016 Mazda3](https://parts.markmazdascottsdale.com/p/Mazda_2016_Mazda3/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html), [2016 CX-5](https://parts.markmazdascottsdale.com/p/Mazda_2016_CX-5/CARTRIDGE--OIL-FILTER/105508476/PE01-14-302.html) | Idem | Pages PE01-14-302 pour ces véhicules ; 2016 CX-5 « CONFIRM THIS FITS YOUR 2016 Mazda CX-5 » | BM, KE |
| D3 | [Mazda Parts Connect, 1WPE-14-302](https://www.mazdapartsconnect.com/oem-parts/mazda-oil-filter-pe0114302) | Boutique en ligne se déclarant affiliée au concessionnaire Alden Mazda (Fairhaven, MA) ; affiliation **non démontrée** ici | « Superseded Part Number(s) PE0114302, PE0114302A, PE0114302B » | Relation (§ 2) |
| D4 | [Mazda Parts Connect, B6Y1-14-302A](https://www.mazdapartsconnect.com/oem-parts/mazda-oil-filter-b6y114302a) | Idem | « Superseded Part Number(s) B63114302, B63114302A, B6Y114302, B6Y1143029A, B6Y114302ACA, FE3R14302, N35014302 » (aucun PE01) | Relation (§ 2) |
| R1 | [MazdaPartsNow, 1WPE-14-302](https://www.mazdapartsnow.com/genuine/mazda~oil-filter~1wpe14302) | Revendeur de pièces d'origine (Auto Parts Prime, Inc., South El Monte, CA), **pas un concessionnaire** | « Replaces PE01-14-302B, PE01-14-302, PE01-14-302A » ; tableau d'applications 2012-2025 | Relation ; applications **non reprises** |
| R2 | [MazdaPartsNow, B6Y1-14-302A](https://www.mazdapartsnow.com/genuine/mazda~oil-filter~b6y114302a) | Idem | « Replaces B631-14-302A, B6Y1-14-302, … FE3R-14-302, N350-14-302 » ; applications 1984-2014 (Mazda2 2011-2014 1.5 L, 323, 626, Miata…) | Relation ; applications **non reprises** |
| A1 | [FinditParts, FRAM TG6607](https://www.finditparts.com/products/299415/fram-tg6607) ; [oilfilter-crossreference.com, PE01-14-302](https://www.oilfilter-crossreference.com/convert/MAZDA/PE01-14-302) | Tables d'équivalence de filtres de rechange | TG6607 ↔ B6Y1-14-302, B6Y1-14-302A, PE01-14-302, 1WPE-14-302… ; 182 équivalents du PE01-14-302 | Explique le rapprochement ; **jamais une preuve d'application** |

Copies locales et empreintes SHA-256 de R1, R2 et de la page « about » de
MazdaPartsNow : `/workspace/verif/pe01-14-302/src/` (box). Les pages
parts.mazdausa.com et des concessionnaires refusent `curl` (403) : à relire
dans un navigateur si une copie est souhaitée.

### Pourquoi `aftermarket_crossref` et pas un niveau confirmable

M1 à M5 sont un catalogue officiel du constructeur. Mais l'article vendu est
un **filtre générique marqué B6Y1-14-302A**, pas la pièce Mazda
PE01-14-302 : lui attribuer les applications du numéro Mazda repose sur une
équivalence de filtre de rechange. Le niveau reste donc
`aftermarket_crossref`, et toutes les lignes restent candidates. Pour
confirmer un jour, il faudrait vendre la pièce d'origine PE01-14-302 (ou
1WPE-14-302, avec ses propres applications) et la qualifier séparément.

## 5. Vérifications (box, 05/12/2026)

- Copie de production exportée en lecture seule le 05/12/2026 (SELECT), chargée
  dans PostgreSQL 18.6 local : migration puis les 5 seeders du déploiement.
- 4 lignes ajoutées ; rejouer : 0 ajout, 4 déjà présentes, empreintes
  identiques ; retour arrière : `part_fitments` identique à l'état de départ ;
  re-migration identique (hors identifiants). L'article lui-même est
  identique avant et après (aucun champ touché).
- Diff des verdicts (même échantillonnage avant/après, matrice de toutes les
  générations Mazda ± 1 an × 3 moteurs × 5 marchés) : **583 changements de
  statut, tous sur cet article et tous au départ de « inconnu »** : 310
  candidats, 273 exclus (année hors plage) ; 0 changement d'explication seule,
  0 de métadonnées. Parc et garage : 28 verdicts non inconnus, **identiques**.
  Verdicts confirmés : 103 avant, 103 après, aucun nouveau.
- Tests : suite complète verte sous SQLite et sous PostgreSQL 18.6, avec les
  limites PHP de production (192M / 9M / 24M).

## 6. Points ouverts

1. **SKU et produit** : l'article s'appelle PE01-14-302 mais le produit
   porte B6Y1-14-302A. Faut-il garder ce SKU, ajouter le B6Y1-14-302A comme
   numéro d'origine, ou créer un article distinct ?
2. Applications 2017 et après (BM, GJ), CX-5 KF, CX-3, CX-30, MX-5 : elles
   relèvent du PE01-14-302A/B ou du 1WPE-14-302. Les ouvrir à cet article
   demanderait une décision explicite sur l'équivalence (en candidate).
3. Marchés hors États-Unis (Europe, Japon, Moyen-Orient, Afrique) : aucun
   catalogue Mazda de ces marchés n'a été consulté.
4. Description de l'article : laissée vide (saisie de l'utilisateur). Une
   description signalant le marquage B6Y1-14-302A pourrait être proposée.
5. Générations absentes du référentiel pour les applications du B6Y1 :
   Mazda2 DE, MX-5 (toutes), 323, 626, Protegé ; non créées.
