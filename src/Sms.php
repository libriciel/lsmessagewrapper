<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper;

use JsonSerializable;
use Override;

final class Sms implements JsonSerializable
{
    /**
     * Longueur d'un message tenant en un seul SMS.
     * @deprecated depuis 2.1, utiliser MAX_CHARACTERS_SINGLE_SMS
     */
    public const int MAX_CHARACTERS_MESSAGE = 160;
    public const int MAX_CHARACTERS_SINGLE_SMS = 160;
    public const int MAX_CHARACTERS_CONCATENATED_SMS = 153;
    public const int MAX_CHARACTERS_SINGLE_SMS_UNICODE = 70;
    public const int MAX_CHARACTERS_CONCATENATED_SMS_UNICODE = 67;
    /** Plafond de SMS par message de LsMessage ; celui de la structure peut être plus bas (1 par défaut). */
    public const int MAX_SMS_PER_MESSAGE = 10;
    public const int MAX_LENGTH_SERVICE = 255;
    public const string REGEX_VALIDATION_SERVICE = "/^[\\p{L}\\p{M}' -]+$/u";
    public const int MIN_SENDER = 3;
    public const int MAX_SENDER = 11;
    public const string REGEX_VALIDATION_SENDER = '/^[a-zA-Z0-9]+$/';
    public const array REMPLACEMENTS_CARACTERES = [
        'ÿ' => 'y',
        'ç' => 'c',
        'Ç' => 'C',
        'û' => 'u',
        'ü' => 'u',
        'ï' => 'i',
        'ô' => 'o',
        'ö' => 'o',
        'ó' => 'o',
        'î' => 'i',
        'ë' => 'e',
        'ê' => 'e',
        '[' => '(',
        ']' => ')',
        '{' => '(',
        '}' => ')',
        '`' => "'",
        '‘' => "'",
        '’' => "'",
        'µ' => 'u',
        'Ä' => 'A',
        'À' => 'A',
        'Á' => 'A',
        'Â' => 'A',
        'Ã' => 'A',
        'È' => 'E',
        'Ê' => 'E',
        'Ë' => 'E',
        'Ü' => 'U',
        'Ù' => 'U',
        'Ú' => 'U',
        'Û' => 'U',
        'Ý' => 'Y',
        'ä' => 'a',
        'á' => 'a',
        'â' => 'a',
        'ã' => 'a',
        'Ö' => 'O',
        'Ô' => 'O',
        'œ' => 'oe',
        'Œ' => 'OE',
        '^' => '',
        '~' => '',
        '|' => '',
        '\\' => '',
        '¨' => '',
        '°' => '.',
        '“' => "'",
        '”' => "'",
    ];

    private readonly ?string $service;

    /**
     * @param string|null $service service émetteur, rattaché au produit de la clé d'API (facultatif)
     * @param int $maxSegments nombre maximum de SMS du message, à aligner sur le paramètre « SMS par message »
     *                         de la structure dans LsMessage (1 par défaut, au plus MAX_SMS_PER_MESSAGE)
     * @throws LsMessageException
     */
    public function __construct(
        private readonly string $name,
        private readonly string $phone,
        private readonly string $content,
        private readonly string $sender,
        ?string $service = null,
        private readonly int $maxSegments = 1,
    ) {
        $this->checkName($name);
        $this->checkMaxSegments($maxSegments);
        $this->checkContent($content);
        $this->checkSender($sender);
        $this->service = $this->checkService($service);
    }

    /**
     * @throws LsMessageException
     */
    private function checkName(string $name): void
    {
        if (empty($name)) {
            throw new LsMessageException('Le nom ne doit pas être vide.', 400);
        }

        if (strlen($name) >= 255) {
            throw new LsMessageException('La longueur maximale du nom doit être inférieure à 255.', 400);
        }
    }

