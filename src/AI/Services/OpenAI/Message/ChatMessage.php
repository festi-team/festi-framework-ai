<?php

namespace AI\Services\OpenAI\Message;

use InvalidArgumentException;

/**
 * Value object for OpenAI chat message.
 * Ensures type safety for role and content.
 */
class ChatMessage
{
    public function __construct(
        private readonly string $_role,
        private readonly mixed $_content
    ) 
    {
    }

    /**
     * Create a message from array (e.g. when validating external input).
     *
     * @param array{role: string, content: string|array} $data
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['role']) || !array_key_exists('content', $data)) {
            throw new InvalidArgumentException('Message must have "role" and "content" keys');
        }

        return new self((string) $data['role'], $data['content']);
    }

    public function getRole(): string
    {
        return $this->_role;
    }

    /**
     * @return string|array Content as string or array of content parts (for multimodal)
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
            'role' => $this->_role,
            'content' => $this->_content,
        ];
    }
}
