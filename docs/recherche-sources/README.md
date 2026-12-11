# Recherche des sources de données automobiles : rapports à relire

## But

Ce dossier rassemble les rapports de recherche des sources de données automobiles (phases 1 à 3 et étude des fournisseurs commerciaux), pour qu'un relecteur externe puisse les lire et les commenter dans la pull request. Il ne contient que des documents : aucun code, aucun test, aucune migration et aucune donnée brute n'est modifié ou ajouté.

Les rapports datés sont des copies des originaux conservés hors du dépôt ; la synthèse ci-dessous consigne les résultats de la relecture. Aucune donnée brute tierce (`global_sources/`, environ 2,4 Go), aucun script, aucun journal et aucun fichier de données téléchargé n'est publié ici.

## Mise à jour du 11 décembre 2026 : pilotes et décision d’intégration

Ce bilan complète les rapports datés du 10 décembre. Les limites et conditions ci-dessous priment pour les sources et produits effectivement revus. Le statut « confirmé » concerne un fait précis, jamais une compatibilité déduite par analogie.

| Marché | Identification véhicule : résultat et granularité | Accès, droits et limite |
|---|---|---|
| Burkina Faso | [Toyota CFAO](https://toyotacfao.com/bf/fr/model/hilux) confirme la commercialisation de la Hilux 2.4GD Country Double Cab 6-MT 4x4 (diesel, 2 393 cm³). La [contre-revue](https://github.com/AchyOUATT/autoparc-backend/pull/57#issuecomment-7619882435) trouve un indice régional en faveur de `2GD-FTV`, sans confirmation pour cette variante burkinabè. | Page consultable gratuitement ; [conditions CFAO](https://toyotacfao.com/bf/fr/legals) sans droit d’extraction pour l’intégration. Châssis, mois de fabrication, référence du filtre et couverture des véhicules importés d’occasion non vérifiés. |
| Golfe et Afrique du Sud | [Pilote Hilux/Fortuner](https://github.com/AchyOUATT/autoparc-backend/pull/57#issuecomment-7599403881) : identification partielle ; les indices historiques du Golfe ne prouvent ni la Hilux saoudienne 2025 ni le Fortuner sud-africain. | Consultation gratuite des sources citées ; pas de droit de réutilisation EPC établi. « General » et lieu d’assemblage ne sont pas des destinations. |
| Europe | [AEE, utilitaires légers 2024 (jeu final)](https://sdi.eea.europa.eu/catalogue/srv/api/records/94ce87c5-25fc-404d-9d66-b843538ae9ff?language=eng) : homologation, type/variante/version, libellé, carburant et dimensions, au niveau de l’immatriculation neuve. | Métadonnées vérifiées et téléchargement annoncé sous CC BY 4.0 avec attribution pour ce jeu précis ; aucun nouvel import. Ni mois de fabrication ni compatibilité de pièce. |
| Japon | [Pilote MLIT](https://github.com/AchyOUATT/autoparc-backend/pull/57#issuecomment-7597984437) : échantillon de trois éditions, types japonais et codes moteur ; distinction entre édition, production et marché. | Consultation gratuite ; [PDL 1.0 pour les contenus couverts](https://github.com/AchyOUATT/autoparc-backend/pull/57#issuecomment-7599139705), avec attribution et réserve de droits de tiers. Ni marché export ni montage documenté. |
| Thaïlande | [Catalogue Toyota Hilux Revo](https://www.toyota.co.th/media/product/series/download/Hilux_Revo%20_Standard_Cab_Catalogue_2025.pdf#page=8) : codes constructeur `1GD-FTV` et `2GD-FTV` par version locale. | Consultation publique, droits d’extraction commerciale non établis. Aucun transfert de montage ou de marché aux versions export. |
| Corée du Sud | [API Korea Energy Agency](https://www.data.go.kr/data/15139827/openapi.do) : consommation et rendement. Couverture exacte moteurs/châssis et utilitaires à tester. | La fiche indique un accès gratuit sans restriction de licence affichée ; vérifier la portée par jeu et conditions d’accès. Pas de montage. |
| Chine | [Dossiers MIIT](https://www.miit-eidc.org.cn/art/2025/9/30/art_1657_11737.html) : paramètres techniques par modèle homologué ; couverture réelle à tester sur un pick-up diesel. | Consultation publique ; aucun droit d’extraction commerciale établi ; aucune extrapolation à l’export. |

**Fournisseurs.** [TecDoc Web Service](https://www.tecalliance.net/products/cards/tecdoc-web-service) est le premier candidat pour les équivalences des équipementiers, pas pour transformer un lien aftermarket en preuve de montage constructeur. Couverture exacte par marché et prix à confirmer. La [FAQ contractuelle](https://www.tecalliance.net/our-customer-contracts-faqs) renvoie le cache, la combinaison de sources et l’affichage au contrat applicable ; ne pas prendre « 30 jours » pour une règle universelle. [partslink24](https://www.partslink24.com/pl24-html/default/en/tos.html) propose une consultation sur abonnement ; les conditions standard ne permettent pas l’intégration ni la redistribution. [plan.parts Toyota/Lexus](https://www.plan.parts/databases/toyota) publie une offre au jeton, mais [réserve l’usage standard à l’interne](https://cdn.plan.parts/terms) ; « General » ne prouve pas la couverture par pays. La [documentation Laximo](https://doc.laximo.ru/ru/cat/applicability) justifie une évaluation technique, pas une hypothèse de couverture ou de licence. Aucun prix AutoParc confirmé, fournisseur contacté ou contrat engagé.

**Critère avant achat ou import.** Commencer par la Hilux burkinabè : obtenir une attestation de concessionnaire pour un cas documenté (destination, code modèle/châssis et moteur, mois ou intervalle de production, référence d’origine du filtre et remplacement éventuel distinct). Rejouer le même cas chez le fournisseur, puis sur la Hilux 2.4 diesel saoudienne millésime 2025 et le Fortuner diesel sud-africain. Exiger la distinction « non couvert » / « incompatible » et demander séparément les droits écrits d’affichage aux clients, de cache et de conservation. Ne transmettre aucun VIN du garage. L’EPA reste hors import et le courrier n’a pas été envoyé.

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

- **Données non vérifiées.** Tout ce que ces rapports marquent « non vérifié », « échec » ou « accès restreint » reste non confirmé, sauf mise à jour explicite ci-dessus pour un jeu précis. Une information ne doit être considérée comme vérifiée que si le rapport indique qu'elle l'a été.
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
