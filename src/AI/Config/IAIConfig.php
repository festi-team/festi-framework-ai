<?php

namespace AI\Config;

interface IAIConfig
{
    public function getModel(): string;
    public function getApiKey(): ?string;
    public function getOrgId(): ?string;
    public function getEndpoint(): string;

    public function getTimeout(): int;

    public function getMaxTokens(): ?int;
}
