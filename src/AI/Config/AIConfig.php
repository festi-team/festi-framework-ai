<?php


namespace AI\Config;


class AIConfig implements IAIConfig
{
    private string $_model;
    private ?string $_apiKey;
    private ?string $_orgId;
    private ?string $_endpoint;

    private int $_timeout;

    private ?int $_maxTokens;

    public function __construct(
        string $model,
        ?string $apiKey = null,
        ?string $orgId = null,
        ?string $endpoint = null,
        int $timeout = 30,
        ?int $maxTokens = null
    )
    {
        $this->_model = $model;
        $this->_apiKey = $apiKey;
        $this->_orgId = $orgId;
        $this->_endpoint = $endpoint;
        $this->_timeout = $timeout;
        $this->_maxTokens = $maxTokens;
    }

    public function getModel(): string
    {
        return $this->_model;
    }

    public function getApiKey(): ?string
    {
        return $this->_apiKey;
    }

    public function getOrgId(): ?string
    {
        return $this->_orgId;
    }

    public function getEndpoint(): ?string
    {
        return $this->_endpoint;
    }

    public function getTimeout(): int
    {
        return $this->_timeout;
    }

    public function getMaxTokens(): ?int
    {
        return $this->_maxTokens;
    }
}
