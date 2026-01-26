<?php

namespace AI\Services\OpenAI\Response;

use AI\Response\AIResponse;

/**
 * Interface for mapping API responses to domain objects.
 */
interface IResponseMapper
{
    /**
     * Map API response array to AIResponse object.
     *
     * @param array $response API response array
     * @return AIResponse Mapped response object
     */
    public function map(array $response): AIResponse;
}
