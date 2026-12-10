<?php

namespace App\Support;

use App\Models\Part;
use App\Models\PartFitment;
use App\Models\Trim;
use App\Models\VehicleModel;

/**
 * Exception HISTORIQUE du garde-fou d'origine des preuves, attachée à des
 * preuves identifiées, jamais à un domaine.
 *
 * En production au 10/12/2026, neuf lignes `part_fitments` de 90915-YZZD1
 * (niveau dealer_catalog) étaient confirmées sans qu'aucune de leurs sources
 * ne soit capable de prouver selon FitmentEvidenceSource (reproduction tierce
 * d'EPC, boutiques non vérifiées). Pour ne faire basculer aucun verdict
 * existant sans décision, CES LIGNES-LÀ, avec CES PREUVES-LÀ, restent
 * confirmables. Ce n'est PAS une validation de leur contenu : la PR #58 et
 * l'audit du vérificateur en discutent la qualification.
 *
 * Identification sans identifiant de base ni migration : l'empreinte SHA-256
 * de la ligne entière (pièce par sa référence, modèle par son slug, finition
 * par son nom, critères, bornes, niveau et liste exacte des URL, dans l'ordre).
 * Les notes et les dates techniques n'y entrent pas. Conséquences :
 *  - une réédition à l'identique (PUT qui renvoie la même ligne, recréée avec
 *    un autre id) reste admise ;
 *  - toute modification (URL ajoutée, retirée ou remplacée, même sur le même
 *    domaine ; bornes, châssis, moteur, marché, mois, niveau) ou toute ligne
 *    nouvelle sort de l'exception : elle doit apporter une source capable de
 *    prouver, sinon elle reste candidate et l'API la refuse au niveau fort.
 *
 * Les empreintes ont été calculées par empreinte() sur un export SELECT de la
 * production du 10/12/2026 à 15:39 (heure de Ouagadougou, UTC+0). La liste ne
 * s'allonge pas : on en retire une empreinte quand la ligne est requalifiée.
 */
