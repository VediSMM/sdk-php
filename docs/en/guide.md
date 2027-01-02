# VediSMM PHP SDK guide

## Configuration and authentication

`Config` defaults to `https://vedismm.ru/api/v1`. A custom URL must use HTTPS; plain HTTP is accepted only for `localhost`, `127.0.0.1`, or `::1`. It cannot contain credentials, a query, or a fragment.

Pass either a token string or a zero-argument callback. The callback is evaluated for each authenticated request and is useful for short-lived tokens. The SDK does not write credentials to disk. Do not log `CallOptions` or application-owned token callbacks.

Authenticated calls send the same in-memory credential through both
`Authorization: Bearer` and VediSMM's `X-API-Token` proxy fallback. The API
gives `Authorization` priority. Both headers are SDK-managed, cannot be
overridden through `CallOptions`, and must never be logged.

## Calling operations

Use named service methods for normal application code. Each one delegates to `Client::call()` and accepts `CallOptions`:

- `path` replaces `{parameters}` using RFC 3986 encoding;
- `query` supports scalar values and repeated arrays;
- `body` is encoded as JSON;
- `rawBody` accepts a string or readable stream;
- `multipart` accepts cURL multipart fields such as `new CURLFile(...)`;
- `idempotencyKey` sends `Idempotency-Key`;
- `ifMatch` sends a strong ETag through `If-Match`;
- `sink` streams the response to a caller-owned writable resource.

Unknown operations, missing/unused path parameters, invalid headers, unsafe base URLs, and malformed credentials fail before network I/O.

`CallOptions::idempotent($key)` and `CallOptions::ifMatch($etag)` are concise
factories for the two managed conditional headers. Validation and header
serialization remain in `Client`.

## Photo layout for VK community posts

For a regular VK community post with 2–10 photos and no other media, send `vk_photo_layout` alongside `media_ids`. Use `"grid"` for a grid or `"carousel"` for the default carousel. Omit the field on PATCH to keep the saved choice. This setting has no effect on stories, personal pages or other networks.

Use a connected community account ID and the IDs of two uploaded photos. The example checks the constraints and saves a draft without publishing it.

```php
use VediSMM\Helper\Idempotency;
use VediSMM\Value\CallOptions;

$photos = ['account_ids' => [42], 'media_ids' => [31, 32], 'vk_photo_layout' => 'grid'];
$sdk->posts->checkPostConstraints($photos);
$saved = $sdk->posts->createPostDraft($photos, CallOptions::idempotent(Idempotency::key()));
echo $saved->data['data']['options']['vk_photo_layout'];
```

Use `updatePostDraft` with the current ETag and `{"vk_photo_layout": "carousel"}` to switch back. For `createPluginPublicationDraft`, add `project_id` to the request. The saved post returns `data.options.vk_photo_layout`. Review `data.vk_photo_layout` in the response from `preflightPluginPublication` before approving the publication.

## Tracking links

Create a short link by sending the original destination unchanged. The SDK
does not parse, normalize, shorten, append UTM parameters to, or otherwise
rewrite the URL:

```php
$created = $sdk->trackingLinks()->create(
    ['destination_url' => 'https://example.com/article?id=7#details'],
    CallOptions::idempotent('article-7-v1'),
);
```

Use `list()` for one cursor page and `iterate()` for lazy traversal. Read a
single resource with `get()`. A destination cannot be updated: create a new
link for a different URL. `disable()` and `archive()` are the only lifecycle
mutations and require the latest strong ETag:

```php
$link = $sdk->trackingLinks()->get(42);
if ($link->etag !== null) {
    $sdk->trackingLinks()->disable(42, CallOptions::ifMatch($link->etag));
}
```

## Tracking analytics

The six endpoints are `summary()`, `timeseries()`, `links()`, `posts()`,
`sources()`, and `geo()`. All take an array with required `from` and `to` ISO
dates; `link_id`, `post_id`, and `network` are optional. The three list
resources also accept `limit`/`cursor` and expose `iterateLinks()`,
`iteratePosts()`, and `iterateSources()` helpers that preserve the complete
initial filter while following opaque cursors.

```php
$geo = $sdk->trackingAnalytics()->geo([
    'from' => '2026-08-01',
    'to' => '2026-08-13',
    'network' => 'vk',
]);
```

Geo results contain country aggregates and privacy-minimized city GeoJSON;
they never expose raw IP addresses. During a dark rollout the API may return a
normal `ApiException` with status `503` and `errorCode === 'feature_disabled'`.

