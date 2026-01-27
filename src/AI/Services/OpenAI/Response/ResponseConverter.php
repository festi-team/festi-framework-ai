<?php

namespace AI\Services\OpenAI\Response;

use AI\Response\AIAnswer;
use AI\Response\AIResponse;
use AI\Response\Metadata;
use AI\Response\Usage;

/**
 * Converts OpenAI API responses to domain objects.
 */
class ResponseConverter implements IResponseConverter
{
    /**
     * Convert raw API response array to AIResponse domain object.
     *
     * @param array $response
     * @return AIResponse
     */
    public function convert(array $response): AIResponse
    {
        $answers = $this->_getAnswers($response);
        $usage = $this->_getUsage($response);
        $metadata = $this->_getMetadata($response);

        return new AIResponse(
            $response['id'] ?? '',
            $response['model'] ?? '',
            $answers,
            $usage,
            $metadata
        );
    }

    /**
     * Build array of AIAnswer objects from response choices.
     *
     * @param array $response
     * @return array
     */
    private function _getAnswers(array $response): array
    {
        return array_map(
            fn($choice) => new AIAnswer(
                $choice['index'],
                $choice['message']['content'] ?? '',
                $choice['message']['role'] ?? '',
                $choice['finish_reason'] ?? null
            ),
            $response['choices'] ?? []
        );
    }

    /**
     * Build Usage object from response usage data.
     *
     * @param array $response
     * @return Usage|null
     */
    private function _getUsage(array $response): ?Usage
    {
        if (!isset($response['usage'])) {
            return null;
        }

        return new Usage(
            $response['usage']['prompt_tokens'] ?? 0,
            $response['usage']['completion_tokens'] ?? 0,
            $response['usage']['total_tokens'] ?? 0
        );
    }

    /**
     * Build Metadata object from response metadata.
     *
     * @param array $response
     * @return Metadata
     */
    private function _getMetadata(array $response): Metadata
    {
        return new Metadata(
            $response['created'] ?? null,
            $response['system_fingerprint'] ?? null
        );
    }
}
