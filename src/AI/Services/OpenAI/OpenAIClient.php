<?php

namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Services\OpenAI\Extractor\IDocumentExtractor;
use AI\Services\OpenAI\Extractor\IDocumentExtractorRegistry;
use AI\Services\OpenAI\Extractor\DocumentTextExtractorRegistry;
use AI\Services\OpenAI\Message\IMessageEnricher;
use AI\Services\OpenAI\Message\MessageEnricher;
use AI\Services\OpenAI\Response\IResponseMapper;
use AI\Services\OpenAI\Response\ResponseMapper;
use AI\Services\OpenAI\Transport\IHttpTransport;
use AI\Services\OpenAI\Transport\CurlTransport;

class OpenAIClient implements IOpenAIClient
{
    private IAIConfig $_config;
    private IHttpTransport $_transport;
    private IDocumentExtractorRegistry $_extractorRegistry;
    private IMessageEnricher $_messageEnricher;
    private IResponseMapper $_responseMapper;

    /**
     * Initialize OpenAI client with configuration and optional dependencies.
     *
     * @param IAIConfig $config
     * @param IHttpTransport|null $transport
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     * @param IMessageEnricher|null $messageEnricher
     * @param IResponseMapper|null $responseMapper
     */
    public function __construct(
        IAIConfig $config,
        ?IHttpTransport $transport = null,
        ?IDocumentExtractorRegistry $extractorRegistry = null,
        ?IMessageEnricher $messageEnricher = null,
        ?IResponseMapper $responseMapper = null
    )
    {
        $this->_config = $config;
        $this->_transport = $transport ?? new CurlTransport($config);
        $this->_extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
        $this->_messageEnricher = $messageEnricher ?? new MessageEnricher(null, null, null, $this->_extractorRegistry);
        $this->_responseMapper = $responseMapper ?? new ResponseMapper();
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
     * Generic method to send a request to the API.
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
     * Retrieve available models from the OpenAI API.
     *
     * @return array
     */
    public function getModels(): array
    {
        $endpoint = "models";
        $headers = $this->_getDefaultHeaders();

        return $this->request($endpoint, $headers);
    }

    /**
     * Perform a chat completion request with optional file attachments.
     *
     * @param array $messages
     * @param string $model
     * @param array $files
     * @return AIResponse
     */
    public function chatCompletions(array $messages, string $model, array $files = []): AIResponse
    {
        $enhancedMessages = $this->_messageEnricher->enrich($messages, $files);
        $response = $this->_sendChatRequest($model, $enhancedMessages);

        return $this->_responseMapper->map($response);
    }

    /**
     * Register a document extractor. Convenience method that delegates to the extractor registry.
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
     * Register multiple document extractors. Convenience method that delegates to the extractor registry.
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
     * Disable the default extractor. Convenience method that delegates to the extractor registry.
     *
     * @return self
     */
    public function disableDefaultExtractor(): self
    {
        $this->_extractorRegistry->disableDefaultExtractor();

        return $this;
    }

    /**
     * Enable the default extractor. Convenience method that delegates to the extractor registry.
     *
     * @return self
     */
    public function enableDefaultExtractor(): self
    {
        $this->_extractorRegistry->enableDefaultExtractor();

        return $this;
    }

    /**
     * Clear all registered document extractors. Convenience method that delegates to the extractor registry.
     *
     * @return self
     */
    public function clearDocumentExtractors(): self
    {
        $this->_extractorRegistry->clear();

        return $this;
    }

    /**
     * Send a chat completion request to the OpenAI API.
     *
     * @param string $model
     * @param array $messages
     * @return array
     */
    private function _sendChatRequest(string $model, array $messages): array
    {
        $endpoint = 'chat/completions';
        $headers = $this->_getDefaultHeaders();

        $data = [
            'model' => $model,
            'messages' => $messages,
        ];

        return $this->request($endpoint, $headers, $data, 'POST');
    }

    /**
     * Get default HTTP headers for API requests. Includes Authorization header with API key and Content-Type header.
     *
     * @return array
     */
    private function _getDefaultHeaders(): array
    {
        return [
            'Authorization: Bearer '.$this->_config->getApiKey(),
            'Content-Type: application/json',
        ];
    }
}
