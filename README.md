# VediSMM PHP SDK

Official native PHP client for all 119 operations of the VediSMM user API v1. The package contains no administrative API.

[Русская версия](README.ru.md) · [API documentation](https://vedismm.ru/docs/api) · [Security policy](SECURITY.md)

## Requirements

- PHP 8.1–8.4
- Composer 2
- `ext-curl` and `ext-json`

## Install from the immutable GitHub release

Until the package is published on Packagist, register the official repository once and require the tagged version:

```bash
composer config repositories.vedismm-sdk vcs https://github.com/VediSMM/sdk-php
composer require vedismm/sdk:0.10.0
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use VediSMM\Client;
use VediSMM\Config;
use VediSMM\VediSMM;

$sdk = new VediSMM(new Client(new Config(
    accessToken: getenv('VEDISMM_TOKEN') ?: null,
)));

$me = $sdk->profile->getMe();
echo $me->data['data']['email'] . PHP_EOL;
```

The facade exposes `system`, `auth`, `profile`, `sessions`, `audit`, `personalTokens`, `preferences`, `networks`, `connections`, `accounts`, `groups`, `media`, `posts`, `jobs`, `calendar`, `analytics`, `trackingLinks`, `trackingAnalytics`, and `webhooks` services. Generic services accept an optional immutable `CallOptions`; focused tracking services add typed request arrays and responses.

## Tracking links and click analytics

```php
use VediSMM\Value\CallOptions;

$link = $sdk->trackingLinks()->create(
    ['destination_url' => 'https://example.com/article'],
    CallOptions::idempotent('article-v1'),
);

$summary = $sdk->trackingAnalytics()->summary([
    'from' => '2026-08-01',
    'to' => '2026-08-13',
]);
```

Destinations are immutable and there is no update method. The SDK sends URLs
unchanged; shortening, source attribution, and privacy-safe aggregation are
server responsibilities. Disable/archive calls use
`CallOptions::ifMatch($etag)`, and list helpers follow server cursors through
the existing `Paginator`.

## Safety defaults

- Bearer credentials are never persisted or included in string representations.
- Authenticated redirects are rejected instead of forwarding credentials to another origin.
- Retries are finite and limited to safe methods or requests with a stable idempotency key.
- Problem Details, rate limits, precondition failures, timeouts, transport failures, and decoding failures use distinct exceptions.
- Downloads can stream into a caller-owned sink; uploads accept streams or cURL multipart fields.
- Webhook verification signs the original bytes and supports an atomic replay store.

See the [English guide](docs/en/guide.md) and [API reference](docs/en/api-reference.md) for tracking settings, click analytics, pagination, ETags, media, jobs, and webhooks.

## Photo layout for VK community posts

For a regular VK community post with 2–10 photos and no other media, send `vk_photo_layout` alongside `media_ids`. Use `"grid"` for a grid or `"carousel"` for the default carousel. Omit the field on PATCH to keep the saved choice. This setting has no effect on stories, personal pages or other networks.

## Photos in a VK first comment

Upload JPEG or PNG images with the media upload operation. Pass up to ten media IDs in `first_comment_media_ids` in the JSON body for creating or updating a draft. Use `media_ids` for the post body. Select at least one VK wall destination with native photo upload available and optionally set `first_comment`. VK may process photos during upload. Other eligible destinations receive the text comment. For an update, an empty list clears the images and omission preserves them.

To retain original bytes and metadata in VediSMM storage, set the text multipart field `preserve_original` to `true`.

In `CallOptions::multipart`, include `"preserve_original" => "true"` alongside the `CURLFile`.

## Agency clients

The agency service exposes `listAgencyClients`, `inviteAgencyClient` and `revokeAgencyClient` using `agency:read` / `agency:write`. Clients confirm invitations in the web dashboard.

## Share a VK community post to stories

Send `{"account_ids":[42],"content":"News","vk_story":true}` to `POST /posts/constraints` before creating a draft. Replace 42 with a connected VK community account ID. The same optional top-level boolean works for creating or updating a post and for plugin drafts. It defaults to false. On PATCH, omit it to preserve the choice or send false to clear it. Review `options.vk_story` on a post and `vk_story` in preflight before confirming.

After each successful community wall post, a separate story links to that post. It uses the first photo or MP4 attachment, or a text card if there is no media. This includes scheduled posts. Check the story separately if it fails. Do not republish the wall post. Personal pages and standalone stories are excluded.

Use `comments_disabled_for` with `["vk","ok"]` to close comments on selected networks. Omit the first comment there. For a VK carousel, `vk_photo_crops` takes one rectangle per selected photo, for example `[{"media_id":31,"x":0,"y":0,"width":10000,"height":8000}]`. Coordinates start at the top left, in ten-thousandths of each original dimension. Send [] on PATCH to reset either list.

[All 119 operations, parameters, permissions and responses](https://vedismm.ru/docs/api) include VK post analytics and mobile activity, comments, thread details and replies.

## VK community message button

Send `"vk_message_button": true` at the top level of a constraint check or draft request. Connect a community via VK ID, enable its messages and attach 1–10 photos without video. The button opens the chat of the publishing community. Check `options.vk_message_button` in the post response and `vk_message_button` at preflight. Omit the field on PATCH to keep the choice or send `false` to disable it. Obtain fresh approval after changes.

## Request limits

Authenticated requests send `sdk-php` in `X-VediSMM-Client`. API, MCP, SDK and plugin requests share a per-user quota. On HTTP 429, wait for the number of seconds in `Retry-After`. Check usage in the [dashboard](https://vedismm.ru/app/api).

## Audience report

Use `getAnalyticsAudienceReport` under analytics with `analytics:read`. Example request `GET /api/v1/analytics/audience-report?days=30&limit=20&page=1`. Optionally filter by `network` and `account_id`. Read today's UTC totals from `data.overview` and `groups`, latest account readings from `rows` and 7, 30 or 90 days of history including both boundaries from `series`. While `has_more` is true, increment `page` for more accounts. Never sum page summaries. `null` means unavailable. Changes over 1, 7 and 30 days compare objects measured on both dates.

Use `/analytics/audience-report` for integrations. The `/mobile/audience` endpoint requires a mobile app session.