final class PreuvesHistoriques
{
    /**
     * Empreinte complète => [empreinte des seules colonnes de la ligne, libellé].
     * L'empreinte partielle évite de charger la pièce, le modèle et la
     * finition pour les lignes qui ne peuvent pas correspondre.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const EMPREINTES = [
        'b671ac731d2855b6adc6ae14d739ea060f08729fbde34e87985857e02c349776' => ['007b176d81046d3d2d072b9db7e4cab7acb83e90d3c6ec5b8f2952969c8b5605', '90915-YZZD1 · camry-xv10 · VCV10 3VZ-FE 1991-1993'],
        '8273a540061e396486b0b1439b6f41158210e7273c835715c362f72f42d500ef' => ['75f022c630572ce1e0eb61e2daeaa4c959684f3d9a58c0cdd0663e7c21adf29d', '90915-YZZD1 · camry-xv10 · MCV10 1MZ-FE 1993-1996'],
        '7d217fee9d66824ecac8939fa6d33c70aa696791c87fb83b6b136bc2085234c4' => ['11af0213b535859007012cab74d95fccf39989b75702ff42f92178a9ea1cdec8', '90915-YZZD1 · rx-xu30 (RX 330) · MCU33/MCU38 3MZ-FE 2003-2006'],
        '53c7acb19010e0f735a9055616b50eab7f847b5fd429cd3d581d13eff2badffb' => ['8f8c6dc51e5ac0552c23a8bba865dfe335c36fd8e43157a61ebe92af3e683362', '90915-YZZD1 · es-xv20 · MCV20 1MZ-FE 1996-2001'],
        '4487d35c9baa0400db2d1a077a2ec2a98531f1e3843a919d07cc2b0677fd81ec' => ['dd361ca2bb6edfb467ed5b63ecc22443ee3b58aaf9cef7755f47fdf4fc7bcf9a', '90915-YZZD1 · es-xv30 · MCV30 1MZ-FE 2001-2003'],
        '27403b208be62f25c52b1ed93bc7862cef77a77204dbadb04632cc77d1883a30' => ['01eed8c536553ff3dfe7350dde42d9b42d8bf11785cae860d674eb0b79fb03b4', '90915-YZZD1 · es-xv30 · MCV31 3MZ-FE 2003-2006'],
        '9fddf0144f152bfc5fa4272ba709820d269250289983f78a828fb7f9ab68af7e' => ['d28bbb396f2a28a3772d7de38f34f31fbc9cd5b4e9a6befb4f3fc93c2b2c36c3', '90915-YZZD1 · gs-s160 · JZS160 2JZ-GE 1997-2004'],
        'd0d1216cab897158c0f4b5022b797adbef3989918e7277ceeb68c4d0661909d0' => ['813cb15f0b40d9e0586a891eda8458b115082ad0b45240e2e200592eb4904d5c', '90915-YZZD1 · is-xe10 · JCE10 2JZ-GE 2000-2005'],
        '28a9d1313f9b2ff2cd33192fd536fc67eae953f392f0d927ec2b619ca03def30' => ['a121fd3e395d5efdd728736f642f9c314eb995ce908f781948a54c43806ccafd', '90915-YZZD1 · rx-xu10 · MCU10/MCU15 1MZ-FE 1998-2003'],
    ];

    private const CHAMPS = [
        'engine_type_id', 'drivetrain_id', 'engine_code', 'chassis_code', 'chassis_restricted', 'market_codes',
        'year_from', 'year_to', 'month_from', 'month_to', 'evidence_level', 'evidence_sources',
    ];

    /** La ligne enregistrée est-elle une preuve historique identifiée ? */
    public static function conserve(PartFitment $fitment): bool
    {
        if (self::EMPREINTES === []) {
            return false;
        }

        return isset(self::EMPREINTES[self::empreinteEnregistree($fitment)]);
    }

    /**
     * Empreinte d'une ligne enregistrée, ou null si elle ne peut pas en avoir
     * une (aucune empreinte historique ne partage ses colonnes).
     */
    public static function empreinteEnregistree(PartFitment $fitment): ?string
    {
        $valeurs = [];
        foreach (self::CHAMPS as $champ) {
            $valeurs[$champ] = $fitment->{$champ};
        }

        return self::empreinte(
            $fitment->part?->sku,
            $fitment->vehicleModel?->slug,
            $fitment->trim?->name,
            self::colonnes($valeurs),
        );
    }

    /**
     * Empreinte d'une ligne enregistrée, rattachée à la référence donnée
     * (celle de la pièce au moment de la lecture).
     */
    private static function empreinteAvecReference(PartFitment $fitment, ?string $sku): string
    {
        $valeurs = [];
        foreach (self::CHAMPS as $champ) {
            $valeurs[$champ] = $fitment->{$champ};
        }

        return self::empreinte($sku, $fitment->vehicleModel?->slug, $fitment->trim?->name, self::colonnes($valeurs));
    }

    /**
     * Empreinte d'une ligne reçue par l'API, rattachée à la référence donnée.
     *
     * @param  array<string, mixed>  $ligne
     */
    public static function empreinteRecue(array $ligne, ?string $sku): string
    {
        $modele = ! empty($ligne['vehicle_model_id']) ? VehicleModel::query()->whereKey($ligne['vehicle_model_id'])->value('slug') : null;
        $finition = ! empty($ligne['trim_id']) ? Trim::query()->whereKey($ligne['trim_id'])->value('name') : null;

        return self::empreinte($sku, $modele, $finition, self::colonnes($ligne));
    }

