<?php

namespace AI\Response;

class AIAnswer
{
    private int $index;
    private string $content;
    private string $role;
    private ?string $finishReason;

    public function __construct(int $index, string $content, string $role, ?string $finishReason)
    {
        $this->index = $index;
        $this->content = $content;
        $this->role = $role;
        $this->finishReason = $finishReason;
    }

    public function getIndex(): int
    {
        return $this->index;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getFinishReason(): ?string
    {
        return $this->finishReason;
    }

    /**
     * Convert to provider-agnostic array for serialization.
     *
     * @return array{index: int, content: string, role: string, finish_reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'index'         => $this->index,
            'content'       => $this->content,
            'role'          => $this->role,
            'finish_reason' => $this->finishReason,
        ];
    }
}
