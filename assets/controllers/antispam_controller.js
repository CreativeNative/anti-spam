import { Controller } from '@hotwired/stimulus'

/**
 * tmi/anti-spam — Stimulus controller for the honeypot timestamp + JS token.
 *
 * Sets a load timestamp on connect and a JS-challenge token on first real user
 * interaction. Bots without JS set neither, so the server-side SpamGuard rejects
 * them ("no_js" / "too_fast").
 *
 * Usage:
 *   <form data-controller="antispam"
 *         data-antispam-timestamp-field-value="contact[_loaded_at]"
 *         data-antispam-token-field-value="contact[_js_token]"
 *         data-antispam-token-value="expected-token">
 */
export default class extends Controller {
    static values = {
        timestampField: String,
        tokenField: String,
        token: String,
    }

    connect() {
        // Set load timestamp immediately
        const tsInput = this.element.querySelector(`[name="${this.timestampFieldValue}"]`)
        if (tsInput) {
            tsInput.value = Math.floor(Date.now() / 1000).toString()
        }

        // Set JS token on first real user interaction (focus on any visible input)
        const inputs = this.element.querySelectorAll('input:not([type="hidden"]), textarea, select')
        const handler = () => {
            const tokenInput = this.element.querySelector(`[name="${this.tokenFieldValue}"]`)
            if (tokenInput) {
                tokenInput.value = this.tokenValue
            }
            inputs.forEach(el => el.removeEventListener('focus', handler))
        }
        inputs.forEach(el => el.addEventListener('focus', handler))
    }
}
