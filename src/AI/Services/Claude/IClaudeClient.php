<?php

namespace AI\Services\Claude;

use AI\Response\AIResponse;
use AI\Services\Claude\Request\ChatMessageRequest;

/**
 * Interface for Claude API client.
 */
interface IClaudeClient
{
    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint API endpoint path
     * @return string Full URL
     */
    public function buildUrl(string $endpoint): string;

    /**
     * Send a generic HTTP request.
     *
     * @param string $endpoint
     * @param array $headers
     * @param array|null $data
     * @param string $method
     * @return array
     */
    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array;

    /**
     * List available models from the Claude API.
     *
     * @return array
     */
    public function getModels(): array;

    /**
     * Send a message to the Claude Messages API.
     *
     * @param ChatMessageRequest $request
     * @return AIResponse
     */
    public function sendMessage(ChatMessageRequest $request): AIResponse;
}
