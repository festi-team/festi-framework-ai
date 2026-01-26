<?php

namespace AI\Services\OpenAI\Message;

/**
 * Interface for enriching messages with file attachments.
 */
interface IMessageEnricher
{
    /**
     * Enhance messages with file content.
     *
     * @param array $messages Original messages
     * @param array $files Array of file paths
     * @return array Enhanced messages with file content
     */
    public function enrich(array $messages, array $files): array;
}
