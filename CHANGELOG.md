# Changelog

## [0.9.1] - 2026-12-23

- Sync OpenAPI 1.17.1 and document VK community key verification, scoped drafts and workspace rate limits.

## [0.9.0] - 2026-12-20

- Add getAnalyticsAudienceReport for per-network and per-account audience totals, changes and history (analytics:read, OpenAPI 1.17.0).

## [0.8.1] - 2026-12-19

- The SDK identifies itself in authenticated requests. The operations manifest now matches OpenAPI 1.15.0.

## [0.8.0] - 2026-12-17

- Support the opt-in VK community message button via `vk_message_button` in OpenAPI 1.13.0.

## [0.7.0] - 2026-12-16

- Support optional linked VK community stories, comment controls and carousel photo crops.
- Sync all 117 OpenAPI 1.12.0 operations including VK analytics and four mobile endpoints.

## [0.6.0] - 2026-12-15

- Added optional `vk_photo_layout` for VK community posts in drafts, updates, constraint checks and plugin drafts. Omitting it on PATCH preserves the saved layout.
- Constraint checks and plugin drafts accept typed request arrays alongside the existing `CallOptions` form.
- Synchronized all 112 operations with OpenAPI 1.9.0.

## [0.5.0] - 2026-12-07

- Added agency client listing, invitation delivery and revocation.
- Adopted the canonical OpenAPI 1.8.0 contract with 112 operations.

All notable changes to this project are documented here. The project follows Semantic Versioning.

## [0.4.0] - 2026-12-06

- Sync the SDK operation catalog with VediSMM API contract 1.6.0.
- Document posting JPEG and PNG photo attachments to the first comment on a VK wall post.

## 0.3.0 — 2026-12-03

- Synchronized the public API operation catalog, including projects and agent publication operations.
- Added calendar readiness, CSV validation and commit, and recovery of individual skipped publication targets.

## [0.2.0] - 2026-08-15

- Added typed tracking-link creation, listing, reading, disabling, archiving, and cursor iteration without destination updates or client-side URL rewriting.
- Added six typed tracking-analytics endpoints plus cursor iterators for link, post, and source aggregates.
- Added canonical post `TrackingSettings` PHPDoc/documentation with disabled-by-default `shorten_links` and `add_source` flags.
- Synchronized the generated catalog to API contract 1.1.0: 94 operations, 11 tracking operations, and open generic protocol capabilities.

## [0.1.1] - 2026-07-20

- Authenticated calls now send the same in-memory credential through both `Authorization: Bearer` and the API's `X-API-Token` proxy fallback.
- `X-API-Token` is reserved and cannot be replaced through custom request headers.

## [0.1.0] - 2026-07-19

- Initial native PHP SDK for VediSMM user API v1.
- Complete 83-operation service surface for contract `1.0.0`.
- Safe cURL transport, typed errors, bounded retries, pagination, jobs, streaming, idempotency, and webhook verification.
- English/Russian documentation, executable example, package inspection, and PHP 8.1–8.4 CI.
