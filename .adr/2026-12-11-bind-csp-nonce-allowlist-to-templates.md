# Bind the CSP nonce allowlist to block templates

- Date: 2026-12-11
- Status: Accepted

## Context
`LokiCheckout\Csp\Plugin\AddCspInlineScripts` adds a valid CSP nonce to every inline script in the output of an allowlisted block on the Loki Checkout page. Blocks were trusted by their layout name only. Any module or theme can change the template of such a block (`<referenceBlock name="head.js" template="..."/>`) or add child blocks to it, and every script in that output then received a nonce. The `script-alpine-js` block renders all of its child blocks, which other modules extend. A script injection in any of these templates would therefore bypass the restrictive checkout CSP. The allowlist also contained two names (`head.intersection-observer-polyfill`, `mobile-safari-bug-workaround`) that no current block uses.

## Decision
The allowlist maps each block name to the Hyvä templates it is expected to render. A block only receives nonces when its template matches and when it has no child blocks. `script-alpine-js` was removed: its own template only loads Alpine via `src`, and its child that renders an inline script (`alpine-defer-rules`) registers its own nonce or hash through Hyvä. The two unused names were removed.

## Consequences
- Backward compatibility: themes that replaced the template of `head.js`, `head.hyva-scripts`, `init.external.scripts`, `form-submit.set-uenc`, `script-private-content` or `script-cookies`, or added children to them, no longer get nonces for those scripts from this module.
- Changed method signatures: none (private methods only).
- Configuration, DB schema, DI, events, API: none.
- Behavior: inline scripts added as children of `script-alpine-js` are no longer authorized by this module.

## Upgrade notes
Custom templates or child blocks that render inline scripts on the checkout page must authorize them themselves, for instance with Hyvä's `$hyvaCsp->registerInlineScript()`.
