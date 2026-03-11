<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Message\AbstractMessageContentBuilder;
use AI\Message\IChatMessage;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\File\FileInfo;
use AI\Utils\File\FileVerifier;

/**
 * Builds Claude message content with file attachments.
 * Routes files to appropriate content parts (image, document, or text extraction).
 */
class MessageContentBuilder extends AbstractMessageContentBuilder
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
     * @inheritDoc
     */
    protected function getPreparedFileContent(string $filePath): ContentPart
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

    /**
     * @inheritDoc
     */
    protected function getTextFromFileContent($fileContent): string
    {
        return "\n\n".$fileContent->toArray()['text'];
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
