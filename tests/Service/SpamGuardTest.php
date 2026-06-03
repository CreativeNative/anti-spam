<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Tests\Service;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tmi\AntiSpam\Service\SpamGuard;

#[CoversClass(SpamGuard::class)]
final class SpamGuardTest extends TestCase
{
    private const string EXPECTED_TOKEN = 'svr_iq_test_v1';

    public function testHoneypotFilledReturnsHoneypot(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: 'I am a bot',
            loadedAt: (string) (time() - 10),
            jsToken: self::EXPECTED_TOKEN,
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertSame('honeypot', $reason);
    }

    public function testTooFastReturnsTooFast(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: '',
            loadedAt: (string) (time() - 1),       // 1 s elapsed → below 3 s minimum
            jsToken: self::EXPECTED_TOKEN,
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertSame('too_fast', $reason);
    }

    public function testTooSlowReturnsTooSlow(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: '',
            loadedAt: (string) (time() - 7 * 60 * 60),   // 7 h elapsed → above 6 h max
            jsToken: self::EXPECTED_TOKEN,
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertSame('too_slow', $reason);
    }

    public function testMissingTimestampReturnsNoJs(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: '',
            loadedAt: '',                            // empty → cast to 0 → no_js
            jsToken: self::EXPECTED_TOKEN,
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertSame('no_js', $reason);
    }

    public function testMismatchedJsTokenReturnsNoJs(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: '',
            loadedAt: (string) (time() - 10),
            jsToken: 'wrong_token',
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertSame('no_js', $reason);
    }

    public function testValidSubmissionReturnsNull(): void
    {
        $guard  = new SpamGuard();
        $reason = $guard->detect(
            honeypot: '',
            loadedAt: (string) (time() - 10),
            jsToken: self::EXPECTED_TOKEN,
            expectedJsToken: self::EXPECTED_TOKEN,
        );
        self::assertNull($reason);
    }
}
