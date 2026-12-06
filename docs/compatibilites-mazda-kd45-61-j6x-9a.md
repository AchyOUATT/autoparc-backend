# Filtre d'habitacle enregistré sous KD4561J6X 9A : preuves de rechange (05/12/2026)

Migration `2026_12_05_070000_qualifier_les_preuves_de_rechange_du_filtre_habitacle_kd45_61_j6x_9a`,
classe `App\Support\MazdaKd4561J6x9aPreuvesRechange`, tests
`tests/Feature/MazdaKd4561J6x9aPreuvesRechangeTest.php`.

## 1. En bref

- **Ce qui a été saisi** (production, lecture seule du 05/12/2026) : article
  plateforme créé le 04/12/2026, nom « Filtre à air d'habitacle », **SKU
  `KD4561J6X 9A`**, catégorie « Filtre habitacle », état neuf, prix de vente
  7 000 XOF, TVA 18 %, stock 15, emplacement « Ouagadougou, Bobo Dioulasso ».
  Description, référence fabricant, fabricant, type, dimensions et poids
  **vides**. Quatre compatibilités déclarées, sans niveau, sans source et
  sans note, position « Habitacle » : Mazda 3 BM 2013–2018, CX-5 KE
  2012–2016, CX-5 KF 2017–2023, Mazda 6 GJ 2012–2024.
- **Le produit vendu est une pièce de rechange achetée en Chine**, pas un
  Mazda d'origine. Aucun niveau constructeur, concessionnaire ou EPC n'est
  possible. Niveau maximal : `aftermarket_crossref` (lignes **candidates**,
  jamais confirmées).
- **Deux fins d'années portées** (décision du 05/12/2026) : CX-5 KE 2016 →
  **2017**, CX-5 KF 2023 → **2025**. Bornes de la BM et de la GJ inchangées.
  Aucune ligne ajoutée ni retirée. Aucun marché, mois, châssis ni code
  moteur posé.
- **Les saisies de l'article ne sont pas modifiées** (nom, prix, stock,
  SKU…). La migration ne fait rien si l'article est absent, supprimé,
  rattaché à un partenaire ou hors catégorie filtre d'habitacle, ou si une
  ligne a été retouchée.

## 2. Compatibilités

| Génération (réf.) | Bornes saisies | Bornes après | Niveau | Verdict |
|---|---|---|---|---|
| Mazda 3 BM `mazda3-bm` | 2013–2018 | **inchangées** | `aftermarket_crossref` | candidate |
| CX-5 KE `cx-5-ke` | 2012–2016 | **2012–2017** | `aftermarket_crossref` | candidate |
| CX-5 KF `cx-5-kf` | 2017–2023 | **2017–2025** | `aftermarket_crossref` | candidate |
| Mazda 6 GJ `mazda6-gj` | 2012–2024 | **inchangées** | `aftermarket_crossref` | candidate |

La BN, le GL et le KL n'ont pas de fiche séparée : ils sont déjà couverts
par la BM, la GJ et la KF. CX-3 DK, Mazda 2 DJ, CX-30 DM et Mazda 3 BP
utilisent d'autres références Mazda (D09W-61-J6X, BDGF-61-J6X) : non
ajoutés. Un KE de 2017 et un KF de 2024 ou 2025, aujourd'hui exclus,
deviennent candidats.

## 3. Sources (consultées le 05/12/2026)

Posées dans `evidence_sources` (URL lisibles) :

| # | Source | Nature |
|---|---|---|
| S1 | [MANN-FILTER CU 24 009](https://www.mann-filter.com/en/catalog/search-results/product.html/cu24009_mann-filter.html) | Catalogue du fabricant ; OE KD45-61-J6X et KD4561J6X 9A ; applications par mois |
| S2 | [Bosch 1 987 435 019, notice PDF](https://image.systemit.cz/files/product/0030_1987435019IN00WHCOB800.PDF) | Document du fabricant (Mazda 3 BM/BN 08/2013–02/2019, Mazda 6 GJ/GL dès 08/2012, CX-5 KE 11/2011–02/2017, CX-5 KL dès 02/2017) |
| S3 | [Hengst E3903LI, via Partoso](https://www.partoso.com/artikel/hengst-e3903li-innenraumfilter-pollenfilter-filter-9c3790196e5e) | Revendeur (données TecDoc) ; OE KD45-61-J6X, -9A, -9U |
| S4 | [Blue Print ADM52531, via Autovaux](https://www.autovaux.co.uk/blue-print-cabin-filter-adm52531) | Revendeur ; OE KD45-61-J6X et KD45-61-J6X 9A |
| S5 | [MANN CU 24 009, via Tutto-parts](https://www.tutto-parts.com/224712-filtre-habitacle-pour-mazda-3-6-6-break-cx-5-van-kd45-61-j6x-kd4561j6x9a.html) | Revendeur (TecDoc, mois par motorisation) |
| S6 | [Mahle, top 50 cabin filters, PDF](https://www.mahle-aftermarket.com/media/local-media-north-america/pdfs-&-thumbnails/catalogs-and-literature/filters/top-mahle-cabin-air-filter-listing-fi-3-1125.pdf) | Fabricant : « LA 1139 : 13-24 Mazda 3, 3 Sport, 6, CX-5 » |

Consultées, non posées comme preuve stricte (lecture partielle ou autre
numéro) : catalogue Mazda USA (403, extraits de recherche seulement),
catalogue Blue Print Bilstein Group (403), pages FinditParts et
onlinecarparts (403). Un remplacement (KD45-61-J6X → -9U) ne transfère
pas les applications.

Les notes rappellent que **aucune de ces sources ne documente le filtre
chinois précis**, que les mois et marchés restent hors champs
éliminatoires, et précisent les dates propres à chaque génération.

## 4. Risque lié au PUT

`PUT /api/parts/{id}` supprime et recrée toutes les compatibilités (les
ids changent). Le serveur reprend `evidence_level`, `evidence_sources`,
`verified_by_id` et `verified_on` quand l'application ne les envoie pas
(`ConservationRestrictionsFitment`), par identité de ligne : modèle,
finition, motorisation, transmission, code moteur, **années** et
position. Si l'on modifie les années d'une ligne depuis l'application,
la preuve de cette ligne est perdue. Le champ `notes` n'est pas repris
par le serveur : seule l'application le renvoie. La migration cible
par SKU, slug, années et position, jamais par id, et reste juste après
un simple réenregistrement qui conserve les années.

## 5. Questions ouvertes (hors de cette PR)

1. Fin de la Mazda 3 BM : la porter à 2019 (documenté pour l'Europe) ?
   La génération du référentiel finit en 2018 et la BP commence en 2018.
2. Début du CX-5 KF : le porter à 2016 (MANN 11/2016) ? La génération
   du référentiel commence en 2017.
3. Dimensions : elles varient selon les marques ; une mesure du filtre
   vendu permettrait de les noter.
4. Véhicule 4 du garage, saisi comme CX-5 KF de 2014 : probablement un
   KE. Non modifié ici.
5. Variantes chinoises (CX-5 Changan, Atenza FAW) : en note seulement ?
