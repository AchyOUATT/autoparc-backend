# Origine, nature et capacité des preuves de compatibilité

Le niveau de preuve (`evidence_level`) dit ce que la personne qui saisit
**affirme** avoir lu. Il ne dit rien du document lui-même. Le garde-fou
ajouté ici classe le document cité (`evidence_sources`) sur trois axes, dans
`app/Support/FitmentEvidenceSource.php` :

| Axe | Valeurs |
|---|---|
| Origine | `manufacturer` (constructeur), `dealer` (concessionnaire), `supplier` (équipementier), `regulator` (autorité ou portail public), `community` (base communautaire), `distributor` (revendeur), `third_party_epc` (reproduction d'un EPC par un tiers) |
| Nature | `epc`, `parts_catalog`, `application_guide`, `product_sheet`, `technical_bulletin`, `recall`, `complaint`, `defect_investigation`, `vin_decoder`, `fuel_economy`, `type_approval`, `registration_data`, `emissions_monitoring`, `regulatory_data`, `encyclopedia` |
| Capacité | `can_prove` (constructeur, concessionnaire), `supports_only` (équipementier, distributeur, communauté, reproduction tierce d'EPC), `cannot_prove` (autorité), `unclassified` (domaine absent de la table) |

## Portée : l'origine décide, la nature n'entre pas encore dans la décision

La capacité est déduite de l'**origine** seulement. La `nature` (EPC, catalogue,
bulletin, rappel…) est renseignée à titre d'information et ne participe pas au
verdict. Le garde-fou **filtre donc des hôtes connus** : il n'établit pas que la
page citée documente réellement le montage (une fiche constructeur peut ne pas
lister de véhicules, un schéma peut ne pas séparer deux moteurs). Vérifier le
contenu du document reste un travail humain, couvert par le niveau de preuve.

## Règle

Une ligne n'est confirmable que si, EN PLUS des règles existantes (origine
`declared`, niveau fort, URL, valideur et date pour `human_verified`), au moins
une de ses URL a la capacité `can_prove`, ou si la ligne est une **preuve
historique identifiée** (voir plus bas), inchangée.

- Une URL NHTSA (TSB, MFR_COMMS, rappels, plaintes, enquêtes, vPIC) ou EPA
  (`epa.gov`, `fueleconomy.gov`) ne confirme jamais, quel que soit le niveau
  déclaré. Il en va de même pour les registres et homologations collectés en
  phase 2 (RDW, Traficom, ASTRA, VCA, ADEME, MLIT, KEA via data.go.kr, EEA,
  SASO, ECO Sticker, MIIT, eNaTIS, Green Vehicle Guide).
- Un équipementier, un distributeur ou une base communautaire, seuls, ne
  confirment pas non plus.
- Une **reproduction tierce d'EPC** (`toyota-epc.aftermarketcatalog.com`,
  `toyodiy.com`, `japan-parts.eu`) est un **appui** (`supports_only`) : elle
  reprend le contenu du constructeur sans en émaner et ne suffit pas à une
  confirmation nouvelle.
- Un **catalogue de concessionnaire identifié** (domaine classé `dealer`)
  peut confirmer, à condition que sa page établisse le montage exact : le
  garde-fou contrôle l'hôte, le contenu reste vérifié par la personne qui
  déclare le niveau.
- Un document réglementaire AJOUTÉ à une source constructeur n'enlève rien.
- Un domaine **non classé ne confirme pas** : verdict `candidate`
  (`insufficient_evidence`), absent des listes confirmées.
- Une ligne dont `evidence_sources` est un tableau non vide **sans aucune URL
  http(s)** (donnée héritée) n'est pas documentée : le verdict, la liste
  paginée et l'API la traitent de la même façon.
- `aftermarket_crossref` et `unverified` restent candidats, comme avant.

Le verdict (`PartCompatibilityAssessment::assess`) et le pré-filtre des listes
confirmées (`constrainConfirmed`, avant la pagination) appliquent la même
règle, exception historique comprise.

### Écriture : 422, pas de rétrogradation silencieuse

L'API (`App\Rules\PreuveCapableDeConfirmer`, sur `POST`/`PUT /api/parts` et
`POST /api/oem-numbers`) refuse en 422 (`fitments.N.evidence_sources`) une
ligne qui demande explicitement un niveau fort sans aucune source capable de
confirmer. Le serveur ne baisse jamais le niveau de lui-même : l'appelant
choisit un niveau qui reste candidat (`aftermarket_crossref`, `unverified`) ou
apporte une source constructeur ou concessionnaire.

Seule exception en écriture : un `PUT /api/parts/{id}` qui renvoie **à
l'identique** une preuve historique identifiée **encore en place** sur la pièce
mise à jour (le PUT supprime et recrée les lignes ; un éditeur qui omet les
clés de preuve les voit conservées, voir `ConservationRestrictionsFitment`).
Le contrôle se fait avant le remplacement des lignes et exige :

