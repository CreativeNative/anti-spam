<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Tests\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Tmi\AntiSpam\Service\TurnstileVerifier;

/**
 * Unit contract for the decoupled Cloudflare Turnstile verifier.
 *
 * The hostname allow-list is injected (no app-host registry), so these tests pass
 * an explicit list and assert the reason-code mapping + hostname normalization.
 */
#[CoversClass(TurnstileVerifier::class)]
final class TurnstileVerifierTest extends TestCase
{
    private const string SECRET          = '1x0000000000000000000000000000000AA';
    private const string ACTION          = 'newsletter';
    private const string IP              = '203.0.113.42';
    private const array ALLOWED          = ['terra-mia.immo', 'ferienhaussizilien.de'];

    public function testSuccessReturnsNull(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => true, 'hostname' => 'terra-mia.immo', 'action' => self::ACTION]));

        self::assertNull($verifier->verify('valid', self::IP, self::ACTION));
    }

    public function testEmptyTokenShortCircuits(): void
    {
        $client   = new MockHttpClient([]);
        $verifier = $this->makeVerifier($client);

        self::assertSame('missing-token', $verifier->verify('', self::IP, self::ACTION));
        self::assertSame(0, $client->getRequestsCount());
    }

    public function testInvalidToken(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => false, 'error-codes' => ['invalid-input-response']]));

        self::assertSame('invalid-token', $verifier->verify('garbage', self::IP, self::ACTION));
    }

    public function testTimeoutOrDuplicate(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => false, 'error-codes' => ['timeout-or-duplicate']]));

        self::assertSame('timeout-or-duplicate', $verifier->verify('replayed', self::IP, self::ACTION));
    }

    public function testHostnameMismatch(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => true, 'hostname' => 'evil.example.com', 'action' => self::ACTION]));

        self::assertSame('hostname-mismatch', $verifier->verify('valid', self::IP, self::ACTION));
    }

    public function testActionMismatch(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => true, 'hostname' => 'terra-mia.immo', 'action' => 'contact']));

        self::assertSame('action-mismatch', $verifier->verify('valid', self::IP, self::ACTION));
    }

    public function testNetworkErrorFailsClosed(): void
    {
        $client = new MockHttpClient(static function (): never {
            throw new TransportException('connection refused');
        });
        $logger   = new CapturingLogger();
        $verifier = $this->makeVerifier($client, $logger);

        self::assertSame('network-error', $verifier->verify('valid', self::IP, self::ACTION));
        self::assertNotEmpty($logger->byLevel('warning'));
    }

    public function testInjectedCrossHostAccepted(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => true, 'hostname' => 'ferienhaussizilien.de', 'action' => self::ACTION]));

        self::assertNull($verifier->verify('svr', self::IP, self::ACTION));
    }

    public function testDotLocalSuffixStripped(): void
    {
        $verifier = $this->makeVerifier($this->jsonClient(['success' => true, 'hostname' => 'terra-mia.immo.local', 'action' => self::ACTION]));

        self::assertNull($verifier->verify('dev', self::IP, self::ACTION));
    }

    public function testIdempotencyKeyIncluded(): void
    {
        $body   = null;
        $client = new MockHttpClient(function (string $method, string $url, array $options) use (&$body): MockResponse {
            $body = $options['body'] ?? '';

            return new MockResponse((string) json_encode(['success' => true, 'hostname' => 'terra-mia.immo', 'action' => self::ACTION]));
        });
        $this->makeVerifier($client)->verify('valid', self::IP, self::ACTION);

        $serialized = is_array($body) ? http_build_query($body) : (is_string($body) ? $body : '');
        self::assertMatchesRegularExpression('/idempotency_key=[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/', $serialized);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonClient(array $payload): MockHttpClient
    {
        return new MockHttpClient([new MockResponse((string) json_encode($payload))]);
    }

    private function makeVerifier(HttpClientInterface $http, LoggerInterface|null $logger = null): TurnstileVerifier
    {
        return new TurnstileVerifier($http, self::SECRET, $logger ?? new CapturingLogger(), self::ALLOWED);
    }
}

/**
 * Minimal in-memory PSR-3 logger captor.
 *
 * @internal
 */
final class CapturingLogger extends AbstractLogger
{
    /** @var list<array{level: string, message: string, context: array<array-key, mixed>}> */
    public array $records = [];

    /**
     * @param array<array-key, mixed> $context
     */
    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $this->records[] = [
            'level'   => is_string($level) ? $level : (string) (is_scalar($level) ? $level : ''),
            'message' => (string) $message,
            'context' => $context,
        ];
    }

    /**
     * @return list<array{level: string, message: string, context: array<array-key, mixed>}>
     */
    public function byLevel(string $level): array
    {
        return array_values(array_filter($this->records, static fn (array $r): bool => $r['level'] === $level));
    }
}
