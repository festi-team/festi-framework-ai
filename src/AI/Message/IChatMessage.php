<?php

namespace AI\Message;

/**
 * Common interface for provider-specific chat messages.
 */
interface IChatMessage
{
    /**
     * @return string Message role (e.g. 'user', 'assistant')
     */
    public function getRole(): string;

    /**
     * @return string|array Content as string or array of content parts
     */
    public function getContent(): string|array;

    /**
     * Convert to array for API serialization.
     *
     * @return array
     */
    public function toArray(): array;
}
