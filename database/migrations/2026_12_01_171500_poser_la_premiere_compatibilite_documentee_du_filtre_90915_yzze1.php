<?php

use App\Support\Toyota90915Yzze1PreuvesBoshoku;
use Illuminate\Database\Migrations\Migration;

/**
 * Filtre plateforme 90915-YZZE1 : première compatibilité documentée (Lexus CT
 * ZWA10 2ZR-FXE, 2018 → fin ouverte), d'après Toyota Boshoku (lineup 12/2023
 * et table Thaïlande), recoupée par le miroir non officiel de l'EPC. Niveau
 * aftermarket_crossref : candidate. Description corrigée. Voir
 * docs/compatibilites-toyota-90915-yzze1.md.
 *
 * Idempotente, additive ; aucun marché, mois, châssis ni niveau confirmable ;
 * aucune relation ni application reprise d'un numéro équivalent. Cible par
 * SKU, slug, moteur et années, jamais par id. down() ne retire la ligne et ne
 * rétablit la description que s'ils valent encore exactement ce que up() a
 * écrit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Toyota90915Yzze1PreuvesBoshoku::run();
    }

    public function down(): void
    {
        Toyota90915Yzze1PreuvesBoshoku::rollback();
    }
};
