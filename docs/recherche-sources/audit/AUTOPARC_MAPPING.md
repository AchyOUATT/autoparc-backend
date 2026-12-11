# Correspondance entre les sources et le schéma AutoParc

*Lecture seule. Schéma lu dans un clone à jour de `AchyOUATT/autoparc-backend` (`work/autoparc-backend-ro`, commit `96a074d`, fusion de la PR #55 du 06/12/2026 ; 133 migrations ; rien n'a été modifié ni commité). Volumes lus dans la base de production `dpg-dacrpbsmqu1s73bkdjq0-a` par **SELECT uniquement**, le 10/12/2026. Aucun appel POST ou PUT n'a été fait à l'API.*

## 1. État actuel d'AutoParc (mesuré)

| Table | Lignes | Remarque utile pour l'intégration |
|---|---|---|
| `brands` | 33 | colonne `oem_prefix` |
| `vehicle_models` | 345 | `generation`, `production_start`/`production_end`, `aliases` |
| `trims` | 386 | `code` (158 codes de finition) |
| `trim_applications` | 75 | `market`, `model_year_from/to`, `sources` |
| `motorisations` | 58 408 | toutes de `source = nrcan` (Canada), `is_current = true`, années modèles 1995–2026 : 29 221 avec `market = CA`, 29 187 sans marché renseigné ; colonnes `market`, `year_kind`, `method`, `cycle`, `provenance`, `reference_status`, `engine_code` |
| `oem_numbers` | 57 | `number`, `normalized_number`, `brand_id`, `is_superseded`, `superseded_by_id` |
| `oem_number_fitments` | 0 | mêmes restrictions que `part_fitments` |
| `oem_number_relations` | 5 | `kind` ∈ {`manufacturer_supersession`, `distributor_replacement`} |
| `parts` | 42 | `manufacturer_reference` |
| `part_fitments` | 193 | `source` ∈ {`declared`, `generated`}, `evidence_level`, `evidence_sources`, `market_codes`, `month_from/to`, `chassis_code`, `engine_code` |
| `owned_vehicles` | 7 (dont 5 avec VIN) | `vin` varchar(32), `model_year`, `manufacturing_year`, `specification_market`, `chassis_code`, `engine_code` |
| `vehicles` | 31 (dont 1 avec VIN) | idem |

Codes présents en production : 49 codes moteur, 80 codes châssis (42 combinaisons), 158 codes de finition, 243 générations.

**Règles du code AutoParc qui encadrent toute intégration** (`app/Support/FitmentEvidence.php`, `app/Services/PartCompatibilityAssessment.php`, `app/Models/OemNumberRelation.php`) :
- Les verdicts possibles sont `confirmed`, `candidate`, `excluded` et `unknown`. Seul `confirmed` rend `compatible = true`.
- Pour être confirmable, une ligne doit avoir `source = declared`, un `evidence_level` ∈ {`manufacturer_official`, `manufacturer_epc`, `dealer_catalog`, `human_verified`} et au moins une URL http(s) dans `evidence_sources`. Pour `human_verified`, il faut en plus `verified_by_id` et `verified_on`. `aftermarket_crossref`, `unverified` et le texte de `notes` ne suffisent jamais.
- Une relation `manufacturer_supersession` exige `manufacturer_official` ou `manufacturer_epc`. Une relation `distributor_replacement` exige `dealer_catalog` ou `aftermarket_crossref`.
- `market_codes` et les bornes de mois sont des critères éliminatoires.

> **Conséquence directe.** Une ligne créée à partir d'un TSB avec `evidence_level = manufacturer_official` et l'URL NHTSA du bulletin dans `evidence_sources` **passerait le contrôle technique et deviendrait `confirmed`**. Or un résumé de TSB n'est pas une déclaration de montage. Il ne faut jamais écrire de lignes de fitment ni de relations à partir de ces sources (voir `INTEGRATION_PLAN.md`).

## 2. Correspondance champ par champ

Légende : **D** = direct ; **T** = avec transformation ; **I** = information seulement (pas de colonne AutoParc, table d'appoint proposée) ; **✗** = à ne pas importer.

### 2.1 vPIC (base locale ou API) → décodage VIN
| Source | AutoParc | Statut | Remarque |
|---|---|---|---|
| `Make` | `brands.name` (via `VinDecodeService::resolveBrand`) | T | déjà utilisé via l'API publique |
| `Model` | `vehicle_models.name` / `aliases` | T | ne distingue pas les générations ; AutoParc s'appuie sur l'année |
| `Model Year` | `owned_vehicles.model_year` | D | **année modèle US**, différente de `manufacturing_year` |
| `Engine Model` (élément 18) | `owned_vehicles.engine_code` (suggestion) | T | **anomalie : `VinDecodeService` lit `EngineCode`, une clé que vPIC ne renvoie jamais** (vérifié sur une réponse réelle de `DecodeVinValues` : le champ s'appelle `EngineModel`). Résultat : `engine_code_nhtsa` vaut toujours `null`. Sur les VIN AutoParc, `EngineModel` contient `2AR-FE`, `2ZR-FE` ou `PE`. À présenter comme une **indication** déclarée par le constructeur à NHTSA, jamais comme une preuve de compatibilité |
| `Series` / `Series2` | `trims.code` ou `chassis_code` (suggestion) | T | par ex. `ASV50L/GSV50L/AVV50L` : liste de codes modèle, à ne pas copier tel quel |
| `Trim` | `trims.name` | T | libellés marketing US |
| `DisplacementCC`, `EngineCylinders`, `FuelTypePrimary`, `DriveType`, `TransmissionStyle`, `BodyClass` | `engine_displacement_cc`, `cylinders`, `engine_types`, `drivetrains`, `vehicles.transmission`, `body_style` | T | déjà partiellement repris |
| `Plant Country`, `Manufacturer Name` | — | I | |
| `ErrorCode` / `ErrorText` | — | I | à conserver avec le décodage |

### 2.2 EPA vehicles.csv → `motorisations` (consommations)
| Source | AutoParc | Statut | Remarque |
|---|---|---|---|
| `year` | `model_year` | D | `year_kind` = année modèle |
| `make`, `model`, `baseModel` | `make_raw`, `model_raw` | D | rattachement à `brand_id`/`vehicle_model_id` par correspondance : 79 modèles AutoParc sur 345 ont au moins une ligne |
| `VClass` | `vehicle_class` | D | |
| `displ` | `engine_l` / `displacement_cc` | T | litres → cm³ seulement approximatif ; garder `engine_l` |
| `cylinders`, `trany`, `fuelType1`, `drive` | `cylinders`, `transmission_code`, `fuel_code`, `drivetrain_code` | T | codifications différentes de NRCan |
| `city08`, `highway08`, `comb08` (mpg US) | `consumption_city/highway/combined` (L/100 km) | T | 235,215 / mpg ; arrondi à documenter ; **cycle EPA, différent du cycle NRCan 5-cycle**, à porter dans `cycle`/`method` |
| `co2TailpipeGpm` (g/mile) | `co2_g_km` | T | ÷ 1,609344 ; −1 = inconnu |
| `id` | `cle_source` | D | clé stable de la source |
| — | `market` | T | `US` |
| — | `source` | T | `epa`, une **nouvelle valeur** (la colonne est un `varchar(20)` sans contrainte de liste dans la migration ; à vérifier côté code applicatif) |
| `eng_dscr` | — | ✗ | descripteur libre (FFS, SIDI…), pas un code moteur |

Intérêt limité : NRCan couvre déjà les mêmes véhicules nord-américains avec un cycle proche.

### 2.3 Rappels FLAT_RCL → table d'appoint proposée (`nhtsa_recalls`, alerte propriétaire)
| Source | AutoParc | Statut | Remarque |
|---|---|---|---|
| `CAMPNO`, `RECORD_ID` | clé de la table d'appoint | I | |
| `MAKETXT`, `MODELTXT`, `YEARTXT` | rattachement à `vehicle_models` | T | par libellé ; plage d'années US ; 9999 = inconnu |
| `BGMAN`/`ENDMAN` | bornes de fabrication | T | absentes dans environ 57 % des lignes |
| `COMPNAME`, `DESC_DEFECT`, `CONEQUENCE_DEFECT`, `CORRECTIVE_ACTION` | texte d'alerte | I | en anglais |
| `MFR_COMP_PTNO` | — | I | composant défectueux. **Ne pas** l'insérer dans `oem_numbers` ni dans les fitments |
| `DO_NOT_DRIVE`, `PARK_OUTSIDE` | niveau d'alerte | D | |

Pour signaler un rappel sur un véhicule précis, il faut **toujours** demander une vérification par VIN sur https://www.nhtsa.gov/recalls (le fichier ne contient pas les plages de VIN).

### 2.4 TSB / MFR_COMMS → table d'appoint proposée (`nhtsa_service_bulletins`) + `OEM_CANDIDATES`
| Source | AutoParc | Statut | Remarque |
|---|---|---|---|
| `NHTSA_ID_NUMBER`, `TSB_DOCUMENT_ID`, `MFR_COMMUNICATION_DATE`, `COMMUNICATION_TYPE`, `SUMMARY` | table d'appoint | I | dédoublonner (44 986 doublons exacts) ; MFR_COMMS = même contenu |
| marque, modèle, année | rattachement à `vehicle_models` | T | libellé ; 183 modèles sur 345 |
| références extraites | **table d'appoint `oem_reference_candidates`** | I | **jamais** `oem_numbers`, `oem_number_fitments`, `oem_number_relations` ni `part_fitments` sans vérification humaine dans un catalogue constructeur (EPC) |
| rôle « ancienne / nouvelle » | — | I | ne crée **jamais** de `manufacturer_supersession` |

### 2.5 Plaintes FLAT_CMPL et enquêtes FLAT_INV
- **CMPL** : utile au mieux pour des statistiques de pannes par modèle (comptage par composant). Les champs `CITY`, `STATE`, `DEALER_*` et `CDESCR` sont **à exclure** (données personnelles, aucun intérêt pour le catalogue). Le `VIN` partiel (11 caractères) ne sert pas à AutoParc.
- **INV** : information seulement ; se relie aux rappels par `CAMPNO`.

## 3. Écarts constatés entre AutoParc et les sources

1. **Références OEM** : aucune des 57 références AutoParc ne figure dans les candidats extraits ni dans `MFR_COMP_PTNO`. Les sources NHTSA n'apportent donc rien aujourd'hui aux références déjà au catalogue.
2. **Moteurs** : 41 des 49 codes moteur AutoParc existent dans vPIC. Les 8 absents (`1006-60T`, `1GD-FTV`, `1KD-FTV`, `2GD-FTV`, `2KD-FTV`, `2NZ-FE`, `2SZ-FE`, `5L-E`) sont surtout des diesels et des moteurs non vendus aux États-Unis, donc ceux du parc local.
3. **Châssis** : 4 codes châssis AutoParc sur 80 seulement apparaissent dans vPIC.
4. **Marques** : Apsonic, TVS, Sinotruk, JCB, McCormick et SsangYong n'ont aucune donnée. Peugeot, Renault, Citroën et Opel n'en ont presque pas.
5. **Contrôle des VIN du garage** (6 VIN lus en production : 5 dans `owned_vehicles`, 1 dans `vehicles` ; anonymisés `AP-1` à `AP-6`) :
   - Pour `AP-1`, `AP-2`, `AP-3` et `AP-6`, la marque, le modèle et l'année concordent, et le décodage est propre (code 0).
   - **`AP-4`** (Mazda CX-5, 2014) a les erreurs vPIC 1 et 400 : le caractère de contrôle est faux, ou un caractère est invalide. Le VIN enregistré est donc probablement **mal saisi**. De plus, le code châssis AutoParc est `KF` alors que le préfixe du VIN correspond à la famille `KE`. À vérifier sur la carte grise.
   - **`AP-5`** (Mazda3, 2014) : AutoParc enregistre la génération `BP`, qui est incompatible avec l'année 2014. Ce VIN a le même préfixe que `AP-3`, rattaché à `BM`. À vérifier.
   - vPIC donne l'**année modèle** et AutoParc stocke l'**année de fabrication**. Les deux concordent ici, mais elles peuvent différer.
   - *Ces constats sont des signalements. Rien n'a été corrigé en production.*

## 4. Résultats non vérifiés
- J'ai lu la contrainte sur `motorisations.source` dans la migration, mais je n'ai pas vérifié les validations applicatives (form requests, enums) qui pourraient restreindre `epa`.
- La correspondance de noms marque/modèle n'a pas été validée à la main modèle par modèle.
- Pour `AP-4` et `AP-5`, je n'ai pas consulté les documents des véhicules.
