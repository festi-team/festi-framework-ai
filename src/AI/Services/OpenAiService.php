<?php

namespace AI\Services;

use AI\Prompt\IPrompt;
use AI\Services\OpenAI\IOpenAiClient;
use AI\Config\IAIConfig;
use AI\Response\AiResponse;
use AI\Exceptions\AIServiceException;

class OpenAiService implements IAIConnection
{
    private IAIConfig $_config;
    private IOpenAiClient $_client;
    private bool $isConnected = false;

    public function __construct(IAIConfig $config, IOpenAiClient $client)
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
     * @param string $question
     * @return AiResponse
     * @throws AIServiceException
     */
    public function ask(IPrompt $prompt): AiResponse
    {
        if (!$this->isConnected) {
            throw new AIServiceException(
                "Not connected to OpenAI. Please call connect() first.",
                "N/A"
            );
        }

        $messages = [
            ['role' => 'user', 'content' => (string) $prompt],
        ];

        return $this->_client->chatCompletions($messages, $this->_config->getModelId(), $prompt->getFiles());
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
