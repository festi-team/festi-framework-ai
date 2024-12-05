<?php

namespace AI\Response;

class Metadata
{
    private ?int $created;
    private ?string $systemFingerprint;

    public function __construct(?int $created, ?string $systemFingerprint)
    {
        $this->created = $created;
        $this->systemFingerprint = $systemFingerprint;
    }

    public function getCreated(): ?int
    {
        return $this->created;
    }

    public function getSystemFingerprint(): ?string
    {
        return $this->systemFingerprint;
    }
}
