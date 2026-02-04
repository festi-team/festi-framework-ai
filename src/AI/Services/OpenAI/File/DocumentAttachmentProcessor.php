<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Extractor\IDocumentExtractorRegistry;
use AI\Services\OpenAI\File\FileVerifier;
use Throwable;

/**
 * Processor for document file attachments.
 * Extracts text using registered extractors only.
 */
class DocumentAttachmentProcessor implements IFileAttachmentProcessor
{
    private IDocumentExtractorRegistry $_extractorRegistry;

    public function __construct(IDocumentExtractorRegistry $extractorRegistry)
    {
        $this->_extractorRegistry = $extractorRegistry;
    }

    /**
     * Process a document file and extract its text content.
     *
     * @param string $filePath
     * @return array
     * @throws AIServiceException
     */
    public function getFileContent(string $filePath): array
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        $extractor = $this->_extractorRegistry->getByMimeTypeAndExtension($mimeType, $extension);

        if ($extractor === null) {
            throw new AIServiceException(
                'No document extractor registered for this file type. Supported: txt, csv, json, xml, md, pdf. '
                .sprintf('Requested: %s (%s).', $extension, $mimeType),
                $filePath,
                0,
                sprintf('File type: %s, Extension: %s', $mimeType, $extension)
            );
        }

        try {
            $content = $extractor->getFileContent($filePath, $mimeType, $extension);
            $basename = basename($filePath);
            return [
                'type' => 'text',
                'text' => sprintf("\n\n--- Content from %s ---\n%s", $basename, $content)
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
}
