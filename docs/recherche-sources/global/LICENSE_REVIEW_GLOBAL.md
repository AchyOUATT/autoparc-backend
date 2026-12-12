# Revue des licences — sources internationales (phase 2)

Date de la revue : 10/12/2026 (heure de Ouagadougou, UTC+0). Chaque licence ci-dessous a été lue sur la page officielle indiquée ce jour-là ; aucune licence n'a été déduite ou supposée. « Non vérifié » signifie que la page n'a pas pu être lue ou qu'elle ne dit rien de la réutilisation commerciale.

Ce document n'est pas un avis juridique. Avant une diffusion commerciale des données (ou de données dérivées) dans AutoParc, faire valider les cas « non vérifié » et « non ».

## Synthèse

| Source | Licence constatée | Page officielle | Usage commercial | Obligations |
|---|---|---|---|---|
| EEA (CO2 voitures / utilitaires) | Non déterminée : champ `license` vide (null) dans les métadonnées data.europa.eu ; politique de réutilisation de l'AEE non relue (site en panne) | https://www.eea.europa.eu/en/legal-notice | non vérifié (services AEE en HTTP 503 « Temporary disruption » le 10/12/2026) | À déterminer |
| ADEME Car Labelling | Licence Ouverte / Open Licence 2.0 (Etalab) | https://www.data.gouv.fr/datasets/ademe-car-labelling | oui | Mention de la source (ADEME) et de la date de mise à jour |
| RDW (Pays-Bas) | Métadonnées Socrata : `PUBLIC_DOMAIN`, attribution « Team Open Data RDW » | https://opendata.rdw.nl/api/views/m9d7-ebf2.json | oui | Aucune obligation formelle ; citer la RDW par bonne pratique |
| ASTRA TARGA / TAS (Suisse) | Open Government Data : libre utilisation, mention de la source obligatoire | Newsletter Fahrzeugdaten 1/2026 : https://www.astra.admin.ch/dam/de/sd-web/f-ar3qFUW0Lq/Newsletter_Fahrzeugdaten_1_2026_DE.pdf | oui | Citer « Office fédéral des routes OFROU/ASTRA » |
| Traficom (Finlande) | Creative Commons Attribution 4.0 International | https://tieto.traficom.fi/fi/avoin-data | oui | Attribution (Traficom, nom du jeu, date) ; signaler les modifications |
| VCA (Royaume-Uni) | Crown copyright / Open Government Licence (page Crown copyright citée par la VCA) | https://www.vehicle-certification-agency.gov.uk/fuel-consumption-co2/alternative-download-option/ | non vérifié (données non téléchargeables, licence du fichier non lue) | Attribution OGL probable — à confirmer |
| MLIT (Japon) | 公共データ利用規約 第1.0版 (PDL1.0) | https://www.mlit.go.jp/link.html | oui | Citer la source (国土交通省) ; indiquer les modifications ; ne pas présenter les données modifiées comme publiées par le MLIT |
| KEA (Corée) | data.go.kr : gratuit, 이용허락범위 « 제한 없음 » (aucune restriction) | https://www.data.go.kr/data/15083023/fileData.do | oui | Citer 한국에너지공단 par bonne pratique |
| MIIT (Chine) | Aucune licence de réutilisation publiée ; consultation interactive uniquement | https://service.miit-eidc.org.cn/miitxxgk/gonggao/xxgk/index?querylb= | non vérifié | Pas de réutilisation en masse sans accord |
| Green Vehicle Guide (Australie) | Accès en masse soumis au Third Party User Licence Agreement du Département | https://greenvehicleguide.gov.au/pages/Information/RegisterForAccount | non vérifié (dépend du contrat) | Signature du contrat requise |
| SASO (Arabie saoudite) | Page Open Data non lisible (TLS interrompu / HTTP 503) | https://www.saso.gov.sa/en/mediacenter/Pages/open_data.aspx | non vérifié | — |
| Thailand Eco Sticker (OIE) | Aucune licence publiée ; portail de consultation | https://ecosticker.go.th/landing-page/sticker | non vérifié | — |
| Wikidata | CC0 1.0 (données structurées) — **source collaborative, non officielle** | https://www.wikidata.org/wiki/Wikidata:Licensing | oui | Aucune ; ne jamais l'utiliser comme preuve |
| INSD Burkina Faso (annuaire statistique) | « © INSD - Tous droits réservés » | https://web2.insd.bf/statistiques/autres-statitiques/annuaires-statitiques-nationales | non (pas de licence ouverte) | Citation ponctuelle des chiffres avec source ; demander une autorisation pour réutilisation |
| DGTTM / ministère des Transports BF | Site en maintenance ; aucune licence lue | https://www.transports.gov.bf | non vérifié | — |
| Douanes BF | Certificat TLS auto-signé, non contourné ; aucune licence lue | https://www.douanes.bf | non vérifié | — |
| RTMC / eNaTIS (Afrique du Sud) | Aucune licence de réutilisation trouvée | https://natis.gov.za/index.php/statistics/live-vehicle-population/live-vehicle-population-2026 | non vérifié | Citation des chiffres agrégés seulement |
| NAAMSA (Afrique du Sud) | Aucune licence ouverte ; contenu d'association professionnelle | https://naamsa.net/press-releases/ | non vérifié | Citation des chiffres agrégés seulement |
| Green Transport (Afrique du Sud) | Aucun jeu de données d'étiquetage trouvé (page NAAMSA /ecelabels : HTTP 404) | — | non vérifié | — |

