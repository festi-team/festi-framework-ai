<?php

namespace AI\Services;

use AI\Prompt\IPrompt;
use AI\Services\OpenAI\IOpenAIClient;
use AI\Services\OpenAI\Message\ChatMessage;
use AI\Services\OpenAI\Request\ChatCompletionRequest;
use AI\Config\IAIConfig;
use AI\Response\AIResponse;
use AI\Exceptions\AIServiceException;

class OpenAIService implements IAIConnection
{
    private IAIConfig $_config;
    private IOpenAIClient $_client;
    private bool $isConnected = false;

    public function __construct(IAIConfig $config, IOpenAIClient $client)
    {
        $this->_config = $config;
        $this->_client = $client;
    }

    /**
     * Connect to the OpenAI API by verifying available models.
     *
     * @throws AIServiceException
     */
    public function connect(): bool
    {
        try {
            $this->_client->getModels();
            $this->isConnected = true;
            echo "Successfully connected to OpenAI.\n";
        } catch (AIServiceException $e) {
            throw new AIServiceException(
                "Failed to connect to OpenAI. Please check your credentials and endpoint.",
                $e->getEndpoint(),
                $e->getHttpCode(),
                $e->getApiError()
            );
        }

        return $this->isConnected;
    }

    /**
     * Ask a question to the OpenAI API and receive a response.
     *
     * @param IPrompt $prompt
     * @return AIResponse
     * @throws AIServiceException
     */
    public function ask(IPrompt $prompt): AIResponse
    {
        if (!$this->isConnected) {
            throw new AIServiceException(
                "Not connected to OpenAI. Please call connect() first.",
                "N/A"
            );
        }

        $messages = [
            new ChatMessage('user', (string) $prompt),
        ];

        $request = new ChatCompletionRequest($messages, $this->_config->getModel(), $prompt->getFiles());

        return $this->_client->chatCompletions($request);
    }

    /**
     * Disconnect from the OpenAI API.
     */
    public function disconnect(): void
    {
        if ($this->isConnected) {
            echo "Disconnecting from OpenAI...\n";
            $this->isConnected = false;
        }
    }
}