## Tracking settings for posts

Post creation accepts nested `options.tracking` with both required booleans.
Both default to `false`. `add_source` is meaningful only when
`shorten_links` is `true`; the server applies both settings when it creates the
delivery snapshot and never changes the saved author content.

```php
$sdk->posts->createPostDraft(
    [
        'title' => 'Example',
        'content' => 'Read https://example.com/article',
        'options' => [
            'tracking' => [
                'shorten_links' => true,
                'add_source' => true,
            ],
        ],
    ],
    CallOptions::idempotent('post-draft-1'),
);
```

The same typed request form is available on `updatePostDraft()`; pass its `id`
and current ETag through the second `CallOptions` argument. The original
single-`CallOptions` form remains supported for compatibility.

## Errors and retries

Unsuccessful API responses raise `ApiException`. Catch `RateLimitException` for `429` and inspect `retryAfterMs`; catch `PreconditionFailedException` for `412`. `TimeoutException`, `TransportException`, `RedirectException`, and `DecodeException` are separate categories. API errors preserve `status`, `errorCode`, `detail`, validation `errors`, and `requestId` after redaction.

The retry budget defaults to two additional attempts. `429`, `502`, `503`, and `504`, plus transient transport failures, are retried only for `GET`, `PUT`, `DELETE`, or calls carrying a stable idempotency key. `Retry-After` is capped at 30 seconds. Stream bodies are not replayed unless the caller explicitly marks a multipart source replayable and guarantees that it can be read again.

## Pagination

`Paginator::iterate()` accepts a callback that fetches one `ApiResponse`. It yields `data` items lazily and forwards only the opaque `meta.next_cursor` returned by the API. Repeated cursors are rejected as loops.

## Optimistic concurrency

Persist the `etag` property returned by resource reads and pass it as `CallOptions(ifMatch: $etag)` for versioned updates/deletes. On `PreconditionFailedException`, read the resource again and decide whether to apply the change to the newer version.

## Media streaming

For multipart upload use `CallOptions(multipart: ['file' => new CURLFile($path)])`. For a raw readable stream use `rawBody`. For large downloads open a writable binary handle and pass it through `sink`; the SDK never closes caller-owned streams.

## Publication jobs

Commands such as `publishPost` return `202`. `JobWaiter::wait()` polls through a caller-provided callback, has a finite timeout, supports a cancellation callback, returns `succeeded`/`partially_succeeded`, and throws `JobFailedException` for `failed`/`cancelled`. It leaves no background work behind.

## Webhooks

Pass the original request bytes, `X-VediSMM-Timestamp`, and `X-VediSMM-Signature` (`v1=<64 lowercase hex chars>`) to `WebhookVerifier::verify()`. Verification uses HMAC-SHA256 and `hash_equals`, rejects stale timestamps, and can atomically claim an event ID through `ReplayStoreInterface`. A production replay store should use an atomic database insert or distributed `SET NX` primitive.


## Calendar readiness, CSV import, and publishing recovery

| Operation | SDK |
| --- | --- |
| Readiness | `$sdk->calendar->getCalendarReadiness` |
| Preview import | `$sdk->calendar->previewCalendarImport` |
| Commit import | `$sdk->calendar->commitCalendarImport` |
| Recover copy | `$sdk->jobs->recoverPostTarget` |

Fetch calendar readiness for the next seven days to see affected posts and the recommended reconnect action for each account. Look at the per-target status and recovery information when a post has multiple destinations. Successful and uncertain targets are excluded from the recovery workflow.

For CSV import, upload image files to private media first and supply a filename-to-media-ID map together with the CSV text. Inspect the preview rows and resolve blocking errors. To schedule the reviewed batch, submit the same input plus `preview_hash` and a fresh `Idempotency-Key`. A changed preview must be reviewed again. Save the key to replay the same submission after a network interruption.

