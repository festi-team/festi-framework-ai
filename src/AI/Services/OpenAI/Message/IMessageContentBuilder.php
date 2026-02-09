<?php

namespace AI\Services\OpenAI\Message;

/**
 * Interface for building message content with file attachments.
 */
interface IMessageContentBuilder
{
    /**
     * Build message content with files.
     *
     * @param ChatMessage[] $messages Original messages
     * @param array $files Array of file paths
     * @return ChatMessage[] Messages with file content
     */
    public function getPreparedWithFiles(array $messages, array $files): array;
}
