<?php

namespace AI\Services;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Prompt\IPrompt;
use AI\Response\AIResponse;
use AI\Services\Claude\IClaudeClient;
use AI\Services\Claude\Message\ChatMessage;
use AI\Services\Claude\Request\ChatMessageRequest;

/**
 * Claude AI service implementing IAIConnection.
 * Validates configuration and delegates to ClaudeClient.
 */
class ClaudeService implements IAIConnection
{
    /**
     * Default max tokens for Claude API responses.
     * Claude requires max_tokens parameter. Adjust via IAIConfig::getMaxTokens() to override.
     */
    private const DEFAULT_MAX_TOKENS = 1024;

    private IAIConfig $_config;
    private IClaudeClient $_client;
    private bool $_isConnected = false;

    public function __construct(IAIConfig $config, IClaudeClient $client)
    {
        $this->_config = $config;
        $this->_client = $client;
    }

    /**
     * Connect to the Claude API by verifying available models.
     *
     * @return bool
     * @throws AIServiceException
     */
    public function connect(): bool
    {
        try {
            $this->_client->getModels();
            $this->_isConnected = true;
        } catch (AIServiceException $e) {
            throw new AIServiceException(
                'Failed to connect to Claude. Please check your credentials and endpoint.',
                $e->getEndpoint(),
                $e->getHttpCode(),
                $e->getApiError()
            );
        }

        return $this->_isConnected;
    }

    /**
     * Ask a question to the Claude API and receive a response.
     *
     * @param IPrompt $prompt
     * @return AIResponse
     * @throws AIServiceException
     */
    public function ask(IPrompt $prompt): AIResponse
    {
        if (!$this->_isConnected) {
            throw new AIServiceException(
                'Not connected to Claude. Please call connect() first.',
                'N/A'
            );
        }

        $messages = [
            new ChatMessage('user', (string) $prompt),
        ];

        $system = $prompt->getRole();

        $request = new ChatMessageRequest(
            $messages,
            $this->_config->getModel(),
            $system,
            $this->_config->getMaxTokens() ?? self::DEFAULT_MAX_TOKENS,
            $prompt->getFiles()
        );

        return $this->_client->sendMessage($request);
    }

    /**
     * Disconnect from the Claude API.
     */
    public function disconnect(): void
    {
        if ($this->_isConnected) {
            $this->_isConnected = false;
        }
    }
}
