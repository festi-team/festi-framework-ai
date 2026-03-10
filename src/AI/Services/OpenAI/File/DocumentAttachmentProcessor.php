<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Message\ContentPart;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\File\FileInfo;
use AI\Utils\File\FileVerifier;
use Throwable;

/**
 * Processor for document file attachments for chat completions.
 *
 * - If a document extractor is registered for the file type: extracts text and returns a "text" content part.
 * - If no extractor: returns a "file" content part (base64-encoded) so the LLM reads the file server-side.
 */
class DocumentAttachmentProcessor implements IFileAttachmentProcessor
{
    private IDocumentExtractorRegistry $_extractorRegistry;

    public function __construct(IDocumentExtractorRegistry $extractorRegistry)
    {
        $this->_extractorRegistry = $extractorRegistry;
    }

    /**
     * Process a document file: use an extractor if available, otherwise send as file part for the LLM to read.
     *
     * @param string $filePath Path to the file
     * @return ContentPart Content part: either text or file type
     * @throws AIServiceException If the file is unreadable or extraction fails
     */
    public function getFileContent(string $filePath): ContentPart
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        $extractor = $this->_extractorRegistry->find($mimeType, $extension);
        $basename = basename($filePath);

        if ($extractor === null) {
            if ($this->_isSupportedFilePart($mimeType)) {
                return $this->_getFilePart($filePath, $mimeType, $basename);
            }

            throw new AIServiceException(
                sprintf('No extractor registered for file: %s (%s)', $basename, $mimeType),
                'N/A'
            );
        }

        try {
            $content = $extractor->getFileContent($filePath, $mimeType, $extension);

            if (!empty(trim($content))) {
                return ContentPart::text(
                    "\n\n--- Content from ".$basename." ---\n".$content
                );
            }

            if ($this->_isSupportedFilePart($mimeType)) {
                return $this->_getFilePart($filePath, $mimeType, $basename);
            }

            throw new AIServiceException(
                sprintf('No text content extracted from file: %s', $filePath),
                'N/A'
            );
        } catch (AIServiceException $exception) {
            if ($this->_isSupportedFilePart($mimeType)) {
                return $this->_getFilePart($filePath, $mimeType, $basename);
            }

            throw $exception;
        } catch (Throwable $exception) {
            throw new AIServiceException(
                sprintf(
                    'Document text extraction failed: %s',
                    $exception->getMessage()
                ),
                'N/A'
            );
        }
    }

    /**
     * Check if the OpenAI API supports sending this file type
     * as a base64 file content part.
     *
     * @param string $mimeType
     * @return bool
     */
    private function _isSupportedFilePart(string $mimeType): bool
    {
        return $mimeType === 'application/pdf';
    }

    /**
     * Build a message content part for a file when no extractor is registered.
     * Reads file as raw bytes, base64-encodes, and returns type "file" so the LLM reads it server-side.
     *
     * @param string $filePath Full path to the file
     * @param string $mimeType MIME type (e.g. application/pdf)
     * @param string $basename File basename for the API
     * @return ContentPart Content part with type "file"
     * @throws AIServiceException If the file cannot be read
     */
    private function _getFilePart(string $filePath, string $mimeType, string $basename): ContentPart
    {
        $result = file_get_contents($filePath);

        if ($result === false) {
            throw new AIServiceException('File could not be read', 'N/A');
        }

        $fileData = 'data:'.$mimeType.';base64,'.base64_encode($result);

        return ContentPart::file($basename, $fileData);
    }
}
