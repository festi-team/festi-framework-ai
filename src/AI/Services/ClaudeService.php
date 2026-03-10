<?php

namespace AI\Services;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Prompt\IPrompt;
use AI\Response\AIResponse;
use AI\Services\Claude\IClaudeClient;
use AI\Services\Claude\Message\ClaudeMessage;
use AI\Services\Claude\Request\ClaudeMessageRequest;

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
    private bool $isConnected = false;

    public function __construct(IAIConfig $config, IClaudeClient $client)
    {
        $this->_config = $config;
        $this->_client = $client;
    }

    /**
     * Validate configuration and mark as connected.
     * Claude does not have a /models endpoint, so we validate config only.
     *
     * @return bool
     * @throws AIServiceException
     */
    public function connect(): bool
    {
        if (empty($this->_config->getApiKey())) {
            throw new AIServiceException(
                'Claude API key is required. Please provide a valid API key.',
                'N/A'
            );
        }

        if (empty($this->_config->getModel())) {
            throw new AIServiceException(
                'Claude model is required. Please provide a model name.',
                'N/A'
            );
        }

        $this->isConnected = true;

        return $this->isConnected;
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
        if (!$this->isConnected) {
            throw new AIServiceException(
                'Not connected to Claude. Please call connect() first.',
                'N/A'
            );
        }

        $messages = [
            new ClaudeMessage('user', (string) $prompt),
        ];

        $system = $prompt->getRole();

        $request = new ClaudeMessageRequest(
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
        if ($this->isConnected) {
            $this->isConnected = false;
        }
    }
}
