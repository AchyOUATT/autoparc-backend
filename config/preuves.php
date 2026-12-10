<?php

return [
    /*
     * Domaines NON CLASSÉS tolérés EN PLUS de la liste fermée
     * FitmentEvidenceSource::LEGACY_UNCLASSIFIED. Vide en production : un
     * domaine inconnu ne confirme pas. Ne pas l'utiliser pour contourner le
     * garde-fou ; classer le domaine dans FitmentEvidenceSource::DOMAINS.
     * Les tests y posent leur domaine de fixture (tests/TestCase.php).
     */
    'domaines_historiques_supplementaires' => [],
];
