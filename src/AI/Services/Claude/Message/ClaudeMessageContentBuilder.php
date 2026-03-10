<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\File\FileInfo;
use AI\Utils\File\FileVerifier;

/**
 * Builds Claude message content with file attachments.
 * Routes files to appropriate content parts (image, document, or text extraction).
 */
class ClaudeMessageContentBuilder
{
    private IDocumentExtractorRegistry $_extractorRegistry;

    /**
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     */
    public function __construct(?IDocumentExtractorRegistry $extractorRegistry = null)
    {
        $this->_extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
    }

    /**
     * Build message content with files.
     * Processes files and adds them to message content as Claude content parts.
     *
     * @param ClaudeMessage[] $messages
     * @param array $files
     * @return ClaudeMessage[]
     */
    public function getPreparedWithFiles(array $messages, array $files): array
    {
        if (empty($files)) {
            return $messages;
        }

        return array_map(
            fn(ClaudeMessage $message) => $this->_getPreparedWithContentParts($message, $files),
            $messages
        );
    }

    /**
     * Assemble content parts for a single message with file attachments.
     *
     * @param ClaudeMessage $message
     * @param array $files
     * @return ClaudeMessage
     */
    private function _getPreparedWithContentParts(ClaudeMessage $message, array $files): ClaudeMessage
    {
        $textContent = is_string($message->getContent()) ? $message->getContent() : '';
        $nonTextParts = [];

        foreach ($files as $filePath) {
            $part = $this->_getPreparedFileContent($filePath);

            if ($part->getType() === 'text') {
                $textContent .= "\n\n" . $part->toArray()['text'];
            } else {
                $nonTextParts[] = $part->toArray();
            }
        }

        $contentParts = [];

        if (!empty($textContent)) {
            $contentParts[] = ClaudeContentPart::text($textContent)->toArray();
        }

        $contentParts = array_merge($contentParts, $nonTextParts);

        return new ClaudeMessage($message->getRole(), $contentParts);
    }

    /**
     * Process a file and route it to the appropriate content part type.
     *
     * @param string $filePath
     * @return ClaudeContentPart
     * @throws AIServiceException
     */
    private function _getPreparedFileContent(string $filePath): ClaudeContentPart
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (FileInfo::isImage($mimeType, $extension)) {
            $base64 = base64_encode(file_get_contents($filePath));
            return ClaudeContentPart::image($mimeType, $base64);
        }

        if ($extension === 'pdf') {
            $base64 = base64_encode(file_get_contents($filePath));
            return ClaudeContentPart::document($mimeType, $base64);
        }

        // For other document types, try text extraction
        $extractor = $this->_extractorRegistry->find($mimeType, $extension);

        if ($extractor !== null) {
            $text = $extractor->getFileContent($filePath, $mimeType, $extension);
            return ClaudeContentPart::text($text);
        }

        // Fallback: read as plain text
        $text = file_get_contents($filePath);
        return ClaudeContentPart::text($text);
    }
}
