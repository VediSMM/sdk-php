<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

/**
 * @phpstan-import-type VkPhotoLayout from PostsService
 * @phpstan-import-type PostTrackingRequestOptions from PostsService
 * @phpstan-type PluginDraftRequest array{project_id: string, title?: string, content?: string, link?: string|null, account_ids?: list<int>, group_ids?: list<int>, media_ids?: list<int>, vk_photo_layout?: VkPhotoLayout, vk_story?: bool, vk_message_button?: bool, comments_disabled_for?: list<'vk'|'ok'>, vk_photo_crops?: list<array{media_id: positive-int, x: int, y: int, width: positive-int, height: positive-int}>, content_overrides?: array<string, string>, append_signature?: bool, first_comment?: string, first_comment_attachment_mode?: 'photo'|'document', first_comment_media_ids?: list<positive-int>, options?: PostTrackingRequestOptions}
 */
final class PluginPublicationsService extends AbstractService
{
    /**
     * @param PluginDraftRequest|CallOptions|null $options
     * @return ApiResponse<mixed>
     */
    public function createPluginPublicationDraft(array|CallOptions|null $options = null, ?CallOptions $callOptions = null): ApiResponse
    {
        return $this->call('createPluginPublicationDraft', self::requestOptions($options, $callOptions));
    }

    /** @return ApiResponse<mixed> */
    public function preflightPluginPublication(?CallOptions $options = null): ApiResponse
    {
        return $this->call('preflightPluginPublication', $options);
    }

    /** @return ApiResponse<mixed> */
    public function publishPluginPublication(?CallOptions $options = null): ApiResponse
    {
        return $this->call('publishPluginPublication', $options);
    }

    /** @return ApiResponse<mixed> */
    public function schedulePluginPublication(?CallOptions $options = null): ApiResponse
    {
        return $this->call('schedulePluginPublication', $options);
    }
}
