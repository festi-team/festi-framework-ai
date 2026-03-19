<?php

namespace AI\Config;

interface IAIConfig
{
    public const DEFAULT_MAX_TOKENS = 1024;

    public function getModel(): string;
    public function getApiKey(): ?string;
    public function getOrgId(): ?string;
    public function getEndpoint(): ?string;

    public function getTimeout(): int;

    public function getMaxTokens(): ?int;
}
