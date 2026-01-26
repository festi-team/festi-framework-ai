<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Extractor\IDocumentExtractor;
use AI\Services\OpenAI\Extractor\IDocumentExtractorRegistry;
use AI\Services\OpenAI\File\FileVerifier;
use AI\Services\OpenAI\File\FileTypeChecker;
use AI\Services\OpenAI\File\IFileInfoDetector;
use Throwable;

/**
 * Processor for document file attachments.
 * Extracts text from documents using registered extractors.
 */
class DocumentAttachmentProcessor implements IFileAttachmentProcessor
{
    private IFileInfoDetector $_fileInfoDetector;
    private IDocumentExtractorRegistry $_extractorRegistry;

    /**
     * Initialize document attachment processor.
     *
     * @param IFileInfoDetector $fileInfoDetector
     * @param IDocumentExtractorRegistry $extractorRegistry
     */
    public function __construct(
        IFileInfoDetector $fileInfoDetector,
        IDocumentExtractorRegistry $extractorRegistry
    )
    {
        $this->_fileInfoDetector = $fileInfoDetector;
        $this->_extractorRegistry = $extractorRegistry;
    }

    /**
     * Process a document file and extract its text content. 
     * First checks for a registered extractor, then falls back to FileTypeChecker validation. 
     * Supports custom extractors for file types not in the default list.
     *
     * @param string $filePath
     * @return array
     * @throws AIServiceException
     * @throws \SystemException
     */
    public function process(string $filePath): array
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = $this->_fileInfoDetector->detect($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        $extractor = $this->_extractorRegistry->getByMimeTypeAndExtension($mimeType, $extension);

        if ($extractor === null && !FileTypeChecker::isDocument($mimeType, $extension)) {
            throw new AIServiceException("File is not a document: {$mimeType}", $filePath);
        }

        if ($extractor === null) {
            $errorMessage = $this->_extractorRegistry->hasDefaultExtractor()
                ? 'No document extractor registered for this file type.'.
                ' The default extractor supports: txt, csv, json, xml, md.'
                : 'Please register a DocumentExtractor that supports '.$extension.' files.';

            throw new AIServiceException(
                $errorMessage,
                $filePath,
                0,
                "File type: {$mimeType}, Extension: {$extension}"
            );
        }

        try {
            $extractedText = $extractor->extract($filePath, $mimeType, $extension);
            $basename = basename($filePath);
            return [
                'type' => 'text',
                'text' => "\n\n--- Content from {$basename} ---\n{$extractedText}"
            ];
        } catch (Throwable $exception) {
            $extractorClass = get_class($extractor);

            throw new AIServiceException(
                'Document text extraction failed: '.$exception->getMessage(),
                $filePath,
                0,
                'File type: '.$mimeType.', Extension: '.$extension.', Extractor: '.$extractorClass
            );
        }
    }
}
