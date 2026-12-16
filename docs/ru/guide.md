# Руководство VediSMM PHP SDK

## Конфигурация и авторизация

По умолчанию `Config` использует `https://vedismm.ru/api/v1`. Пользовательский URL обязан работать по HTTPS; HTTP разрешён только для `localhost`, `127.0.0.1` и `::1`. Credential, query и fragment внутри base URL запрещены.

Передайте строку токена либо callback без аргументов. Callback вызывается перед каждым авторизованным запросом и подходит для короткоживущих токенов. SDK не сохраняет credential на диск. Не логируйте собственные token-provider callbacks.

Авторизованные запросы передают один credential через `Authorization: Bearer`
и proxy-fallback VediSMM `X-API-Token`; API отдаёт приоритет стандартному
заголовку. Оба заголовка управляются SDK, не переопределяются через
`CallOptions` и не должны логироваться.

## Вызов операций

В прикладном коде используйте именованные методы сервисов. Каждый принимает `CallOptions`:

- `path` безопасно подставляет параметры `{...}`;
- `query` поддерживает scalar и повторяющиеся массивы;
- `body` сериализуется в JSON;
- `rawBody` принимает строку или читаемый stream;
- `multipart` принимает cURL-поля, включая `new CURLFile(...)`;
- `idempotencyKey` задаёт `Idempotency-Key`;
- `ifMatch` передаёт сильный ETag через `If-Match`;
- `sink` потоково пишет ответ в принадлежащий приложению ресурс.

Неизвестная операция, пропущенный или лишний path-параметр, некорректный header, небезопасный base URL и повреждённый credential отклоняются до сети.

`CallOptions::idempotent($key)` и `CallOptions::ifMatch($etag)` — короткие
фабрики для двух управляемых conditional headers. Их валидация и сериализация
по-прежнему выполняются внутри `Client`.

## Раскладка фотографий в сообществе ВКонтакте

Для обычной записи с 2–10 фотографиями без других медиа передайте `vk_photo_layout` на одном уровне с `media_ids`. Значение `"grid"` включает сетку, `"carousel"` — карусель по умолчанию. Если пропустить поле в PATCH, сохранится прежний выбор. Настройка не влияет на истории, личные страницы и другие соцсети.

Подставьте ID подключённого сообщества и двух загруженных фотографий. Пример проверяет ограничения и сохраняет черновик без публикации.

```php
use VediSMM\Helper\Idempotency;
use VediSMM\Value\CallOptions;

$photos = ['account_ids' => [42], 'media_ids' => [31, 32], 'vk_photo_layout' => 'grid'];
$sdk->posts->checkPostConstraints($photos);
$saved = $sdk->posts->createPostDraft($photos, CallOptions::idempotent(Idempotency::key()));
echo $saved->data['data']['options']['vk_photo_layout'];
```

Чтобы вернуть карусель, вызовите `updatePostDraft` с актуальным ETag и телом `{"vk_photo_layout": "carousel"}`. Для `createPluginPublicationDraft` добавьте в запрос `project_id`. В сохранённой записи раскладка доступна в `data.options.vk_photo_layout`. Перед подтверждением публикации проверьте поле `data.vk_photo_layout` в ответе `preflightPluginPublication`.

## Трекинговые ссылки

При создании короткой ссылки исходный destination передаётся без изменений.
SDK не разбирает, не нормализует, не сокращает URL и не добавляет в него UTM:

```php
$created = $sdk->trackingLinks()->create(
    ['destination_url' => 'https://example.com/article?id=7#details'],
    CallOptions::idempotent('article-7-v1'),
);
```

`list()` получает одну cursor-страницу, а `iterate()` лениво проходит все
страницы. Одна ссылка читается через `get()`. Destination нельзя обновить: для
другого URL создайте новую ссылку. Единственные lifecycle mutations —
`disable()` и `archive()`; им требуется последний сильный ETag:

```php
$link = $sdk->trackingLinks()->get(42);
if ($link->etag !== null) {
    $sdk->trackingLinks()->disable(42, CallOptions::ifMatch($link->etag));
}
```

## Аналитика трекинга

Доступны шесть endpoints: `summary()`, `timeseries()`, `links()`, `posts()`,
`sources()` и `geo()`. Каждый принимает array с обязательными ISO-датами
`from`/`to`; `link_id`, `post_id` и `network` необязательны. Три списка также
поддерживают `limit`/`cursor`, а helpers `iterateLinks()`, `iteratePosts()` и
`iterateSources()` сохраняют весь исходный фильтр при переходе по непрозрачным
cursors.

```php
$geo = $sdk->trackingAnalytics()->geo([
    'from' => '2026-08-01',
    'to' => '2026-08-13',
    'network' => 'vk',
]);
```

Geo-ответ содержит агрегаты стран и privacy-minimized GeoJSON городов, но не
raw IP. Во время dark rollout API может вернуть обычный `ApiException` со
статусом `503` и `errorCode === 'feature_disabled'`.

## Настройки трекинга публикации

При создании поста передайте вложенный объект `options.tracking` с двумя
обязательными boolean-полями. Оба по умолчанию равны `false`. `add_source`
имеет смысл только при `shorten_links=true`; сервер применяет настройки при
формировании delivery snapshot и не меняет сохранённый авторский текст.

