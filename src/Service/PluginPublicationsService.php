<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

final class PluginPublicationsService extends AbstractService
{
    /** @return ApiResponse<mixed> */
    public function createPluginPublicationDraft(?CallOptions $options = null): ApiResponse
    {
        return $this->call('createPluginPublicationDraft', $options);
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
