# Fournisseurs commerciaux de données véhicules et pièces — ce qui comble les lacunes d'AutoParc

Date de la recherche : 10/12/2026 (heure de Ouagadougou, UTC+0). Pages consultées via `curl`, WebFetch et recherche web ; copies de travail dans `/workspace/autoparc-data/global_work/commercial/pages/` (rien d'autre n'a été modifié). Tableau détaillé, une ligne par fournisseur : `COMMERCIAL_PROVIDERS.csv` (31 lignes, séparateur `;`).

**Règles respectées :** aucun compte créé, aucun devis demandé, personne contacté ; production, dépôt et fichiers d'origine intacts ; aucun prix inventé (« sur devis » quand rien n'est publié). Ce document n'est pas un avis juridique : toute clause citée doit être revue par un juriste avant signature.

Légende des priorités : **A** = à engager en premier ; **B** = à évaluer ; **C** = consultation manuelle ou usage marginal ; **D** = à écarter pour AutoParc.

## 1. Conclusion

1. **Gratuit : l'identification des véhicules.** Les codes moteur et châssis européens et japonais, les générations européennes et les années viennent déjà des sources ouvertes (Traficom, ASTRA, RDW, MLIT) ; le parc burkinabè (INSD) est en agrégats seulement.
2. **Licence indispensable : tout ce qui relie une pièce à un véhicule.** Références OEM par application, compatibilités aftermarket, équivalences équipementiers : aucune source ouverte ne les fournit de façon fiable (constat de `LICENSE_REVIEW_GLOBAL.md`), et les catalogues publics consultables (PartSouq, Amayama, Megazip, 7zap, Catcar) n'autorisent pas la réutilisation.
3. **Marchés Golfe, Thaïlande, Chine, Australie.** Seuls trois canaux couvrent explicitement ces marchés : TecDoc (catalogue Moyen-Orient dédié), JATO (spécifications, 58 marchés dont Arabie saoudite, EAU, Koweït, Thaïlande, Chine, Australie) et les EPC constructeurs ouverts au public (PartSouq pour les cadres Golfe). Aucun n'est gratuit et réutilisable.
4. **Conflit à régler avant d'acheter TecDoc.** Ses conditions générales (GTC 3.2) n'autorisent qu'une mise en cache temporaire de 30 jours au plus, exigent la suppression des données à la fin du contrat, interdisent l'usage pour entraîner des modèles d'IA et limitent les données OE à un usage interne. AutoParc conserve durablement des compatibilités avec leur preuve : le modèle de licence doit donc être négocié, ou limité à des consultations en direct.
5. **Les liens TecDoc ne font pas une preuve « confirmed ».** Ils sont déclarés par les fabricants de pièces ; dans la politique d'AutoParc ils correspondent au niveau `aftermarket_crossref` (la ligne reste candidate). Seul un EPC constructeur ou un catalogue de concessionnaire, avec URL, permet `confirmed`.

## 2. Les fournisseurs les plus pertinents

