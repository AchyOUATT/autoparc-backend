# Plan d'intégration proposé (propositions uniquement)

*Ce document ne contient que des **propositions**. Aucune migration n'a été écrite, aucune PR ouverte, aucun commit fait, et rien n'a été écrit en production. Chaque étape demande l'accord de l'utilisateur avant d'être réalisée.*

## Principes non négociables (règles AutoParc)

1. **Ces sources ne confirment aucune compatibilité.** Aucune ligne de `part_fitments`, `oem_number_fitments` ou `oem_number_relations` ne doit être créée automatiquement à partir de NHTSA, de l'EPA ou de vPIC.
2. **Jamais `confirmed` sans preuve constructeur stricte.** Un résumé de TSB ou de rappel publié par NHTSA ne remplace pas une fiche constructeur ou un catalogue EPC, même s'il a été rédigé par le constructeur. Une URL `nhtsa.gov` ne doit **jamais** servir de preuve (`evidence_sources`) pour un niveau `manufacturer_official`, `manufacturer_epc`, `dealer_catalog` ou `human_verified`.
3. **Imports additifs et idempotents.** Le script d'import se contente d'ajouter des lignes. Il ne supprime rien et ne modifie aucune ligne du catalogue, de sorte qu'on peut le rejouer sans effet. Chaque passage est tracé avec le fichier, son SHA-256, le `Last-Modified` du serveur et les volumes.
4. **Les données d'appoint restent à part.** Elles vont dans des tables dédiées (préfixe `src_` ou `nhtsa_`), liées au catalogue seulement par des clés de rapprochement facultatives, et toujours étiquetées « marché US, information ».

## Étape 0 : décisions préalables (sans code)
- Valider les points de licence ouverts (`LICENSE_REVIEW.md` §3), en particulier l'usage commercial des données EPA.
- Choisir le périmètre : seulement les 33 marques AutoParc (mesuré : 135 423 documents TSB, soit 1,74 M lignes document × véhicule, 33 Mo de résumés ; 120 774 lignes de rappel pour 7 996 campagnes), ou tout.

## Étape 1 : correction ciblée du décodage VIN (priorité haute, faible risque)
- **Constat** : `app/Services/VinDecodeService.php` lit `$nhtsa['EngineCode']`, une clé que vPIC ne renvoie pas. La bonne clé est `EngineModel`, donc `engine_code_nhtsa` vaut aujourd'hui toujours `null`.
- **Proposition** : lire `EngineModel`, et garder l'avertissement actuel (« Code moteur constructeur non identifié… »). La valeur reste une **suggestion à vérifier**, jamais un critère de compatibilité. Ajouter un test avec une réponse vPIC enregistrée.
- Proposer aussi `Series` et `Trim` comme suggestions de code ou de finition. Ne rien écrire automatiquement dans `owned_vehicles.engine_code` ou `chassis_code`.

## Étape 2 : décodage VIN local avec vPIC (priorité moyenne)
- **Pourquoi** : ne plus envoyer les VIN des clients à un tiers, ne plus dépendre de la disponibilité de l'API ni de ses quotas (cités sur https://vpic.nhtsa.dot.gov/about/), et gagner en latence (environ 60 à 100 ms par VIN mesurés en local, contre un délai maximal de 8 s côté API dans le code actuel).
- **Comment** :
  - restaurer `vPICList_lite_AAAA_MM.backup` dans une **base séparée** de la base de production (instance dédiée, ou au minimum un rôle en lecture seule sur un schéma `vpic` isolé) ;
  - appeler `vpic.spvindecode(vin, false, NULL, false, false)` ;
  - garder l'API publique en secours.
- **Mise à jour** : le nom du fichier (`2026_11`) laisse penser à une publication mensuelle, ce qui n'a **pas été vérifié**. Prévoir un rafraîchissement manuel avec un contrôle du SHA-256 et un test de non-régression sur une liste de VIN publics.
- **Limites à afficher** : vPIC ne décode que les véhicules déclarés aux États-Unis. Les numéros de châssis JDM et la plupart des VIN européens ne sont pas décodables. L'année décodée est l'année modèle, pas l'année de fabrication.
- **Coût** : environ 1,35 Go de base restaurée, ce qui demande une offre Render avec assez de stockage. Le coût n'a pas été chiffré (**non vérifié**).
- Lot : 100 VIN maximum par appel à `spvindecodemultiple`.

