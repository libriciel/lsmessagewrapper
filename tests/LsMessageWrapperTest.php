<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper\Test;

use Libriciel\LsMessageWrapper\LsMessageException;
use Libriciel\LsMessageWrapper\LsMessageWrapper;
use Libriciel\LsMessageWrapper\Sms;
use Libriciel\LsMessageWrapper\SmsCounter;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final class LsMessageWrapperTest extends TestCase
{
    private function mockResponse(int $statusCode, ?string $reasonPhrase = '', ?StreamInterface $body = null): ResponseInterface
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn($statusCode);
        $response->method('getReasonPhrase')->willReturn($reasonPhrase);
        $response->method('getBody')->willReturn($body);

        return $response;
    }

    private function mockBody(string $json): StreamInterface
    {
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('getContents')->willReturn($json);

        return $stream;
    }

    private function mockRequestFactory(): RequestFactoryInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('withHeader')->willReturnSelf();

        $request->method('getBody')->willReturn($this->createStub(StreamInterface::class));

        $factory = $this->createStub(RequestFactoryInterface::class);
        $factory->method('createRequest')->willReturn($request);

        return $factory;
    }

    /**
     * Fabrique qui relève l'URL et le corps de la dernière requête.
     *
     * @param array{method?: string, uri?: string, body?: string} $captured
     */
    private function mockCapturingRequestFactory(array &$captured): RequestFactoryInterface
    {
        $body = $this->createStub(StreamInterface::class);
        $body->method('write')->willReturnCallback(static function (string $data) use (&$captured): int {
            $captured['body'] = ($captured['body'] ?? '') . $data;

            return strlen($data);
        });

        $request = $this->createStub(RequestInterface::class);
        $request->method('withHeader')->willReturnSelf();
        $request->method('getBody')->willReturn($body);

        $factory = $this->createStub(RequestFactoryInterface::class);
        $factory->method('createRequest')->willReturnCallback(
            static function (string $method, mixed $uri) use (&$captured, $request): RequestInterface {
                $captured['method'] = $method;
                $captured['uri'] = is_string($uri) ? $uri : '';

                return $request;
            }
        );

        return $factory;
    }

    /**
     * @param array{method?: string, uri?: string, body?: string} $captured
     */
    private function capturingWrapper(array &$captured, string $json = '{"success":true}'): LsMessageWrapper
    {
        $msgWrapper = new LsMessageWrapper(
            $this->mockClient($this->mockResponse(200, '', $this->mockBody($json))),
            $this->mockCapturingRequestFactory($captured),
        );
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        return $msgWrapper;
    }

    private function mockClient(
        ?ResponseInterface $response,
        ?ClientExceptionInterface $exception = null,
    ): ClientInterface {
        $client = $this->createStub(ClientInterface::class);
        if (!$exception) {
            $client->method('sendRequest')->willReturn($response);
        } else {
            $client->method('sendRequest')->willThrowException($exception);
        }

        return $client;
    }

    public function testSetUrl(): void
    {
        $this->expectNotToPerformAssertions();

        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://testurl.fr');
    }

    public function testSetUrlRemovesTrailingSlash(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('withHeader')->willReturnSelf();

        $factory = $this->createMock(RequestFactoryInterface::class);
        $factory->expects($this->once())
            ->method('createRequest')
            ->with('GET', 'https://test.libriciel.fr/api/v1/info')
            ->willReturn($request);

        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $msgWrapper = new LsMessageWrapper($this->mockClient($response), $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr/');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $msgWrapper->info();
    }

    public function testSetUrlMalformed(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('malformed url : https required');
        $this->expectExceptionCode(400);
        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('testurl.fr');
    }

    public function testSetUrlHttpRefused(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('malformed url : https required');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('http://testurl.fr');
    }

    public function testSetApiKey(): void
    {
        $this->expectNotToPerformAssertions();

        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setApiKey('myapiKey');
    }

    public function testSetApiKeyMalformed(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('malformed apiKey : no whitespace allowed');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setApiKey('my apiKey');
    }

    public function testSetUrlWithTrailingNewline(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('malformed url : https required');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl("https://testurl.fr\n");
    }

    public function testSetApiKeyWithTrailingNewline(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('malformed apiKey : no whitespace allowed');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setApiKey("myapiKey\n");
    }

    public function testInfoMissingUrl(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('url must be set');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setApiKey('myapiKey');

        $msgWrapper->info();
    }

    public function testInfoMissingApiKey(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('apiKey must be set');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');

        $msgWrapper->info();
    }

    public function testInfoMissingUrlAndApiKey(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $factory = $this->createStub(RequestFactoryInterface::class);

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('url and apiKey must be set');
        $this->expectExceptionCode(400);

        $msgWrapper = new LsMessageWrapper($client, $factory);

        $msgWrapper->info();
    }

    public function testInfoWrongApiKey(): void
    {
        $factory = $this->mockRequestFactory();

        $response = $this->mockResponse(401, 'bad apKey', $this->mockBody('bad apKey'));
        $client = $this->mockClient($response);

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('bad apKey');
        $this->expectExceptionCode(401);

        $msgWrapper->info();
    }

    public function testInfo(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $content = $msgWrapper->info();
        $this->assertSame(['success' => true], $content);
    }

    public function testInfoClientException(): void
    {
        $clientException = $this->createStub(ClientExceptionInterface::class);
        $client = $this->mockClient(null, $clientException);

        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);

        $msgWrapper->info();
    }

    public function testInfoInvalidJsonResponse(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('not json'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('invalid response : Syntax error');
        $this->expectExceptionCode(500);

        $msgWrapper->info();
    }

    public function testInfoNonArrayJsonResponse(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('"ok"'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('invalid response : JSON object expected');
        $this->expectExceptionCode(500);

        $msgWrapper->info();
    }

    public function testSendOneInvalidUtf8Content(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $sms = new Sms('name', '0602030405', "contenu \xB1 invalide", 'sender');

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionMessage('unable to encode request body : Malformed UTF-8 characters, possibly incorrectly encoded');
        $this->expectExceptionCode(400);

        $msgWrapper->sendOne($sms);
    }

    public function testSendOne(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $sms = new Sms('name', '0602030405', 'content', 'sender');

        $msgWrapper = new LsMessageWrapper($client, $factory);

        $msgWrapper->setApiKey('123');
        $msgWrapper->setUrl('https://123.com');

        $content = $msgWrapper->sendOne($sms);
        $this->assertSame(['success' => true], $content);
    }

    public function testSendOneNotEnoughCredit(): void
    {
        $response = $this->mockResponse(402, 'not enough credit', $this->mockBody('not enough credit'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $sms = new Sms('name', '0602030405', 'content', 'sender');
        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setApiKey('123');
        $msgWrapper->setUrl('https://123.com');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(402);
        $this->expectExceptionMessage('not enough credit');
        $msgWrapper->sendOne($sms);
    }

    public function testSendOneClientException(): void
    {
        $clientException = $this->createStub(ClientExceptionInterface::class);
        $client = $this->mockClient(null, $clientException);

        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqcdcdcdc');

        $sms = new Sms('name', '0602030405', 'content', 'sender');

        $this->expectException(LsMessageException::class);

        $msgWrapper->sendOne($sms);
    }

    public function testSendMultiple(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $sms = new Sms('name', '0602030405', 'content', 'sender');

        $msgWrapper = new LsMessageWrapper($client, $factory);

        $msgWrapper->setApiKey('123');
        $msgWrapper->setUrl('https://123.com');

        $content = $msgWrapper->sendMultiple([$sms]);
        $this->assertSame(['success' => true], $content);
    }

    public function testSendMultipleEmptyArray(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();

        $msgWrapper = new LsMessageWrapper($client, $factory);

        $msgWrapper->setApiKey('123');
        $msgWrapper->setUrl('https://123.com');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('empty sms array');

        $msgWrapper->sendMultiple([]);
    }

    public function testCountGsmCharactersSimpleText(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();
        $msgWrapper = new LsMessageWrapper($client, $factory);

        $text = 'Bonjour';
        $count = $msgWrapper->countGsmCharacters($text);

        $this->assertSame(7, $count);
    }

    public function testCountGsmCharactersWithAccents(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();
        $msgWrapper = new LsMessageWrapper($client, $factory);

        // Supposons que 'é' soit remplacé par 'e' dans REMPLACEMENTS_CARACTERES
        // Exemple : ['é' => 'e', 'è' => 'e']
        $text = 'Café';
        $count = $msgWrapper->countGsmCharacters($text);

        $this->assertSame(4, $count);
    }

    public function testCountGsmCharactersWithDoubleCharacters(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();
        $msgWrapper = new LsMessageWrapper($client, $factory);

        $text = "Salut €\n";
        // "Salut" = 5 caractères + " " = 1 + "€" = 2 + "\n" = 2

        $count = $msgWrapper->countGsmCharacters($text);

        $this->assertSame(10, $count);
    }

    public function testCountGsmCharactersEmptyString(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();
        $msgWrapper = new LsMessageWrapper($client, $factory);

        $count = $msgWrapper->countGsmCharacters('');

        $this->assertSame(0, $count);
    }

    public function testCountGsmCharactersWithReplacementTable(): void
    {
        $response = $this->mockResponse(200, '', $this->mockBody('{"success":true}'));
        $client = $this->mockClient($response);
        $factory = $this->mockRequestFactory();
        $msgWrapper = new LsMessageWrapper($client, $factory);

        $count = $msgWrapper->countGsmCharacters('ça va');

        // "ça va" devient "ca va" → 5 caractères
        $this->assertSame(5, $count);
    }

    public function testSendOneWithService(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured);

        $msgWrapper->sendOne(new Sms('name', '0602030405', 'content', 'sender', 'Convocations'));

        $this->assertSame('POST', $captured['method'] ?? null);
        $this->assertSame('https://test.libriciel.fr/api/v1/send', $captured['uri'] ?? null);
        $this->assertSame(
            '{"name":"name","phone":"0602030405","content":"content","sender":"sender","service":"Convocations"}',
            $captured['body'] ?? null,
        );
    }

    public function testSendMultipleWithService(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured);

        $msgWrapper->sendMultiple([
            new Sms('name', '0602030405', 'un', 'sender', 'Convocations'),
            new Sms('name', '0602030406', 'deux', 'sender', 'Convocations'),
        ]);

        $this->assertSame('https://test.libriciel.fr/api/v1/send-bulk', $captured['uri'] ?? null);
        $this->assertSame(
            '{"name":"name","sender":"sender","messages":[{"content":"un","phone":"0602030405"},{"content":"deux","phone":"0602030406"}],"service":"Convocations"}',
            $captured['body'] ?? null,
        );
    }

    public function testSendMultipleWithoutService(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured);

        $msgWrapper->sendMultiple([new Sms('name', '0602030405', 'un', 'sender')]);

        $this->assertStringNotContainsString('service', $captured['body'] ?? '');
    }

    public function testStatistics(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured, '{"total":3}');

        $this->assertSame(['total' => 3], $msgWrapper->statistics('2026-01', '2026-06'));
        $this->assertSame('GET', $captured['method'] ?? null);
        $this->assertSame('https://test.libriciel.fr/api/v1/statistics?du=2026-01&au=2026-06', $captured['uri'] ?? null);
        $this->assertArrayNotHasKey('body', $captured);
    }

    public function testStatisticsWithoutPeriod(): void
    {
        $captured = [];
        $this->capturingWrapper($captured, '{}')->statistics();

        $this->assertSame('https://test.libriciel.fr/api/v1/statistics', $captured['uri'] ?? null);
    }

    public function testStructureStatistics(): void
    {
        $captured = [];
        $this->capturingWrapper($captured, '{}')->structureStatistics(from: '2026-01', origin: 'p:idelibre');

        $this->assertSame(
            'https://test.libriciel.fr/api/v1/statistics/structure?du=2026-01&origine=p%3Aidelibre',
            $captured['uri'] ?? null,
        );
    }

    public function testGroupStatistics(): void
    {
        $captured = [];
        $this->capturingWrapper($captured, '{}')->groupStatistics(
            structureIds: ['0195b4a1-0000-7000-8000-000000000001', '0195b4a1-0000-7000-8000-000000000002'],
            origin: 'manual',
        );

        $this->assertSame(
            'https://test.libriciel.fr/api/v1/group/statistics?structure=0195b4a1-0000-7000-8000-000000000001%2C0195b4a1-0000-7000-8000-000000000002&origine=manual',
            $captured['uri'] ?? null,
        );
    }

    public function testGroupBalance(): void
    {
        $captured = [];
        $this->assertSame(['balance' => 12], $this->capturingWrapper($captured, '{"balance":12}')->groupBalance());
        $this->assertSame('https://test.libriciel.fr/api/v1/group/balance', $captured['uri'] ?? null);
    }

    public function testGroupStructuresBalance(): void
    {
        $captured = [];
        $this->capturingWrapper($captured, '[]')->groupStructuresBalance();
        $this->assertSame('https://test.libriciel.fr/api/v1/group/structures/balance', $captured['uri'] ?? null);
    }

    public function testMissingScope(): void
    {
        $response = $this->mockResponse(403, '', $this->mockBody('{"message":"Missing scope: statistics:read:product"}'));
        $msgWrapper = new LsMessageWrapper($this->mockClient($response), $this->mockRequestFactory());
        $msgWrapper->setUrl('https://test.libriciel.fr');
        $msgWrapper->setApiKey('aqaqzszcdcdcdc');

        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage('statistics:read:product');

        $msgWrapper->statistics();
    }

    public function testCountGsmCharactersWithNewReplacements(): void
    {
        // ’ ” et Œ sont remplacés par LsMessage 1.4.0 : le message reste en GSM
        $this->assertSame(10, LsMessageWrapper::countGsmCharacters('L’Œuvre ”'));
        $this->assertSame(1, LsMessageWrapper::countSegments(str_repeat('’', 160)));
    }

    public function testCountGsmCharactersExtendedTable(): void
    {
        // Les caractères de la table d'extension GSM non remplacés comptent double
        $this->assertSame(2, LsMessageWrapper::countGsmCharacters('€'));
    }

    public function testCountUnicode(): void
    {
        // Une ellipse fait basculer le message en Unicode : 70 caractères par SMS, 67 concaténé
        $this->assertSame(1, LsMessageWrapper::countSegments(str_repeat('a', 69) . '…'));
        $this->assertSame(2, LsMessageWrapper::countSegments(str_repeat('a', 70) . '…'));
        // Un émoji occupe deux places
        $this->assertSame(2, LsMessageWrapper::countGsmCharacters('😀'));
    }

    public function testCountSegments(): void
    {
        $this->assertSame(1, LsMessageWrapper::countSegments(str_repeat('a', 160)));
        $this->assertSame(2, LsMessageWrapper::countSegments(str_repeat('a', 161)));
        $this->assertSame(2, LsMessageWrapper::countSegments(str_repeat('a', 306)));
        $this->assertSame(3, LsMessageWrapper::countSegments(str_repeat('a', 307)));
    }

    public function testInfoWithDestinationsAndMessageLimit(): void
    {
        $json = '{"balance":42,"name":"Libriciel",'
            . '"authorizedCountries":[{"code":"FR","dialCode":33,"label":"France"},{"code":"RE","dialCode":262,"label":"La Réunion"}],'
            . '"messageLimit":{"maxSms":3,"maxCharacters":459,"maxCharactersUnicode":201}}';
        $captured = [];
        $info = $this->capturingWrapper($captured, $json)->info();

        $this->assertSame('https://test.libriciel.fr/api/v1/info', $captured['uri'] ?? null);
        $countries = $info['authorizedCountries'] ?? null;
        $this->assertIsArray($countries);
        $this->assertSame(['code' => 'RE', 'dialCode' => 262, 'label' => 'La Réunion'], $countries[1] ?? null);
    }

    public function testMaxSmsPerMessage(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured, '{"balance":42,"name":"Libriciel","messageLimit":{"maxSms":3,"maxCharacters":459,"maxCharactersUnicode":201}}');

        $this->assertSame(3, $msgWrapper->maxSmsPerMessage());
    }

    public function testMaxSmsPerMessageBeforeLsMessage140(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured, '{"balance":10,"name":"Libriciel"}');

        $this->assertSame(1, $msgWrapper->maxSmsPerMessage());
    }

    public function testMaxSmsPerMessageIsBounded(): void
    {
        $captured = [];
        $msgWrapper = $this->capturingWrapper($captured, '{"messageLimit":{"maxSms":50}}');

        $this->assertSame(Sms::MAX_SMS_PER_MESSAGE, $msgWrapper->maxSmsPerMessage());
    }

    public function testCharactersForSegmentsMatchLsMessage(): void
    {
        // Valeurs annoncées par GET /api/v1/info de LsMessage 1.4.0
        $this->assertSame(1530, SmsCounter::charactersForSegments(10));
        $this->assertSame(670, SmsCounter::unicodeCharactersForSegments(10));
        $this->assertSame(459, SmsCounter::charactersForSegments(3));
        $this->assertSame(201, SmsCounter::unicodeCharactersForSegments(3));
        $this->assertSame(70, SmsCounter::unicodeCharactersForSegments(1));
    }
}
