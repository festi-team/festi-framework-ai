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
    private ?array $_jsonSchema;

    /**
     * @param ChatMessage[] $messages
     * @param string $model
     * @param array $files
     * @param int|null $maxTokens
     * @param array|null $jsonSchema
     */
    public function __construct(
        array $messages,
        string $model,
        array $files = [],
        ?int $maxTokens = null,
        ?array $jsonSchema = null
    )
    {
        $this->_messages = $messages;
        $this->_model = $model;
        $this->_files = $files;
        $this->_maxTokens = $maxTokens;
        $this->_jsonSchema = $jsonSchema;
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

    /**
     * @return array|null
     */
    public function getJsonSchema(): ?array
    {
        return $this->_jsonSchema;
    }
}
