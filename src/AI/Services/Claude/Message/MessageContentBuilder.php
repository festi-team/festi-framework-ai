<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Message\AbstractMessageContentBuilder;
use AI\Message\IChatMessage;
use AI\Message\IContentPart;
use AI\Utils\Extractor\DocumentTextExtractorRegistry;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use AI\Utils\File\FileInfo;
use AI\Utils\File\FileVerifier;
use Throwable;

/**
 * Builds Claude message content with file attachments.
 * Routes files to appropriate content parts (image, document, or text extraction).
 */
class MessageContentBuilder extends AbstractMessageContentBuilder
{
    private const MIME_TYPE_PDF = 'application/pdf';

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
    protected function getPreparedFileContent(string $filePath): IContentPart
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        $content = file_get_contents($filePath);

        if ($content === false) {
            throw new AIServiceException(
                sprintf('Failed to read file "%s"', basename($filePath)),
                $filePath
            );
        }

        if (FileInfo::isImage($mimeType, $extension)) {
            return ContentPart::image($mimeType, base64_encode($content));
        }

        $extractedText = $this->_getExtractedText($filePath, $mimeType, $extension);

        if (!empty($extractedText)) {
            return ContentPart::text($extractedText);
        }

        return $this->_createFallbackPart($content, $filePath, $mimeType);
    }

    /**
     * Extract text content using a registered extractor.
     * For PDFs, returns null on failure so the fallback sends raw document.
     * For other types, re-throws the exception.
     *
     * @param string $filePath
     * @param string $mimeType
     * @param string $extension
     * @return string|null Extracted text or null
     * @throws AIServiceException
     */
    private function _getExtractedText(string $filePath, string $mimeType, string $extension): ?string
    {
        $extractor = $this->_extractorRegistry->find($mimeType, $extension);

        if (!$extractor) {
            return null;
        }

        try {
            return $extractor->getFileContent($filePath, $mimeType, $extension);
        } catch (Throwable $exception) {
            if (!$this->_isSupportedDocumentType($mimeType)) {
                throw new AIServiceException(
                    sprintf('Failed to extract content from "%s": %s', basename($filePath), $exception->getMessage()),
                    $filePath,
                    previous: $exception
                );
            }

            error_log(
                sprintf(
                    'PDF text extraction failed for "%s": %s',
                    basename($filePath),
                    $exception->getMessage()
                )
            );

            return null;
        }
    }

    /**
     * @param string $content
     * @param string $filePath
     * @param string $mimeType
     * @return ContentPart
     * @throws AIServiceException
     */
    private function _createFallbackPart(string $content, string $filePath, string $mimeType): ContentPart
    {
        if ($this->_isSupportedDocumentType($mimeType)) {
            return ContentPart::document($mimeType, base64_encode($content));
        }

        if (!mb_check_encoding($content, 'UTF-8')) {
            throw new AIServiceException(
                sprintf('File "%s" appears to be binary and cannot be sent as text', basename($filePath)),
                $filePath
            );
        }

        return ContentPart::text($content);
    }

    /**
     * @param string $mimeType
     * @return bool
     */
    private function _isSupportedDocumentType(string $mimeType): bool
    {
        return $mimeType === static::MIME_TYPE_PDF;
    }

    /**
     * @inheritDoc
     */
    protected function getTextFromFileContent(IContentPart $fileContent): string
    {
        return PHP_EOL.PHP_EOL.$fileContent->getText();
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
