<?php


namespace AI\Config;


class AIConfig implements IAIConfig
{
    private string $modelId;
    private ?string $apiKey;
    private ?string $orgId;
    private ?string $endpoint;

    public function __construct(string $modelId, ?string $apiKey = null, ?string $orgId = null, ?string $endpoint = null)
    {
        $this->modelId = $modelId;
        $this->apiKey = $apiKey;
        $this->orgId = $orgId;
        $this->endpoint = $endpoint ?? "https://api.openai.com/v1/";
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
}
