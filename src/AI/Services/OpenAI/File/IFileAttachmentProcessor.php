<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Message\ContentPart;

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
     * @return ContentPart Content part (text, image_url, or file)
     * @throws AIServiceException If processing fails
     */
    public function getFileContent(string $filePath): ContentPart;
}
