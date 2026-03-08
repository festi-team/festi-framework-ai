<?php

namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Services\OpenAI\Request\ChatCompletionRequest;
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
    private const PARAM_MAX_TOKENS = 'max_tokens';
    private const PARAM_MAX_COMPLETION_TOKENS = 'max_completion_tokens';

    /**
     * Known legacy model prefixes that use max_tokens parameter.
     * All other models (including future ones) default to max_completion_tokens.
     * This list is fixed and won't grow as OpenAI moves to max_completion_tokens standard.
     */
    private const LEGACY_MODELS_USING_MAX_TOKENS = [
        'gpt-3.5',
        'gpt-4',
        'gpt-4o',
        'davinci',
        'curie',
        'babbage',
        'ada',
        'text-',
    ];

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
     * @param ChatCompletionRequest $request
     * @return AIResponse
     */
    public function chatCompletions(ChatCompletionRequest $request): AIResponse
    {
        $enhancedMessages = $this->_messageContentBuilder->getPreparedWithFiles(
            $request->getMessages(),
            $request->getFiles()
        );

        $response = $this->_sendChatRequest(
            $request->getModel(),
            $enhancedMessages,
            $request->getMaxTokens()
        );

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
     * Check if model uses legacy max_tokens parameter.
     * Returns true for known legacy models (GPT-3.5, GPT-4, GPT-4o).
     * Returns false for all other models, which use max_completion_tokens (o1+, GPT-5+, future models).
     *
     * @param string $model Model identifier (e.g., "gpt-4o", "o1-preview", "gpt-3.5-turbo")
     * @return bool True if model uses max_tokens, false if uses max_completion_tokens
     */
    private function _usesLegacyMaxTokens(string $model): bool
    {
        foreach (static::LEGACY_MODELS_USING_MAX_TOKENS as $prefix) {
            if (str_starts_with($model, $prefix)) {
                return true;
            }
        }
        
        return false;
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
            $tokenParam = $this->_usesLegacyMaxTokens($model)
                ? static::PARAM_MAX_TOKENS
                : static::PARAM_MAX_COMPLETION_TOKENS;
            $data[$tokenParam] = $maxTokens;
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
