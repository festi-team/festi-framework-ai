<?php

namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Services\OpenAI\Request\ChatCompletionRequest;
use AI\Services\OpenAI\Response\OpenAIChatResponse;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtraction;
use AI\Utils\Extractor\IDocumentExtractor;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Services\OpenAI\Message\ChatMessage;
use AI\Message\IMessageContentBuilder;
use AI\Services\OpenAI\Message\MessageContentBuilder;
use AI\Utils\Transport\IHttpTransport;
use AI\Utils\Transport\CurlTransport;

class OpenAIClient implements IOpenAIClient, IDocumentExtraction
{
    public const DEFAULT_ENDPOINT = 'https://api.openai.com/v1/';

    private const PARAM_MAX_TOKENS = 'max_tokens';
    private const PARAM_MAX_COMPLETION_TOKENS = 'max_completion_tokens';

    /**
     * Model families that should still use legacy max_tokens for best compatibility.
     * Do NOT include o-series here: max_tokens is not compatible with o-series models.
     */
    private const MODELS_PREFERRING_MAX_TOKENS = [
        'gpt-3.5',
        'gpt-4-',
        'gpt-4',
        'davinci',
        'curie',
        'babbage',
        'ada',
        'text-',
    ];

    /**
     * Model families known to support native structured output via response_format=json_schema.
     *
     * Important:
     * - Do not assume all future/unknown models support it.
     * - Keep this family-based, not snapshot-based.
     * - Older GPT-4 / GPT-3.5 models should fall back to prompt-based schema.
     */
    private const MODELS_SUPPORTING_JSON_SCHEMA = [
        'gpt-4o',
        'gpt-4.1',
        'gpt-5',
        'o1',
        'o3',
        'o4',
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
        $this->_transport = $transport ?? new CurlTransport($config, static::DEFAULT_ENDPOINT);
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
            $request->getMaxTokens(),
            $request->getJsonSchema()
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
     * Use max_tokens only for clearly older compatibility families.
     * For everything else, prefer max_completion_tokens.
     *
     * @param string $model Model identifier (e.g., "gpt-4o", "o1-preview", "gpt-3.5-turbo")
     * @return bool True if model uses max_tokens, false if uses max_completion_tokens
     */
    private function _isLegacyMaxTokensModel(string $model): bool
    {
        if ($this->_isReasoningModel($model) ||
            $this->_isJsonSchemaSupportedModel($model)) {
            return false;
        }

        foreach (static::MODELS_PREFERRING_MAX_TOKENS as $prefix) {
            if (str_starts_with($model, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Reasoning models (o-series) must use max_completion_tokens.
     * @param string $model Model identifier
     * @return bool
     */
    private function _isReasoningModel(string $model): bool
    {
        return preg_match('/^o\d+([\-\.]|$)/', $model) === 1;
    }

    /**
     * Allow native json_schema only for model families we explicitly trust.
     * Unknown models should not be auto-assumed to support it.
     *
     * @param string $model Model identifier
     * @return bool True if model needs schema in prompt, false if supports native response_format
     */
    private function _isJsonSchemaSupportedModel(string $model): bool
    {
        foreach (static::MODELS_SUPPORTING_JSON_SCHEMA as $prefix) {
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
     * @param array|null $jsonSchema
     * @return array
     */
    private function _sendChatRequest(
        string $model,
        array $messages,
        ?int $maxTokens = null,
        ?array $jsonSchema = null
    ): array
    {
        $endpoint = 'chat/completions';
        $headers = $this->_getDefaultHeaders();

        $messagesPayload = array_map(fn(ChatMessage $m) => $m->toArray(), $messages);

        $data = [
            'model' => $model,
            'messages' => $messagesPayload,
        ];

        if ($maxTokens) {
            $tokenParam = $this->_isLegacyMaxTokensModel($model)
                ? static::PARAM_MAX_TOKENS
                : static::PARAM_MAX_COMPLETION_TOKENS;
            $data[$tokenParam] = $maxTokens;
        }

        if ($jsonSchema && $this->_isJsonSchemaSupportedModel($model)) {
            $data['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => [
                    'name' => 'structured_response',
                    'schema' => $jsonSchema,
                    'strict' => false
                ]
            ];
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
