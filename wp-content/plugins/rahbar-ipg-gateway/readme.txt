=== Rahbar IPG Gateway ===
Contributors: rahbar
Tags: woocommerce, payment-gateway, ipg
Requires at least: 6.5
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A configurable hosted-payment gateway for WooCommerce with server-side token and verification requests.

== Description ==

Rahbar IPG Gateway implements the token, redirect, callback and server-side verification flow for JSON-based hosted payment gateways.

Security-sensitive settings are validated before the gateway becomes available. Production endpoints must use HTTPS, verification fails closed, response reference IDs must be unique, and request/response bodies are never written to WooCommerce logs.

== Configuration ==

1. Configure the merchant credential, token endpoint, payment URL and verification endpoint.
2. Configure JSON templates and response paths according to the IPG documentation.
3. Ensure the verification response contains a unique transaction/reference ID.
4. Configure the optional amount and currency response paths whenever the IPG returns those fields.
5. Enable the gateway only after WooCommerce reports no validation errors.

Supported token-request placeholders:

`{merchant}`, `{amount}`, `{currency}`, `{callback}`, `{description}`, `{order_id}`

Supported verification placeholders:

`{merchant}`, `{amount}`, `{currency}`, `{token}`, `{order_id}`

== Security ==

Production requests require HTTPS and use WordPress safe HTTP validation. HTTP development endpoints can only be enabled outside the production environment by defining `RAHBAR_IPG_ALLOW_INSECURE_REQUESTS` as `true` in `wp-config.php`.

Do not enable insecure requests on a public or production site.

After upgrading from 1.0.0, start a new payment attempt for any still-pending transaction created by the older version. Version 1.1.0 records the original order currency as part of verification and intentionally refuses to auto-confirm older attempts that do not contain this value.

== Changelog ==

= 1.1.0 =

* Added fail-closed verification and mandatory unique transaction references.
* Added safe HTTPS-only HTTP requests with SSRF protections and response-size limits.
* Added callback locking, transaction replay protection and payment-method checks.
* Removed sensitive request, response and token values from logs and order notes.
* Added settings validation, HPOS-safe order access and Checkout Block support.

= 1.0.0 =

* Initial release.
