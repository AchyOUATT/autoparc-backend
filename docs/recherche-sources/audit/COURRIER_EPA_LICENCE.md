# Courrier EPA / fueleconomy.gov : clarification des droits de réutilisation commerciale

*Préparé le 10/12/2026 (UTC+0). **Brouillon non envoyé** : aucun contact n'a été pris. Ceci n'est pas un avis juridique.*

## Destinataire

- **Par e-mail :** `fueleconomy@ornl.gov`
- **Source du contact :** la page « Contacts » de fueleconomy.gov, https://www.fueleconomy.gov/feg/contacts.shtml (consultée le 10/12/2026, HTTP 200). Elle indique : *« To submit comments or questions about fueleconomy.gov — Email comments/questions to fueleconomy@ornl.gov. »*
- Le pied de page de fueleconomy.gov précise : *« This website is administered by Oak Ridge National Laboratory for the U.S. Department of Energy and the U.S. Environmental Protection Agency. »* L'adresse `fueleconomy@ornl.gov` est donc celle de l'exploitant du site, Oak Ridge National Laboratory, pour le compte du DOE et de l'EPA. Je n'ai trouvé aucune autre adresse propre à l'EPA pour les données ou les licences.

## Objet

Request for written clarification on commercial reuse of the FuelEconomy.gov vehicle fuel economy dataset (vehicles.csv)

## Texte

```
Dear FuelEconomy.gov team,

We are writing to ask for a written clarification about the reuse terms of the Fuel Economy Data published on fueleconomy.gov.

We are developing AutoParc, a vehicle and spare-parts reference application for the West African market, based in Burkina Faso. We have downloaded the file "vehicles.csv.zip" from https://www.fueleconomy.gov/feg/download.shtml (https://www.fueleconomy.gov/feg/epadata/vehicles.csv.zip; server Last-Modified: Friday, 20 November 2026). We are considering using this data in AutoParc, including in a commercial product.

While reviewing the reuse terms, we found two official fueleconomy.gov pages that appear to say different things:

1. The current Disclaimer page, https://www.fueleconomy.gov/feg/disclaimer.shtml (linked as "Privacy/Security" in the site footer; marked "Effective Date: 11/19/2026"), states in its "Copyright Status" section:
   "Unless otherwise noted, we will not assert its rights in the documents against you, although we request the following credit line be used when data, documents, or figures (excluding photographs) are used elsewhere: “Courtesy of FuelEconomy.gov, U.S. Dept. of Energy.”"

2. The older page https://www.fueleconomy.gov/feg/ORNL-disclaimer.htm, whose title is "Fuel Economy Guide Privacy/Security", states in its "Copyright Status" section:
   "These documents may be freely distributed and used for non-commercial, scientific and educational purposes."

The second page is still online, but it is not linked from the footers of the fueleconomy.gov pages we checked, which point to https://www.fueleconomy.gov/feg/disclaimer.shtml. We would be grateful if you could answer the following questions in writing:

1. Commercial use: Is the use of the FuelEconomy.gov vehicle fuel economy data (vehicles.csv) in a commercial application permitted? [Yes / No / Yes, with conditions]
2. Governing page: Does the current page https://www.fueleconomy.gov/feg/disclaimer.shtml replace the older page https://www.fueleconomy.gov/feg/ORNL-disclaimer.htm, and in particular its restriction to "non-commercial, scientific and educational purposes"? [Yes / No]
3. Attribution: Is the credit line "Courtesy of FuelEconomy.gov, U.S. Dept. of Energy." a requirement, or only a request? Is any other form of attribution expected? [Required / Requested only]
4. Redistribution: May the data, in whole or in part, be stored and redistributed inside a database or a mobile/web application, including in modified or reformatted form? [Yes / No / Yes, with conditions]
5. Trademarks and logos: Are there any restrictions on using the vehicle make and model names contained in the data, or on using the FuelEconomy.gov, DOE or EPA names or logos? We do not intend to use vehicle photographs, which the page says are owned by the manufacturers. [Yes / No]

If a specific licence or terms-of-use document applies to the downloadable datasets, we would appreciate a link to it.

Thank you for your time. We look forward to your reply.

Best regards,

[Nom et prénom]
[Fonction / société]
[Email]
```

## Traduction française (résumé)

AutoParc, une application de référence de véhicules et de pièces détachées pour l'Afrique de l'Ouest, basée au Burkina Faso, a téléchargé le fichier `vehicles.csv.zip` de fueleconomy.gov et envisage un usage commercial. Deux pages officielles se contredisent :

1. La page actuelle https://www.fueleconomy.gov/feg/disclaimer.shtml (en vigueur depuis le 19/11/2026) dit qu'ils ne feront pas valoir leurs droits sur les documents et demande seulement la mention « Courtesy of FuelEconomy.gov, U.S. Dept. of Energy. »
2. L'ancienne page https://www.fueleconomy.gov/feg/ORNL-disclaimer.htm, toujours en ligne, limite la diffusion et l'utilisation à des fins « non-commercial, scientific and educational ».

Le courrier pose cinq questions fermées :
- l'usage commercial est-il permis ?
- la page actuelle remplace-t-elle l'ancienne, et sa restriction « non-commercial » ?
- la mention de crédit est-elle obligatoire ou seulement demandée ?
- les données peuvent-elles être redistribuées dans une base ou une application ?
- y a-t-il des restrictions sur les noms de marques et de modèles ?

Il demande aussi, s'il en existe un, le lien vers un document de licence propre aux jeux de données téléchargeables.

## Vérification des sources (10/12/2026, UTC+0)

| Élément | URL | Résultat |
|---|---|---|
| Avertissement en vigueur | https://www.fueleconomy.gov/feg/disclaimer.shtml | HTTP 200. Citation n° 1 identique au texte de la page, « Effective Date: 11/19/2026 » |
| Ancien avertissement | https://www.fueleconomy.gov/feg/ORNL-disclaimer.htm | HTTP 200, toujours en ligne. Citation n° 2 identique. Titre de la page : « Fuel Economy Guide Privacy/Security » |
| Contact | https://www.fueleconomy.gov/feg/contacts.shtml | HTTP 200. Adresse `fueleconomy@ornl.gov` (lien `mailto:`) |
| Téléchargement des données | https://www.fueleconomy.gov/feg/download.shtml | HTTP 200. « Datasets for All Model Years (1984–2026) (Updated: Friday November 20 2026) » |

- Les deux citations concordent avec celles de `LICENSE_REVIEW.md`.
- Le fichier `epadata/Readme.txt` ne contient aucune mention de droit d'auteur, de licence ou d'usage commercial.
