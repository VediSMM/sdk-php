<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

final class MobileService extends AbstractService
{
    /** @return ApiResponse<mixed> */
    public function getMobileActivity(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getMobileActivity', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getMobileAudience(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getMobileAudience', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getMobileThread(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getMobileThread', $options);
    }

    /** @return ApiResponse<mixed> */
    public function listMobileComments(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listMobileComments', $options);
    }

    /** @return ApiResponse<mixed> */
    public function respondMobileThread(?CallOptions $options = null): ApiResponse
    {
        return $this->call('respondMobileThread', $options);
    }
}
