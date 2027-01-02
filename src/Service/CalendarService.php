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

    /** @return ApiResponse<mixed> */
    public function createRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('createRssSource', $options);
    }

    /** @return ApiResponse<mixed> */
    public function deleteRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('deleteRssSource', $options);
    }

    /** @return ApiResponse<mixed> */
    public function getRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('getRssSource', $options);
    }

    /** @return ApiResponse<mixed> */
    public function listRssSources(?CallOptions $options = null): ApiResponse
    {
        return $this->call('listRssSources', $options);
    }

    /** @return ApiResponse<mixed> */
    public function pauseRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('pauseRssSource', $options);
    }

    /** @return ApiResponse<mixed> */
    public function previewRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('previewRssSource', $options);
    }

    /** @return ApiResponse<mixed> */
    public function updateRssSource(?CallOptions $options = null): ApiResponse
    {
        return $this->call('updateRssSource', $options);
    }
}
