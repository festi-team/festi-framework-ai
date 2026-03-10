<?php

namespace AI\Services\Claude;

use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Services\Claude\Message\ClaudeMessage;
use AI\Services\Claude\Message\ClaudeMessageContentBuilder;
use AI\Services\Claude\Request\ClaudeMessageRequest;
use AI\Services\Claude\Response\ClaudeChatResponse;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\Transport\CurlTransport;
use AI\Utils\Transport\IHttpTransport;

/**
 * Claude API client implementation.
 * Handles authentication, request building, and response parsing for Claude's Messages API.
 */
class ClaudeClient implements IClaudeClient
{
    private const DEFAULT_API_VERSION = '2023-06-01';
    private const FIELD_MODEL         = 'model';
    private const FIELD_MESSAGES      = 'messages';
    private const FIELD_MAX_TOKENS    = 'max_tokens';
    private const FIELD_SYSTEM        = 'system';

    private IAIConfig                   $_config;
    private IHttpTransport              $_transport;
    private string                      $_anthropicVersion;
    private IDocumentExtractorRegistry  $_extractorRegistry;
    private ClaudeMessageContentBuilder $_messageContentBuilder;

    /**
     * @param IAIConfig $config
     * @param IHttpTransport|null $transport
     * @param string $anthropicVersion API version header value
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     * @param ClaudeMessageContentBuilder|null $messageContentBuilder
     */
    public function __construct(
        IAIConfig $config,
        ?IHttpTransport $transport = null,
        string $anthropicVersion = self::DEFAULT_API_VERSION,
        ?IDocumentExtractorRegistry $extractorRegistry = null,
        ?ClaudeMessageContentBuilder $messageContentBuilder = null
    )
    {
        $this->_config = $config;
        $this->_transport = $transport ?? new CurlTransport($config);
        $this->_anthropicVersion = $anthropicVersion;
        $this->_extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
        $this->_messageContentBuilder = $messageContentBuilder
            ?? new ClaudeMessageContentBuilder($this->_extractorRegistry);
    }

    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint
     * @return string
     */
    public function buildUrl(string $endpoint): string
    {
        return $this->_transport->buildUrl($endpoint);
    }

    /**
     * Send a generic HTTP request.
     *
     * @param string $endpoint
     * @param array $headers
     * @param array|null $data
     * @param string $method
     * @return array
     */
    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array
    {
        return $this->_transport->send($endpoint, $headers, $data, $method);
    }

    /**
     * Send a message to the Claude Messages API.
     *
     * @param ClaudeMessageRequest $request
     * @return AIResponse
     */
    public function sendMessage(ClaudeMessageRequest $request): AIResponse
    {
        $enhancedMessages = $this->_messageContentBuilder->getPreparedWithFiles(
            $request->getMessages(),
            $request->getFiles()
        );

        $messagesPayload = array_map(
            fn(ClaudeMessage $message) => $message->toArray(),
            $enhancedMessages
        );

        $data = [
            static::FIELD_MODEL      => $request->getModel(),
            static::FIELD_MESSAGES   => $messagesPayload,
            static::FIELD_MAX_TOKENS => $request->getMaxTokens(),
        ];

        if ($request->getSystem()) {
            $data[static::FIELD_SYSTEM] = $request->getSystem();
        }

        $headers = $this->_getDefaultHeaders();
        $response = $this->request('messages', $headers, $data, 'POST');

        $claudeResponse = ClaudeChatResponse::fromArray($response);

        return new AIResponse(
            $claudeResponse->getID(),
            $claudeResponse->getModel(),
            $claudeResponse->getAnswers(),
            $claudeResponse->getUsage(),
            $claudeResponse->getMetadata()
        );
    }

    /**
     * Get default HTTP headers for Claude API requests.
     *
     * @return array
     */
    private function _getDefaultHeaders(): array
    {
        return [
            'x-api-key: '.$this->_config->getApiKey(),
            'anthropic-version: '.$this->_anthropicVersion,
            'Content-Type: application/json',
        ];
    }
}
