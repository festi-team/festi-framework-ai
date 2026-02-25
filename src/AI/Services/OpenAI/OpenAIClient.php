<?php

namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Services\OpenAI\Response\OpenAIChatResponse;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractor;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Services\OpenAI\Message\ChatMessage;
use AI\Services\OpenAI\Message\IMessageContentBuilder;
use AI\Services\OpenAI\Message\MessageContentBuilder;
use AI\Services\OpenAI\Transport\IHttpTransport;
use AI\Services\OpenAI\Transport\CurlTransport;

class OpenAIClient implements IOpenAIClient
{
    private IAIConfig $_config;
    private IHttpTransport $_transport;
    private IDocumentExtractorRegistry $_extractorRegistry;
    private IMessageContentBuilder $_messageContentBuilder;

    /**
     * Initialize OpenAI client with configuration and optional dependencies.
     *
     * @param IAIConfig $config
     * @param IHttpTransport|null $transport
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     * @param IMessageContentBuilder|null $messageContentBuilder
     */
    public function __construct(
        IAIConfig $config,
        ?IHttpTransport $transport = null,
        ?IDocumentExtractorRegistry $extractorRegistry = null,
        ?IMessageContentBuilder $messageContentBuilder = null
    )
    {
        $this->_config = $config;
        $this->_transport = $transport ?? new CurlTransport($config);
        $this->_extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
        $this->_messageContentBuilder = $messageContentBuilder ?? new MessageContentBuilder($this->_extractorRegistry);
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
    ): AIResponse
    {
        $enhancedMessages = $this->_messageContentBuilder->getPreparedWithFiles($messages, $files);
        $response = $this->_sendChatRequest($model, $enhancedMessages, $maxTokens);

         $openAIChatResponse = OpenAIChatResponse::fromArray($response);

        return new AIResponse(
            $openAIChatResponse->getID(),
            $openAIChatResponse->getModel(),
            $openAIChatResponse->getAnswers(),
            $openAIChatResponse->getUsage(),
            $openAIChatResponse->getMetadata()
        );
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
     * Send a chat completion request to the OpenAI API.
     *
     * @param string $model
     * @param ChatMessage[] $messages
     * @param int|null $maxTokens
     * @return array
     */
    private function _sendChatRequest(string $model, array $messages, ?int $maxTokens = null): array
    {
        $endpoint = 'chat/completions';
        $headers = $this->_getDefaultHeaders();

        $messagesPayload = array_map(fn(ChatMessage $m) => $m->toArray(), $messages);

        $data = [
            'model' => $model,
            'messages' => $messagesPayload,
        ];

        if ($maxTokens !== null) {
            $data['max_tokens'] = $maxTokens;
        }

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