- une pièce existante (la route de mise à jour) : la **création**, et
  `POST /api/oem-numbers`, n'héritent jamais de l'exception ;
- une ligne **enregistrée aujourd'hui** sur cette pièce, de même modèle, même
  finition et même empreinte que la ligne reçue : une ligne retirée, requalifiée
  ou jamais enregistrée ne revient pas au niveau fort par l'API ;
- la référence de la pièce inchangée (elle entre dans l'empreinte) ;
- au plus autant de lignes renvoyées que de lignes en place : des doublons ne
  multiplient pas l'exception.

Ce contrôle de validation lit le **corps de la requête**. Quand l'éditeur omet
les clés de preuve, il ne voit pas la preuve que `ConservationRestrictionsFitment`
recopiera ensuite depuis la ligne en place. Un second contrôle porte donc sur
les lignes **finales**, c'est-à-dire celles qui seront écrites, conservation
comprise (`PreuvesHistoriques::doublonsApresConservation`, appelé par
`PartController::update()`). Il a lieu dans la transaction d'écriture, après la
conservation des champs et avant le remplacement des lignes ; la pièce est
verrouillée (`lockForUpdate`) et ses lignes en place sont lues avant toute
modification. Pour chaque empreinte historique, le nombre de lignes finales qui
la portent est comparé au nombre de lignes enregistrées qui la portent encore :
autant ou moins, la réédition est admise (même avec les clés omises) ; plus, la
requête est refusée en 422 (`fitments.N.evidence_sources`) et la transaction est
annulée, lignes et pièce inchangées.

**Limite connue** : seule l'API contrôle cela. Les chemins d'écriture qui
passent par la base sans validation (migrations de données, seeders,
commandes artisan, SQL direct) peuvent recréer une ligne portant une
empreinte historique, et la lecture (verdict, listes) la traiterait alors
comme historique. Ces chemins relèvent de la revue de code ; le garde-fou
d'API ne les couvre pas, et rien n'est écrit en base pour s'en prémunir.

Aucune migration : rien n'est écrit en base, la règle est évaluée à la lecture.

## Preuves historiques identifiées (`App\Support\PreuvesHistoriques`)

Au 10/12/2026 (SELECT en production), 38 lignes `part_fitments` de niveau fort
sont documentées. 29 ont une source constructeur. Les **9 lignes
`dealer_catalog` de 90915-YZZD1** (Camry XV10 VCV10 et MCV10, ES XV20, ES XV30
MCV30 et MCV31, GS S160, IS XE10, RX XU10, RX XU30 « RX 330 ») ne reposent que
sur des reproductions tierces d'EPC et des boutiques non vérifiées
(`toyotapartsdeal.com`, `lexuspartsnow.com`).

Pour que les 103 verdicts confirmés actuels ne bougent pas sans décision, ces
**lignes-là, avec ces preuves-là**, restent confirmables. L'exception est
rattachée aux preuves, pas à un domaine :

- chaque ligne est identifiée par l'empreinte SHA-256 de son contenu : pièce
  (référence), modèle (slug), finition (nom), motorisation et transmission,
  codes moteur et châssis, restriction châssis, marchés, années et mois,
  niveau, et **liste exacte des URL, dans l'ordre**. Ni identifiant de base, ni
  email, ni migration ; les notes n'y entrent pas ;
- une **réédition à l'identique** (même contenu, ligne recréée par un PUT)
  garde l'exception ;
- **toute nouvelle ligne** (autre pièce, autre modèle, autres bornes) et
  **toute preuve modifiée**, même sur le même domaine (URL remplacée, ajoutée,
  retirée ou réordonnée ; niveau, bornes, mois, châssis, moteur, marché
  changés), en sort : elle doit apporter une source capable de prouver, sinon
  elle est candidate et l'API la refuse au niveau fort.

**L'exception n'est pas une validation de leur contenu.** Elle fige l'état
existant le temps d'une décision ; la qualification de ces lignes (borne de la
GS S160, remplacement 90915-20001/20003 → 90915-YZZD1) est
discutée sur la PR #58. La [fiche officielle Toyota 90915-YZZD1](https://autoparts.toyota.com/products/product/filter-oil-90915yzzd1)
liste `90915-20001`, `90915-20003` et `90915-03002` parmi les « Previous
Version(s) » de `90915-YZZD1` : c'est une preuve de remplacement de référence,
et non une preuve de compatibilité exacte pour les neuf lignes. Remplacer une
de leurs URL, par exemple `/info` par `/g/15601`, fait perdre l'exception à la
ligne : la nouvelle preuve est alors
jugée comme toute preuve nouvelle. La liste ne s'allonge pas ; on en retire
une empreinte quand la ligne est requalifiée.

`config/preuves.php` ne sert qu'aux fixtures de test et reste vide en
production.
