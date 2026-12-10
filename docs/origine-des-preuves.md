# Origine, nature et capacité des preuves de compatibilité

Le niveau de preuve (`evidence_level`) dit ce que la personne qui saisit
**affirme** avoir lu. Il ne dit rien du document lui-même. Le garde-fou
ajouté ici classe le document cité (`evidence_sources`) sur trois axes, dans
`app/Support/FitmentEvidenceSource.php` :

| Axe | Valeurs |
|---|---|
| Origine | `manufacturer` (constructeur), `dealer` (concessionnaire), `supplier` (équipementier), `regulator` (autorité ou portail public), `community` (base communautaire), `distributor` (revendeur) |
| Nature | `epc`, `parts_catalog`, `application_guide`, `product_sheet`, `technical_bulletin`, `recall`, `complaint`, `defect_investigation`, `vin_decoder`, `fuel_economy`, `type_approval`, `registration_data`, `emissions_monitoring`, `regulatory_data`, `encyclopedia` |
| Capacité | `can_prove` (constructeur, concessionnaire), `supports_only` (équipementier, distributeur, communauté), `cannot_prove` (autorité), `unclassified` (domaine absent de la table) |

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
une de ses URL a la capacité `can_prove`, ou vient d'un domaine de la liste fermée
des domaines historiques (`FitmentEvidenceSource::LEGACY_UNCLASSIFIED`).

- Une URL NHTSA (TSB, MFR_COMMS, rappels, plaintes, enquêtes, vPIC) ou EPA
  (`epa.gov`, `fueleconomy.gov`) ne confirme jamais, quel que soit le niveau
  déclaré. Il en va de même pour les registres et homologations collectés en
  phase 2 (RDW, Traficom, ASTRA, VCA, ADEME, MLIT, KEA via data.go.kr, EEA,
  SASO, ECO Sticker, MIIT, eNaTIS, Green Vehicle Guide).
- Un équipementier, un distributeur ou une base communautaire, seuls, ne
  confirment pas non plus.
- Un document réglementaire AJOUTÉ à une source constructeur n'enlève rien.
- Un domaine **non classé nouveau ne confirme pas** : verdict `candidate`
  (`insufficient_evidence`), absent des listes confirmées, et refus en 422 à
  l'écriture d'un niveau fort qui ne s'appuie que sur lui.
- Exception : la **liste fermée des domaines historiques**, ceux qui soutiennent
  en production (lecture seule, 10/12/2026) au moins une ligne de niveau fort :
  `toyota-epc.aftermarketcatalog.com`, `toyodiy.com`, `toyotapartsdeal.com`,
  `lexuspartsnow.com`, `japan-parts.eu`. Ils sont tolérés pour que les 103
  verdicts confirmés actuels ne bougent pas, en lecture comme en écriture
  (réédition d'une pièce existante). Aucun domaine ne s'y ajoute sans décision
  humaine documentée ; la sortie normale est de classer le domaine dans
  `FitmentEvidenceSource::DOMAINS` (ou de le retirer de la liste après
  décision). `config/preuves.php` ne sert qu'aux fixtures de test et reste vide
  en production.
- Une ligne dont `evidence_sources` est un tableau non vide **sans aucune URL
  http(s)** (donnée héritée) n'est pas documentée : le verdict, la liste
  paginée et l'API la traitent de la même façon.
- `aftermarket_crossref` et `unverified` restent candidats, comme avant.

Le verdict (`PartCompatibilityAssessment::assess`) et le pré-filtre des listes
confirmées (`constrainConfirmed`, avant la pagination) appliquent la même
règle. L'API refuse en écriture (422 sur `fitments.N.evidence_sources`) un
niveau fort dont aucune source ne peut confirmer (`App\Rules\PreuveCapableDeConfirmer`).

Aucune migration : rien n'est écrit en base, la règle est évaluée à la lecture.

## Domaines historiques non classés

Reproductions d'EPC par des tiers (`toyota-epc.aftermarketcatalog.com`,
`toyodiy.com`, `japan-parts.eu`) et boutiques en ligne dont l'exploitant n'a
pas été vérifié (`toyotapartsdeal.com`, `lexuspartsnow.com`). Les 9 lignes
`dealer_catalog` de 90915-YZZD1 (ids 510, 511, 518, 536 à 541 au 10/12/2026) ne
reposent que sur ces domaines. Les classer `supports_only` les ferait basculer
en candidate : décision laissée à l'utilisateur, hors de cette PR.
`direct.toyota-indus.com` et `image.systemit.cz` ne figurent pas dans la liste :
ils ne soutiennent que des lignes `aftermarket_crossref`, qui ne confirment pas.
