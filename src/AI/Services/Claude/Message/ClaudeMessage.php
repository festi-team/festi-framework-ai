<?php

namespace AI\Services\Claude\Message;

/**
 * Value object for Claude chat message.
 * Ensures type safety for role and content.
 */
class ClaudeMessage
{
    private const FIELD_ROLE    = 'role';
    private const FIELD_CONTENT = 'content';

    private string $_role;

    /** @var string|array */
    private mixed $_content;

    /**
     * @param string $role Message role ('user' or 'assistant')
     * @param string|array $content Message content: string or array of content parts for multimodal
     */
    public function __construct(string $role, string|array $content)
    {
        $this->_role = $role;
        $this->_content = $content;
    }

    /**
     * @return string Message role ('user' or 'assistant')
     */
    public function getRole(): string
    {
        return $this->_role;
    }

    /**
     * @return string|array Content as string or array of content parts
     */
    public function getContent(): string|array
    {
        return $this->_content;
    }

    /**
     * Convert to array for API serialization.
     *
     * @return array{role: string, content: string|array}
     */
    public function toArray(): array
    {
        return [
            static::FIELD_ROLE    => $this->_role,
            static::FIELD_CONTENT => $this->_content,
        ];
    }
}
