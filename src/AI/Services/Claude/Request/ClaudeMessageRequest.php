<?php

namespace AI\Services\Claude\Request;

use AI\Services\Claude\Message\ClaudeMessage;

/**
 * Request DTO for Claude Messages API.
 * Claude requires max_tokens (unlike OpenAI where it's optional).
 */
class ClaudeMessageRequest
{
    private const DEFAULT_MAX_TOKENS = 1024;

    /** @var ClaudeMessage[] */
    private array $_messages;
    private string $_model;
    private ?string $_system;
    private int $_maxTokens;
    private array $_files;

    /**
     * @param ClaudeMessage[] $messages
     * @param string $model
     * @param string|null $system System prompt (sent as top-level field in Claude API)
     * @param int $maxTokens Claude requires max_tokens (default 1024)
     * @param array $files File paths for attachments
     */
    public function __construct(
        array $messages,
        string $model,
        ?string $system = null,
        int $maxTokens = self::DEFAULT_MAX_TOKENS,
        array $files = []
    )
    {
        $this->_messages = $messages;
        $this->_model = $model;
        $this->_system = $system;
        $this->_maxTokens = $maxTokens;
        $this->_files = $files;
    }

    /**
     * @return ClaudeMessage[]
     */
    public function getMessages(): array
    {
        return $this->_messages;
    }

    /**
     * @return string
     */
    public function getModel(): string
    {
        return $this->_model;
    }

    /**
     * @return string|null
     */
    public function getSystem(): ?string
    {
        return $this->_system;
    }

    /**
     * @return int
     */
    public function getMaxTokens(): int
    {
        return $this->_maxTokens;
    }

    /**
     * @return array
     */
    public function getFiles(): array
    {
        return $this->_files;
    }
}
