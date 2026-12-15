# VediSMM PHP SDK

Официальный нативный PHP-клиент для всех 112 операций пользовательского API VediSMM v1. Административного API в пакете нет.

[English](README.md) · [Документация API](https://vedismm.ru/docs/api) · [Политика безопасности](SECURITY.md)

## Требования

- PHP 8.1–8.4
- Composer 2
- `ext-curl` и `ext-json`

## Установка из неизменяемого GitHub-релиза

До публикации в Packagist один раз зарегистрируйте официальный VCS-репозиторий и установите тегированную версию:

```bash
composer config repositories.vedismm-sdk vcs https://github.com/VediSMM/sdk-php
composer require vedismm/sdk:0.6.0
```

## Быстрый старт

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

Фасад предоставляет сервисы `system`, `auth`, `profile`, `sessions`, `audit`, `personalTokens`, `preferences`, `networks`, `connections`, `accounts`, `groups`, `media`, `posts`, `jobs`, `calendar`, `analytics`, `trackingLinks`, `trackingAnalytics` и `webhooks`. Generic-сервисы принимают необязательный immutable-объект `CallOptions`, а специализированные tracking-сервисы добавляют типизированные request arrays и ответы.

## Трекинговые ссылки и аналитика кликов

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

Destination неизменяем, поэтому метода update нет. SDK передаёт URL без
изменений; сокращение, source attribution и privacy-safe агрегация выполняются
на сервере. Для disable/archive используйте `CallOptions::ifMatch($etag)`, а
list helpers следуют по server cursors через существующий `Paginator`.

## Безопасные настройки по умолчанию

- Bearer-токен не сохраняется на диск и не попадает в строковые представления.
- Redirect авторизованного запроса отклоняется, поэтому credential не уходит на другой origin.
- Повторы конечны и разрешены только для безопасных запросов либо при стабильном ключе идемпотентности.
- Problem Details, rate limit, `412`, timeout, transport и decode представлены разными исключениями.
- Скачивание поддерживает caller-owned sink, загрузка — stream и cURL multipart.
- Подпись webhook проверяется по исходным байтам и может использовать атомарное replay-хранилище.

Подробности о tracking settings, аналитике, pagination и ETag находятся в [русском руководстве](docs/ru/guide.md) и [справочнике методов](docs/ru/api-reference.md).

## Раскладка фотографий в сообществе ВКонтакте

Для обычной записи с 2–10 фотографиями без других медиа передайте `vk_photo_layout` на одном уровне с `media_ids`. Значение `"grid"` включает сетку, `"carousel"` — карусель по умолчанию. Если пропустить поле в PATCH, сохранится прежний выбор. Настройка не влияет на истории, личные страницы и другие соцсети.

## Фото в первом комментарии ВКонтакте

Загрузите JPEG или PNG методом загрузки медиа. При создании или редактировании черновика передайте до десяти ID через `first_comment_media_ids` в теле JSON. Поле `media_ids` относится к самой записи. Выберите хотя бы одну цель ВКонтакте с доступом к загрузке фото и при необходимости добавьте текст в `first_comment`. ВКонтакте может обработать фото при загрузке. Другие цели получают текст комментария, если поддерживают его. При редактировании пустой массив удаляет фото комментария, отсутствие поля сохраняет их.

Чтобы сохранить исходные байты и метаданные в медиатеке ВедиSMM, укажите текстовое поле `preserve_original=true` в multipart-запросе.

Добавьте `"preserve_original" => "true"` рядом с `CURLFile` в `CallOptions::multipart`.

## Агентские клиенты

Операции `listAgencyClients`, `inviteAgencyClient` и `revokeAgencyClient` входят в сервис агентства и работают с `agency:read` / `agency:write`. Клиент подтверждает приглашение в веб-кабинете.
