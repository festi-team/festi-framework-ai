<?php

namespace AI\Services\OpenAI\Extractor;

use SystemException;

/**
 * Default text extractor for plain text and text-based file formats.
 * Supports common text file types like TXT, CSV, JSON, XML, Markdown, etc.
 */
class SimpleTextExtractor implements IDocumentExtractor
{
    private array $_supportedExtensions = [
        'txt',
        'csv',
        'json',
        'xml',
        'md',
        'markdown',
        'log',
        'ini',
        'conf',
        'yaml',
        'yml'
    ];

    private array $_supportedMimeTypes = [
        'text/plain',
        'text/csv',
        'application/json',
        'text/xml',
        'application/xml',
        'text/markdown',
        'text/x-log'
    ];

    /**
     * Extract text content from a text-based file.
     *
     * @param string $filePath Full path to the file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws SystemException If file reading fails
     */
    public function extract(string $filePath, string $mimeType, string $extension): string
    {
        if (!file_exists($filePath)) {
            throw new SystemException("File does not exist: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new SystemException("File is not readable: {$filePath}");
        }

        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new SystemException("Failed to read file: {$filePath}");
        }

        // Validate and convert encoding to UTF-8
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', mb_detect_encoding($content) ?: 'UTF-8');
        }

        return $content;
    }

    /**
     * Check if this extractor supports the given file type.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return bool True if this extractor supports the file type
     */
    public function supports(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);
        return in_array($extension, $this->_supportedExtensions) || in_array($mimeType, $this->_supportedMimeTypes);
    }

    /**
     * Add a supported file extension.
     *
     * @param string $extension File extension (without dot)
     * @return self For method chaining
     */
    public function addSupportedExtension(string $extension): self
    {
        $extension = strtolower($extension);
        if (!in_array($extension, $this->_supportedExtensions)) {
            $this->_supportedExtensions[] = $extension;
        }
        return $this;
    }

    /**
     * Add a supported MIME type.
     *
     * @param string $mimeType MIME type
     * @return self For method chaining
     */
    public function addSupportedMimeType(string $mimeType): self
    {
        if (!in_array($mimeType, $this->_supportedMimeTypes)) {
            $this->_supportedMimeTypes[] = $mimeType;
        }
        return $this;
    }
}
