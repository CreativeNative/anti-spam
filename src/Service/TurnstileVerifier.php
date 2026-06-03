<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Cloudflare Turnstile siteverify wrapper — framework-light, app-decoupled.
 *
 * Returns null on success, or a reason-string on any failure path. Defense-in-depth
 * alongside {@see SpamGuard} (which stays active — Turnstile catches what SpamGuard
 * cannot, and vice versa).
 *
 * The hostname allow-list is INJECTED ($allowedHostnames) rather than read from any
 * app-specific host registry, so the package carries no coupling to the consuming
 * application. Hostnames are compared after normalization (lowercase + trim + a
 * trailing `.local` strip for dev parity, e.g. `terra-mia.immo.local` ===
 * `terra-mia.immo`).
 *
 * Failure reason strings:
 *   - 'missing-token'         — empty $token, HTTP client NOT touched (short-circuit)
 *   - 'invalid-token'         — Cloudflare returned `success=false` (generic failure)
 *   - 'timeout-or-duplicate'  — Cloudflare returned `success=false` with `timeout-or-duplicate`
 *   - 'hostname-mismatch'     — `success=true` but hostname not in $allowedHostnames
 *   - 'action-mismatch'       — `success=true` but action != `$expectedAction`
 *   - 'network-error'         — `TransportException` / HTTP client failure (fail-closed)
 *
 * Implementation notes:
 *   - Sends an `idempotency_key` (UUID v4) per request so Cloudflare can safely
 *     re-verify the same token without returning `timeout-or-duplicate`.
 *   - Does NOT configure retry_failed on the scoped HttpClient: a retry would
 *     double fail-latency AND force a second UUID, defeating the idempotency contract.
 *
 * Not `final`: the consuming app subclasses this to bind its own host list / config,
 * and test fakes subclass it. Production code outside such wiring must treat it as a leaf.
 */
class TurnstileVerifier
{
    private const string SITEVERIFY_PATH = '/turnstile/v0/siteverify';

    /**
     * @param list<string> $allowedHostnames canonical hostnames the challenge may be solved on
     */
    public function __construct(
        private readonly HttpClientInterface $turnstileClient,
        private readonly string $secret,
        private readonly LoggerInterface $logger,
        private readonly array $allowedHostnames,
    ) {
    }

    /**
     * @return 'missing-token'|'invalid-token'|'timeout-or-duplicate'|'hostname-mismatch'|'action-mismatch'|'network-error'|null
     */
    public function verify(string $token, string $remoteIp, string $expectedAction): string|null
    {
        // Short-circuit BEFORE any HTTP call — empty token means the widget never
        // rendered / never solved. Must not consume an outbound request.
        if ('' === $token) {
            return 'missing-token';
        }

        try {
            $response = $this->turnstileClient->request('POST', self::SITEVERIFY_PATH, [
                'body' => [
                    'secret'          => $this->secret,
                    'response'        => $token,
                    'remoteip'        => $remoteIp,
                    'idempotency_key' => Uuid::v4()->toRfc4122(),
                ],
                'timeout' => 5,
            ]);
            $data = $response->toArray(throw: false);
        } catch (TransportException|HttpExceptionInterface $e) {
            $this->logger->warning('Turnstile network error', ['err' => $e->getMessage()]);

            return 'network-error';
        }

        if (true !== ($data['success'] ?? false)) {
            $errorCodes = (array) ($data['error-codes'] ?? []);
            // Log every Cloudflare-side failure with error_codes context so log
            // aggregation can group on reason without re-parsing message text.
            $this->logger->info('Turnstile verification failed', [
                'error_codes' => $errorCodes,
            ]);

            if (in_array('timeout-or-duplicate', $errorCodes, true)) {
                return 'timeout-or-duplicate';
            }

            return 'invalid-token';
        }

        $rawHost  = $data['hostname'] ?? '';
        $hostname = is_string($rawHost) ? $rawHost : '';
        if (!$this->isKnownHost($hostname)) {
            return 'hostname-mismatch';
        }

        $rawAction = $data['action'] ?? '';
        $action    = is_string($rawAction) ? $rawAction : '';
        if ($action !== $expectedAction) {
            return 'action-mismatch';
        }

        return null;
    }

    /**
     * Hostname allow-list check. Compares the Cloudflare-reported `hostname`
     * (normalized) against every injected canonical host (also normalized).
     */
    private function isKnownHost(string $host): bool
    {
        $normalized = self::normalizeHost($host);
        if ('' === $normalized) {
            return false;
        }

        foreach ($this->allowedHostnames as $allowed) {
            if ($normalized === self::normalizeHost($allowed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lowercase, trim, and strip a trailing `.local` (dev parity). A real public
     * host never ends in `.local` (RFC 6762), so the strip is harmless in production.
     */
    private static function normalizeHost(string $host): string
    {
        $normalized = strtolower(trim($host));

        return (string) preg_replace('/\.local$/', '', $normalized);
    }
}