## Étape 3 : rappels de sécurité en information (priorité moyenne)
- Table d'appoint proposée `nhtsa_recalls` :
  - colonnes `record_id` (clé naturelle, unique), `campno`, marque/modèle/année (texte source), `component`, `defect`, `consequence`, `remedy`, `do_not_drive`, `park_outside`, `report_date`, `source_file`, `source_sha256`, `imported_at`, et `vehicle_model_id` (nullable, rapprochement proposé) ;
  - import idempotent par `INSERT … ON CONFLICT (record_id) DO NOTHING`, ou mise à jour des seules colonnes source si le SHA-256 du fichier a changé.
- **Usage** : sur la fiche d'un véhicule du garage, afficher « Rappels publiés aux États-Unis pour ce modèle et cette année (marché US) : vérifiez avec votre VIN sur https://www.nhtsa.gov/recalls ». **Jamais** « votre véhicule est concerné ».
- `MFR_COMP_PTNO` : en information seulement. Ne jamais l'insérer dans `oem_numbers`.

## Étape 4 : bulletins techniques et références candidates (priorité basse)
- Table proposée `nhtsa_service_bulletins` : une ligne par `NHTSA_ID_NUMBER`, résumé dédoublonné, et table fille (document, marque, modèle, année). Dédoublonner avant import (44 986 doublons exacts). Ne pas importer `MFR_COMMS`, qui a le même contenu.
- Table proposée `oem_reference_candidates`, reprenant les colonnes de `OEM_CANDIDATES.csv` :
  - une colonne `status` **figée par une contrainte CHECK** à `candidat_non_valide` ;
  - aucune clé étrangère vers `oem_numbers` ;
  - clé d'idempotence (`nhtsa_id`, `reference_normalized`, `source_line`).
- **Usage** : outil interne pour le personnel. On cherche une référence, puis on la **vérifie dans le catalogue constructeur (EPC)**. Une ligne `oem_numbers` ou de fitment n'est créée qu'à la main, avec l'URL de l'EPC comme preuve et le niveau adéquat, conformément à `FitmentEvidence`.
- Exclure ou marquer comme peu fiables les familles dont la précision est faible (Toyota 5-5 : 0,43, Mazda : 0,38, VAG : 0,25).
- Intérêt actuel limité : aucune des 57 références AutoParc n'y figure.

## Étape 5 : consommations EPA (optionnelle, faible intérêt)
- AutoParc a déjà NRCan (58 408 lignes). Seulement 79 modèles sur 345 ont des données EPA.
- Si c'est retenu après la levée de la contradiction de licence : `source = 'epa'`, `market = 'US'`, `cle_source = id`, conversions mpg → L/100 km et g/mile → g/km, cycle EPA explicite. Import additif par la clé unique existante `motorisations_source_unique`. La mention « Courtesy of FuelEconomy.gov, U.S. Dept. of Energy. » est obligatoire.

## Étape 6 : garde-fou proposé dans le code
- Ajouter une règle dans `FitmentEvidence` (ou un test) : toute ligne dont les `evidence_sources` ne contiennent que des domaines `nhtsa.gov`, `static.nhtsa.gov`, `vpic.nhtsa.dot.gov` ou `fueleconomy.gov` **ne peut pas** être `confirmed`.
- Ajouter un test d'import qui vérifie que rejouer deux fois le même fichier ne change aucun compte (idempotence), et qu'aucune table de fitment ou de relation n'est modifiée.

## À traiter dans les données de production (signalements, sans action automatique)
- VIN `AP-4` : erreurs vPIC 1 et 400 (caractère de contrôle), probablement mal saisi. Le code châssis `KF` ne correspond pas au préfixe `KE` du VIN.
- VIN `AP-5` : la génération `BP` est enregistrée pour une Mazda3 2014.
Ces deux points sont à vérifier sur les documents du véhicule avant toute correction, qui doit être faite par l'utilisateur.

## Ordre conseillé
1 → 2 → 3, ce qui apporte un bénéfice rapide aux utilisateurs du garage. Les étapes 4 et 5 ne valent la peine que si un besoin précis apparaît. L'étape 6 est à faire avant les étapes 3 et 4.
