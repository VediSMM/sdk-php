<?php

declare(strict_types=1);

namespace VediSMM\Service;

use VediSMM\Client;
use VediSMM\Exception\ConfigurationException;
use VediSMM\Value\ApiResponse;
use VediSMM\Value\CallOptions;

abstract class AbstractService
{
    public function __construct(protected readonly Client $client) {}

    /** @return ApiResponse<mixed> */
    final protected function call(string $operationId, ?CallOptions $options): ApiResponse
    {
        return $this->client->call($operationId, $options);
    }

    /** @param array<string, mixed>|CallOptions|null $request */
    final protected static function requestOptions(array|CallOptions|null $request, ?CallOptions $callOptions): ?CallOptions
    {
        if ($request instanceof CallOptions) {
            if ($callOptions !== null) {
                throw new ConfigurationException('callOptions must be omitted when the first argument is CallOptions');
            }

            return $request;
        }
        if ($request === null) {
            return $callOptions;
        }

        return ($callOptions ?? new CallOptions())->with(body: $request, replaceBody: true);
    }
}
