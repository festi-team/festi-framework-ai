<?php

namespace AI\Services\OpenAI\Message;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\File\DocumentAttachmentProcessor;
use AI\Services\OpenAI\File\IFileAttachmentProcessor;
use AI\Services\OpenAI\File\ImageAttachmentProcessor;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\File\FileInfo;

/**
 * Builds message content with file attachments.
 * Routes files to appropriate processors (image or document).
 */
class MessageContentBuilder implements IMessageContentBuilder
{
    private const CONTENT_TYPE_TEXT = 'text';
    private const ROLE_USER = 'user';

    private IFileAttachmentProcessor $_imageProcessor;
    private IFileAttachmentProcessor $_documentProcessor;

    /**
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     * @param IFileAttachmentProcessor|null $imageProcessor
     * @param IFileAttachmentProcessor|null $documentProcessor
     */
    public function __construct(
        ?IDocumentExtractorRegistry $extractorRegistry = null,
        ?IFileAttachmentProcessor $imageProcessor = null,
        ?IFileAttachmentProcessor $documentProcessor = null
    )
    {
        $extractorRegistry = $extractorRegistry ?? new DocumentTextExtractorRegistry();
        $this->_imageProcessor = $imageProcessor ?? new ImageAttachmentProcessor();
        $this->_documentProcessor = $documentProcessor ?? new DocumentAttachmentProcessor($extractorRegistry);
    }

    /**
     * Build message content with files.
     * Processes files and adds them to message content as text or image_url parts.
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
            if ($message->getRole() === static::ROLE_USER) {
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
            $fileContent = $this->_getPreparedFileContent($filePath);

            if ($fileContent->getType() === static::CONTENT_TYPE_TEXT) {
                $textContent .= $fileContent->getText();
            } else {
                $nonTextParts[] = $fileContent->toArray();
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
     * Process a file and route it to the appropriate processor (image or document).
     *  Checks for custom extractors first to support custom file types.
     *
     * @param string $filePath
     * @return ContentPart
     * @throws AIServiceException
     */
    private function _getPreparedFileContent(string $filePath): ContentPart
    {
        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (FileInfo::isImage($mimeType, $extension)) {
            return $this->_imageProcessor->getFileContent($filePath);
        }

        return $this->_documentProcessor->getFileContent($filePath);
    }
}
