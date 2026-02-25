<?php

namespace AI\Services\OpenAI;

use AI\Response\AIResponse;
use AI\Services\OpenAI\Message\ChatMessage;

interface IOpenAIClient
{
    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint
     * @return string
     */
    public function buildUrl(string $endpoint): string;

    /**
     * Generic method to send a request.
     *
     * @param string $endpoint
     * @param array $headers
     * @param array|null $data
     * @param string $method
     * @return array
     */
    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array;

    /**
     * Retrieve available models from the API.
     *
     * @return array
     */
    public function getModels(): array;

    /**
     * Perform a chat completion request.
     *
     * @param ChatMessage[] $messages
     * @param string $model
     * @param array $files
     * @param int|null $maxTokens Max tokens for the completion; null = provider default
     * @return AIResponse
     */
    public function chatCompletions(
        array $messages,
        string $model,
        array $files = [],
        ?int $maxTokens = null
    ): AIResponse;
}
