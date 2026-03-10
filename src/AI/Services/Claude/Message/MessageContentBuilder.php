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
class MessageContentBuilder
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
     * @param ChatMessage[] $messages
     * @param array $files
     * @return ChatMessage[]
     */
    public function getPreparedWithFiles(array $messages, array $files): array
    {
        if (empty($files)) {
            return $messages;
        }

        $lastUserIndex = $this->_findLastUserMessageIndex($messages);

        if ($lastUserIndex === null) {
            return $messages;
        }

        $messages[$lastUserIndex] = $this->_getPreparedWithContentParts(
            $messages[$lastUserIndex],
            $files
        );

        return $messages;
    }

    /**
     * Find the index of the last message with role 'user'.
     *
     * @param ChatMessage[] $messages
     * @return int|null
     */
    private function _findLastUserMessageIndex(array $messages): ?int
    {
        $lastIndex = null;

        foreach ($messages as $index => $message) {
            if ($message->getRole() === 'user') {
                $lastIndex = $index;
            }
        }

        return $lastIndex;
    }

    /**
     * Assemble content parts for a single message with file attachments.
     *
     * @param ChatMessage $message
     * @param array $files
     * @return ChatMessage
     */
    private function _getPreparedWithContentParts(ChatMessage $message, array $files): ChatMessage
    {
        $textContent = is_string($message->getContent()) ? $message->getContent() : '';
        $nonTextParts = [];

        foreach ($files as $filePath) {
            $part = $this->_getPreparedFileContent($filePath);

            if ($part->getType() === 'text') {
                $textContent .= "\n\n".$part->toArray()['text'];
            } else {
                $nonTextParts[] = $part->toArray();
            }
        }

        $contentParts = [];

        if (!empty($textContent)) {
            $contentParts[] = ContentPart::text($textContent)->toArray();
        }

        $contentParts = array_merge($contentParts, $nonTextParts);

        return new ChatMessage($message->getRole(), $contentParts);
    }

    /**
     * Process a file and route it to the appropriate content part type.
     *
     * @param string $filePath
     * @return ContentPart
     * @throws AIServiceException
     */
    private function _getPreparedFileContent(string $filePath): ContentPart
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (FileInfo::isImage($mimeType, $extension)) {
            $base64 = base64_encode(file_get_contents($filePath));
            return ContentPart::image($mimeType, $base64);
        }

        if ($mimeType === 'application/pdf') {
            $base64 = base64_encode(file_get_contents($filePath));
            return ContentPart::document($mimeType, $base64);
        }

        $extractor = $this->_extractorRegistry->find($mimeType, $extension);

        if ($extractor) {
            return ContentPart::text($extractor->getFileContent($filePath, $mimeType, $extension));
        }

        $content = file_get_contents($filePath);

        if (!mb_check_encoding($content, 'UTF-8')) {
            throw new AIServiceException(
                sprintf('File "%s" appears to be binary and cannot be sent as text', basename($filePath)),
                $filePath
            );
        }

        return ContentPart::text($content);
    }
}
