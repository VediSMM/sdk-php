<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

final class CalendarService extends AbstractService
{
    /** @return ApiResponse<mixed> */
    public function listCalendarEvents(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listCalendarEvents', $options);
    }

    /** @return ApiResponse<mixed> */
    public function commitCalendarImport(?CallOptions $options = null): ApiResponse
    {
        return $this->call('commitCalendarImport', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getCalendarReadiness(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getCalendarReadiness', $options);
    }

    /** @return ApiResponse<mixed> */
    public function previewCalendarImport(?CallOptions $options = null): ApiResponse
    {
        return $this->call('previewCalendarImport', $options);
    }
}
