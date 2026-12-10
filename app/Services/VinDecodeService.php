<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Drivetrain;
use App\Models\EngineType;
use App\Models\VehicleModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Décode un VIN (17 chars ISO 3779) et résout les correspondances en base locale.
 *
 * Chemin :
 *   VIN → char 10 (année, local, sans réseau)
 *       + NHTSA vPIC DecodeVinValues (marque, modèle, motorisation, transmission…)
 *       → lookup brand_id / vehicle_model_id / engine_type_id / drivetrain_id
 *
 * Utilisé par :
 *   GET /api/catalog/vin-decode/{vin}
 *   → pré-remplit le formulaire Flutter "Ajouter au garage" (OwnedVehicle)
 *   → alimente partsForCriteria() sans que le client saisisse chaque champ
 */
class VinDecodeService
{
    // -----------------------------------------------------------------------
    // Tables de décodage statiques
    // -----------------------------------------------------------------------

    /** Translitération alphanumériques → valeur (I, O, Q absents du VIN ISO). */
    private const TRANSLITERATION = [
        'A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5,
        'F' => 6, 'G' => 7, 'H' => 8,
        'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5,
        'P' => 7, 'R' => 9,
        'S' => 2, 'T' => 3, 'U' => 4, 'V' => 5,
        'W' => 6, 'X' => 7, 'Y' => 8, 'Z' => 9,
    ];

    /** Poids par position (1-indexé → tableau 0-indexé). */
    private const WEIGHTS = [8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2];

    /**
     * Char 10 → années candidates.
     * Les lettres ont deux candidats (cycle 30 ans depuis 1980) ;
     * les chiffres 1-9 couvrent 2001-2009 (pas de cycle connu).
     * Ordre : année la plus récente en premier.
     */
    private const YEAR_MAP = [
        'A' => [2010, 1980], 'B' => [2011, 1981], 'C' => [2012, 1982],
        'D' => [2013, 1983], 'E' => [2014, 1984], 'F' => [2015, 1985],
        'G' => [2016, 1986], 'H' => [2017, 1987], 'J' => [2018, 1988],
        'K' => [2019, 1989], 'L' => [2020, 1990], 'M' => [2021, 1991],
        'N' => [2022, 1992], 'P' => [2023, 1993], 'R' => [2024, 1994],
        'S' => [2025, 1995], 'T' => [2026, 1996], 'V' => [2027, 1997],
        'W' => [2028, 1998], 'X' => [2029, 1999], 'Y' => [2030, 2000],
        '1' => [2001], '2' => [2002], '3' => [2003], '4' => [2004],
        '5' => [2005], '6' => [2006], '7' => [2007], '8' => [2008], '9' => [2009],
    ];

    // -----------------------------------------------------------------------
    // Point d'entrée
    // -----------------------------------------------------------------------

