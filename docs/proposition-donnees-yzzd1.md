# Proposition de correction des données des 9 lignes du filtre 90915-YZZD1

> **Statut : PROPOSITION. Rien n'est appliqué.** Cette PR ne contient aucune
> migration exécutable, ne modifie aucune donnée, aucun niveau de preuve, aucun
> verdict, et ne touche ni à la production ni à la PR #58. Elle donne suite au
> point 3 de l'[avis de Dot du 10/12/2026](https://github.com/AchyOUATT/autoparc-backend/pull/58#issuecomment-7593205347)
> et à son [avis au vérificateur](https://github.com/AchyOUATT/autoparc-backend/pull/58#issuecomment-7593209100).
> Ni fusion ni application sans l'accord de Dot, puis de l'utilisateur.

Lignes concernées : `part_fitments` 510, 511, 518, 536, 537, 538, 539, 540 et
541 de la pièce `90915-YZZD1` (9 lignes `dealer_catalog`, origine `declared`).

## 1. Ce qui a été lu, et comment

| Quoi | Source | Lu le | Comment |
| --- | --- | --- | --- |
| Valeurs actuelles des 9 lignes et des liens de remplacement | Production, `SELECT` seul (`dpg-dacrpbsmqu1s73bkdjq0-a`) | 10/12/2026 | Copie brute : [`valeurs-actuelles-prod-2026-12-10.json`](proposition-donnees-yzzd1/valeurs-actuelles-prod-2026-12-10.json) |
| Schéma de la pièce 15601 et onglet « Model variants » de 12 catalogues EPC (9 États-Unis, 3 « General ») | `toyota-epc.aftermarketcatalog.com`, reproduction tierce non affiliée à Toyota (mention lue sur chaque page) | 10/12/2026 | Relus par moi, pas seulement repris du vérificateur |
| Fiche officielle Toyota et fiche Lexus du `90915-YZZD1` | `autoparts.toyota.com`, `parts.lexus.com` | 10/12/2026 | Rubrique « Previous Version(s) » relue : `08922-02004; 08922-02010; 08922-02011; 15600-25010; 90915-03002; 90915-20001; 90915-20003; 90915-20005; 90915-YZZB1; 90915-YZZB9; 90915-YZZG1; 90915-YZZG2`. Aucune liste de véhicules sur ces pages |
| Page « 4runner » de toyotapartsdeal | `toyotapartsdeal.com` | 10/12/2026 | Ne liste que des 4Runner et indique « Replaced by: 90915-YZZD1 » pour `90915-20001` et `90915-20003`. Aucune Camry, aucune Lexus |
| Schéma toyodiy du JZS160 | `toyodiy.com` | 10/12/2026 | Lu : groupe « (9708- ) 2JZGE », `90915-20001` seulement, sans date de fin |
| Avis et tableaux de Dot et du vérificateur | Commentaires de la #58 cités en tête | 10/12/2026 | Les valeurs du vérificateur ont été recoupées avec les pages ci-dessus |
| Moteur de recherche | `FitmentRestrictions`, `PartCompatibilityAssessment`, `Market`, `OemFitmentInheritance`, `OemNumber`, `OemNumberRelation` | sur `main` (44c0bd9) | Comportement vérifié par les tests de cette PR |

**Non relus par moi, donc non vérifiés** : les recherches inverses toyodiy
(`xref?mU=on&s=…`, mur de cookie ou 403), les pages `lexuspartsnow.com`, et les
autres pages `toyotapartsdeal.com` / `toyotapartsnow.com` / `frontiertoyota` /
`nucar` citées par les liens de remplacement existants (403). Aucun de ces
liens n'est modifié par la proposition.

## 2. Ce que fait le moteur (constats qui bornent la proposition)

1. **Le marché est éliminatoire et strict** (`Market`, `FitmentRestrictions`) :
   une ligne avec `market_codes` exclut tout véhicule d'un autre marché, passe
   en « à vérifier » si le véhicule n'a pas de marché, et ne confirme que si le
   code figure littéralement dans la liste. Aucune hiérarchie (`GEN` ne couvre
   rien d'autre que lui-même).
2. **Les mois ne comptent qu'à l'année-borne** : `month_from` s'examine quand
   l'année du véhicule vaut `year_from`, `month_to` quand elle vaut `year_to`.
   Mois inconnu sur une année-borne → « à vérifier » ; mois hors borne → exclu ;
   `month_from` vide = janvier, `month_to` vide = décembre. L'année comparée est
   l'**année de fabrication**, pas le millésime.
3. **En production le 10/12/2026** : 0 ligne `part_fitments` sur 194 porte un
   marché ou un mois ; 0 véhicule sur 31 (`vehicles`) et 0 sur 7
   (`owned_vehicles`) n'a de `specification_market` ni de `manufacturing_month`.
4. **Un numéro remplacé ne transmet jamais ses compatibilités**
   (`OemFitmentInheritance::passes` ne regarde pas la nature du lien). La nature
   du lien (`kind`) ne change donc aucun verdict ; elle n'apparaît que dans
   l'API des numéros OEM (`replaced_by`, `replaces`).
5. **Précédent** : `Toyota10001RetraitMarcheMois` a retiré un marché et des mois
   posés sur des lignes CUSCO, parce qu'« une exclusion sans preuve est
   interdite ». La même exigence s'applique ici.

## 3. Synthèse des changements proposés

| Bloc | Quoi | Verdict / niveau | Recommandation |
| --- | --- | --- | --- |
| **A. Liens de montage** | Ajouter à `evidence_sources` les pages EPC `/g/15601` qui montrent la référence sur le châssis, plus les catalogues complémentaires (JPP, NAP, General) qui justifient les bornes. **Aucun lien existant n'est retiré ni réordonné.** | Aucun (niveau et origine inchangés ; reproduction tierce = appui) | À approuver |
| **B. Remplacement** | Requalifier `90915-20001` et `90915-20003` → `90915-YZZD1` de `distributor_replacement` / `dealer_catalog` en `manufacturer_supersession` / `manufacturer_official`, preuve : fiches Toyota et Lexus (les 5 liens distributeurs sont conservés en second rang) | Aucun (aucune compatibilité transmise) ; seul `replaced_by` / `replaces` de l'API OEM change | À approuver |
| **C. Notes** | Corriger les phrases devenues fausses ou ambiguës (remplacement « non attesté par la fiche officielle », `90915-03002` dans la note 511, « marchés USA et Général », fin 12/2004 de la GS S160) | Aucun | À approuver |
| **D. Bornes mensuelles** | Poser `month_from` / `month_to` là où le catalogue lu les donne et où aucun autre catalogue cité ne les contredit | **Oui, aux années-bornes seulement** : mois inconnu → « à vérifier » au lieu de « confirmé » ; mois hors borne → exclu | **Décision de Dot, ligne par ligne** |
| **E. GS S160 (539)** | `year_to` 2004 → 2005 avec `month_to` = 1 : 01/2005 seulement, pour JZS160 / 2JZ-GE / `90915-20003` | **Oui** : 2005 sans mois → « à vérifier », janvier 2005 → confirmé, février 2005 et après → rien | **Décision de Dot** |
| **F. Marché** | **Ne rien poser** dans `market_codes` (voir § 6) | Aucun | À approuver (variantes en § 6) |

## 4. Tableau avant / après des lignes

Colonnes structurées. Texte complet des notes et des listes de liens :
[`lignes-avant-apres.json`](proposition-donnees-yzzd1/lignes-avant-apres.json).
`market_codes`, `chassis_restricted`, `evidence_level` (`dealer_catalog`) et
`source` (`declared`) **restent identiques sur les 9 lignes**.

| id | Modèle · châssis · moteur | `year_from` – `year_to` avant | après | `month_from` – `month_to` avant | après | Liens `evidence_sources` avant | après |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 510 | Camry XV10 · VCV10 · 3VZ-FE | 1991 – 1993 | inchangé | vide – vide | **6 – 9** | 3 | 6 (+3) |
| 511 | Camry XV10 · MCV10 · 1MZ-FE | 1993 – 1996 | inchangé | vide – vide | **8 – 8** | 3 | 6 (+3) |
| 518 | RX XU30 (RX 330) · MCU33/MCU38 · 3MZ-FE | 2003 – 2006 | inchangé | vide – vide | **2 – 2** | 3 | 6 (+3) |
| 536 | ES XV20 · MCV20 · 1MZ-FE | 1996 – 2001 | inchangé | vide – vide | **8 – 7** | 3 | 5 (+2) |
| 537 | ES XV30 · MCV30 · 1MZ-FE | 2001 – 2003 | inchangé | vide – vide | **7 – vide** | 3 | 6 (+3) |
| 538 | ES XV30 · MCV31 · 3MZ-FE | 2003 – 2006 | inchangé | vide – vide | **7 – 3** | 3 | 4 (+1) |
| 539 | GS S160 · JZS160 · 2JZ-GE | 1997 – **2004** | 1997 – **2005** | vide – vide | **8 – 1** | 4 | 6 (+2) |
| 540 | IS XE10 · JCE10 · 2JZ-GE | 2000 – 2005 | inchangé | vide – vide | **5 – 7** | 4 | 5 (+1) |
| 541 | RX XU10 · MCU10/MCU15 · 1MZ-FE | 1998 – 2003 | inchangé | vide – vide | **vide – 2** | 3 | 4 (+1) |

### 4.1 Source de chaque valeur

Toutes les pages sont sous
`https://toyota-epc.aftermarketcatalog.com/vehicle/<US|GR>/<n°>/…`, relues le
10/12/2026. « Variantes » = onglet `/info` (production par code de modèle) ;
« schéma » = `/g/15601` (lignes de la pièce 15601, filtre à huile).

| id | `month_from` | `month_to` | Source |
| --- | --- | --- | --- |
| 510 | 6 (06/1991) | 9 (09/1993) | VCV10 : variantes JPP 281450 `1991-06 → 1993-08`, NAP 283450 `1991-09 → 1993-09`. On retient le plus large (juin / septembre). Schéma : `90915-03002` `1991-09 → 1992-04` (NAP), `1991-06 → 1992-04` (JPP) ; `90915-20001` dès 04/1992 |
| 511 | 8 (08/1993) | 8 (08/1996) | MCV10 : variantes JPP 281450 `1993-08 → 1996-08`, NAP 283450 `1993-09 → 1996-07`. Plus large : août / août. Schéma : `90915-20001` MCV10 1MZ-FE `1992-04 → fin` |
| 518 | 2 (02/2003) | 2 (02/2006) | MCU33L/MCU38L : variantes JPP 521420 `2003-02 → 2006-01`, NAP 523410 `2003-09 → 2006-02`. Plus large : février / février. Schéma : `90915-20003` MCU3# 3MZ-FE, 521420 `2003-02 → ` et 523410 `2003-09 → ` |
| 536 | 8 (08/1996) | 7 (07/2001) | Variantes 284460 (États-Unis) et 284360 (General) : en-tête `1996-08 → 2001-07`. Schéma : `90915-20001` `1996-08 → 1999-08`, `90915-20003` dès 08/1999, identiques aux deux catalogues |
| 537 | 7 (07/2001) | **non posé** | 282470 (États-Unis) : MCV30L `2001-07 → 2003-07`. 282370 (General) : `90915-20003` dès 07/2001 aussi, mais MCV30 produit jusqu'en `2004-06` puis `2006-03`. Début concordant ; **fin discordante**, voir § 5 |
| 538 | 7 (07/2003) | 3 (03/2006) | 282470 : MCV31L `2003-07 → 2006-03`. Schéma : `90915-20003` 3MZ-FE MCV31 `2003-07 → 2004-06`, puis « Current » |
| 539 | 8 (08/1997) | 1 (01/2005), avec `year_to` 2005 | 332490 (États-Unis) : JZS160L-BEAQFA `1997-08 → 2005-01` ; 332290 (General) : `1997-08 → 2005-01`. Schéma des deux : `90915-20001` JZS160 2JZ-GE `1997-08 → 1999-08`, `90915-20003` `1999-08 → 2005-01` (« Superseded / ended 2005-01 ») |
| 540 | 5 (05/2000) | 7 (07/2005) | 242410 : JCE10L `2000-05 → 2005-07`. La note existante cite aussi « 05/2000-06/2005 » d'après une recherche inverse toyodiy non relue : **écart d'un mois**, on retient le plus tardif (07/2005) pour ne rien exclure à tort |
| 541 | vide (janvier) | 2 (02/2003) | 521410 : MCU10L/MCU15L `1998-01 → 2003-02`. Schéma : `90915-20001` `1998-01 → 1999-08`, `90915-20003` dès 08/1999 |

**Règle de choix** : quand deux catalogues d'un même marché (JPP et NAP)
donnent des bornes différentes, on prend la plus large, pour ne pas exclure un
véhicule que l'un des deux catalogues couvre.

### 4.2 Liens de montage ajoutés (et rôle de chaque lien)

Aucun lien existant n'est retiré. Les liens ajoutés sont tous
`toyota-epc.aftermarketcatalog.com`, donc de la **même famille** que les
liens `/info` déjà présents (reproduction tierce : un appui).

| id | Ajoutés | Rôle |
| --- | --- | --- |
| 510, 511 | `US/283450/g/15601`, `US/281450/g/15601`, `US/281450/info` | Montage `90915-03002` / `90915-20001` (NAP, JPP) ; `281450/info` = période JPP (catalogue cité dans la note sans lien) |
| 518 | `US/521420/g/15601`, `US/523410/g/15601`, `US/523410/info` | Montage `90915-20003` ; `523410/info` = période NAP (cité dans la note sans lien) |
| 536 | `US/284460/g/15601`, `GR/284360/g/15601` | Montage ; General = appui, marché non défini |
| 537 | `US/282470/g/15601`, `GR/282370/g/15601`, `GR/282370/info` | Montage ; General = appui et borne de fin discordante |
| 538 | `US/282470/g/15601` | Montage |
| 539 | `US/332490/g/15601`, `GR/332290/g/15601` | Montage et fin 01/2005 ; General = appui |
| 540 | `US/242410/g/15601` | Montage |
| 541 | `US/521410/g/15601` | Montage |

**Liens existants que la proposition laisse en place, mais mal rangés** :

- `https://www.toyotapartsdeal.com/oem-toyota-4runner-oil_filter.html` (sept
  lignes) : relu, il ne liste que des 4Runner. Il documente le **remplacement**,
  pas un montage Camry ou Lexus. Il devrait quitter `evidence_sources`.
- les liens `/info` : ils portent les périodes, pas la référence de la pièce.
  Ils restent utiles pour les bornes (c'est leur onglet « Model variants » qui
  donne les mois).

**Pourquoi ne pas les retirer maintenant** : sur la #58, l'exception des
domaines historiques (`toyota-epc.aftermarketcatalog.com`, `toyodiy.com`,
`toyotapartsdeal.com`, `lexuspartsnow.com`, `japan-parts.eu`) est en cours de
rattachement aux preuves déjà présentes sur des lignes identifiées (avis de Dot,
point 1). Retirer ou remplacer un lien de ces lignes avant que cette règle soit
arrêtée risque de les faire sortir de l'exception, donc de changer un verdict.
Le retrait du lien « 4runner » (variante **A'**) est proposé en second temps,
après vérification, sur la branche finale de la #58, que les neuf lignes restent
confirmées avec leurs autres liens (toutes gardent au moins un lien `toyodiy.com`).

### 4.3 Notes (bloc C), en clair

| id | Changement |
| --- | --- |
| 510 | Précise que `90915-03002` ne vaut que pour le VCV10 3VZ-FE, jusqu'en 04/1992 (NAP et JPP), puis `90915-20001` dès 04/1992. Retire `90915-20003`, que les pages Camry ne montrent pas. |
| 511 | `90915-20001` seul (MCV10 1MZ-FE, dès 04/1992) ; `90915-03002` ne concerne pas cette ligne. |
| 518, 538 | Ajoutent les lignes du schéma (dès 02/2003 JPP, 09/2003 NAP ; MCV31 07/2003 → 06/2004 puis « Current ») et la mention officielle. |
| 536, 537, 539 | « marchés USA et Général » devient : catalogue États-Unis, avec le catalogue « General » en appui, le marché « Général » n'étant pas défini et aucun marché n'étant posé. Pour 537, la divergence de fin (General jusqu'en 03/2006) est écrite. |
| 539 | 12/2004 devient 01/2005, avec l'origine de la valeur (« onglet Model variants relu le 10/12/2026 ; la valeur 12/2004 n'a pas de source retrouvée »), et la portée exacte de la borne. La phrase « Le millésime 2005 a été fabriqué jusqu'en 12/2004 » est remplacée. |
| 540 | Mentionne l'écart 06/2005 contre 07/2005. |
| Toutes | « remplacement attesté par les catalogues de distribution Toyota, non par la fiche officielle Toyota » devient : les références figurent parmi les « Previous Version(s) » des fiches officielles Toyota et Lexus (lues le 10/12/2026), qui ne listent aucun véhicule et ne prouvent pas le montage. La page toyotapartsdeal « 4runner » est qualifiée (remplacement, pas montage). |

## 5. Points particuliers

### 5.1 GS S160 (539) : 01/2005 seulement pour JZS160 / 2JZ-GE / `90915-20003`

Vérifié sur les pages lues : le JZS160L-BEAQFA est produit `1997-08 → 2005-01`
(États-Unis 332490 ; General 332290 : variantes `JZS160L-BEAQFV`, `JZS160L-BEAQFW` et
`JZS160R-BEAQFQ`, mêmes dates), et la ligne `90915-20003` du JZS160 2JZ-GE va de `1999-08` à
`2005-01`. 01/2005 est donc à la fois la fin de production et la fin
d'application de la référence. Source : reproduction tierce uniquement.

Pour ne pas « ouvrir le reste de 2005 », la proposition pose `year_to = 2005`
**avec** `month_to = 1` (et `month_from = 8` en 1997). Résultat mesuré par les
tests de cette PR : 2005 sans mois → **« à vérifier »** (jamais confirmé),
01/2005 → confirmé, 02/2005 à 12/2005 → aucun résultat, 2005 avec le V8
`3UZ-FE` → aucun résultat, 2006 → aucun résultat, 2004 → inchangé (confirmé).
Le moteur `2JZ-GE` isole déjà le JZS160 (les V8 UZS160/UZS161 ont d'autres
codes moteur au catalogue) ; `chassis_restricted` reste vide.

Limite : le test existant `Toyota90915Yzzd1AnciensModelesApiTest` affirme
aujourd'hui qu'une GS S160 de 2005 ne ressort pas (« fabriquée jusqu'en
12/2004 »). L'appliquer demanderait de **remplacer** cette assertion par les
quatre cas ci-dessus (mois inconnu, janvier, février, V8), jamais de la supprimer.

### 5.2 510 et 511

`90915-03002` : VCV10 3VZ-FE seulement, 09/1991 → 04/1992 (NAP), 06/1991 →
04/1992 (JPP). `90915-20001` : VCV10 dès 04/1992, et MCV10 1MZ-FE dès 04/1992.
La note 511 ne cite plus que `90915-20001`.

### 5.3 537 (ES XV30, MCV30)

Le catalogue « General » 282370 donne le MCV30 `2001-07 → 2004-06` puis
`2004-06 → 2006-03`, quand le catalogue États-Unis 282470 s'arrête à `2003-07`.
La borne 2003 de la ligne vient du seul catalogue États-Unis. **Aucune borne de
fin mensuelle n'est posée** (`month_to` vide), et la fin 2003 n'est pas étendue :
un véhicule 2003 reste confirmé quel que soit le mois. Tranchera Dot : étendre
pour le General, ou garder la borne États-Unis.

## 6. Marché : pourquoi ne rien poser

Dot demande de poser États-Unis « là où c'est étayé et où le moteur l'applique
correctement ». Constat : **il n'existe aucune ligne où les deux conditions
sont réunies aujourd'hui.**

1. Les sources étayent que le **catalogue États-Unis** montre la référence, pas
   que les autres marchés en sont exclus. Poser `['USA']` exclut pourtant tout
   véhicule d'un autre marché (précédent CUSCO).
2. Pour 536, 537 et 539, le catalogue « General » étaye aussi la ligne.
   `['USA']` exclurait donc à tort des véhicules « General ». `['USA','GEN']`
   ferait de « Général » un marché confirmé, alors que le catalogue ne nomme
   aucun pays : interdit par l'avis de Dot.
3. Aucun véhicule de production n'a de marché (0 sur 38). Toute ligne
   restreinte à un marché passerait de « confirmé » à « à vérifier » pour tous.

Mesure sur le décor de test (`main`, 9 lignes), véhicules de bon modèle, bon
moteur, année intérieure, avec la variante « `['USA']` sur 8 lignes sur 9 » (toutes sauf 518) :

| Marché du véhicule | Avant | Variante `['USA']` sur 8 lignes |
| --- | --- | --- |
| non renseigné | confirmé | **à vérifier** (`specification_market` manquant) |
| `USA` | confirmé | confirmé |
| `GEN` | confirmé | **aucun résultat** |
| `JPN` | confirmé | **aucun résultat** |

Variantes à la disposition de Dot : **M0** (recommandée) aucun marché
structuré, le marché reste écrit dans les notes ; **M1** `['USA']` sur 510, 511,
518, 538, 540, 541 (sans appui « General » lu), au prix de « confirmé » →
« à vérifier » pour tout véhicule sans marché ; **M2** non retenue.

## 7. Impact sur l'API et les verdicts

| Bloc | Changement observable |
| --- | --- |
| A, C | Seuls `evidence_sources` et `notes` des 9 lignes changent dans `/api/…` (liste de compatibilités de la pièce). Aucun verdict, aucun niveau. |
| B | `replaced_by` / `replaces` de `GET /api/oem-numbers/{id}` : `kind` = `manufacturer_supersession`, `evidence_level` = `manufacturer_official`, `sources` = fiches Toyota et Lexus puis les cinq liens distributeurs, `verified_on` = 2026-12-10. Aucun verdict. `OemNumber::currentManufacturerReference()` suivrait désormais ces deux liens (méthode non utilisée par l'application, seulement par un test). |
| D | Année-borne seulement, véhicule de bon modèle et bon moteur. Mois **inconnu** : « confirmé » → **« à vérifier »** (`missing_criteria: ["manufacturing_month"]`). Mois **dans** la borne : confirmé. Mois **hors** borne : aucun résultat. Années intérieures : inchangées. Exemples mesurés : ES XV20 1996 sans mois → à vérifier, mois 8 → confirmé, mois 7 → rien ; 2001 sans mois → à vérifier, mois 7 → confirmé, mois 8 → rien ; 1998 → confirmé. |
| E | Voir § 5.1. |
| F | Aucun. |

Années-bornes concernées : 1991 et 1993 (510), 1993 et 1996 (511), 2003 et 2006
(518), 1996 et 2001 (536), 2001 (537), 2003 et 2006 (538), 1997 et 2005 (539),
2000 et 2005 (540), 2003 (541). La liste publique des pièces compatibles et le garage (`GarageCompatibilityController`) appliquent la même règle (`FitmentRestrictions`).

**Interaction avec la #58** : la proposition n'ajoute que des liens d'un
domaine déjà dans la liste historique et n'en retire aucun ; elle ne change ni
`evidence_level` ni `source`, donc aucun verdict ne change
par les blocs A, B, C et F. Les blocs D et E changent des verdicts
aux seules années-bornes, comme décrit. Le garde-fou de la #58 jugerait les
neuf lignes comme aujourd'hui.

## 8. Ce qui n'est pas vérifié ou pas proposé

- **« Général »** : le catalogue « General » identifie des variantes (codes
  `MCV20L-BTPGKV`, `MCV30L-BEAGKV`, `JZS160L-BEAQFV`…), mais aucun pays.
  Marché non défini ; aucun résultat États-Unis n'est étendu au General.
- **Preuve B (constructeur ou concessionnaire identifié) : aucune des 9 lignes
  n'en a.** Les fiches officielles prouvent le lien entre références, pas le
  montage. Le contrôle au VIN de ces sites n'a pas été utilisé.
- **Liens toyodiy, lexuspartsnow et distributeurs** : non relus (403 / cookie),
  non modifiés.
- **MCU33 / MCU38 et MCU10 / MCU15** : le schéma ne distingue pas les deux
  châssis ; la ligne les garde ensemble.
- **Date de fin du JZS160 avant 01/2005** (« 12/2004 ») : aucune source
  retrouvée ni dans la base ni dans les pages relues.
- **Catalogues** : versions de données anciennes (par exemple 283450 : 1997-04 ;
  332490 : 2005-07) ; les mois sont ceux de la reproduction, pas d'un EPC lu
  directement chez le constructeur.
- **Autres « Previous Version(s) »** des fiches officielles (`90915-20005`,
  `90915-YZZG1`, `08922-02004`, `08922-02010`, `08922-02011`, `15600-25010`) :
  non traitées, hors périmètre des 9 lignes.
- **`90915-03002`** : n'existe pas comme numéro remplacé en production. Le créer
  (numéro OEM, lien et relation officielle) est possible, **non inclus** : à
  décider.
- **Année saisie** : le moteur compare l'année de fabrication ; si un client saisit
  un millésime, les bornes mensuelles peuvent surprendre aux années-bornes.

## 9. Fichiers de cette PR et vérifications

- `docs/proposition-donnees-yzzd1.md` (ce document)
- `docs/proposition-donnees-yzzd1/valeurs-actuelles-prod-2026-12-10.json` : valeurs lues en `SELECT` sur la production
- `docs/proposition-donnees-yzzd1/lignes-avant-apres.json` : texte complet avant / après
- `docs/propositions-non-appliquees/2026_12_10_000000_proposition_corriger_les_donnees_des_9_lignes_yzzd1.php` : projet de migration. **Hors de `database/migrations`** : `php artisan migrate` ne le voit pas. Additif et idempotent, ciblé par SKU, slug, moteur, châssis et année de début (aucun id, aucun e-mail), « tout ou rien » par ligne ; `down()` ne restaure une ligne que si tous ses champs valent encore exactement ce que `up()` a écrit. `BLOCS` et `CHAMPS_LIGNES` permettent de retirer ce que Dot n'approuve pas.
- `tests/Feature/PropositionDonneesYzzd1Test.php` : 11 tests. Ils ramènent un décor aux valeurs de production, appliquent le projet, vérifient qu'aucun niveau, origine, marché, châssis, moteur ni lien existant n'est touché, l'idempotence, `down()` (y compris sur une ligne modifiée à la main depuis), les notes 510 / 511, le non-transfert de compatibilités, et les verdicts de la GS S160 2005 et des années-bornes. Passent en SQLite et en PostgreSQL 18.

Aucune donnée n'a été modifiée, en production ou ailleurs.

## 10. Décisions demandées à Dot

1. Approuver A, B, C et F (aucun verdict ne change).
2. D : approuver les bornes mensuelles ligne par ligne (510, 511, 518, 536, 538, 540, 541, et début de 537), sachant que le mois inconnu fait passer les années-bornes à « à vérifier » ; ou les écarter.
3. E : approuver 01/2005 pour la GS S160 (`year_to` 2005, `month_to` 1) et le remplacement de l'assertion de test correspondante.
4. 537 : étendre la fin pour le General, ou garder la borne États-Unis.
5. 540 : retenir 07/2005 (EPC relu) ou 06/2005 (toyodiy, non relu).
6. A' : autoriser plus tard le retrait du lien toyotapartsdeal « 4runner » de `evidence_sources`, après contrôle sur la #58.
7. Créer ou non le numéro `90915-03002` comme numéro remplacé.
