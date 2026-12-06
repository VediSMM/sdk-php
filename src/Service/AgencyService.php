<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

final class AgencyService extends AbstractService
{
    /** @return ApiResponse<mixed> */
    public function listAgencyClients(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listAgencyClients', $options);
    }

    /** @return ApiResponse<mixed> */
    public function inviteAgencyClient(?CallOptions $options = null): ApiResponse
    {
        return $this->call('inviteAgencyClient', $options);
    }

    /** @return ApiResponse<mixed> */
    public function revokeAgencyClient(?CallOptions $options = null): ApiResponse
    {
        return $this->call('revokeAgencyClient', $options);
    }
}
