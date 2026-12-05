<?php

use App\Support\MazdaPe0114302Compatibilites;
use Illuminate\Database\Migrations\Migration;

/**
 * Filtre à huile enregistré sous le SKU PE01-14-302 : compatibilités du
 * numéro Mazda exact d'après le catalogue officiel Mazda USA (Mazda3 BL et
 * BM, Mazda6 GJ, CX-5 KE), toutes CANDIDATES (aftermarket_crossref : l'article
 * vendu est un filtre générique marqué B6Y1-14-302A). Voir
 * docs/compatibilites-mazda-pe01-14-302.md.
 *
 * Idempotente, additive ; aucun marché, mois, châssis, code moteur ni niveau
 * confirmable ; aucune application reprise d'un numéro remplaçant ou
 * ressemblant ; aucun champ saisi sur l'article n'est modifié. Cible par SKU,
 * catégorie et slug, jamais par id ; ne fait rien si l'article est absent ou
 * ambigu. down() ne retire une ligne que si elle vaut encore exactement ce
 * que up() a écrit.
 */
return new class extends Migration
{
    public function up(): void
    {
        MazdaPe0114302Compatibilites::run();
    }

    public function down(): void
    {
        MazdaPe0114302Compatibilites::rollback();
    }
};
