<?php

declare(strict_types=1);

namespace VediSMM\Tests;

use PHPUnit\Framework\TestCase;
use VediSMM\Client;
use VediSMM\Config;
use VediSMM\Tests\Support\FakeTransport;
use VediSMM\Transport\TransportRequest;
use VediSMM\Transport\TransportResponse;
use VediSMM\Value\CallOptions;
use VediSMM\VediSMM;

final class VkPhotoLayoutTest extends TestCase
{
    public function testPhotoLayoutIsTopLevelAndOmissionPreservesTheDraft(): void
    {
        $transport = new FakeTransport([
            new TransportResponse(200, [], '{"data":{"publishable":true}}'),
            new TransportResponse(201, [], '{"data":{"id":7,"options":{"vk_photo_layout":"grid"}}}'),
            new TransportResponse(200, [], '{"data":{"id":7}}'),
            new TransportResponse(200, [], '{"data":{"id":7}}'),
            new TransportResponse(201, [], '{"data":{"id":8}}'),
            new TransportResponse(200, [], '{"data":{"vk_photo_layout":"grid"}}'),
        ]);
        $sdk = new VediSMM(new Client(new Config('token'), $transport));
        $photos = ['account_ids' => [2], 'media_ids' => [31, 32], 'vk_photo_layout' => 'grid', 'vk_story' => true, 'vk_message_button' => true];
        $draft = $photos + ['title' => 'Album'];
        $plugin = $draft + ['project_id' => '00000000-0000-4000-8000-000000000001'];

        $sdk->posts->checkPostConstraints($photos);
        $created = $sdk->posts->createPostDraft($draft, CallOptions::idempotent('draft-1'));
        $sdk->posts->updatePostDraft(['title' => 'New'], new CallOptions(path: ['id' => 7], ifMatch: '"1"'));
        $sdk->posts->updatePostDraft(['vk_photo_layout' => 'carousel'], new CallOptions(path: ['id' => 7], ifMatch: '"2"'));
        $sdk->pluginPublications->createPluginPublicationDraft($plugin, CallOptions::idempotent('plugin-1'));
        $preview = $sdk->pluginPublications->preflightPluginPublication(new CallOptions(path: ['id' => 8], body: ['action' => 'publish']));

        self::assertSame(['data' => ['id' => 7, 'options' => ['vk_photo_layout' => 'grid']]], $created->data);
        self::assertSame(['data' => ['vk_photo_layout' => 'grid']], $preview->data);
        self::assertSame([
            ['post', '/api/v1/posts/constraints', $photos],
            ['post', '/api/v1/posts', $draft],
            ['patch', '/api/v1/posts/7', ['title' => 'New']],
            ['patch', '/api/v1/posts/7', ['vk_photo_layout' => 'carousel']],
            ['post', '/api/v1/plugin-publications/drafts', $plugin],
            ['post', '/api/v1/plugin-publications/8/preflight', ['action' => 'publish']],
        ], array_map(static function (TransportRequest $request): array {
            self::assertIsString($request->body);

            return [
                $request->method,
                parse_url($request->url, PHP_URL_PATH),
                json_decode($request->body, true, 512, JSON_THROW_ON_ERROR),
            ];
        }, $transport->requests));
        self::assertSame('plugin-1', $transport->requests[4]->headers['Idempotency-Key']);
    }

    public function testLowLevelCallOptionsStillPassThroughUnchanged(): void
    {
        $transport = new FakeTransport([
            new TransportResponse(200, [], '{"data":{}}'),
            new TransportResponse(201, [], '{"data":{"id":8}}'),
        ]);
        $sdk = new VediSMM(new Client(new Config('token'), $transport));
        $sdk->posts->checkPostConstraints(new CallOptions(body: ['content' => 'Text']));
        $sdk->pluginPublications->createPluginPublicationDraft(new CallOptions(body: ['project_id' => '00000000-0000-4000-8000-000000000001'], idempotencyKey: 'old'));

        self::assertSame('{"content":"Text"}', $transport->requests[0]->body);
        self::assertSame('{"project_id":"00000000-0000-4000-8000-000000000001"}', $transport->requests[1]->body);
    }
}
