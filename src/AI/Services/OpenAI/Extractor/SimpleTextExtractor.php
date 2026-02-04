<?php

namespace AI\Services\OpenAI\Extractor;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\File\FileVerifier;

/**
 * Default text extractor for plain text and text-based file formats.
 * Supports common text file types like TXT, CSV, JSON, XML, Markdown, etc.
 */
class SimpleTextExtractor implements IDocumentExtractor
{
    private const ENCODING_DETECTION_LIST = ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'ASCII'];
    private const ENCODING_FALLBACK = 'ISO-8859-1';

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
     * Get text content from a text-based file.
     *
     * @param string $filePath Full path to the file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws AIServiceException If file reading fails
     */
    public function getFileContent(string $filePath, string $mimeType, string $extension): string
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new AIServiceException(sprintf('Failed to read file: %s', $filePath), $filePath);
        }

        if (!mb_check_encoding($content, 'UTF-8')) {
            $detectedEncoding = mb_detect_encoding(
                $content,
                self::ENCODING_DETECTION_LIST,
                true
            ) ?: self::ENCODING_FALLBACK;
        
            $converted = iconv(
                $detectedEncoding,
                'UTF-8//IGNORE',
                $content
            );
        
            if ($converted === false) {
                throw new AIServiceException(
                    sprintf('Failed to convert file encoding from %s to UTF-8: %s', $detectedEncoding, $filePath),
                    $filePath
                );
            }
        
            $content = $converted;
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
    public function isSupportFileType(string $mimeType, string $extension): bool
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