    /**
     * Décode le VIN et retourne un tableau structuré.
     *
     * @return array{
     *   vin:             string,
     *   valid:           bool,
     *   year_candidates: int[],
     *   vin_engine_character: string|null,
     *   engine_code:     string|null,
     *   nhtsa:           array|null (engine_model_nhtsa = indication non confirmée ; engine_code_nhtsa toujours null),
     *   brand:           array|null,
     *   vehicle_model:   array|null,
     *   engine_type:     array|null,
     *   drivetrain:      array|null,
     *   confidence:      string,
     *   warnings:        string[],
     * }
     */
    public function decode(string $vin): array
    {
        $vin      = strtoupper(trim($vin));
        $warnings = [];

        // 1. Validation structurelle (longueur + charset ISO 3779)
        if (! $this->isValidFormat($vin)) {
            return $this->invalidResponse($vin, 'VIN invalide : 17 caractères alphanumériques requis (I, O, Q interdits).');
        }

        // 2. Vérification check digit (position 9) — non-bloquant :
        //    certains VIN étrangers (JDM notamment) ne respectent pas l'algo US.
        if (! $this->isCheckDigitValid($vin)) {
            $warnings[] = 'Check digit (position 9) invalide — VIN peut-être erroné ou non conforme ISO/US (fréquent sur véhicules JDM).';
        }

        // 3. Décodage local (aucun réseau requis)
        $yearCandidates = $this->decodeYear($vin);
        $vinEngineCharacter = $vin[7];

        // Ce caractere VDS ne designe pas un code moteur universel. Le code
        // complet exige une correspondance constructeur verifiee ; la valeur
        // brute NHTSA reste donc elle aussi dans son champ de provenance.
        $warnings[] = 'Code moteur constructeur non identifié : vérifiez-le sur le véhicule avant de choisir une pièce spécifique au moteur.';

        // 4. Appel NHTSA vPIC (peut échouer silencieusement)
        $nhtsa = $this->callNhtsa($vin);

        if ($nhtsa === null) {
            $warnings[] = 'API NHTSA inaccessible — décodage partiel (année locale uniquement).';
        }

        // 5. Fusion année : NHTSA confirme ou corrige le décodage local
        $nhtsaYear = isset($nhtsa['ModelYear']) && $nhtsa['ModelYear'] !== ''
            ? (int) $nhtsa['ModelYear']
            : null;

        if ($nhtsaYear) {
            if (! in_array($nhtsaYear, $yearCandidates, true)) {
                $warnings[] = "Année NHTSA ({$nhtsaYear}) diverge du décodage local — à vérifier.";
            }
            // NHTSA en tête car plus fiable que le décodage char 10 pour les VIN >2009
            $yearCandidates = array_values(array_unique(array_merge([$nhtsaYear], $yearCandidates)));
        }

        // 6. Résolution en base
        $nhtsaMake  = $nhtsa['Make']  ?? null;
        $nhtsaModel = $nhtsa['Model'] ?? null;

        // L'annee retenue commande la generation : « Mazda3 » designe trois
        // generations au catalogue, et seule l'annee dit laquelle.
        $anneeRetenue = $nhtsaYear ?? ($yearCandidates[0] ?? null);

        $brand      = $nhtsaMake              ? $this->resolveBrand($nhtsaMake)                                : null;
        $model      = ($brand && $nhtsaModel) ? $this->resolveModel($brand['id'], $nhtsaModel, $anneeRetenue)  : null;
        $engineType = $this->resolveEngineType($nhtsa);
        $drivetrain = $this->resolveDrivetrain($nhtsa);

        // Une generation proposee hors de sa periode de production se corrige a
        // la main : encore faut-il que le proprietaire sache qu'il y a quelque
        // chose a corriger.
        if ($model !== null && $model['covers_year'] === false && $anneeRetenue !== null) {
            $generation = $model['generation'] ?? $model['name'];
            $warnings[] = "Aucune génération de {$model['name']} au catalogue ne couvre {$anneeRetenue} : "
                . "la {$generation} est proposée par défaut, vérifiez-la.";
        }

        $engineModelNhtsa = $this->cleanVpicText($nhtsa['EngineModel'] ?? null);

        if ($engineModelNhtsa !== null) {
            $warnings[] = "NHTSA indique le modèle moteur « {$engineModelNhtsa} » : indication non confirmée, "
                . "qui n'est pas forcément le code moteur constructeur complet. Vérifiez-la sur le véhicule.";
        }

        // 7. Résumé NHTSA brut (utile pour pré-remplir des champs hors-base côté Flutter)
        $nhtsaSummary = $nhtsa ? [
            'make'               => $nhtsaMake,
            'model'              => $nhtsaModel,
            'year'               => $nhtsaYear,
            'body_class'         => $nhtsa['BodyClass']          ?? null,
            'fuel_type'          => $nhtsa['FuelTypePrimary']    ?? null,
            'drive_type'         => $nhtsa['DriveType']          ?? null,
            'displacement_cc'    => isset($nhtsa['DisplacementCC'])  && $nhtsa['DisplacementCC']  !== '' ? (int) $nhtsa['DisplacementCC']  : null,
            'cylinders'          => isset($nhtsa['EngineCylinders']) && $nhtsa['EngineCylinders'] !== '' ? (int) $nhtsa['EngineCylinders'] : null,
            'transmission_style' => $nhtsa['TransmissionStyle']  ?? null,
            // Contrat historique conserve : le client mobile recopie ce champ dans
            // le code moteur. vPIC ne renvoie aucune cle `EngineCode`, et son
            // `EngineModel` n'est pas toujours un code constructeur complet
            // (« PE », « DOHC GDI THETA-II »). Il reste donc toujours null ;
            // l'indication brute est exposee a part, sans valeur de code.
            'engine_code_nhtsa'  => null,
            'engine_model_nhtsa' => $this->cleanVpicText($nhtsa['EngineModel'] ?? null),
            'engine_model_status' => $engineModelNhtsa !== null ? 'unconfirmed_indication' : null,
            'engine_configuration' => $this->cleanVpicText($nhtsa['EngineConfiguration'] ?? null),
            'engine_manufacturer' => $this->cleanVpicText($nhtsa['EngineManufacturer'] ?? null),
            'displacement_l'     => $this->vpicDecimal($nhtsa['DisplacementL'] ?? null),
            'error_code'         => $nhtsa['ErrorCode']          ?? null,
            'error_text'         => ($nhtsa['ErrorText'] ?? '') !== '0' ? ($nhtsa['ErrorText'] ?? null) : null,
        ] : null;

        return [
            'vin'             => $vin,
            'valid'           => true,
            'year_candidates' => $yearCandidates,
            'vin_engine_character' => $vinEngineCharacter,
            'engine_code'     => null,
            'nhtsa'           => $nhtsaSummary,
            'brand'           => $brand,
            'vehicle_model'   => $model,
            'engine_type'     => $engineType,
            'drivetrain'      => $drivetrain,
            'confidence'      => $this->computeConfidence($brand, $model, $engineType, $drivetrain, $nhtsa),
            'warnings'        => $warnings,
        ];
    }