Use the account connection workflow for authorized reconnection. Once repaired, submit the exact skipped `target_id` to the recovery operation. Include the optional post `version` to detect a stale selection. To recover at a later time, provide a future RFC 3339 `scheduled_at`. Check the returned publication job before treating delivery as complete. See the [REST documentation](https://vedismm.ru/docs/api).

## Share a VK community post to stories

Send `{"account_ids":[42],"content":"News","vk_story":true}` to `POST /posts/constraints` before creating a draft. Replace 42 with a connected VK community account ID. The same optional top-level boolean works for creating or updating a post and for plugin drafts. It defaults to false. On PATCH, omit it to preserve the choice or send false to clear it. Review `options.vk_story` on a post and `vk_story` in preflight before confirming.

After each successful community wall post, a separate story links to that post. It uses the first photo or MP4 attachment, or a text card if there is no media. This includes scheduled posts. Check the story separately if it fails. Do not republish the wall post. Personal pages and standalone stories are excluded.

Use `comments_disabled_for` with `["vk","ok"]` to close comments on selected networks. Omit the first comment there. For a VK carousel, `vk_photo_crops` takes one rectangle per selected photo, for example `[{"media_id":31,"x":0,"y":0,"width":10000,"height":8000}]`. Coordinates start at the top left, in ten-thousandths of each original dimension. Send [] on PATCH to reset either list.

[All 126 operations, parameters, permissions and responses](https://vedismm.ru/docs/api) include VK post analytics and mobile activity, comments, thread details and replies.

## VK community message button

Send `"vk_message_button": true` at the top level of a constraint check or draft request. Connect a community via VK ID, enable its messages and attach 1–10 photos without video. The button opens the chat of the publishing community. Check `options.vk_message_button` in the post response and `vk_message_button` at preflight. Omit the field on PATCH to keep the choice or send `false` to disable it. Obtain fresh approval after changes.

## Audience report

Use `getAnalyticsAudienceReport` under analytics with `analytics:read`. Example request `GET /api/v1/analytics/audience-report?days=30&limit=20&page=1`. Optionally filter by `network` and `account_id`. Read today's UTC totals from `data.overview` and `groups`, latest account readings from `rows` and 7, 30 or 90 days of history including both boundaries from `series`. While `has_more` is true, increment `page` for more accounts. Never sum page summaries. `null` means unavailable. Changes over 1, 7 and 30 days compare objects measured on both dates.

Use `/analytics/audience-report` for integrations. The `/mobile/audience` endpoint requires a mobile app session.

<!-- vedismm:begin -->
## Read-only analytics for one VK community

Use an owner session with `createPersonalToken`. Pass `vk_account_id` from `listAccounts` and only `analytics:read` in `scopes`. The token permits `getAnalyticsAudienceReport` and `listAnalyticsVkPosts` for that connection only. Omit `account_id` and `group_id`. Use a separate publishing token. [REST examples](https://vedismm.ru/docs/api#vk-analytics-token)

## Agency client sites

Ask the owner to enable ChatGPT and API under agency access. In the agency client list choose Site token. Use it as the server-side Bearer token for this site only. Isolate configuration per client. Check destinations and start with a draft. Reset stored destination, project and post IDs when switching clients. Stop queued retries after revocation and obtain a new token after renewed consent. Never send credentials to chat or browser code.

## Connecting VK and limiting access to one community

For `startAccountConnection` use `accounts:write`, a new `Idempotency-Key` and `{"network":"vk","mode":"manual","credentials":{"access_token":"<community key>","community":"club123"}}`. VediSMM verifies ownership and wall permission. Omit `community` to infer the owner from the key. Use VK ID for video.

To restrict an integration, pass the VediSMM connection ID from `listAccounts` as `vk_account_id` in `createPersonalToken`. With this token send `{"account_ids":[42],"content":"Draft"}` to `createPostDraft`. Replace 42 with your connection ID. For HTTP 403 `community_token_restricted`, check the destination and use only files uploaded with this token. [Verify without publishing](https://vedismm.ru/docs/api#vk-community-token)

All integrations in a workspace share 120 requests per minute and 3000 per hour. On HTTP 429, wait for `Retry-After`.

## Threads

When Threads is available, use OAuth. Read `token_expires_at` and `recommended_action` from `listAccounts`. For `reconnect`, ask the owner to sign in again. Check the job and the individual target for publication confirmation. A container ID alone cannot confirm success. If the outcome is unknown, check the profile before retrying.

## RSS and Atom

Use an owner token with `posts:read` to call `POST /api/v1/rss/preview`. Include the source ID and current version for edits. Show examples, mode, schedule and targets. After approval send the same settings and single-use `preview_token` within 15 minutes to `POST /api/v1/rss/sources` or `PUT /api/v1/rss/sources/{id}`. Existing entries are skipped. Writes require `posts:write`, `posts:publish` and a fresh Idempotency-Key per action. Reuse the key only to retry the same request after transport failure. To pause, send JSON containing `version` to `POST /api/v1/rss/sources/{id}/pause`. On conflict read the source again and confirm changes.
<!-- vedismm:end -->
