<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Service;

/**
 * Detects bot/spam submissions using three signals:
 *  - honeypot field that humans never see/fill
 *  - time-token: minimum 3 s elapsed between page render and submit (humans take longer)
 *                maximum 6 h elapsed (stale forms / replay attacks)
 *  - JS token: a constant populated by JS on connect; missing means JS-disabled bot
 *
 * Pure logic — no framework, entity or presentation coupling. The expected JS
 * token is passed in by the caller so each form can declare its own constant.
 *
 * Proven in production since 2024 (originally Tmi\Form\…\ContactType::detectSpam).
 */
final class SpamGuard
{
    private const int MIN_ELAPSED_SECONDS = 3;
    private const int MAX_ELAPSED_SECONDS = 6 * 60 * 60;   // 6 hours

    /**
     * Inspect submission signals and return a reason string if spam is detected,
     * or null if the submission looks human.
     *
     * @return 'honeypot'|'too_fast'|'too_slow'|'no_js'|null
     */
    public function detect(string $honeypot, string $loadedAt, string $jsToken, string $expectedJsToken): string|null
    {
        if ('' !== $honeypot) {
            return 'honeypot';
        }

        $loadedAtInt = (int) $loadedAt;
        if ($loadedAtInt <= 0) {
            return 'no_js';
        }

        $delta = time() - $loadedAtInt;
        if ($delta < self::MIN_ELAPSED_SECONDS) {
            return 'too_fast';
        }
        if ($delta > self::MAX_ELAPSED_SECONDS) {
            return 'too_slow';
        }

        if ($expectedJsToken !== $jsToken) {
            return 'no_js';
        }

        return null;
    }
}
