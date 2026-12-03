<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

final class ProjectsService extends AbstractService
{
    /** @return ApiResponse<mixed> */
    public function archiveProject(?CallOptions $options = null): ApiResponse
    {
        return $this->call('archiveProject', $options);
    }

    /** @return ApiResponse<mixed> */
    public function attachProjectAsset(?CallOptions $options = null): ApiResponse
    {
        return $this->call('attachProjectAsset', $options);
    }

    /** @return ApiResponse<mixed> */
    public function createProject(?CallOptions $options = null): ApiResponse
    {
        return $this->call('createProject', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getProject(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getProject', $options);
    }

    /** @return ApiResponse<mixed> */
    public function listProjects(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listProjects', $options);
    }

    /** @return ApiResponse<mixed> */
    public function updateProject(?CallOptions $options = null): ApiResponse
    {
        return $this->call('updateProject', $options);
    }
}
