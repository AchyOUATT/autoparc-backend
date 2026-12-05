<?php

use App\Support\MazdaKd4561J6x9aPreuvesRechange;
use Illuminate\Database\Migrations\Migration;

/**
 * Filtre d'habitacle enregistré sous le SKU KD4561J6X 9A : preuves de
 * rechange (aftermarket_crossref, donc candidates) et fins documentées
 * du CX-5 KE (2016 → 2017) et du CX-5 KF (2023 → 2025). Voir
 * docs/compatibilites-mazda-kd45-61-j6x-9a.md.
 *
 * Idempotente, additive ; aucun marché, mois, châssis, code moteur ni
 * niveau confirmable ; bornes de la Mazda 3 BM et de la Mazda 6 GJ
 * inchangées ; aucune ligne ajoutée ni retirée. Cible par SKU, catégorie,
 * slug, années et position, jamais par id (le PUT recrée les lignes).
 * Ne fait rien si l'article est absent ou ambigu, ou si une ligne a été
 * retouchée. down() ne remet un champ que s'il vaut encore exactement ce
 * que up() a écrit.
 */
return new class extends Migration
{
    public function up(): void
    {
        MazdaKd4561J6x9aPreuvesRechange::run();
    }

    public function down(): void
    {
        MazdaKd4561J6x9aPreuvesRechange::rollback();
    }
};
