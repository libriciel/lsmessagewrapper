<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper;

/**
 * Décompte des caractères et des SMS d'un message, aligné sur celui de LsMessage (1.4.0).
 *
 * Un message est facturé au SMS : au-delà de 160 caractères, il est concaténé et chaque SMS ne porte
 * plus que 153 caractères. Un seul caractère hors de l'alphabet GSM (après remplacement) fait
 * basculer tout le message en Unicode, où un SMS ne porte plus que 70 caractères (67 concaténé).
 */
final class SmsCounter
{
    /**
     * Table de base de l'alphabet GSM-7 : ces caractères occupent une place.
     */
    private const string GSM7_BASIC_CHARACTERS = '@£$¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ'
        . ' !"#¤%&\'()*+,-./0123456789:;<=>?'
        . '¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§'
        . '¿abcdefghijklmnopqrstuvwxyzäöñüà';

    /**
     * Table d'extension de l'alphabet GSM-7 : ces caractères occupent deux places.
     */
    private const string GSM7_EXTENDED_CHARACTERS = '^{}\\[~]|€';

    /** @var array<int|string, int>|null */
    private static ?array $alphabet = null;

    public static function analyze(string $text): SmsAnalysis
    {
        $normalized = self::normalize($text);
        $alphabet = self::alphabet();
        $gsmPlaces = 0;
        $unicodePlaces = 0;
        $outside = [];

        foreach (mb_str_split($normalized, 1, 'UTF-8') as $char) {
            if (isset($alphabet[$char])) {
                $gsmPlaces += $alphabet[$char];
            } elseif (!in_array($char, $outside, true)) {
                $outside[] = $char;
            }

            // En Unicode, un caractère hors du plan multilingue de base (émoji) occupe deux places ;
            // le saut de ligne reste compté pour deux, comme dans l'alphabet GSM.
            $unicodePlaces += ($char === "\n" || (int) mb_ord($char, 'UTF-8') > 0xFFFF) ? 2 : 1;
        }

        $unicode = $outside !== [];
        $characters = $unicode ? $unicodePlaces : $gsmPlaces;

        return new SmsAnalysis($normalized, $characters, self::segmentsForCharacters($characters, $unicode), $outside);
    }

    /**
     * Un seul SMS jusqu'à la capacité pleine, puis un SMS par segment concaténé.
     */
    public static function segmentsForCharacters(int $characters, bool $unicode = false): int
    {
        $single = $unicode ? Sms::MAX_CHARACTERS_SINGLE_SMS_UNICODE : Sms::MAX_CHARACTERS_SINGLE_SMS;
        if ($characters <= $single) {
            return 1;
        }

        $concatenated = $unicode ? Sms::MAX_CHARACTERS_CONCATENATED_SMS_UNICODE : Sms::MAX_CHARACTERS_CONCATENATED_SMS;

        return (int) ceil($characters / $concatenated);
    }

    /**
     * Longueur maximale, dans l'alphabet GSM, d'un message de ce nombre de SMS.
     */
    public static function charactersForSegments(int $segments): int
    {
        if ($segments <= 1) {
            return Sms::MAX_CHARACTERS_SINGLE_SMS;
        }

        return $segments * Sms::MAX_CHARACTERS_CONCATENATED_SMS;
    }

    /**
     * Longueur maximale, en Unicode, d'un message de ce nombre de SMS.
     */
    public static function unicodeCharactersForSegments(int $segments): int
    {
        if ($segments <= 1) {
            return Sms::MAX_CHARACTERS_SINGLE_SMS_UNICODE;
        }

        return $segments * Sms::MAX_CHARACTERS_CONCATENATED_SMS_UNICODE;
    }

    /**
     * Message tel qu'il sera transmis : fins de ligne unifiées et caractères remplacés.
     */
    public static function normalize(string $text): string
    {
        $text = (string) preg_replace("/\r\n?/", "\n", $text);

        return strtr($text, Sms::REMPLACEMENTS_CARACTERES);
    }

    /**
     * @return array<int|string, int>
     */
    private static function alphabet(): array
    {
        if (self::$alphabet !== null) {
            return self::$alphabet;
        }

        $places = [];
        foreach (mb_str_split(self::GSM7_BASIC_CHARACTERS, 1, 'UTF-8') as $char) {
            $places[$char] = 1;
        }
        foreach (mb_str_split(self::GSM7_EXTENDED_CHARACTERS, 1, 'UTF-8') as $char) {
            $places[$char] = 2;
        }
        $places["\r"] = 1;
        // Le saut de ligne est transmis en CR LF : il occupe deux places.
        $places["\n"] = 2;
        $places["\f"] = 2;

        return self::$alphabet = $places;
    }
}