    // -----------------------------------------------------------------------
    // Validation VIN
    // -----------------------------------------------------------------------

    /** Format ISO 3779 : 17 chars, alphabet VIN (I, O, Q exclus). */
    private function isValidFormat(string $vin): bool
    {
        return strlen($vin) === 17 && preg_match('/^[A-HJ-NPR-Z0-9]{17}$/i', $vin);
    }

    /**
     * Vérifie le check digit (char 9) selon l'algorithme NHTSA.
     * Non-bloquant : un échec génère un warning, pas une erreur.
     */
    private function isCheckDigitValid(string $vin): bool
    {
        $sum = 0;

        foreach (str_split($vin) as $i => $char) {
            $value = is_numeric($char)
                ? (int) $char
                : (self::TRANSLITERATION[$char] ?? 0);

            $sum += $value * self::WEIGHTS[$i];
        }

        $remainder = $sum % 11;
        $expected  = $remainder === 10 ? 'X' : (string) $remainder;

        return $vin[8] === $expected;
    }

    // -----------------------------------------------------------------------
    // Décodage local (sans réseau)
    // -----------------------------------------------------------------------

    /**
     * Char 10 (index 9) → années candidates, ordre décroissant (plus récente d'abord).
     * Retourne [] si le caractère n'est pas dans la table (ne devrait pas arriver après isValidFormat).
     */
    private function decodeYear(string $vin): array
    {
        return self::YEAR_MAP[$vin[9]] ?? [];
    }

    // -----------------------------------------------------------------------
    // API NHTSA vPIC
    // -----------------------------------------------------------------------