    /**
     * Réédition à l'identique, à l'ÉCRITURE : la ligne reçue est-elle une
     * preuve historique qui est ENCORE EN PLACE sur cette pièce ?
     *
     * Trois conditions, toutes jugées AVANT le remplacement des lignes (le PUT
     * supprime puis recrée) :
     *  1. la pièce existe déjà : la création n'hérite jamais de l'exception ;
     *  2. la pièce porte aujourd'hui une ligne enregistrée de même modèle et
     *     de même finition, historique, dont l'empreinte est celle de la ligne
     *     reçue : une ligne retirée, requalifiée ou jamais enregistrée ne
     *     revient pas par l'API ;
     *  3. chaque ligne existante n'est « renvoyée » qu'une fois : des doublons
     *     ne multiplient pas l'exception.
     * La référence est celle de la pièce existante : un PUT qui la change
     * crée des lignes dont l'empreinte n'est plus la même (donc refusées).
     *
     * @param  array<string, mixed>  $ligne  la ligne reçue
     * @param  list<mixed>  $lignesRecues  toutes les lignes du même appel
     */
    public static function reeditionInchangee(array $ligne, int $rang, array $lignesRecues, ?Part $piece, mixed $skuRecu): bool
    {
        if (self::EMPREINTES === [] || $piece === null || ! $piece->exists || $piece->sku === null || $piece->sku === '') {
            return false;
        }
        if ($skuRecu !== null && $skuRecu !== '' && $skuRecu !== $piece->sku) {
            return false;
        }
        $empreinte = self::empreinteRecue($ligne, $piece->sku);
        if (! isset(self::EMPREINTES[$empreinte])) {
            return false;
        }

        $enPlace = 0;
        foreach ($piece->fitments()->with(['vehicleModel', 'trim'])->get() as $existante) {
            $existante->setRelation('part', $piece);
            if ((int) $existante->vehicle_model_id === (int) ($ligne['vehicle_model_id'] ?? 0)
                && (int) $existante->trim_id === (int) ($ligne['trim_id'] ?? 0)
                && self::empreinteEnregistree($existante) === $empreinte) {
                $enPlace++;
            }
        }

        $renvoyees = 0;
        foreach (array_slice($lignesRecues, 0, $rang + 1) as $autre) {
            if (is_array($autre)
                && (int) ($autre['vehicle_model_id'] ?? 0) === (int) ($ligne['vehicle_model_id'] ?? 0)
                && (int) ($autre['trim_id'] ?? 0) === (int) ($ligne['trim_id'] ?? 0)
                && self::empreinteRecue($autre, $piece->sku) === $empreinte) {
                $renvoyees++;
            }
        }

        return $renvoyees <= $enPlace;
    }

