<?php

declare(strict_types=1);

namespace Tmi\AntiSpam;

/**
 * Canonical field names for the three anti-spam signals. Shared by the form-type
 * extension (which adds them) and any controller that reads them back to feed
 * {@see \Tmi\AntiSpam\Service\SpamGuard::detect()}.
 *
 * The JS controller populates LOADED_AT (unix timestamp on connect) and JS_TOKEN
 * (the form's expected token, set on first user interaction); WEBSITE is the
 * honeypot a human never sees.
 */
final class HoneypotFields
{
    public const string WEBSITE   = 'website';
    public const string LOADED_AT = '_loaded_at';
    public const string JS_TOKEN  = '_js_token';

    private function __construct()
    {
    }
}