    /**
     * Appelle DecodeVinValues et retourne le premier résultat, ou null si KO.
     * Timeout court (8 s) : l'endpoint est public et généralement rapide.
     */
    private function callNhtsa(string $vin): ?array
    {
        try {
            $response = Http::timeout(8)->get(
                "https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValues/{$vin}",
                ['format' => 'json']
            );

            if (! $response->ok()) {
                return null;
            }

            $results = $response->json('Results', []);

            if (empty($results)) {
                return null;
            }

            $data = $results[0];

            // NHTSA retourne ErrorCode "0" pour succès ; "1" ou plus = échec/partiel
            if (($data['ErrorCode'] ?? '0') !== '0') {
                // On renvoie quand même les données partielles — ils peuvent contenir Make/Model
                // (ErrorCode "1" = VIN partiellement décodé, pas forcément vide)
            }

            return $data;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Valeur texte vPIC nettoyée : espaces retirés, vide ou « Not Applicable » → null. */
    private function cleanVpicText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' || strcasecmp($value, 'Not Applicable') === 0 ? null : $value;
    }

    /**
     * Décimal vPIC (« 2.5 ») → float fini, null sinon.
     *
     * Seuls les entiers, les flottants et les chaînes numériques sont acceptés.
     * Les booléens (true serait converti en « 1 »), les tableaux et null sont
     * rejetés, ainsi que tout résultat non fini (INF, NAN : « 1e400 »), qui ne
     * peut pas être sérialisé en JSON.
     */
    private function vpicDecimal(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $decimal = (float) $value;
        } elseif (is_string($value)) {
            $text = $this->cleanVpicText($value);

            if ($text === null || ! is_numeric($text)) {
                return null;
            }

            $decimal = (float) $text;
        } else {
            return null;
        }

        return is_finite($decimal) ? $decimal : null;
    }

    // -----------------------------------------------------------------------
    // Résolution en base
    // -----------------------------------------------------------------------

    /**
     * Résout brand_id depuis le nom de marque NHTSA.
     * NHTSA renvoie souvent en majuscules ("TOYOTA", "MERCEDES-BENZ").
     * Stratégie : égalité exacte insensible à la casse, puis LIKE.
     *
     * @return array{id: int, name: string, slug: string}|null
     */
    private function resolveBrand(string $nhtsaMake): ?array
    {
        $lower = strtolower($nhtsaMake);

        $brand = Brand::where('is_active', true)
            ->where(function ($q) use ($lower) {
                $q->whereRaw('LOWER(name) = ?', [$lower])
                  ->orWhereRaw('LOWER(name) LIKE ?', ["%{$lower}%"]);
            })
            ->orderByRaw("CASE WHEN LOWER(name) = ? THEN 0 ELSE 1 END", [$lower]) // exact d'abord
            ->first(['id', 'name', 'slug']);

        return $brand?->toArray();
    }

