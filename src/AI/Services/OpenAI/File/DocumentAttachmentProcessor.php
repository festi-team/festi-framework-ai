<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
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
     * @return array Content part: either ['type' => 'text', 'text' => ...] or ['type' => 'file', 'file' => ...]
     * @throws AIServiceException If the file is unreadable or extraction fails
     */
    public function getFileContent(string $filePath): array
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        $extractor = $this->_extractorRegistry->getByMimeTypeAndExtension($mimeType, $extension);
        $basename = basename($filePath);

        if ($extractor === null) {
            return $this->_getFilePart($filePath, $mimeType, $basename);
        }

        try {
            $content = $extractor->getFileContent($filePath, $mimeType, $extension);

            return [
                'type' => 'text',
                'text' => "\n\n--- Content from ".$basename." ---\n".$content
            ];
        } catch (Throwable $exception) {
            $extractorClass = get_class($extractor);

            throw new AIServiceException(
                sprintf('Document text extraction failed: %s', $exception->getMessage()),
                $filePath,
                0,
                sprintf('File type: %s, Extension: %s, Extractor: %s', $mimeType, $extension, $extractorClass)
            );
        }
    }

    /**
     * Build a message content part for a file when no extractor is registered.
     * Reads file as raw bytes, base64-encodes, and returns type "file" so the LLM reads it server-side.
     *
     * @param string $filePath Full path to the file
     * @param string $mimeType MIME type (e.g. application/pdf)
     * @param string $basename File basename for the API
     * @return array Content part: ['type' => 'file', 'file' => ['filename' => ..., 'file_data' => 'data:...;base64,']]
     * @throws AIServiceException If the file cannot be read
     */
    private function _getFilePart(string $filePath, string $mimeType, string $basename): array
    {
        $bytes = file_get_contents($filePath);

        if ($bytes === false) {
            throw new AIServiceException('File could not be read', $filePath);
        }

        $fileData = 'data:'.$mimeType.';base64,'.base64_encode($bytes);

        return [
            'type' => 'file',
            'file' => [
                'filename' => $basename,
                'file_data' => $fileData,
            ],
        ];
    }
}
