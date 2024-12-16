<?php

namespace AI\Services;

use AI\Prompt\IPrompt;
use AI\Services\Ollama\IOllamaClient;
use AI\Config\IAIConfig;
use AI\Response\AiResponse;
use AI\Exceptions\AIServiceException;

class OllamaService implements IAIConnection
{
    private IAIConfig $_config;
    private IOllamaClient $_client;
    private bool $isConnected = false;

    public function __construct(IAIConfig $config, IOllamaClient $client)
    {
        $this->_config = $config;
        $this->_client = $client;
    }

    public function connect(): bool
    {
        try {
            $result = $this->_client->getModels();
            $this->isConnected = true;
            echo "Successfully connected to Ollama.\n";
        } catch (AIServiceException $e) {
            throw new AIServiceException(
                "Failed to connect to Ollama. Please check your credentials and endpoint.",
                $e->getEndpoint(),
                $e->getHttpCode(),
                $e->getApiError()
            );
        }

        return $this->isConnected;
    }

    public function ask(IPrompt $prompt): AiResponse
    {
        if (!$this->isConnected) {
            throw new AIServiceException(
                "Not connected to Ollama. Please call connect() first.",
                "N/A"
            );
        }

        return $this->_client->chat($prompt);
    }

    public function disconnect(): void
    {
        if ($this->isConnected) {
            echo "Disconnecting from Ollama...\n";
            $this->isConnected = false;
        }
    }
}
