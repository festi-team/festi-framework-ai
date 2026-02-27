<?php

namespace AI\Services\OpenAI;

use AI\Response\AIResponse;
use AI\Services\OpenAI\Request\ChatCompletionRequest;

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
     * @param ChatCompletionRequest $request
     * @return AIResponse
     */
    public function chatCompletions(ChatCompletionRequest $request): AIResponse;
}