```php
$sdk->posts->createPostDraft(
    [
        'title' => 'Пример',
        'content' => 'Читайте https://example.com/article',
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

Та же типизированная форма request доступна в `updatePostDraft()`; `id` и
текущий ETag передаются вторым аргументом `CallOptions`. Исходная форма с одним
`CallOptions` сохранена для совместимости.

## Ошибки и повторы

API-ошибки представлены `ApiException`. Для `429` существует `RateLimitException` с `retryAfterMs`, для `412` — `PreconditionFailedException`. Timeout, transport, redirect и decode также различаются. После маскирования сохраняются `status`, `errorCode`, `detail`, validation `errors` и `requestId`.

По умолчанию разрешены две дополнительные попытки. `429`, `502`, `503`, `504` и временные transport failures повторяются только для `GET`, `PUT`, `DELETE` либо при стабильном ключе идемпотентности. `Retry-After` ограничен 30 секундами. Stream не повторяется автоматически.

## Пагинация

`Paginator::iterate()` лениво вызывает callback страницы, отдаёт элементы `data` и пересылает только непрозрачный `meta.next_cursor` из ответа. Циклический cursor считается ошибкой.

## Конкурентные изменения

Сохраняйте `etag` из ответа и передавайте его через `CallOptions(ifMatch: $etag)`. После `PreconditionFailedException` перечитайте ресурс и применяйте изменение к новой версии только осознанно.

## Медиа

Multipart-загрузка: `CallOptions(multipart: ['file' => new CURLFile($path)])`. Для исходного потока используйте `rawBody`. Большой ответ можно направить в бинарный `sink`; SDK не закрывает ресурс приложения.

## Задания публикации

Команды публикации отвечают `202`. `JobWaiter::wait()` опрашивает callback с конечным timeout, поддерживает cancellation callback, возвращает `succeeded`/`partially_succeeded` и создаёт `JobFailedException` для `failed`/`cancelled`. Фоновая работа после выхода не остаётся.

## Webhooks

Передайте исходные байты тела, `X-VediSMM-Timestamp` и `X-VediSMM-Signature` формата `v1=<64 lowercase hex>` в `WebhookVerifier::verify()`. Используются HMAC-SHA256 и `hash_equals`, устаревшие timestamps отклоняются. Для production реализация `ReplayStoreInterface` должна атомарно фиксировать event ID через уникальную вставку в БД или распределённый `SET NX`.


## Проверка расписания, импорт CSV и восстановление публикаций

| Операция | SDK |
| --- | --- |
| Проверка расписания | `$sdk->calendar->getCalendarReadiness` |
| Предпросмотр импорта | `$sdk->calendar->previewCalendarImport` |
| Запись импорта | `$sdk->calendar->commitCalendarImport` |
| Восстановление копии | `$sdk->jobs->recoverPostTarget` |

Проверка календаря за ближайшие семь дней показывает конкретные публикации под риском и действие по каждому подключению. Проверяйте состояние и данные восстановления каждой копии в постах с несколькими целями. Успешные и неопределённые отправки исключаются из восстановления.

Для импорта CSV сначала загрузите изображения в медиатеку. Передайте текст CSV и соответствие имён файлов ID загруженных изображений. Проверьте строки предпросмотра и исправьте блокирующие ошибки. Для записи в расписание передайте те же входные данные, `preview_hash` и новый `Idempotency-Key`. Изменившийся предпросмотр требует повторной проверки. Сохраняйте ключ для точного повтора запроса после обрыва связи.

Переподключение выполняется через штатный сценарий авторизации. После восстановления передайте точный `target_id` пропущенной копии. Необязательная версия поста `version` защищает от устаревшего выбора. Для отправки позже укажите будущее `scheduled_at` в формате RFC 3339. Проверяйте статус задания перед тем, как считать копию опубликованной. [Документация REST API](https://vedismm.ru/docs/api).

## История к записи сообщества ВК

Перед созданием черновика передайте `{"account_ids":[42],"content":"Новости","vk_story":true}` в `POST /posts/constraints`. Замените 42 на ID подключения сообщества. Поле `vk_story` верхнего уровня также принимают создание и изменение записи и создание черновика плагина. По умолчанию оно выключено. В PATCH пропуск сохраняет выбор, false отключает историю. Проверьте `options.vk_story` в записи и `vk_story` при предварительной проверке публикации.

После успешной публикации на стене каждого сообщества, в том числе по расписанию, отдельно выходит история со ссылкой на запись. Она использует первое вложение (фото или MP4), без вложений — карточку с началом текста. При ошибке проверьте статус истории отдельно. Повторять публикацию на стене не нужно. Опция недоступна для личных страниц и самостоятельных историй.

Передайте `comments_disabled_for` со значением `["vk","ok"]`, чтобы закрыть комментарии в выбранных сетях. Не добавляйте туда первый комментарий. В карусели ВК задайте по одному кадру на выбранное фото в `vk_photo_crops`, например `[{"media_id":31,"x":0,"y":0,"width":10000,"height":8000}]`. Координаты отсчитываются от левого верхнего угла в десятитысячных долях ширины и высоты исходника. Для сброса любого из списков передайте [] в PATCH.

[Справочник всех 117 методов с параметрами, правами и ответами](https://vedismm.ru/docs/api) включает аналитику записей ВК, мобильную активность, список комментариев, просмотр ветки и ответ.
