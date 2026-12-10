<?php

namespace App\Rules;

use App\Support\FitmentEvidence;
use App\Support\FitmentEvidenceSource;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * `fitments.*.evidence_sources` : pour un niveau qui peut confirmer
 * (FitmentEvidence::SUFFICIENT), au moins une URL doit venir d'un document
 * capable de démontrer une compatibilité (FitmentEvidenceSource). Une liste
 * faite uniquement de documents réglementaires (NHTSA, EPA…), d'équipementiers,
 * de distributeurs, de bases communautaires ou de domaines non classés (hors
 * liste fermée des domaines historiques) est refusée : enregistrée, elle
 * annoncerait un niveau que ses documents ne portent pas.
 *
 * Les autres niveaux (aftermarket_crossref, unverified, vide) ne sont pas
 * concernés : ils ne confirment jamais.
 */
final class PreuveCapableDeConfirmer implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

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

        $fail("Aucune de ces sources ne peut démontrer une compatibilité au niveau « {$niveau} » : "
            .'un document réglementaire (NHTSA, EPA, homologation…), d’équipementier, de distributeur '
            .'ou de base communautaire ne confirme jamais, et un domaine non encore classé non plus. Ajoutez la source du constructeur ou du '
            .'concessionnaire, ou choisissez un niveau qui ne confirme pas.');
    }
}
