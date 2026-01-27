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
            throw new AIServiceException(__('File is not a document: %s', $mimeType), $filePath);
        }

        if ($extractor === null) {
            $errorMessage = $this->_extractorRegistry->hasDefaultExtractor()
                ? __('No document extractor registered for this file type.').
                ' '.__('The default extractor supports: txt, csv, json, xml, md.')
                : __('Please register a DocumentExtractor that supports %s files.', $extension);

            throw new AIServiceException(
                $errorMessage,
                $filePath,
                0,
                __('File type: %s, Extension: %s', $mimeType, $extension)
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
                __('Document text extraction failed: %s', $exception->getMessage()),
                $filePath,
                0,
                __('File type: %s, Extension: %s, Extractor: %s', $mimeType, $extension, $extractorClass)
            );
        }
    }
}
