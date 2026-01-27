<?php

namespace AI\Services\OpenAI\Extractor;

use AI\Exceptions\AIServiceException;

/**
 * Interface for document text extractors.
 * Implementations should extract text content from various document file types.
 */
interface IDocumentExtractor
{
    /**
     * Get text content from a document file.
     *
     * @param string $filePath Full path to the document file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws AIServiceException If extraction fails
     */
    public function getFileContent(string $filePath, string $mimeType, string $extension): string;

    /**
     * Check if this extractor can handle the given file type.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return bool True if this extractor supports the file type
     */
    public function isSupportFileType(string $mimeType, string $extension): bool;
}