    /**
     * Résout vehicle_model_id depuis le nom de modèle NHTSA, dans le scope d'une
     * marque — et dans celui de l'année, qui décide de la génération.
     *
     * Un « modèle » est une génération, pas un nom commercial : trois Mazda3
     * coexistent au catalogue (BL 2008-2013, BM 2013-2018, BP depuis 2018), et
     * elles répondent toutes au nom « Mazda3 ». Sans l'année, la requête en
     * rendait une au hasard de l'ordre de la base — un VIN de 2014 ressortait
     * sur la BL, dont la production s'est arrêtée l'année d'avant, et le
     * décodage annonçait pourtant une confiance « haute ». Le véhicule était
     * ensuite apparié à des pièces qui ne vont pas dessus.
     *
     * L'année est connue : NHTSA la donne, et le dixième caractère du VIN la
     * confirme. Il n'y avait aucune raison de ne pas s'en servir.
     *
     * @param  int|null  $annee  Millésime retenu, quand il est connu.
     * @return array{id: int, name: string, slug: string, generation: string|null, body_type: string|null, covers_year: bool}|null
     */
    private function resolveModel(int $brandId, string $nhtsaModel, ?int $annee = null): ?array
    {
        $lower = strtolower(trim($nhtsaModel));

        if ($lower === '') {
            return null;
        }

        // Le nom du catalogue et celui de NHTSA peuvent differer d'une espace
        // (« Mazda 3 » contre « Mazda3 ») ou porter un alias commercial.
        // Le classement preserve l'egalite exacte du nom, puis la forme
        // normalisee, puis les alias, et enfin le LIKE historique sur le nom.
        $candidats = VehicleModel::where('brand_id', $brandId)
            ->where('is_active', true)
            ->get(['id', 'name', 'slug', 'generation', 'body_type', 'production_start', 'production_end', 'aliases'])
            ->map(fn ($modele) => ['score' => $this->scoreNomNhtsa($modele, $lower), 'modele' => $modele])
            ->filter(fn ($ligne) => $ligne['score'] !== null)
            ->sortBy('score')
            ->values()
            ->map(fn ($ligne) => $ligne['modele']);

        if ($candidats->isEmpty()) {
            return null;
        }

        $retenu = $this->generationPour($candidats, $annee);
        $couvre = $annee === null || $this->couvre($retenu, $annee);

        return [
            'id'          => $retenu->id,
            'name'        => $retenu->name,
            'slug'        => $retenu->slug,
            'generation'  => $retenu->generation,
            'body_type'   => $retenu->body_type,

            // Dit si la generation retenue couvre reellement l'annee. L'appelant
            // en tire un avertissement et une confiance moindre : proposer une
            // generation plausible est utile, la presenter comme certaine ne
            // l'est pas.
            'covers_year' => $couvre,
        ];
    }

    /**
     * Classement d'un modele face au nom renvoye par NHTSA.
     *
     * 0 : egalite exacte du nom, insensible a la casse
     * 1 : meme nom une fois espaces et tirets retires
     * 2 : egalite exacte d'un alias
     * 3 : alias normalise
     * 4 : le nom contient la chaine NHTSA (comportement historique)
     *
     * Un libelle double (« Mazda 5 / Premacy ») est aussi compare partie
     * par partie, pour que NHTSA « Mazda5 » trouve la fiche sans alias colle.
     */
    private function scoreNomNhtsa(VehicleModel $modele, string $lower): ?int
    {
        $cible = $this->normaliserNomModele($lower);
        $meilleur = null;

        foreach ($this->nomsComparables((string) $modele->name) as $nomBrut) {
            $nom = strtolower($nomBrut);
            if ($nom === $lower) {
                $meilleur = $this->meilleurScore($meilleur, 0);
                continue;
            }
            if ($cible !== '' && $this->normaliserNomModele($nom) === $cible) {
                $meilleur = $this->meilleurScore($meilleur, 1);
            }
        }

        foreach ($modele->aliases ?? [] as $alias) {
            $alias = strtolower(trim((string) $alias));
            if ($alias === '') {
                continue;
            }
            if ($alias === $lower) {
                $meilleur = $this->meilleurScore($meilleur, 2);
                continue;
            }
            if ($cible !== '' && $this->normaliserNomModele($alias) === $cible) {
                $meilleur = $this->meilleurScore($meilleur, 3);
            }
        }

        if ($meilleur === null && str_contains(strtolower((string) $modele->name), $lower)) {
            return 4;
        }

        return $meilleur;
    }

    /**
     * Le nom complet, puis chaque partie separee par une barre oblique.
     *
     * @return list<string>
     */
    private function nomsComparables(string $nom): array
    {
        $parties = preg_split('/\s*\/\s*/u', $nom) ?: [$nom];
        $noms = [trim($nom), ...array_map('trim', $parties)];

        return array_values(array_unique(array_filter($noms, fn (string $partie) => $partie !== '')));
    }

    private function meilleurScore(?int $actuel, int $candidat): int
    {
        return $actuel === null || $candidat < $actuel ? $candidat : $actuel;
    }

