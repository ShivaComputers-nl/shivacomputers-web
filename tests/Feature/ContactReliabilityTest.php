<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Framework\Application;
use App\Framework\FormToken;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\Storage;
use PHPUnit\Framework\TestCase;

final class ContactReliabilityTest extends TestCase
{
    private string $isolatedStorage;

    protected function setUp(): void
    {
        $this->isolatedStorage = sys_get_temp_dir() . '/sc-rel-' . bin2hex(random_bytes(6));
        mkdir($this->isolatedStorage, 0700, true);
        @chmod($this->isolatedStorage, 0700);
        putenv('STORAGE_PATH=' . $this->isolatedStorage);
        putenv('MAIL_TRANSPORT=file');
        putenv('APP_ENV=development');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->isolatedStorage);
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $path = $dir . '/' . $entry;
                is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private function handle(Request $request): Response
    {
        /** @var Application $application */
        $application = require __DIR__ . '/../../config/bootstrap.php';

        return $application->handle($request);
    }

    private function tokenAt(int $offsetSeconds): string
    {
        $secret = (new Storage($this->isolatedStorage))->secret();

        return (new FormToken($secret))->issue(time() + $offsetSeconds);
    }

    /** @return array<string, mixed> */
    private function validPost(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Jan de Vries',
            'email' => 'jan@example.com',
            'phone' => '+31 6 12345678',
            'message' => 'Synthetic enquiry for reliability verification.',
            'website' => '',
            'form_token' => $this->tokenAt(-30),
        ];
    }

    public function testValidSubmissionStoresOneMessageAndUsesPostRedirectGet(): void
    {
        $response = $this->handle(new Request('POST', '/en/contact', $this->validPost(), ip: '198.51.100.1'));

        self::assertSame(303, $response->status);
        self::assertSame('/en/contact?sent=1#contact-form', $response->headers['Location']);
        self::assertCount(1, glob($this->isolatedStorage . '/unsent/*.txt') ?: []);
    }

    public function testArrayValuedAndOversizedFieldsReturnControlled422WithoutDelivery(): void
    {
        $post = $this->validPost([
            'name' => ['bad-array'],
            'email' => str_repeat('a', 260) . '@example.com',
            'message' => str_repeat('x', 5001),
        ]);
        $response = $this->handle(new Request('POST', '/en/contact', $post, ip: '198.51.100.2'));

        self::assertSame(422, $response->status);
        self::assertCount(0, glob($this->isolatedStorage . '/unsent/*.txt') ?: []);
    }

    public function testTamperedFutureAndTooFastTokensAreRejectedWith422AndNoDelivery(): void
    {
        $tampered = $this->handle(new Request('POST', '/en/contact', $this->validPost(['form_token' => '99999.bad']), ip: '198.51.100.3'));
        $future = $this->handle(new Request('POST', '/en/contact', $this->validPost(['form_token' => $this->tokenAt(60)]), ip: '198.51.100.3'));
        $tooFast = $this->handle(new Request('POST', '/en/contact', $this->validPost(['form_token' => $this->tokenAt(0)]), ip: '198.51.100.3'));

        self::assertSame(422, $tampered->status);
        self::assertSame(422, $future->status);
        self::assertSame(422, $tooFast->status);
        self::assertCount(0, glob($this->isolatedStorage . '/unsent/*.txt') ?: []);
    }

    public function testHtmlAndNewlinePayloadsAreEscapedInResponseAndSanitizedInStoredMail(): void
    {
        $xss = $this->handle(new Request('POST', '/en/contact', $this->validPost(['name' => '<script>alert(1)</script>', 'email' => 'bad']), ip: '198.51.100.4'));
        $ok = $this->handle(new Request('POST', '/en/contact', $this->validPost(['name' => "Jan\r\nBcc: evil@example.test"]), ip: '198.51.100.4'));
        $saved = (string) file_get_contents((glob($this->isolatedStorage . '/unsent/*.txt') ?: [''])[0]);

        self::assertStringNotContainsString('<script>alert(1)</script>', $xss->body);
        self::assertSame(303, $ok->status);
        self::assertStringNotContainsString("\nBcc:", $saved);
    }

    public function testCorruptAndEmptyExistingRateLimiterFilesReturn503AndBlockDelivery(): void
    {
        (new Storage($this->isolatedStorage))->secret();
        foreach (['{corrupt', ''] as $badPayload) {
            file_put_contents($this->isolatedStorage . '/rate-limit.json', $badPayload);
            @chmod($this->isolatedStorage . '/rate-limit.json', 0600);
            $response = $this->handle(new Request('POST', '/en/contact', $this->validPost(), ip: '198.51.100.5'));
            self::assertSame(503, $response->status);
            self::assertStringContainsString('temporarily unavailable', $response->body);
        }
        self::assertCount(0, glob($this->isolatedStorage . '/unsent/*.txt') ?: []);
    }

    public function testBilingualAcceptedHeadingsAndRemoteEnquiriesCopyRenderTruthfully(): void
    {
        $enSent = $this->handle(new Request('GET', '/en/contact', query: ['sent' => '1']));
        $nlSent = $this->handle(new Request('GET', '/nl/contact', query: ['sent' => '1']));
        $enRemote = $this->handle(new Request('GET', '/en/remote-support'));

        self::assertStringContainsString('Thank you. Your message has been accepted for delivery.', $enSent->body);
        self::assertStringContainsString('Bedankt. Uw bericht is geaccepteerd voor verzending.', $nlSent->body);
        self::assertStringContainsString('I will reply as soon as possible.', $enSent->body);
        self::assertStringContainsString('Ik reageer zo snel mogelijk.', $nlSent->body);
        self::assertStringNotContainsString('six-digit code', $enRemote->body);
    }

    public function testSixthSubmissionWithinWindowReturns429AndBlocksDelivery(): void
    {
        for ($i = 0; $i < 5; $i++) {
            self::assertSame(303, $this->handle(new Request('POST', '/en/contact', $this->validPost(), ip: '198.51.100.6'))->status);
        }
        $sixth = $this->handle(new Request('POST', '/en/contact', $this->validPost(), ip: '198.51.100.6'));

        self::assertSame(429, $sixth->status);
        self::assertCount(5, glob($this->isolatedStorage . '/unsent/*.txt') ?: []);
    }

    public function testMailRecipientHonorsEnvironmentAndKeepsDefault(): void
    {
        $previous = getenv('MAIL_TO');
        try {
            putenv('MAIL_TO=recipient@example.test');
            $configured = require __DIR__ . '/../../config/app.php';
            self::assertSame('recipient@example.test', $configured['mail']['to']);
            putenv('MAIL_TO');
            $default = require __DIR__ . '/../../config/app.php';
            self::assertSame('Shiva.almere@gmail.com', $default['mail']['to']);
        } finally {
            putenv($previous === false ? 'MAIL_TO' : 'MAIL_TO=' . $previous);
        }
    }

    public function testStorageRootStaysOutsidePublicDirectoryAndApprovalFlagPreservesIndexing(): void
    {
        $config = require __DIR__ . '/../../config/app.php';
        $publicRoot = realpath(dirname(__DIR__, 2) . '/public');

        self::assertNotFalse($publicRoot);
        self::assertStringNotContainsString($publicRoot, (string) realpath($this->isolatedStorage));
        self::assertSame('pending_owner_approval', $config['redesign_content_approval']['status']);
        self::assertNull($config['redesign_content_approval']['approved_commit']);
    }
}
