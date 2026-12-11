# Drop 'unsafe-hashes' from the checkout script-src

- Date: 2026-12-11
- Status: Accepted

## Context
`LokiCheckout\Csp\Plugin\EnableCspConfigPlugin` merged a `script-src` policy with `event_handlers` set to `1` into the checkout CSP configuration. Magento turns this into `'unsafe-hashes'`, which allows inline event handler attributes (like `onclick`) whose hash is listed. The Loki Checkout uses the Alpine CSP build and needs no inline event handlers, so this weakened the restrictive checkout policy for no reason.

## Decision
The merged `script-src` policy now sets `event_handlers` to `0`, so the checkout `script-src` no longer contains `'unsafe-hashes'`. The Playwright tests assert this on Luma and Hyvä.

## Consequences
- Backward compatibility: inline event handler attributes on the checkout page are blocked, also when their hash is registered.
- Configuration, DB schema, DI, events, API: the value of `event_handlers` in the policies for `csp/policies/storefront_checkout_index_index` (and `csp/policies/storefront` on the checkout with Magento 2.4.6) changed from `1` to `0`.
- Behavior: the checkout `script-src` header no longer contains `'unsafe-hashes'`.

## Upgrade notes
Replace inline event handler attributes in custom checkout templates with Alpine directives or event listeners in a nonced script.
