<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper;

use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

class LsMessageWrapper
{
    private ?string $url = null;
    private ?string $apiKey = null;

    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
    ) {
    }

    /**
     * @throws LsMessageException
     */
    public function setUrl(string $url): void
    {
        $url = rtrim($url, '/');

        $httpRegex = '~^https://.+\z~';
        if (!preg_match($httpRegex, $url)) {
            throw new LsMessageException('malformed url : https required', 400);
        }
        $this->url = $url;
    }

    /**
     * @throws LsMessageException
     */
    public function setApiKey(string $apiKey): void
    {
        $noWhitespace = '~^\S+\z~';

        if (!preg_match($noWhitespace, $apiKey)) {
            throw new LsMessageException('malformed apiKey : no whitespace allowed', 400);
        }
        $this->apiKey = $apiKey;
    }

    /**
     * @throws LsMessageException
     */
    private function isInit(): void
    {
        if (!$this->url && !$this->apiKey) {
            throw new LsMessageException('url and apiKey must be set', 400);
        }

        if (!$this->url) {
            throw new LsMessageException('url must be set', 400);
        }

        if (!$this->apiKey) {
            throw new LsMessageException('apiKey must be set', 400);
        }
    }

    /**
     * Nom et solde de la structure de la clé d'API. Depuis LsMessage 1.4.0, aussi ses destinations autorisées
     * (« authorizedCountries » : code, dialCode, label) et la longueur maximale d'un message
     * (« messageLimit » : maxSms, maxCharacters, maxCharactersUnicode).
     *
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function info(): array
    {
        return $this->sendRequest('GET', 'api/v1/info');
    }

    /**
     * Nombre maximum de SMS par message autorisé pour la structure de la clé d'API, à passer à
     * « maxSegments » de Sms. Vaut 1 face à une version de LsMessage qui ne l'annonce pas (avant 1.4.0).
     *
     * @throws LsMessageException
     */
    public function maxSmsPerMessage(): int
    {
        $messageLimit = $this->info()['messageLimit'] ?? null;
        $maxSms = is_array($messageLimit) ? $messageLimit['maxSms'] ?? null : null;

        if (!is_int($maxSms)) {
            return 1;
        }

        return max(1, min($maxSms, Sms::MAX_SMS_PER_MESSAGE));
    }

    /**
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function sendOne(Sms $sms): array
    {
        return $this->sendRequest('POST', 'api/v1/send', $sms);
    }

    /**
     * Send multiple message from the same sender
     * @param list<Sms> $smsArray
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function sendMultiple(array $smsArray): array
    {
        $this->isInit();
        if (!count($smsArray)) {
            throw new LsMessageException('empty sms array', 400);
        }
        $data = [
            'name' => $smsArray[0]->getName(),
            'sender' => $smsArray[0]->getSender(),
            'messages' => [],
        ];
        if ($smsArray[0]->getService() !== null) {
            $data['service'] = $smsArray[0]->getService();
        }
        foreach ($smsArray as $sms) {
            $data['messages'][] = ['content' => $sms->getContent(), 'phone' => $sms->getPhone()];
        }

        return $this->sendRequest('POST', 'api/v1/send-bulk', $data);
    }

    /**
     * Statistiques d'envoi du produit de la clé d'API (permission « statistics:read:product »).
     *
     * @param string|null $from début de période (AAAA-MM)
     * @param string|null $to fin de période (AAAA-MM)
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function statistics(?string $from = null, ?string $to = null): array
    {
        return $this->sendRequest('GET', 'api/v1/statistics' . self::query(['du' => $from, 'au' => $to]));
    }

    /**
     * Statistiques d'envoi de toute la structure de la clé d'API (permission « statistics:read:structure »).
     *
     * @param string|null $from début de période (AAAA-MM)
     * @param string|null $to fin de période (AAAA-MM)
     * @param string|null $origin « manual », « api » ou « p:<produit> »
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function structureStatistics(?string $from = null, ?string $to = null, ?string $origin = null): array
    {
        return $this->sendRequest(
            'GET',
            'api/v1/statistics/structure' . self::query(['du' => $from, 'au' => $to, 'origine' => $origin]),
        );
    }

    /**
     * Statistiques d'envoi des structures couvertes par une clé de groupe (permission « group:statistics:read »).
     *
     * @param string|null $from début de période (AAAA-MM)
     * @param string|null $to fin de période (AAAA-MM)
     * @param list<string> $structureIds identifiants des structures à retenir (toutes celles couvertes si vide)
     * @param string|null $origin « manual », « api » ou « p:<produit> »
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function groupStatistics(
        ?string $from = null,
        ?string $to = null,
        array $structureIds = [],
        ?string $origin = null,
    ): array {
        return $this->sendRequest('GET', 'api/v1/group/statistics' . self::query([
            'du' => $from,
            'au' => $to,
            'structure' => $structureIds === [] ? null : implode(',', $structureIds),
            'origine' => $origin,
        ]));
    }

    /**
     * Solde du groupe de la clé de groupe (permission « group:balance:read »).
     *
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function groupBalance(): array
    {
        return $this->sendRequest('GET', 'api/v1/group/balance');
    }

    /**
     * Solde de chacune des structures couvertes par la clé de groupe (permission « group:structures:balance:read »).
     *
     * @return array<mixed>
     * @throws LsMessageException
     */
    public function groupStructuresBalance(): array
    {
        return $this->sendRequest('GET', 'api/v1/group/structures/balance');
    }

    /**
     * @param array<string, string|null> $parameters
     */
    private static function query(array $parameters): string
    {
        $parameters = array_filter($parameters, static fn (?string $value): bool => $value !== null && $value !== '');

        return $parameters === [] ? '' : '?' . http_build_query($parameters, encoding_type: PHP_QUERY_RFC3986);
    }

    /**
     * @return array<mixed>
     * @throws LsMessageException
     */
    private function sendRequest(string $method, string $path, mixed $body = null): array
    {
        $this->isInit();
        $request = $this->requestFactory->createRequest($method, $this->url . '/' . $path)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey);

        if ($body !== null) {
            $request = $request->withHeader('Content-Type', 'application/json');
            try {
                $request->getBody()->write(json_encode($body, JSON_THROW_ON_ERROR));
            } catch (JsonException $e) {
                throw new LsMessageException('unable to encode request body : ' . $e->getMessage(), 400, $e);
            }
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new LsMessageException($e->getMessage(), $e->getCode(), $e);
        }

        $content = $response->getBody()->getContents();
        if ($response->getStatusCode() !== 200) {
            throw new LsMessageException($content, $response->getStatusCode());
        }

        try {
            $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new LsMessageException('invalid response : ' . $e->getMessage(), 500, $e);
        }
        if (!is_array($data)) {
            throw new LsMessageException('invalid response : JSON object expected', 500);
        }

        return $data;
    }

    /**
     * Longueur facturable du message, une fois les caractères remplacés : en places de l'alphabet GSM
     * (« € » et le retour à la ligne comptent double), ou en caractères Unicode si le message en contient un
     * que les SMS ne savent pas transmettre.
     */
    public static function countGsmCharacters(string $text): int
    {
        return SmsCounter::analyze($text)->characters;
    }

    /**
     * Nombre de SMS facturés pour ce message.
     */
    public static function countSegments(string $text): int
    {
        return SmsCounter::analyze($text)->segments;
    }
}