## Points d'attention

1. **Sources réutilisables commercialement, sans ambiguïté** : ADEME (LO 2.0), RDW (domaine public), ASTRA (OGD + mention), Traficom (CC BY 4.0), MLIT (PDL1.0), KEA (aucune restriction), Wikidata (CC0, non téléchargé : échec 429). Les obligations se limitent à l'attribution ; prévoir un écran « Sources des données » dans AutoParc.
2. **Données personnelles** : le registre Traficom est anonymisé (pas de plaque, VIN tronqué à 10 caractères `valmistenumero2`) ; il est conservé tel quel dans `global_sources/traficom/` mais seul un agrégat a été exploité. Le registre RDW n'a pas été téléchargé ligne à ligne (agrégats serveur seulement). Le fichier ASTRA « STNR-eDatenblatt » (données COC par véhicule) n'a volontairement pas été téléchargé.
3. **Wikidata** : CC0, mais collaboratif. À n'utiliser que comme aide à la traduction (noms japonais → noms commerciaux) ou à la navigation entre générations, jamais comme niveau de preuve d'une compatibilité ni d'une borne d'années.
4. **INSD** : « Tous droits réservés ». Les chiffres du parc burkinabè peuvent être cités avec la source dans un document interne ; une réutilisation publique ou commerciale demande l'accord de l'INSD.
5. **Aucune de ces licences ne fait d'une donnée d'homologation une preuve de compatibilité de pièce.** Les homologations (ASTRA, Traficom WVTA, RDW TGK, MLIT) identifient des véhicules ; elles ne disent rien des pièces qui y montent. Elles ne peuvent pas servir d'`evidence_level` constructeur dans AutoParc.
6. **Données américaines de la phase 1** (EPA, NHTSA) : voir l'audit dans `/workspace/autoparc-data/audit/` ; deux pages officielles EPA se contredisent sur l'usage commercial (constat de l'audit, non revérifié ici).

## Démarches à faire pour lever les « non vérifié »

| Source | Démarche |
|---|---|
| EEA | Relancer `telecharger_sources_v3.py --only eea` quand https://www.eea.europa.eu répond ; relire la licence du jeu « CO2 emissions from new passenger cars » sur la page du jeu. |
| VCA | Écrire à fuel@vca.gov.uk (adresse indiquée par la VCA sur la page de téléchargement alternatif). |
| MIIT | Demande officielle au MIIT-EIDC (装备工业发展中心) ; pas d'export public. |
| Green Vehicle Guide | Signer le Third Party User Licence Agreement (gvg@infrastructure.gov.au). |
| SASO | Ouvrir la page Open Data dans un navigateur ; inscription probable à l'API. |
| Thailand Eco Sticker | Ouvrir le portail dans un navigateur ; demander un export à l'OIE. |
| Burkina Faso (DGTTM, Douanes) | Demande écrite à la DGTTM (fichier national des cartes grises, agrégé par marque/modèle/année) et à la Direction générale des Douanes (importations de véhicules d'occasion par marque/âge). |
| RTMC / NAAMSA | Demander les conditions de réutilisation des statistiques. |