    /** Retire espaces et tirets pour comparer « Mazda 3 » et « Mazda3 ». */
    private function normaliserNomModele(string $nom): string
    {
        return strtolower((string) preg_replace('/[\s\-]+/u', '', $nom));
    }

    /**
     * La génération qui correspond à l'année, ou la moins éloignée.
     *
     * Quand deux générations couvrent la même année — elles se chevauchent
     * systématiquement l'année du changement — on retient la plus récente :
     * un millésime donné appartient le plus souvent à la génération qui démarre,
     * les constructeurs lançant en cours d'année civile.
     */
    private function generationPour($candidats, ?int $annee)
    {
        if ($annee === null) {
            return $candidats->first();
        }

        $couvrantes = $candidats->filter(fn ($m) => $this->couvre($m, $annee));

        if ($couvrantes->isNotEmpty()) {
            return $couvrantes->sortByDesc(fn ($m) => $m->production_start ?? 0)->first();
        }

        // Aucune ne couvre : la moins eloignee, pour que le proprietaire ait
        // quelque chose a corriger plutot qu'un champ vide.
        return $candidats->sortBy(function ($m) use ($annee) {
            $debut = $m->production_start ?? $annee;
            $fin   = $m->production_end   ?? $annee;

            return $annee < $debut ? $debut - $annee : ($annee > $fin ? $annee - $fin : 0);
        })->first();
    }

    /** Une generation sans borne est ouverte de ce cote-la. */
    private function couvre($modele, int $annee): bool
    {
        return ($modele->production_start === null || $annee >= $modele->production_start)
            && ($modele->production_end   === null || $annee <= $modele->production_end);
    }

    /**
     * Résout engine_type_id depuis FuelTypePrimary NHTSA.
     *
     * NHTSA renvoie : "Gasoline", "Diesel", "Electric", "Flex Fuel (FFET)",
     * "Natural Gas (NG)", "Plug-in Electric/Gas (PHEV)", "Hydrogen"…
     *
     * @return array{id: int, code: string, label: string, uses_fuel: bool, uses_battery: bool}|null
     */
    private function resolveEngineType(?array $nhtsa): ?array
    {
        if (! $nhtsa) {
            return null;
        }

        $fuel = strtolower((string) ($nhtsa['FuelTypePrimary'] ?? ''));

        if (blank($fuel)) {
            return null;
        }

        // Mots-clés ordonnés du plus spécifique au plus général
        $keywords = match (true) {
            str_contains($fuel, 'electric') && str_contains($fuel, 'gas'),
            str_contains($fuel, 'phev'),
            str_contains($fuel, 'plug-in')             => ['phev', 'hybrid rechargeable', 'plug-in', 'hybride rechargeable'],

            str_contains($fuel, 'electric')             => ['electric', 'électrique', 'electrique', 'ev'],

            str_contains($fuel, 'hybrid')               => ['hybrid', 'hybride'],

            str_contains($fuel, 'diesel')               => ['diesel', 'gasoil', 'gas-oil'],

            str_contains($fuel, 'gasoline'),
            str_contains($fuel, 'petrol'),
            str_contains($fuel, 'flex fuel'),
            str_contains($fuel, 'ffet')                => ['gasoline', 'essence', 'petrol'],

            str_contains($fuel, 'natural gas'),
            str_contains($fuel, 'cng'),
            str_contains($fuel, 'lpg'),
            str_contains($fuel, 'gpl')                 => ['gpl', 'gaz', 'cng', 'lpg', 'natural gas'],

            default                                     => [],
        };

        if (empty($keywords)) {
            return null;
        }

        $query = EngineType::where(function ($q) use ($keywords, $fuel) {
            foreach ($keywords as $kw) {
                $q->orWhereRaw('LOWER(code) LIKE ?',  ["%{$kw}%"])
                  ->orWhereRaw('LOWER(label) LIKE ?', ["%{$kw}%"]);
            }
            // Essai direct sur la valeur brute NHTSA en dernier recours
            $q->orWhereRaw('LOWER(label) LIKE ?', ["%{$fuel}%"]);
        });

        // Priorité : PHEV > hybride > électrique > essence/diesel
        // On préfère le résultat avec le code le plus court (souvent le plus précis)
        $engineType = $query->orderByRaw('LENGTH(code)')->first(['id', 'code', 'label', 'uses_fuel', 'uses_battery']);

        return $engineType?->toArray();
    }