    /**
     * @throws LsMessageException
     */
    private function checkContent(string $content): void
    {
        if (empty($content)) {
            throw new LsMessageException('Le message ne doit pas être vide.', 400);
        }

        $analysis = SmsCounter::analyze($content);
        if ($analysis->segments <= $this->maxSegments) {
            return;
        }

        $message = sprintf(
            'Le message ne doit pas dépasser %d caractères, soit %d SMS.',
            SmsCounter::charactersForSegments($this->maxSegments),
            $this->maxSegments,
        );
        if ($analysis->requiresUnicode()) {
            $message .= sprintf(
                ' Il contient des caractères que les SMS ne savent pas transmettre (%s) : chacun d\'eux fait basculer'
                . ' tout le message en Unicode, où un SMS ne porte plus que %d caractères au lieu de %d.',
                implode(', ', array_map(static fn (string $char): string => '« ' . $char . ' »', $analysis->charactersOutsideGsmAlphabet)),
                self::MAX_CHARACTERS_SINGLE_SMS_UNICODE,
                self::MAX_CHARACTERS_SINGLE_SMS,
            );
        }

        throw new LsMessageException($message, 400);
    }

    /**
     * @throws LsMessageException
     */
    private function checkMaxSegments(int $maxSegments): void
    {
        if ($maxSegments < 1 || $maxSegments > self::MAX_SMS_PER_MESSAGE) {
            throw new LsMessageException('Le nombre maximum de SMS par message doit être compris entre 1 et ' . self::MAX_SMS_PER_MESSAGE . '.', 400);
        }
    }

    /**
     * Mêmes règles que LsMessage : absent ou vide, l'envoi se fait sans service.
     *
     * @throws LsMessageException
     */
    private function checkService(?string $service): ?string
    {
        if ($service === null) {
            return null;
        }

        $service = trim((string) preg_replace('/\s+/u', ' ', $service));
        if ($service === '') {
            return null;
        }

        if (!preg_match('/\p{L}/u', $service)) {
            throw new LsMessageException('Le service, s\'il est fourni, doit être un texte contenant au moins une lettre.', 400);
        }

        if (!preg_match(self::REGEX_VALIDATION_SERVICE, $service)) {
            throw new LsMessageException('Le service ne peut contenir que des lettres, espaces, apostrophes ou traits d’union.', 400);
        }

        if (mb_strlen($service) > self::MAX_LENGTH_SERVICE) {
            throw new LsMessageException('La longueur maximale du service est de ' . self::MAX_LENGTH_SERVICE . ' caractères.', 400);
        }

        return $service;
    }

    /**
     * @throws LsMessageException
     */
    private function checkSender(string $sender): void
    {
        if (empty($sender)) {
            throw new LsMessageException('L’expéditeur ne doit pas être vide.', 400);
        }

        if (!preg_match(self::REGEX_VALIDATION_SENDER, $sender)) {
            throw new LsMessageException('L’expéditeur ne peut pas contenir de caractères spéciaux ni d’espace. Il doit être composé uniquement de lettres ou de caractères alphanumériques (lettres et chiffres).', 400);
        }

        $nbSender = strlen($sender);
        if ($nbSender < self::MIN_SENDER) {
            throw new LsMessageException('L’expéditeur ne doit pas être inférieur à ' . self::MIN_SENDER . ' caractères.', 400);
        }

        if ($nbSender > self::MAX_SENDER) {
            throw new LsMessageException('L’expéditeur ne doit pas dépasser ' . self::MAX_SENDER . ' caractères.', 400);
        }
    }

    /**
     * @return array{name: string, phone: string, content: string, sender: string, service?: string}
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [
            'name' => $this->name,
            'phone' => $this->phone,
            'content' => $this->content,
            'sender' => $this->sender,
        ];
        if ($this->service !== null) {
            $data['service'] = $this->service;
        }

        return $data;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getSender(): string
    {
        return $this->sender;
    }

    public function getService(): ?string
    {
        return $this->service;
    }

    public function getMaxSegments(): int
    {
        return $this->maxSegments;
    }

    /**
     * Nombre de SMS facturés pour ce message.
     */
    public function countSegments(): int
    {
        return SmsCounter::analyze($this->content)->segments;
    }
}
