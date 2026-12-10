# Recherche des sources de données automobiles : rapports à relire

## But

Ce dossier rassemble les rapports de recherche des sources de données automobiles (phases 1 à 3 et étude des fournisseurs commerciaux), pour qu'un relecteur externe puisse les lire et les commenter dans la pull request. Il ne contient que des documents : aucun code, aucun test, aucune migration et aucune donnée brute n'est modifié ou ajouté.

Les rapports sont des copies conformes des originaux conservés hors du dépôt (sur la machine de travail). Aucune donnée brute tierce (`global_sources/`, environ 2,4 Go), aucun script, aucun journal et aucun fichier de données téléchargé n'est publié ici.

## Fichiers

### `global/` : sources internationales, phase 2, phase 3 et fournisseurs

| Fichier | Contenu |
|---|---|
| [global/GLOBAL_SOURCES_INVENTORY.csv](global/GLOBAL_SOURCES_INVENTORY.csv) | Inventaire fichier par fichier des sources (572 lignes) : statut, taille, empreinte SHA-256, URL, licence, usage commercial, nature de l'année, codes moteur et châssis. |
| [global/GLOBAL_DATA_DICTIONARY.csv](global/GLOBAL_DATA_DICTIONARY.csv) | Dictionnaire des champs des sources internationales (414 lignes) : source, fichier, champ, rôle possible dans AutoParc, description, exemple, type. |
| [global/MARKET_COVERAGE_REPORT.md](global/MARKET_COVERAGE_REPORT.md) | Couverture des marchés (phase 2) : parc burkinabè d'après l'INSD, couverture par source, couverture géographique et historique, volumes, sources en échec ou à accès restreint. |
| [global/LICENSE_REVIEW_GLOBAL.md](global/LICENSE_REVIEW_GLOBAL.md) | Revue des licences des sources internationales (phase 2), avec les points d'attention et les démarches pour lever les cas « non vérifié ». |
| [global/GLOBAL_VEHICLE_MAPPING.md](global/GLOBAL_VEHICLE_MAPPING.md) | Rapprochement entre les véhicules des sources internationales et le référentiel AutoParc (modèles, générations, codes moteur et châssis). |
| [global/PRIORITY_SOURCES_PHASE3.md](global/PRIORITY_SOURCES_PHASE3.md) | Sources prioritaires de la phase 3 : les 10 sources les plus utiles, synthèse par marché et par type de donnée, partenariats possibles, limites. |
| [global/PRIORITY_SOURCES_PHASE3.csv](global/PRIORITY_SOURCES_PHASE3.csv) | Détail source par source de la phase 3 (38 sources, 30 colonnes) : accès, données vérifiées, licence, priorité, statut de vérification, limites. |
| [global/COMMERCIAL_PROVIDERS.md](global/COMMERCIAL_PROVIDERS.md) | Fournisseurs commerciaux de données véhicules et pièces (TecAlliance/TecDoc, EPC, etc.) : fournisseurs les plus pertinents, démarches recommandées, limites, matrice « gratuit / licence indispensable ». |
| [global/COMMERCIAL_PROVIDERS.csv](global/COMMERCIAL_PROVIDERS.csv) | Tableau détaillé des fournisseurs (31 lignes, séparateur `;`) : données couvertes, mode d'accès, prix public, licence, priorité. |

### `audit/` : sources américaines NHTSA / EPA / vPIC (phase 1) et courrier EPA

| Fichier | Contenu |
|---|---|
| [audit/AUDIT_SOURCES.md](audit/AUDIT_SOURCES.md) | Audit technique des sources NHTSA, EPA et vPIC : inventaire des fichiers, fiche par jeu de données, relations, couverture par rapport au référentiel AutoParc, références OEM candidates dans les TSB. |
| [audit/DATA_DICTIONARY.csv](audit/DATA_DICTIONARY.csv) | Dictionnaire des champs des sources NHTSA, EPA et vPIC (511 lignes) : type documenté et observé, taux de valeurs nulles, valeurs d'exemple. |
| [audit/AUTOPARC_MAPPING.md](audit/AUTOPARC_MAPPING.md) | Correspondance entre ces sources et le schéma AutoParc, champ par champ, et écarts constatés. |
| [audit/LICENSE_REVIEW.md](audit/LICENSE_REVIEW.md) | Conditions de réutilisation, dont commerciale, des sources NHTSA, EPA et vPIC. |
| [audit/INTEGRATION_PLAN.md](audit/INTEGRATION_PLAN.md) | Plan d'intégration proposé (propositions uniquement, rien n'a été réalisé). |
| [audit/COURRIER_EPA_LICENCE.md](audit/COURRIER_EPA_LICENCE.md) | Brouillon de courrier à fueleconomy.gov (EPA / DOE) pour clarifier les droits de réutilisation commerciale. **Brouillon non envoyé.** |

## Limites

- **Données non vérifiées.** Tout ce que ces rapports marquent « non vérifié », « échec » ou « accès restreint » reste non confirmé. Une information ne doit être considérée comme vérifiée que si le rapport indique qu'elle l'a été.
- **Aucune compatibilité déduite d'un modèle.** Aucune compatibilité de pièces n'est déduite d'une simple correspondance de modèle, de code moteur ou de code châssis entre une source et AutoParc. Les registres et homologations identifient des véhicules ; ils ne disent pas quelles pièces y montent. Les liens des catalogues d'équipementiers correspondent au mieux au niveau `aftermarket_crossref` (ligne candidate).
- **Intégration EPA suspendue.** Les données EPA ne sont pas intégrées en production tant que la licence n'est pas clarifiée : deux pages officielles de fueleconomy.gov se contredisent sur l'usage commercial (voir `audit/COURRIER_EPA_LICENCE.md` et `audit/LICENSE_REVIEW.md`).
- **Extractions OEM suspendues.** Les travaux supplémentaires d'extraction des références OEM sont suspendus. Les références citées dans ces rapports restent des « candidats non validés ».
- **Chemins locaux.** Les rapports citent des chemins de la machine de travail (`/workspace/autoparc-data/...`, `global_sources/`, `global_work/`). Ces dossiers ne sont pas dans le dépôt.
- **Aucun avis juridique.** Les revues de licences sont documentaires ; toute clause citée doit être revue avant signature ou diffusion commerciale.

## Comment relire

- Les remarques se font en **commentaires sur la pull request** qui introduit ce dossier, de préférence en commentaire de revue sur le fichier et la ligne concernés.
- Merci de préfixer chaque commentaire par **`[Avis Dot]`** pour que l'auteur distingue les avis du relecteur externe.
- Merci d'indiquer pour chaque remarque le fichier et, si possible, la section ou la ligne, et de distinguer une erreur factuelle d'une suggestion.
- Les commentaires ne modifient rien : aucune fusion ne sera faite sans l'accord explicite du propriétaire du dépôt.