    /**
     * Résout drivetrain_id depuis DriveType NHTSA.
     *
     * NHTSA renvoie : "FWD/Front-Wheel Drive", "RWD/Rear-Wheel Drive",
     * "AWD/All-Wheel Drive", "4WD/4-Wheel Drive", "4x2"…
     *
     * @return array{id: int, code: string, label: string}|null
     */
    private function resolveDrivetrain(?array $nhtsa): ?array
    {
        if (! $nhtsa) {
            return null;
        }

        $drive = strtolower((string) ($nhtsa['DriveType'] ?? ''));

        if (blank($drive)) {
            return null;
        }

        // NHTSA combines aliases of one family with slashes. Match the
        // explicit codes rather than overlapping labels: an AWD row must
        // never win a 4WD lookup merely because it was inserted first.
        $code = null;
        foreach (explode('/', $drive) as $part) {
            $alias = preg_replace('/[\s-]+/u', '', str_replace('×', 'x', $part));
            $candidate = match ($alias) {
                'fwd', 'frontwheeldrive' => 'FWD',
                'rwd', 'rearwheeldrive' => 'RWD',
                'awd', 'allwheeldrive' => 'AWD',
                '4wd', '4wheeldrive', 'fourwheeldrive', '4x4' => '4WD',
                default => null,
            };

            // 4x2 does not identify the driven axle; mixed/unknown families
            // also remain unresolved instead of inventing a reference ID.
            if ($candidate === null || ($code !== null && $candidate !== $code)) {
                return null;
            }
            $code = $candidate;
        }

        $matches = Drivetrain::whereRaw('UPPER(code) = ?', [$code])
            ->limit(2)->get(['id', 'code', 'label']);

        return $matches->count() === 1 ? $matches->first()->toArray() : null;
    }

    // -----------------------------------------------------------------------
    // Utilitaires
    // -----------------------------------------------------------------------

    /**
     * Niveau de confiance global du décodage.
     *
     * high   : marque + modèle résolus + au moins un champ technique
     * medium : marque + modèle résolus
     * low    : marque résolue seulement, ou année locale uniquement
     * none   : rien de résolu (NHTSA KO + pas de marque en base)
     */
    private function computeConfidence(
        ?array $brand,
        ?array $model,
        ?array $engineType,
        ?array $drivetrain,
        ?array $nhtsa
    ): string {
        if (! $nhtsa && ! $brand) {
            return 'none';
        }

        $score = 0;
        if ($brand)      $score += 2;
        if ($model)      $score += 3;
        if ($engineType) $score += 1;
        if ($drivetrain) $score += 1;

        // Une generation hors de sa periode de production reste une proposition
        // utile, pas une certitude : annoncer « high » dessus etait precisement
        // ce qui empechait de voir qu'il fallait la corriger.
        if ($model !== null && ($model['covers_year'] ?? true) === false) {
            $score -= 2;
        }

        return match (true) {
            $score >= 6 => 'high',
            $score >= 5 => 'medium',
            $score >= 2 => 'low',
            default     => 'none',
        };
    }

    private function invalidResponse(string $vin, string $message): array
    {
        return [
            'vin'             => $vin,
            'valid'           => false,
            'year_candidates' => [],
            'vin_engine_character' => null,
            'engine_code'     => null,
            'nhtsa'           => null,
            'brand'           => null,
            'vehicle_model'   => null,
            'engine_type'     => null,
            'drivetrain'      => null,
            'confidence'      => 'none',
            'warnings'        => [$message],
        ];
    }
}
