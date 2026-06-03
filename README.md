# tmi/anti-spam

Framework-light, presentation-free anti-spam primitives for Symfony forms.

Three cheap, JS-and-bot-resistant signals, no CAPTCHA, no third party:

- **Honeypot** — a hidden `website` field a human never fills.
- **Timestamp** — `_loaded_at` (unix seconds, set by JS on page load). Submissions
  faster than 3 s or older than 6 h are rejected.
- **JS token** — `_js_token`, set by JS on first user interaction to the form's
  expected constant. A missing/mismatched token means JS never ran (bot).

Carries **no** entities, templates, translations or routes — pure logic + one
form-type extension + one Stimulus controller. Detachable by design.

## Install

```bash
composer require tmi/anti-spam
```

Register the bundle (Symfony Flex does this automatically):

```php
// config/bundles.php
return [
    // ...
    Tmi\AntiSpam\TmiAntiSpamBundle::class => ['all' => true],
];
```

## Usage

### 1. Add the honeypot fields to a form

```php
public function configureOptions(OptionsResolver $resolver): void
{
    $resolver->setDefaults([
        'data_class' => MyRequest::class,
        'honeypot'   => true, // injects website / _loaded_at / _js_token (mapped:false)
    ]);
}
```

### 2. Wire the JS (Stimulus)

```twig
<form data-controller="antispam"
      data-antispam-timestamp-field-value="{{ field_name('_loaded_at') }}"
      data-antispam-token-field-value="{{ field_name('_js_token') }}"
      data-antispam-token-value="{{ constant('App\\Form\\MyType::JS_TOKEN') }}">
```

Copy `assets/controllers/antispam_controller.js` into your app's
`assets/controllers/` (or register the package's UX assets).

### 3. Check on submit

```php
use Tmi\AntiSpam\HoneypotFields;
use Tmi\AntiSpam\Service\SpamGuard;

$reason = $spamGuard->detect(
    (string) $form->get(HoneypotFields::WEBSITE)->getData(),
    (string) $form->get(HoneypotFields::LOADED_AT)->getData(),
    (string) $form->get(HoneypotFields::JS_TOKEN)->getData(),
    MyType::JS_TOKEN,
);

if (null !== $reason) {
    // silently drop — no flash, no persistence
}
```

Pair it with a Symfony `rate_limiter` on the submit endpoint for layered defence.

## License

MIT.
