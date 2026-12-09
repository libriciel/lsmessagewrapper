<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper;

/**
 * Décompte d'un message, tel que LsMessage l'établit avant l'envoi.
 */
final readonly class SmsAnalysis
{
    /**
     * @param string $normalized message tel qu'il sera transmis (fins de ligne unifiées, caractères remplacés)
     * @param int $characters longueur facturable, dans l'alphabet de transmission (GSM ou Unicode)
     * @param int $segments nombre de SMS facturés
     * @param list<string> $charactersOutsideGsmAlphabet caractères qui font basculer le message en Unicode
     */
    public function __construct(
        public string $normalized,
        public int $characters,
        public int $segments,
        public array $charactersOutsideGsmAlphabet,
    ) {
    }

    public function requiresUnicode(): bool
    {
        return $this->charactersOutsideGsmAlphabet !== [];
    }
}
