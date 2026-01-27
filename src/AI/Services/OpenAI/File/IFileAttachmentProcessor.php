<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;

/**
 * Interface for processing file attachments.
 * Converts files into content parts compatible with OpenAI chat messages.
 */
interface IFileAttachmentProcessor
{
    /**
     * Process a file and return a content part.
     *
     * @param string $filePath Path to the file
     * @return array Content part array (e.g., ['type' => 'text', 'text' => '...']
     * or ['type' => 'image_url', 'image_url' => [...]])
     * @throws AIServiceException If processing fails
     */
    public function getFileContent(string $filePath): array;
}
