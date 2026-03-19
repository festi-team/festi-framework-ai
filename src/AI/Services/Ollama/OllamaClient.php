<?php

namespace AI\Services\Ollama;

use AI\Config\IAIConfig;
use AI\Prompt\IPrompt;
use AI\Response\AIResponse;
use AI\Response\AIAnswer;
use AI\Response\Usage;
use AI\Response\Metadata;
use AI\Exceptions\AIServiceException;

class OllamaClient implements IOllamaClient
{
    public const DEFAULT_ENDPOINT = 'http://localhost:11434/v1/';

    private IAIConfig $config;

    public function __construct(IAIConfig $config)
    {
        $this->config = $config;
    }

    public function buildUrl(string $endpoint): string
    {
        $base = $this->config->getEndpoint() ?? static::DEFAULT_ENDPOINT;

        return rtrim($base, '/').'/'.ltrim($endpoint, '/');
    }

    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array
    {
        $url = $this->buildUrl($endpoint);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config->getTimeout());

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new AIServiceException("cURL error during request", $url, 0, $error);
        }

        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            $decodedResponse = json_decode($response, true);
            $responseMessage = $decodedResponse['error']['message'] ?? 'Unknown error';
            throw new AIServiceException("Failed to process request", $url, $httpCode, $responseMessage);
        }

        return json_decode($response, true);
    }

    /**
     * Perform a chat request using a prompt object.
     *
     * @param IPrompt $prompt
     * @return AIResponse
     * @throws AIServiceException
     */
    public function chat(IPrompt $prompt): AIResponse
    {
        $endpoint = "completions";

        // Prepare headers with optional Authorization
        $headers = [
            "Content-Type: application/json",
        ];
        if ($this->config->getApiKey()) {
            $headers[] = "Authorization: Bearer " . $this->config->getApiKey();
        }

        // Prepare request data
        $data = [
            'model' => $this->config->getModel(),
            'prompt' => (string)$prompt, // Convert the prompt object to a string
        ];

        // Make the API request
        $response = $this->request($endpoint, $headers, $data, 'POST');

        $answers = array_map(
            fn($choice) => new AIAnswer(
                $choice['index'],
                $choice['text'] ?? '',
                $choice['role'] ?? '',
                $choice['finish_reason'] ?? null
            ),
            $response['choices'] ?? []
        );

        $usage = isset($response['usage']) ? new Usage(
            $response['usage']['prompt_tokens'] ?? 0,
            $response['usage']['completion_tokens'] ?? 0,
            $response['usage']['total_tokens'] ?? 0
        ) : null;

        $metadata = new Metadata(
            $response['created'] ?? null,
            $response['system_fingerprint'] ?? null
        );

        return new AIResponse(
            $response['id'] ?? '',
            $response['model'] ?? '',
            $answers,
            $usage,
            $metadata
        );
    }

    public function getModels(): array
    {
        $endpoint = "models";
        $headers = [
            "Content-Type: application/json",
        ];
        if ($this->config->getApiKey()) {
            $headers[] = "Authorization: Bearer " . $this->config->getApiKey();
        }

        return $this->request($endpoint, $headers);
    }
}
