# Load the Alpine CSP build from Loki_Components

- Date: 2026-12-11
- Status: Accepted

## Context
The module shipped its own copy of the Alpine.js CSP build (`view/frontend/web/js/alpine-csp.min.js`). This file is identical to `Loki_Components::js/alpine-csp.min.js`, which is available since `loki/magento2-components` 2.7.0, a version this module already requires. Two copies of the same third-party script must be updated separately and drift apart, which makes security updates of Alpine.js easy to miss.

## Decision
The template `view/frontend/templates/alpine-csp.phtml` loads `Loki_Components::js/alpine-csp.min.js`, and the local copy was removed.

## Consequences
- Backward compatibility: the static file `LokiCheckout_Csp/js/alpine-csp.min.js` no longer exists.
- Templates and layout: `view/frontend/templates/alpine-csp.phtml` changed its script URL. Theme overrides of this template that still point to `LokiCheckout_Csp::js/alpine-csp.min.js` break.
- Configuration, DB schema, DI, events, API: none.
- Behavior: Luma-based checkouts load the Alpine CSP build from the Loki_Components static path. CSP allowlists for the script path, if any, must allow that path.

## Upgrade notes
Update theme overrides of `LokiCheckout_Csp::alpine-csp.phtml` to load `Loki_Components::js/alpine-csp.min.js`, and redeploy static content.
