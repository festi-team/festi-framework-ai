<?php

namespace AI\Config;

interface IAIConfig
{
    public function getModelId(): string;
    public function getApiKey(): ?string;
    public function getOrgId(): ?string;
    public function getEndpoint(): string;

    public function getTimeout(): int;
}
