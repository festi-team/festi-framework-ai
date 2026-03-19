<?php

namespace AI\Services\OpenAI\Message;

use AI\Message\AbstractMessageContentBuilder;
use AI\Message\IChatMessage;
use AI\Message\IContentPart;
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
class MessageContentBuilder extends AbstractMessageContentBuilder
{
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
     * @inheritDoc
     */
    protected function getPreparedFileContent(string $filePath): IContentPart
    {
        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (FileInfo::isImage($mimeType, $extension)) {
            return $this->_imageProcessor->getFileContent($filePath);
        }

        return $this->_documentProcessor->getFileContent($filePath);
    }

    /**
     * @inheritDoc
     */
    protected function getTextFromFileContent(IContentPart $fileContent): string
    {
        return $fileContent->getText();
    }

    /**
     * @inheritDoc
     */
    protected function createTextContentPart(string $text): array
    {
        return ContentPart::text($text)->toArray();
    }

    /**
     * @inheritDoc
     */
    protected function createMessage(string $role, array $contentParts): IChatMessage
    {
        return new ChatMessage($role, $contentParts);
    }
}
