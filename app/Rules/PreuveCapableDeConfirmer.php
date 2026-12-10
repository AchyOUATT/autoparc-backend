<?php

namespace App\Rules;

use App\Models\Part;
use App\Support\FitmentEvidence;
use App\Support\FitmentEvidenceSource;
use App\Support\PreuvesHistoriques;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * `fitments.*.evidence_sources` : pour un niveau qui peut confirmer
 * (FitmentEvidence::SUFFICIENT), au moins une URL doit venir d'un document
 * capable de démontrer une compatibilité (FitmentEvidenceSource). Une liste
 * faite uniquement de documents réglementaires (NHTSA, EPA…), d'équipementiers,
 * de distributeurs, de bases communautaires, de reproductions tierces d'EPC ou
 * de domaines non classés est refusée (422, sans rétrogradation silencieuse :
 * l'appelant choisit un niveau qui reste candidat) : enregistrée, elle
 * annoncerait un niveau que ses documents ne portent pas.
 *
 * Les autres niveaux (aftermarket_crossref, unverified, vide) ne sont pas
 * concernés : ils ne confirment jamais.
 */
final class PreuveCapableDeConfirmer implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param  ?Part  $piece  la pièce de la route de MISE À JOUR (PUT /api/parts/{part}).
     *                        null pour une création et pour les numéros OEM : ils n'héritent
     *                        jamais de l'exception historique.
     */
    public function __construct(private readonly ?Part $piece = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $niveau = Arr::get($this->data, preg_replace('/\.evidence_sources$/', '.evidence_level', $attribute));
        if (! in_array($niveau, FitmentEvidence::SUFFICIENT, true)) {
            return;
        }
        $urls = FitmentEvidence::urls($value);
        if ($urls === [] || FitmentEvidenceSource::confirmingUrls($urls) !== []) {
            return; // l'absence de source est déjà refusée par required_if
        }
        // Réédition À L'IDENTIQUE d'une preuve historique identifiée ENCORE EN
        // PLACE sur la pièce mise à jour : admise, sans valoir validation.
        // Création, ligne nouvelle, retirée ou modifiée : hors exception.
        if ($this->ligneHistoriqueInchangee($attribute)) {
            return;
        }

        $fail("Aucune de ces sources ne peut démontrer une compatibilité au niveau « {$niveau} » : "
            .'un document réglementaire (NHTSA, EPA, homologation…), d’équipementier, de distributeur '
            .'ou de base communautaire ne confirme jamais ; une reproduction tierce d’EPC n’est qu’un appui, et un domaine non encore classé ne confirme pas non plus. Ajoutez la source du constructeur ou du '
            .'concessionnaire, ou choisissez un niveau qui ne confirme pas.');
    }

    private function ligneHistoriqueInchangee(string $attribute): bool
    {
        if ($this->piece === null || ! preg_match('/^fitments\.(\d+)\.evidence_sources$/', $attribute, $m)) {
            return false;
        }
        $lignes = $this->data['fitments'] ?? null;
        $rang = (int) $m[1];
        if (! is_array($lignes) || ! is_array($lignes[$rang] ?? null)) {
            return false;
        }

        return PreuvesHistoriques::reeditionInchangee($lignes[$rang], $rang, array_values($lignes), $this->piece, $this->data['sku'] ?? null);
    }
}
