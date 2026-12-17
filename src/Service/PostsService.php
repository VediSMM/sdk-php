<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

/**
 * @phpstan-type TrackingSettings array{shorten_links: bool, add_source: bool}
 * @phpstan-type PostTrackingRequestOptions array{tracking: TrackingSettings}
 * @phpstan-type VkPhotoLayout 'carousel'|'grid'
 * @phpstan-type PostConstraintRequest array{format?: 'post'|'story', content?: string, link?: string|null, account_ids?: list<int>, group_ids?: list<int>, media_ids?: list<int>, vk_photo_layout?: VkPhotoLayout, vk_story?: bool, vk_message_button?: bool, comments_disabled_for?: list<'vk'|'ok'>, vk_photo_crops?: list<array{media_id: positive-int, x: int, y: int, width: positive-int, height: positive-int}>, content_overrides?: array<string, string>, append_signature?: bool, first_comment?: string, first_comment_attachment_mode?: 'photo'|'document', first_comment_media_ids?: list<positive-int>}
 * @phpstan-type PostCreateRequest array{format?: 'post'|'story', title?: string, content?: string, link?: string|null, account_ids?: list<int>, group_ids?: list<int>, media_ids?: list<int>, vk_photo_layout?: VkPhotoLayout, vk_story?: bool, vk_message_button?: bool, comments_disabled_for?: list<'vk'|'ok'>, vk_photo_crops?: list<array{media_id: positive-int, x: int, y: int, width: positive-int, height: positive-int}>, content_overrides?: array<string, string>, append_signature?: bool, first_comment?: string, first_comment_attachment_mode?: 'photo'|'document', first_comment_media_ids?: list<positive-int>, options?: PostTrackingRequestOptions}
 * @phpstan-type PostUpdateRequest PostCreateRequest
 */
final class PostsService extends AbstractService
{
    /**
     * @param PostConstraintRequest|CallOptions|null $options
     * @return ApiResponse<mixed>
     */
    public function checkPostConstraints(array|CallOptions|null $options = null, ?CallOptions $callOptions = null): ApiResponse
    {
        return $this->call('checkPostConstraints', self::requestOptions($options, $callOptions));
    }

    /**
     * @param PostCreateRequest|CallOptions|null $options
     * @return ApiResponse<mixed>
     */
    public function createPostDraft(array|CallOptions|null $options = null, ?CallOptions $callOptions = null): ApiResponse
    {
        return $this->call('createPostDraft', self::requestOptions($options, $callOptions));
    }

    /** @return ApiResponse<mixed> */
    public function deletePostDraft(?CallOptions $options = null): ApiResponse
    {
        return $this->call('deletePostDraft', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getPost(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getPost', $options);
    }

    /** @return ApiResponse<mixed> */
    public function listPosts(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listPosts', $options);
    }

    /** @return ApiResponse<mixed> */
    public function schedulePost(?CallOptions $options = null): ApiResponse
    {
        return $this->call('schedulePost', $options);
    }

    /** @return ApiResponse<mixed> */
    public function unschedulePost(?CallOptions $options = null): ApiResponse
    {
        return $this->call('unschedulePost', $options);
    }

    /**
     * @param PostUpdateRequest|CallOptions|null $options
     * @return ApiResponse<mixed>
     */
    public function updatePostDraft(array|CallOptions|null $options = null, ?CallOptions $callOptions = null): ApiResponse
    {
        return $this->call('updatePostDraft', self::requestOptions($options, $callOptions));
    }
}
