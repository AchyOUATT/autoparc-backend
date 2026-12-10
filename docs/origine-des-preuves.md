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

## Règle

Une ligne n'est confirmable que si, EN PLUS des règles existantes (origine
`declared`, niveau fort, URL, valideur et date pour `human_verified`), au moins
une de ses URL a la capacité `can_prove` ou `unclassified`.

- Une URL NHTSA (TSB, MFR_COMMS, rappels, plaintes, enquêtes, vPIC) ou EPA
  (`epa.gov`, `fueleconomy.gov`) ne confirme jamais, quel que soit le niveau
  déclaré. Il en va de même pour les registres et homologations collectés en
  phase 2 (RDW, Traficom, ASTRA, VCA, ADEME, MLIT, KEA via data.go.kr, EEA,
  SASO, ECO Sticker, MIIT, eNaTIS, Green Vehicle Guide).
- Un équipementier, un distributeur ou une base communautaire, seuls, ne
  confirment pas non plus.
- Un document réglementaire AJOUTÉ à une source constructeur n'enlève rien.
- Un domaine non classé garde le comportement d'avant : le niveau déclaré fait
  foi. Classer un domaine est une décision humaine, jamais une déduction.
- `aftermarket_crossref` et `unverified` restent candidats, comme avant.

Le verdict (`PartCompatibilityAssessment::assess`) et le pré-filtre des listes
confirmées (`constrainConfirmed`, avant la pagination) appliquent la même
règle. L'API refuse en écriture (422 sur `fitments.N.evidence_sources`) un
niveau fort dont aucune source ne peut confirmer (`App\Rules\PreuveCapableDeConfirmer`).

Aucune migration : rien n'est écrit en base, la règle est évaluée à la lecture.

## Domaines volontairement non classés

Reproductions d'EPC par des tiers (`toyota-epc.aftermarketcatalog.com`,
`toyodiy.com`, `japan-parts.eu`) et boutiques en ligne dont l'exploitant n'a
pas été vérifié (`toyotapartsdeal.com`, `lexuspartsnow.com`,
`direct.toyota-indus.com`, `image.systemit.cz`). Les 9 lignes `dealer_catalog`
de 90915-YZZD1 (ids 510, 511, 518, 536 à 541 au 10/12/2026) ne reposent que
sur ces domaines : les classer `supports_only` les ferait basculer en
candidate. Ce choix est laissé à une décision explicite.
