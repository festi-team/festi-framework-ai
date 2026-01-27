<?php

namespace AI\Services\OpenAI\Response;

use AI\Response\AIResponse;

/**
 * Interface for converting API responses to domain objects.
 */
interface IResponseConverter
{
    /**
     * Convert API response array to AIResponse object.
     *
     * @param array $response API response array
     * @return AIResponse Converted response object
     */
    public function convert(array $response): AIResponse;
}