    /**
     * Contrôle de l'exception sur les lignes FINALES (revue de Dot sur
     * 1ef739b) : celles qui seront écrites, APRÈS conservation des champs omis
     * (ConservationChassisFitment, ConservationRestrictionsFitment) et AVANT
     * le remplacement des lignes, dans la même transaction que l'écriture.
     *
     * Le contrôle de validation (reeditionInchangee) lit le corps de la
     * requête : quand l'éditeur omet les champs de preuve, il ne voit pas la
     * preuve que la conservation recopiera ensuite. Ici, pour chaque empreinte
     * historique, le nombre de lignes finales qui la portent est comparé au
     * nombre de lignes enregistrées qui la portent encore, sur cette pièce :
     *  - autant ou moins : réédition, admise (même si les clés sont omises) ;
     *  - plus : doublon obtenu par conservation, refusé en 422.
     * L'empreinte des lignes en place est calculée avec la référence ACTUELLE
     * de la pièce, celle des lignes finales avec la référence qu'aura la pièce
     * après la mise à jour : renommer la référence sort de l'exception.
     *
     * @param  iterable<PartFitment>  $existantes  lignes enregistrées, lues dans la transaction
     * @param  array<int|string, mixed>  $finales  lignes finales, indexées par leur rang dans la requête
     * @return array<string, string> erreurs, clé « fitments.<rang>.evidence_sources »
     */
    public static function doublonsApresConservation(iterable $existantes, array $finales, ?string $skuEnPlace, ?string $skuFinal): array
    {
        if (self::EMPREINTES === []) {
            return [];
        }

        $enPlace = [];
        foreach ($existantes as $existante) {
            $existante->loadMissing(['vehicleModel', 'trim']);
            $empreinte = self::empreinteAvecReference($existante, $skuEnPlace);
            if (isset(self::EMPREINTES[$empreinte])) {
                $enPlace[$empreinte] = ($enPlace[$empreinte] ?? 0) + 1;
            }
        }

        $skuFinal = ($skuFinal === null || $skuFinal === '') ? $skuEnPlace : $skuFinal;
        $erreurs = [];
        $finalesHistoriques = [];
        foreach ($finales as $rang => $finale) {
            if (! is_array($finale)) {
                continue;
            }
            $empreinte = self::empreinteRecue($finale, $skuFinal);
            if (! isset(self::EMPREINTES[$empreinte])) {
                continue;
            }
            $finalesHistoriques[$empreinte] = ($finalesHistoriques[$empreinte] ?? 0) + 1;
            if ($finalesHistoriques[$empreinte] > ($enPlace[$empreinte] ?? 0)) {
                $erreurs["fitments.{$rang}.evidence_sources"] = 'Cette ligne reprendrait, après conservation des champs omis, une preuve '
                    .'historique identifiée : il y aurait plus de lignes portant cette preuve que de lignes historiques encore en place '
                    .'sur la pièce. L’exception historique ne se multiplie pas ; ajoutez une source du constructeur ou du '
                    .'concessionnaire, ou choisissez un niveau qui ne confirme pas.';
            }
        }

        return $erreurs;
    }

    /** @param  array<string, mixed>  $colonnes  sortie de colonnes() */
    public static function empreinte(?string $sku, ?string $modele, ?string $finition, array $colonnes): string
    {
        return self::hacher(['piece' => $sku, 'modele' => $modele, 'finition' => $finition] + $colonnes);
    }

    /**
     * Colonnes de la ligne qui entrent dans l'empreinte, normalisées de la même
     * façon pour un modèle et pour un tableau reçu.
     *
     * @param  array<string, mixed>  $l
     * @return array<string, mixed>
     */
    public static function colonnes(array $l): array
    {
        $entier = fn ($v) => ($v === null || $v === '') ? null : (int) $v;
        $texte = fn ($v) => ($v === null || $v === '') ? null : (string) $v;
        $liste = function ($v): ?array {
            if (is_string($v)) {
                $v = json_decode($v, true);
            }

            return is_array($v) && $v !== [] ? array_values($v) : null;
        };
        $marches = $liste($l['market_codes'] ?? null);
        if ($marches !== null) {
            sort($marches);
        }

        return [
            'engine_type_id' => $entier($l['engine_type_id'] ?? null),
            'drivetrain_id' => $entier($l['drivetrain_id'] ?? null),
            'engine_code' => $texte($l['engine_code'] ?? null),
            'chassis_code' => $texte($l['chassis_code'] ?? null),
            // null et false ont le même effet (FitmentRestrictions) et l'API
            // renvoie false : une réédition à l'identique doit garder l'empreinte.
            'chassis_restricted' => filter_var($l['chassis_restricted'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'market_codes' => $marches,
            'year_from' => $entier($l['year_from'] ?? null),
            'year_to' => $entier($l['year_to'] ?? null),
            'month_from' => $entier($l['month_from'] ?? null),
            'month_to' => $entier($l['month_to'] ?? null),
            'evidence_level' => $texte($l['evidence_level'] ?? null),
            'evidence_sources' => $liste($l['evidence_sources'] ?? null),
        ];
    }

    /** @param  array<string, mixed>  $valeurs */
    private static function hacher(array $valeurs): string
    {
        return hash('sha256', json_encode($valeurs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
