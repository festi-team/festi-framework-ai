<?php

namespace AI\Services\OpenAI\Message;

use AI\Exceptions\AIServiceException;
use AI\Message\IChatMessage;

/**
 * Value object for OpenAI chat message.
 * Ensures type safety for role and content.
 */
class ChatMessage implements IChatMessage
{
    private const FIELD_ROLE    = 'role';
    private const FIELD_CONTENT = 'content';

    /**
     * @param string $_role Message role (e.g. 'user', 'assistant', 'system')
     * @param string|array|null $_content Message content: string or array of ContentPart for multimodal
     */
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
     * @throws AIServiceException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data[static::FIELD_ROLE]) || !array_key_exists(static::FIELD_CONTENT, $data)) {
            $msg = 'Message must have "'.static::FIELD_ROLE.'" and "'.static::FIELD_CONTENT.'" keys';
            throw new AIServiceException($msg, 'N/A');
        }

        return new self((string) $data[static::FIELD_ROLE], $data[static::FIELD_CONTENT]);
    }

    /**
     * @return string Message role (e.g. 'user', 'assistant', 'system')
     */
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
            static::FIELD_ROLE    => $this->_role,
            static::FIELD_CONTENT => $this->_content,
        ];
    }
}
