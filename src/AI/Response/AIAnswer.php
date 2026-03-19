<?php

namespace AI\Response;

class AIAnswer
{
    private int $_index;
    private string $_content;
    private string $_role;
    private ?string $_finishReason;

    public function __construct(int $index, string $content, string $role, ?string $finishReason)
    {
        $this->_index = $index;
        $this->_content = $content;
        $this->_role = $role;
        $this->_finishReason = $finishReason;
    }

    public function getIndex(): int
    {
        return $this->_index;
    }

    public function getContent(): string
    {
        return $this->_content;
    }

    public function getRole(): string
    {
        return $this->_role;
    }

    public function getFinishReason(): ?string
    {
        return $this->_finishReason;
    }

    /**
     * Convert to provider-agnostic array for serialization.
     *
     * @return array{index: int, content: string, role: string, finish_reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'index'         => $this->_index,
            'content'       => $this->_content,
            'role'          => $this->_role,
            'finish_reason' => $this->_finishReason,
        ];
    }
}
