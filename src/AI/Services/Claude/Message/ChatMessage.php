<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Message\IChatMessage;

/**
 * Value object for Claude chat message.
 * Ensures type safety for role and content.
 */
class ChatMessage implements IChatMessage
{
    public const ROLE_USER      = 'user';
    public const ROLE_ASSISTANT = 'assistant';

    private const FIELD_ROLE    = 'role';
    private const FIELD_CONTENT = 'content';

    private const ALLOWED_ROLES = [self::ROLE_USER, self::ROLE_ASSISTANT];

    private string $_role;

    /** @var string|array */
    private string|array $_content;

    /**
     * @param string $role Message role ('user' or 'assistant')
     * @param string|array $content Message content: string or array of content parts for multimodal
     * @throws AIServiceException If the role is not 'user' or 'assistant'
     */
    public function __construct(string $role, string|array $content)
    {
        if (!in_array($role, static::ALLOWED_ROLES, true)) {
            throw new AIServiceException(
                sprintf("Invalid role '%s'. Allowed roles: %s", $role, implode(', ', static::ALLOWED_ROLES)),
                'N/A'
            );
        }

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
