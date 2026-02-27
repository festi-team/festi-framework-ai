<?php

namespace AI\Services\OpenAI\Request;

use AI\Services\OpenAI\Message\ChatMessage;

class ChatCompletionRequest
{
    /**
     * @var ChatMessage[]
     */
    private array $_messages;
    private string $_model;
    private array $_files;
    private ?int $_maxTokens;

    /**
     * @param ChatMessage[] $messages
     * @param string $model
     * @param array $files
     * @param int|null $maxTokens
     */
    public function __construct(
        array $messages,
        string $model,
        array $files = [],
        ?int $maxTokens = null
    )
    {
        $this->_messages = $messages;
        $this->_model = $model;
        $this->_files = $files;
        $this->_maxTokens = $maxTokens;
    }

    /**
     * @return ChatMessage[]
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
     * @return array
     */
    public function getFiles(): array
    {
        return $this->_files;
    }

    /**
     * @return int|null
     */
    public function getMaxTokens(): ?int
    {
        return $this->_maxTokens;
    }
}
