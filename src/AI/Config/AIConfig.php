<?php


namespace AI\Config;


class AIConfig implements IAIConfig
{
    private string $model;
    private ?string $apiKey;
    private ?string $orgId;
    private ?string $endpoint;

    private int $timeout;


    public function __construct(
        string $model,
        ?string $apiKey = null,
        ?string $orgId = null,
        ?string $endpoint = null,
        int $timeout = 30 // Default timeout set to 30 seconds
    )
    {
        $this->model = $model;
        $this->apiKey = $apiKey;
        $this->orgId = $orgId;
        $this->endpoint = $endpoint ?? "https://api.openai.com/v1/";
        $this->timeout = $timeout;
    }

    public function getModel(): string
    {
        return $this->model;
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
