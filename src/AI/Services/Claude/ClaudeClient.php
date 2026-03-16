<?php

namespace AI\Services\Claude;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Response\AIResponse;
use AI\Message\IChatMessage;
use AI\Message\IMessageContentBuilder;
use AI\Services\Claude\Message\MessageContentBuilder;
use AI\Services\Claude\Request\ChatMessageRequest;
use AI\Services\Claude\Response\ChatResponse;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtraction;
use AI\Utils\Extractor\IDocumentExtractor;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\Transport\CurlTransport;
use AI\Utils\Transport\IHttpTransport;

/**
 * Claude API client implementation.
 * Handles authentication, request building, and response parsing for Claude's Messages API.
 */
class ClaudeClient implements IClaudeClient, IDocumentExtraction
{
    public const DEFAULT_ENDPOINT       = 'https://api.anthropic.com/v1/';
    private const DEFAULT_API_VERSION   = '2023-06-01';
    private const FIELD_MODEL           = 'model';
    private const FIELD_MESSAGES        = 'messages';
    private const FIELD_MAX_TOKENS      = 'max_tokens';
    private const FIELD_SYSTEM          = 'system';
    private const ENDPOINT_MODELS       = 'models';
    private const ENDPOINT_MESSAGES     = 'messages';
    private const HEADER_CONTENT_TYPE   = 'Content-Type: application/json';
    private const HEADER_API_KEY_PREFIX = 'x-api-key: ';
    private const HEADER_VERSION_PREFIX = 'anthropic-version: ';

    private IAIConfig $_config;
    private IHttpTransport $_transport;
    private string $_anthropicVersion;
    private IDocumentExtractorRegistry $_extractorRegistry;
    private IMessageContentBuilder $_messageContentBuilder;

    /**
     * @param IAIConfig $config
     * @param IHttpTransport|null $transport
     * @param string $anthropicVersion API version header value
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     * @param IMessageContentBuilder|null $messageContentBuilder
     */
    public function __construct(
        IAIConfig $config,
        ?IHttpTransport $transport = null,
        string $anthropicVersion = self::DEFAULT_API_VERSION,
        ?IDocumentExtractorRegistry $extractorRegistry = null,
        ?IMessageContentBuilder $messageContentBuilder = null
    )
    {
        $this->_config = $config;
        $this->_transport = $transport ?? new CurlTransport($config, static::DEFAULT_ENDPOINT);
        $this->_anthropicVersion = $anthropicVersion;
        $this->_extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
        $this->_messageContentBuilder = $messageContentBuilder
            ?? new MessageContentBuilder($this->_extractorRegistry);
    }

    /**
     * Register a document extractor.
     * Convenience method that delegates to the extractor registry.
     *
     * @param IDocumentExtractor $extractor
     * @return self
     */
    public function registerDocumentExtractor(IDocumentExtractor $extractor): self
    {
        $this->_extractorRegistry->register($extractor);

        return $this;
    }

    /**
     * Register multiple document extractors.
     * Convenience method that delegates to the extractor registry.
     *
     * @param array $extractors
     * @return self
     */
    public function registerDocumentExtractors(array $extractors): self
    {
        $this->_extractorRegistry->registerMultiple($extractors);

        return $this;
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
     * List available models from the Claude API.
     *
     * @return array
     */
    public function getModels(): array
    {
        $headers = $this->_getDefaultHeaders();

        return $this->request(static::ENDPOINT_MODELS, $headers);
    }

    /**
     * Send a message to the Claude Messages API.
     *
     * @param ChatMessageRequest $request
     * @return AIResponse
     */
    public function sendMessage(ChatMessageRequest $request): AIResponse
    {
        $enhancedMessages = $this->_messageContentBuilder->getPreparedWithFiles(
            $request->getMessages(),
            $request->getFiles()
        );

        $messagesPayload = array_map(
            fn(IChatMessage $message) => $message->toArray(),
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
        $response = $this->request(static::ENDPOINT_MESSAGES, $headers, $data, 'POST');

        $claudeResponse = ChatResponse::fromArray(
            $response,
            $this->_transport->buildUrl(static::ENDPOINT_MESSAGES)
        );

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
        $apiKey = $this->_config->getApiKey();

        if (empty($apiKey)) {
            throw new AIServiceException(
                'API key is required for Claude',
                $this->_transport->buildUrl('')
            );
        }

        return [
            static::HEADER_API_KEY_PREFIX.$apiKey,
            static::HEADER_VERSION_PREFIX.$this->_anthropicVersion,
            static::HEADER_CONTENT_TYPE,
        ];
    }
}
