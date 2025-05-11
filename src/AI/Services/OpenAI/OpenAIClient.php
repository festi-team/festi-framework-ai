<?php


namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Response\AIAnswer;
use AI\Response\AiResponse;
use AI\Response\Metadata;
use AI\Response\Usage;

class OpenAiClient implements IOpenAIClient
{
    private IAIConfig $config;

    public function __construct(IAIConfig $config)
    {
        $this->config = $config;
    }

    public function buildUrl(string $endpoint): string
    {
        return rtrim($this->config->getEndpoint(), '/') . '/' . ltrim($endpoint, '/');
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

    public function getModels(): array
    {
        $endpoint = "models";
        $headers = [
            "Authorization: Bearer " . $this->config->getApiKey(),
            "Content-Type: application/json",
        ];

        return $this->request($endpoint, $headers);
    }

    public function chatCompletions(array $messages, string $model, array $files = []): AIResponse
    {
        $endpoint = "chat/completions";
        $headers = [
            "Authorization: Bearer " . $this->config->getApiKey(),
            "Content-Type: application/json",
        ];

        if (!empty($files)) {
            $enhancedMessages = array_map(function ($message) use ($files) {
                $contentParts = [['type' => 'text', 'text' => $message['content']]];

                foreach ($files as $filePath) {
                    if (!file_exists($filePath)) {
                        throw new AIServiceException("File not found", $filePath);
                    }

                    $fileData = base64_encode(file_get_contents($filePath));
                    $mimeType = mime_content_type($filePath);

                    $contentParts[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => "data:{$mimeType};base64,{$fileData}"
                        ]
                    ];
                }

                return [
                    'role' => $message['role'],
                    'content' => $contentParts,
                ];
            }, $messages);
        } else {
            $enhancedMessages = $messages;
        }

        $data = [
            'model' => $model,
            'messages' => $enhancedMessages,
        ];

        $response = $this->request($endpoint, $headers, $data, 'POST');

        $answers = array_map(
            fn($choice) => new AIAnswer(
                $choice['index'],
                $choice['message']['content'] ?? '',
                $choice['message']['role'] ?? '',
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
}
