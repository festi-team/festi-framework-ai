<?php


namespace AI\Config;


class AIConfig implements IAIConfig
{
    private string $modelId;
    private ?string $apiKey;
    private ?string $orgId;
    private ?string $endpoint;

    private int $timeout;


    public function __construct(
        string $modelId,
        ?string $apiKey = null,
        ?string $orgId = null,
        ?string $endpoint = null,
        int $timeout = 30 // Default timeout set to 30 seconds
    )
    {
        $this->modelId = $modelId;
        $this->apiKey = $apiKey;
        $this->orgId = $orgId;
        $this->endpoint = $endpoint ?? "https://api.openai.com/v1/";
        $this->timeout = $timeout;
    }

    public function getModelId(): string
    {
        return $this->modelId;
    }

    public function getApiKey(): ?string
    {
        return $this->apiKey;
    }

    public function getOrgId(): ?string
    {
        return $this->orgId;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }
}