| Rang | Fournisseur | Ce qu'il comble | Prix public | Limite principale |
|---|---|---|---|---|
| 1 | **TecAlliance — TecDoc** (Web Service ou Data Package, catalogue Afrique/Moyen-Orient) | compatibilités aftermarket, références OE, équivalences, données moteur par type de véhicule | **sur devis** (frais d'installation uniques, durée minimale 2 ans) | cache 30 jours, suppression à la fin du contrat, pas de programme startup trouvé |
| 2 | **Auto-Data.net API** | générations, années de production, codes moteur (ex. Hilux VII 2011 = 2KD-FTV) | **sur devis calculé en ligne** (champs choisis ; renouvellement à 30 %) | pas d'OEM ni de compatibilités ; plus de la moitié de la base est européenne |
| 3 | **Parts-Catalogs.com (Tradesoft)** | références OEM en direct par VIN/frame, sur catalogues constructeurs | **229 EUR/mois pour 1 000 requêtes** (649 EUR pour 3 000) ; 279 USD chez le revendeur Tradesoft ; démo 2 jours | consultation en direct, pas de base à stocker ; conditions de licence non lues ; marques détaillées non vérifiées |
| 4 | **JATO Dynamics — Specifications** | spécifications par version pour Golfe, Thaïlande, Chine, Australie, Japon, Corée | **sur devis** | offre pour constructeurs et analystes ; codes châssis non confirmés |
| 5 | **Infopro Digital Automotive — Web Service / OE Data Research** | applicabilité OE et aftermarket, temps de réparation | **sur devis** | orienté Europe ; territoire de licence limité par contrat |

Option d'appoint : **Cardog** (API de numéros de châssis japonais, 50 crédits gratuits par mois, 2 crédits par recherche) ; il recoupe les données MLIT déjà gratuites. **ToyotaEPC** (API dès 99 USD/mois) est peu chère mais agrège des sources publiques, sans garantie : ne pas s'en servir comme preuve constructeur.

## 3. Démarches recommandées (aucune n'a été engagée)

1. **TecAlliance (priorité A).** Demande de devis via https://www.tecalliance.net/contact en précisant : application de référence (pas une boutique), marchés Burkina Faso/Afrique de l'Ouest, besoin de stocker des compatibilités confirmées, véhicules anciens (plus de 10 ans) et versions « monde » ; demander par écrit si le Data Package autorise un stockage durable, si un tarif startup existe, si la vente de pièces d'occasion est exclue du périmètre, et la couverture Hilux, Land Cruiser 70/Prado, Hiace, Navara, L200, Pajero, Sprinter, Vito dans le catalogue Afrique.
2. **Auto-Data.net (priorité A).** Le site affiche le prix avant toute saisie de données personnelles : l'utilisateur peut composer lui-même la sélection (marque, modèle, génération, motorisation, code moteur, années) avec l'usage « boutique de pièces en ligne — accès public », voir le prix et demander la démo gratuite pour tester le format.
3. **Parts-Catalogs.com (priorité A).** Demander la démo gratuite de 2 jours et la liste exacte des marques/marchés (Toyota, Nissan, Mitsubishi, Hyundai, Kia, Mercedes ; marchés Golfe/Général) ainsi que le texte de la licence, notamment le droit de conserver les résultats.
4. **JATO (B).** Ne contacter qu'après les trois premiers : demander un extrait pour vérifier si les codes châssis et moteur des marchés Golfe/Thaïlande existent bien.
5. **Gratuit, déjà possible :** continuer avec MLIT, ASTRA, Traficom, RDW ; ajouter la clé gratuite DVSA MOT (inscription, Open Government Licence sur la documentation) pour suivre le vieillissement des modèles européens.
6. **Preuves manuelles.** Pour chaque compatibilité à confirmer, un humain peut ouvrir un catalogue public (PartSouq, Catcar, Megazip, Amayama) et enregistrer un lien de preuve (`dealer_catalog`) sans copier le catalogue. Les conditions de 7zap et de partslink24 interdisent même cela (stockage hors service, extraction manuelle) : à éviter.

## 4. Détail par fournisseur

### 4.1 Catalogue aftermarket

**TecAlliance — TecDoc** (priorité A)
- Données : 12,8 M d'articles, plus de 1 200 marques, plus de 260 000 types de véhicules, plus de 724 M de liens véhicule-article ; références OE tirées d'EPC (OE Parts Data) ; données moteur rattachées aux types de véhicule ; références croisées. https://www.tecalliance.net/solutions/tecdoc ; https://www.tecalliance.net/products/cards/tecdoc-reference-data
- Marchés : catalogues Afrique et Moyen-Orient dédiés (2024 : plus de 2 000 K-Types Afrique et plus de 16 000 Moyen-Orient mis à jour ; recherche VIN enrichie de véhicules chinois pour les EAU et l'Arabie saoudite) ; équipe MEA à Dubaï, entité à Casablanca pour l'Afrique du Nord et de l'Ouest. https://www.tecalliance.co.za/supporting-growth-across-mea/ — couverture des Hilux, Land Cruiser 70 et autres versions « monde » : **non vérifiée**.
- Accès : Web Service (API), Data Package, catalogue web ou application. https://www.tecalliance.net/products/cards/tecdoc-web-service
- Prix : **sur devis** ; aucune grille publique pour l'accès API (un intégrateur écrit la même chose : https://creative-side.ro/tecdoc-auto-parts-store-cost/).
- Conditions (GTC 3.2, état au 01/04/2026) : https://s3-singapore.tecdoc.io/upload/download/pdf/133/agb-v_3_2-en-apac-1777347698.pdf
  - droit non exclusif, non transférable, non sous-licenciable, limité à la durée du contrat et aux projets décrits (§1.6.2) ; licence « accès restreint » ou « accès ouvert » (§1.6.3-1.6.4) ;
  - transfert à des tiers et entraînement de modèles d'IA interdits (§1.6.6) ;
  - service web : phase d'intégration de 60 jours avec frais d'installation uniques, sans frais de licence pendant cette phase (§1.8) ;
  - cache temporaire seulement, au plus 30 jours ; notes RMI non cachables (§1.9) ;
  - contrat continu : durée minimale de 2 ans (§1.10.3) ;
  - données OE/VIO : usage interne pour enrichir sa propre base ; distribution ou divulgation publique à des tiers interdite (§2.5.2).
- FAQ contractuelle : données approuvées pour le **neuf** (vente de pièces d'occasion non autorisée) ; références croisées utilisables seulement dans la structure fournie ; usage sur plateformes et places de marché à valider au préalable ; suppression des données à la fin du contrat. https://www.tecalliance.net/our-customer-contracts-faqs
- Startup : aucun programme trouvé (la page `/startups` renvoie 404).
- Les API « TecDoc » non officielles ne remplacent pas une licence : TecAlliance exige un canal autorisé (même page FAQ).

### 4.2 EPC constructeurs

- **partslink24** (D) — abonnement annuel 23,00 EUR HT/mois, mensuel 29,00 EUR HT/mois, accès un jour 12,00 EUR HT (https://www.partslink24.com/en/index.html). T&C : copie, automatisation et intégration dans un logiciel tiers interdites ; VIN réservé à l'identification pour une commande client (https://legal.lexcom.de/legaldocs/partslink24-tos/-/10/en/partslink24-tos.html). Inutilisable pour AutoParc.
- **Catcar.info** (C) — catalogues Toyota, Nissan, Lexus, Mitsubishi, Honda, Suzuki, Mazda, Isuzu, Subaru, Hyundai, Kia, SsangYong et européennes (https://www.catcar.info/en/ ; sélection de marché Mitsubishi : Europe, Moyen-Orient, Amérique du Nord, Japon). Pas de prix direct publié ; le revendeur Tradesoft annonce 279 USD/mois pour 1 000 requêtes, 799 USD pour 3 000, 999 USD pour 5 000, 1 599 USD pour 10 000, 2 199 USD pour 20 000, 7 999 USD pour 100 000, ou 35 USD/mois par catalogue (https://www.tradesoft.pro/products/web-autocatalogs/original/). Le catalogue n'est pas téléchargeable. Les mises à jour affichées sur la page d'accueil datent de 2018 : fraîcheur douteuse.
- **Parts-Catalogs.com** (A) — 49 marques, 1 910 modèles, 1 809 250 types, 20 millions de pièces ; HTML ou API REST ; 1 000 requêtes/mois 229 EUR, 3 000 649 EUR, 5 000 839 EUR, 10 000 1 299 EUR ; catalogues chinois 300 requêtes 339 EUR, 500 499 EUR, 1 000 899 EUR, 3 000 2 199 EUR ; une requête = une voiture valable 24 h ; démo de 2 jours (https://www.parts-catalogs.com/eu).
- **Levam** (D) — API OEM pour agents IA, 70 marques, 5 M+ configurations ; **5 000 EUR/mois** pour 25 000 recherches ; Enterprise sur devis (https://levam.net). Trop cher pour démarrer.
- **7zap** (D) — 70 marques ; CGU : plan gratuit limité à un usage personnel, aucune extraction même manuelle, aucun stockage hors du service, aucune base constituée, pas d'API avec les plans payants (https://7zap.com/en/pages/terms-of-service/). Le lien « Developers & OEM Data API » mène à Levam (https://7zap.com/en/tariff-plans/). Prix actuels non lus.
- **EPC Data (epcdata.ru)** (D) — site inaccessible depuis la box. Seul un annuaire indique des catalogues Toyota, Mitsubishi, Mazda, Honda, Nissan, Subaru, Suzuki, Renault (https://website.informer.com/epcdata.ru). **non vérifié**.
- **Megazip** (C) — détaillant, catalogue de 13 marques ; CGU : extraction non autorisée et usage commercial du contenu interdits (https://www.megazip.net/info/terms).
- **Amayama** (C) — détaillant de pièces d'origine japonaises ; catalogues Toyota, Nissan, Lexus, Infiniti, Mitsubishi, Honda, Mazda, Subaru, Suzuki ; pas de conditions d'usage trouvées ; `robots.txt` interdit `/api`, `/export` et `/price` (https://www.amayama.com/robots.txt).
- **PartSouq** (C) — détaillant orienté Golfe ; catalogues Toyota, Lexus, Nissan, Infiniti, Mitsubishi, Subaru, Hyundai, Suzuki, Mazda, Honda, Isuzu, Renault, Volvo, Chrysler, Jeep, Dodge, Ram (https://partsouq.com/en/catalog/genuine). Des extraits de résultats de recherche montrent des cadres marché Golfe : Land Cruiser FJA300L-GNUZYV (2021) et GRJ79L-TJMRKV (2025). Conditions publiées = conditions de commande (https://partsouq.com/en/terms-2.html) ; aucune clause de réutilisation, ce qui n'autorise rien. C'est la source de **vérification manuelle** la plus utile pour le Golfe.
- **ToyoDIY** (D) — site de bricoleurs ; page protégée. `NEEDS_BROWSER: https://www.toyodiy.com/parts/`
- **JP-CarParts.com** (C) — détaillant japonais ; Toyota, Lexus, Nissan, Honda, Subaru, Suzuki, Mitsubishi, Daihatsu, Hino, UD Trucks, Mitsubishi Fuso, Isuzu (https://www.jp-carparts.com/). Un jeu de données copié existe chez DataSN, sans description ni licence : à ne pas utiliser (https://www.datasn.com/n3zm/Car_Parts_in_Japan_jp_carparts_com_2/).
- **ToyotaEPC** (B) — gratuit pour une voiture ; Pro 19 USD/mois ; Pro+ 49 USD/mois ; API Starter 99 USD/mois (50 000 requêtes), Business 199 USD/mois (200 000) ; marchés : Europe, Amérique du Nord, Japon, « General » (contenu de « General » non détaillé). Ses CGU précisent que les données sont « agrégées à partir de sources publiques sur Internet » et sans garantie (https://toyotaepc.com/terms ; https://toyotaepc.com/pricing).
- **Microcat Toyota via revendeurs** (D) — 350 USD/an (Nexus) et 150 USD/an (LuckyBird) d'après un résultat de recherche ; page protégée, non revérifiée.
- **autodb.cc** (D) — bases d'EPC converties (ex. Mitsubishi ASA 1 000 EUR ; API 3 000 EUR) vendues « à des fins de sauvegarde » : chaîne de droits non démontrée (https://www.autodb.cc/).
- **plan.parts** (D) — relais d'API qui précise ne pas détenir ni licencier les données (https://plan.parts/llms.txt).

### 4.3 Spécifications de véhicules

- **Auto-Data.net API** (A) — plus de 57 000 modifications, 4 000 modèles, plus de 10 000 générations, 120 paramètres dont « Model engine (engine code) » ; plus de la moitié de la base est européenne, les véhicules américains et asiatiques s'ajoutent. Test : la fiche publique Toyota Hilux Double Cab VII (2011-2015) donne le moteur 2KD-FTV (https://www.auto-data.net/en/toyota-hilux-double-cab-vii-facelift-2011-2.5-d-4d-144hp-4wd-22004). Licence : usage autorisé pour les boutiques de pièces en ligne à accès public ; données stockées localement (One-Call) ; revente, redistribution de la base et SaaS pour des tiers interdits sans accord écrit (https://api.auto-data.net/terms-and-conditions). Prix : calculé en ligne selon les champs choisis, un an d'accès, renouvellement à 30 % (https://api.auto-data.net/questions-and-answers ; https://api.auto-data.net/get-a-quote).
- **JATO** (B) — 58 marchés, spécifications par version (identité, groupe motopropulseur, émissions, équipements, prix) ; marchés listés : Arabie saoudite, EAU, Koweït, Thaïlande, Chine, Japon, Corée du Sud, Australie, Maroc, Algérie, Afrique du Sud, aucun marché ouest-africain (https://www.jato.com/solutions/specifications ; https://www.jato.com/markets). Prix sur devis.
- **Cardog** (B) — recherche d'un numéro de châssis japonais : constructeur, modèles, homologations (型式), moteurs, dates de fabrication ; 2 crédits par recherche ; 50 crédits gratuits par mois ; CGU : pas de revente ni de jeu de données en vrac (https://cardog.app/docs/reference/chassis ; https://cardog.app/pricing ; https://cardog.app/api-terms). `NEEDS_BROWSER: https://cardog.app/pricing` (prix des plans chargés par script).
- **CarAPI** (D) — 199, 249 ou 299 USD/an ; marques et modèles vendus aux États-Unis (https://carapi.app/pricing/).
- **Vehicle Databases** (D) — VIN États-Unis, Canada et Europe ; prix lus seulement dans un résultat de recherche (dès 100 USD/mois pour 500 crédits, ou 840 USD/an).
- **DVSA MOT History** (C) — gratuit avec clé (inscription, jusqu'à 5 jours ouvrés), 500 000 requêtes par jour ; Grande-Bretagne depuis 2005 (https://documentation.history.mot.api.gov.uk/ ; https://documentation.history.mot.api.gov.uk/mot-history-api/rate-limits). Champs et licence des données non vérifiés. `NEEDS_BROWSER: https://documentation.history.mot.api.gov.uk/mot-history-api/api-specification`
- **Autodata (Solera)** (C) — 155 constructeurs et 40 000 véhicules, API REST OAuth 2.0 ; accès sur devis ; site sud-africain existant (https://www.autodata-group.com/uk/autodata-api/).
- **HaynesPro / Infopro** (C) — Web Service sur mesure : identification, applicabilité OE et aftermarket, temps de réparation ; réservé aux entreprises (https://www.infopro-digital-automotive.pt/en/products/automotive-data-web-service/) ; HaynesPro : 99 % du parc européen, 80 marques (https://www.infopro-digital-automotive.com/uk/haynespro-data/) ; OE Data Research positionné pour l'Europe (https://www.infopro-digital-automotive.com/oe-data-research/).
- **MOTOR**, **Auto Care (ACES/PIES)**, **DAT** (D) — couverture américaine ou européenne, sans Afrique ni Golfe documentés : Auto Care VCdb couvre États-Unis, Canada, Mexique et Amérique latine ; paquet ACES/PIES 2 500 USD/an pour les membres de moins de 1 M USD de chiffre d'affaires (https://www.autocare.org/data-standards/subscriptions).
- **Solera / Audatex** (C) — Afrique du Sud (17 M+ pièces, 98 % du parc voitures et utilitaires légers) et Moyen-Orient (https://www.audatex.co.za/about/ ; https://www.audatex.ae/) ; clientèle assureurs, prix sur devis.
- **S&P Global Mobility** (D) — parc de plus de 69 pays ; rapport Moyen-Orient et Afrique ne couvrant que l'Égypte et l'Afrique du Sud d'après un résultat de recherche (https://www.mobilityglobal.com/en-us/products/technology-vio).

### 4.4 Acteurs africains et équipementiers

- **Parts4Drive, Kamsiparts, VOOM, Afri-Part** (D) : places de marché au Nigeria et au Ghana, VOOM envisage l'Afrique francophone. Ce sont des pairs commerciaux, pas des fournisseurs de données ; l'API annoncée par Parts4Drive n'est pas vérifiée (https://parts4drive.com/ ; https://techmoran.com/2026/06/18/voom-seeks-400000-pre-seed-round-to-digitize-west-africas-auto-parts-trade/).
- **Denso, Bosch, MANN-FILTER, NGK** (C) : leurs listes de correspondance sont consultables mais non réutilisables. Denso n'autorise qu'un usage non commercial ou personnel (https://www.denso-am.eu/terms-conditions) ; la reproduction est interdite sans accord écrit chez MANN-FILTER, NGK et Bosch d'après des résultats de recherche. Une demande d'accord écrit à chaque fabricant est la seule voie gratuite pour des équivalences par marque.

## 5. Limites et éléments non vérifiés

- Aucun prix TecDoc, JATO, Infopro, Autodata, Solera, MOTOR, DAT ou S&P n'est publié : « sur devis ».
- Les couvertures par modèle (Hilux, Land Cruiser 70/Prado, Hiace, Navara, L200, Pajero, Sprinter, Vito) n'ont **pas** pu être testées chez TecDoc, Parts-Catalogs.com, JATO, Catcar : cela exige un essai ou un devis. Seul Auto-Data.net a été testé (Hilux VII, code moteur 2KD-FTV présent).
- Les conditions de licence de Parts-Catalogs.com, Catcar, Levam (derrière inscription), Autodata, JATO, Cardog (plans), PartSouq/Amayama (réutilisation), Vehicle Databases et CarAPI n'ont pas été lues : le droit de conserver et d'afficher les données reste à confirmer par écrit.
- Prix lus via des résultats de recherche et non revérifiés sur la page : Haynes Pro (revendeurs), Vehicle Databases, Microcat Toyota (Nexus, LuckyBird), 7zap (utilisateurs).
- Les cadres du marché Golfe chez PartSouq proviennent d'extraits de résultats de recherche ; les pages de détail n'ont pas été rouvertes.
- Pages non chargées : `NEEDS_BROWSER: https://www.epcdata.ru/` ; `NEEDS_BROWSER: https://www.toyodiy.com/parts/` ; `NEEDS_BROWSER: https://cardog.app/pricing` ; `NEEDS_BROWSER: https://documentation.history.mot.api.gov.uk/mot-history-api/api-specification` ; `NEEDS_BROWSER: https://www.nexus-auto.net/products/toyota-lexus-microcat-epc-online` ; la page rapport S&P `https://aftermarketinsight.spglobal.com/shop/product/61/middle-east-and-africa-vehicles-in-operation-first-quarter-2025` n'a pas répondu à `curl`.
- Bosch (HTTP 502) et MANN-FILTER (HTTP 406) n'ont pas pu être relus ; leurs interdictions viennent de résultats de recherche.
- Aucun fournisseur nommé « data Japan » n'a été retrouvé ; pour le Japon, les seules offres vérifiées sont des détaillants avec catalogues (Amayama, JP-CarParts, PartSouq, Megazip) et des API sur numéro de châssis (Cardog).
- Rien n'a été demandé ni acheté : toutes les démarches du §3 restent à décider par l'utilisateur.

## 6. Matrice : donnée → gratuit (quelle source) / licence indispensable (quel fournisseur)

| Donnée | Obtenable gratuitement (source) | Licence indispensable (fournisseur) |
|---|---|---|
| Marque, modèle, années de mise en circulation (Europe, Japon) | Oui : RDW, Traficom, ASTRA, MLIT (voir `MARKET_COVERAGE_REPORT.md`) | non |
| Générations des versions « monde » et années de production | Partiel : EPA et NHTSA (années-modèles américaines) ; Wikidata en échec et non officiel | Auto-Data.net (devis), JATO, TecDoc |
| Codes moteur Europe | Oui : Traficom (WVTA), ASTRA, RDW (TGK) | non |
| Codes moteur Japon | Oui : MLIT (原動機型式) | non |
| Codes moteur Golfe, Thaïlande, Chine, Australie | Non | JATO (devis) ; Auto-Data.net (code moteur par génération, pas par marché) ; TecDoc (données moteur par type) |
| Codes châssis Europe et Japon (ex. variantes Toyota) | Oui : ASTRA (variante), MLIT (型式) | non |
| Codes châssis Golfe, Thaïlande, Chine, Australie | Non (consultation manuelle de PartSouq pour le Golfe, sans droit de réutilisation) | JATO (non confirmé), EPC sous licence : Parts-Catalogs.com, Catcar via Tradesoft |
| Décodage VIN ou frame monde | Partiel : NHTSA vPIC (véhicules américains) | EPC via API (Parts-Catalogs.com), TecDoc VIN, Cardog (châssis japonais) |
| Références OEM par véhicule | Non : catalogues publics consultables, réutilisation interdite ou non autorisée | Parts-Catalogs.com (en direct), TecDoc OE Parts Data, Levam (trop cher) |
| Remplacements et supersessions OEM | Non | Parts-Catalogs.com, Levam, EPC constructeurs |
| Compatibilités aftermarket pièce → véhicule | Non | TecDoc (Web Service ou Data Package) ; Infopro (Europe) ; ACES/PIES et MOTOR pour les États-Unis seulement |
| Équivalences entre équipementiers | Non : catalogues Denso, Bosch, MANN-FILTER, NGK consultables mais non réutilisables sans accord écrit | TecDoc (références croisées dans la structure fournie), Infopro |
| Compatibilité « confirmed » dans AutoParc | Oui, au cas par cas : un humain vérifie dans un catalogue public et enregistre une URL de preuve | EPC licencié, ou accord écrit du constructeur ou du concessionnaire |
| Parc en circulation (âge, volumes par modèle) | Partiel : INSD (agrégats), RDW et Traficom (parc européen) | TecDoc VIO (parc Afrique annoncé), S&P Global Mobility (hors Afrique de l'Ouest) |
| Temps de réparation, entretien | Non | Autodata, HaynesPro/Infopro |
| Historique contrôle technique (Royaume-Uni) | Oui : DVSA MOT History (clé gratuite) | non |
