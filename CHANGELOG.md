# Changelog

All notable changes to `tmi/anti-spam`, newest first. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); the package follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Nothing changes for an application: the classes behave as in 1.0.0. The package gets the tests and
the checks it was missing.

### Added

- Tests for the form side: `HoneypotTypeExtension` (the option, the three fields, unmapped and not
  required, kept away from the Tab key, screen readers and browser autofill) and the field names
  in `HoneypotFields`, which templates and controllers of every consuming application spell out.
- A wiring test that boots a kernel with FrameworkBundle and this bundle only: the form factory
  adds the fields, the detector is autowired by its class name.
- PHPStan (level max, strict and deprecation rules, the stricter tier for packages) and
  PHP-CS-Fixer. Rules and settings come from the shared files under `.dev-kit/` (described in
  `.dev-kit/standards.md`), the same base the consuming applications use; `.dev-kit/` is not
  part of the dist archive.
- PHPUnit fails a run on a deprecation, a notice and unexpected output, next to warnings and
  risky tests.
- Composer scripts under the names the consuming projects use: `gate` (read-only: `cs-check`,
  `stan`, `test-fast`), `code-health` (the same with `cs-fix`), `test` (with coverage).
- CI runs on PHP 8.5 next to 8.4, and runs `composer gate` instead of PHPUnit alone.
- A 7-day release cooldown for the package's own dependency resolution
  (`config.policy.cooldown`).

### Changed

- `#[\Override]` on the overriding methods of `HoneypotTypeExtension` and `TmiAntiSpamBundle`; an
  invalid `@extends` tag removed. No change in behaviour.
- Development needs PHPUnit 12.5 or 13.

## [1.0.0] — 2026-06-03

First release: `SpamGuard`, `TurnstileVerifier`, `HoneypotTypeExtension`, `HoneypotFields`, the
bundle class and the Stimulus controller.

[Unreleased]: https://github.com/CreativeNative/anti-spam/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/CreativeNative/anti-spam/releases/tag/v1.0.0
