<?php

namespace AI\Services\Ollama;

use AI\Prompt\IPrompt;
use AI\Response\AIResponse;

interface IOllamaClient
{
    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint
     * @return string
     */
    public function buildUrl(string $endpoint): string;

    /**
     * Send a request to the API.
     *
     * @param string $endpoint
     * @param array $headers
     * @param array|null $data
     * @param string $method
     * @return array
     */
    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array;

    /**
     * Perform a chat request with the Ollama API.
     *
     * @param IPrompt $prompt
     * @return AIResponse
     */
    public function chat(IPrompt $prompt): AIResponse;

    /**
     * Retrieve available models from the API.
     *
     * @return array
     */
    public function getModels(): array;
}
