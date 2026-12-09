<?php

declare(strict_types=1);

namespace Libriciel\LsMessageWrapper\Test;

use Libriciel\LsMessageWrapper\LsMessageException;
use Libriciel\LsMessageWrapper\Sms;
use PHPUnit\Framework\TestCase;

final class SmsTest extends TestCase
{
    public function testNameEmpty(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le nom ne doit pas être vide.');

        new Sms('', '0602030405', 'ceci est le contenu', 'sender');
    }

    public function testNameTooLong(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('La longueur maximale du nom doit être inférieure à 255.');

        new Sms(
            'A while back I needed to count the amount of letters that a piece of text in an email template had (to avoid passing any character limits). Unfortunately, I could not think of a quick way to do so on my macbook and I therefore turned to the Internet. There were a couple of tools out there, but none of them met my standards and since I am a web designer I thought: why not do it myself and help others along the way? And... here is the result, hope it helps out!',
            '0602030405',
            'ceci est le contenu',
            'sender',
        );
    }

    public function testContentEmpty(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le message ne doit pas être vide.');

        new Sms('name', '0602030405', '', 'sender');
    }

    public function testContentTooLong(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le message ne doit pas dépasser 160 caractères, soit 1 SMS.');
        new Sms(
            'name',
            '0602030405',
            'A while back I needed to count the amount of letters that a piece of text in an email template had (to avoid passing any character limits). Unfortunately, I could not think of a quick way to do so on my macbook and I therefore turned to the Internet.',
            'sender',
        );
    }

    /**
     * @throws LsMessageException
     */
    public function testContentMaxLength(): void
    {
        $content = str_repeat('a', Sms::MAX_CHARACTERS_MESSAGE);
        $sms = new Sms('name', '0602030405', $content, 'sender');
        $this->assertSame($content, $sms->getContent());
    }

    public function testContentOneCharacterTooLong(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le message ne doit pas dépasser 160 caractères, soit 1 SMS.');

        new Sms('name', '0602030405', str_repeat('a', Sms::MAX_CHARACTERS_MESSAGE + 1), 'sender');
    }

    public function testSenderEmpty(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('L’expéditeur ne doit pas être vide.');

        new Sms('name', '0602030405', 'content', '');
    }

    public function testSenderTooShort(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('L’expéditeur ne doit pas être inférieur à 3 caractères.');
        new Sms('name', '0602030405', 'content', 'se');
    }

    public function testSenderTooLong(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('L’expéditeur ne doit pas dépasser 11 caractères.');
        new Sms('name', '0602030405', 'content', 'senderTooLong');
    }

    public function testSenderWithSpecialCharacters(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('L’expéditeur ne peut pas contenir de caractères spéciaux ni d’espace. Il doit être composé uniquement de lettres ou de caractères alphanumériques (lettres et chiffres).');

        new Sms('name', '0602030405', 'content', 'i-de!ibre');
    }

    public function testSenderWithSpecialCharactersSpace(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('L’expéditeur ne peut pas contenir de caractères spéciaux ni d’espace. Il doit être composé uniquement de lettres ou de caractères alphanumériques (lettres et chiffres).');

        new Sms('name', '0602030405', 'content', 'i deibre');
    }

    public function testSenderAcceptAlphaNumeric(): void
    {
        $sms = new Sms('name', '0602030405', 'content', '1Ide12');
        $this->assertSame('1Ide12', $sms->getSender());
    }

    public function testJsonSerialize(): void
    {
        $sms = new Sms('name', '0602030405', 'content', 'sender');
        $json = $sms->jsonSerialize();
        $this->assertSame('0602030405', $json['phone']);
    }

    public function testGetter(): void
    {
        $sms = new Sms('name', '0602030405', 'content', 'sender');
        $this->assertSame('name', $sms->getName());
        $this->assertSame('0602030405', $sms->getPhone());
        $this->assertSame('content', $sms->getContent());
        $this->assertSame('sender', $sms->getSender());
    }

    public function testServiceIsOptional(): void
    {
        $sms = new Sms('name', '0602030405', 'content', 'sender');
        $this->assertNull($sms->getService());
        $this->assertArrayNotHasKey('service', $sms->jsonSerialize());
    }

    public function testServiceIsSerializedAndCleaned(): void
    {
        $sms = new Sms('name', '0602030405', 'content', 'sender', '  Affaires   générales ');
        $this->assertSame('Affaires générales', $sms->getService());
        $this->assertSame('Affaires générales', $sms->jsonSerialize()['service'] ?? null);
    }

    public function testBlankServiceMeansNoService(): void
    {
        $sms = new Sms('name', '0602030405', 'content', 'sender', '   ');
        $this->assertNull($sms->getService());
    }

    public function testServiceWithoutLetter(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le service, s\'il est fourni, doit être un texte contenant au moins une lettre.');

        new Sms('name', '0602030405', 'content', 'sender', "' -");
    }

    public function testServiceWithForbiddenCharacters(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le service ne peut contenir que des lettres, espaces, apostrophes ou traits d’union.');

        new Sms('name', '0602030405', 'content', 'sender', 'Service 2');
    }

    public function testServiceTooLong(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('La longueur maximale du service est de 255 caractères.');

        new Sms('name', '0602030405', 'content', 'sender', str_repeat('é', 256));
    }

    public function testContentOnSeveralSms(): void
    {
        $content = str_repeat('a', 3 * Sms::MAX_CHARACTERS_CONCATENATED_SMS);
        $sms = new Sms('name', '0602030405', $content, 'sender', maxSegments: 3);
        $this->assertSame(3, $sms->countSegments());
        $this->assertSame(3, $sms->getMaxSegments());
    }

    public function testContentExceedsSegments(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le message ne doit pas dépasser 459 caractères, soit 3 SMS.');

        new Sms('name', '0602030405', str_repeat('a', 3 * Sms::MAX_CHARACTERS_CONCATENATED_SMS + 1), 'sender', maxSegments: 3);
    }

    public function testContentRefusedInUnicode(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le message ne doit pas dépasser 160 caractères, soit 1 SMS. Il contient des caractères que les SMS ne savent pas transmettre (« … »)');

        // 71 caractères : 1 SMS en GSM, 2 en Unicode à cause de l'ellipse
        new Sms('name', '0602030405', str_repeat('a', 70) . '…', 'sender');
    }

    public function testMaxSegmentsOutOfRange(): void
    {
        $this->expectException(LsMessageException::class);
        $this->expectExceptionCode(400);
        $this->expectExceptionMessage('Le nombre maximum de SMS par message doit être compris entre 1 et 10.');

        new Sms('name', '0602030405', 'content', 'sender', maxSegments: 11);
    }
}
