<?php

namespace AI\Services\OpenAI\Message;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Extractor\DocumentTextExtractorRegistry;
use AI\Services\OpenAI\File\IFileAttachmentProcessor;
use AI\Services\OpenAI\File\ImageAttachmentProcessor;
use AI\Services\OpenAI\File\DocumentAttachmentProcessor;
use AI\Services\OpenAI\File\IFileInfoDetector;
use AI\Services\OpenAI\File\FileInfoDetector;
use AI\Services\OpenAI\File\FileTypeChecker;
use AI\Services\OpenAI\Extractor\IDocumentExtractorRegistry;

/**
 * Enriches messages with file attachments.
 * Routes files to appropriate processors (image or document).
 */
class MessageEnricher implements IMessageEnricher
{
    private IFileInfoDetector $_fileInfoDetector;
    private IFileAttachmentProcessor $_imageProcessor;
    private IFileAttachmentProcessor $_documentProcessor;
    private IDocumentExtractorRegistry $_extractorRegistry;

    /**
     * Initialize message enricher with optional dependencies.
     *
     * @param IFileInfoDetector|null $fileInfoDetector
     * @param IFileAttachmentProcessor|null $imageProcessor
     * @param IFileAttachmentProcessor|null $documentProcessor
     * @param IDocumentExtractorRegistry|null $extractorRegistry
     */
    public function __construct(
        ?IFileInfoDetector $fileInfoDetector = null,
        ?IFileAttachmentProcessor $imageProcessor = null,
        ?IFileAttachmentProcessor $documentProcessor = null,
        ?IDocumentExtractorRegistry $extractorRegistry = null
    )
    {
        $this->_fileInfoDetector = $fileInfoDetector ?? new FileInfoDetector();

        if ($extractorRegistry === null) {
            $extractorRegistry = new DocumentTextExtractorRegistry();
        }

        $this->_extractorRegistry = $extractorRegistry;
        $this->_imageProcessor = $imageProcessor ?? new ImageAttachmentProcessor($this->_fileInfoDetector);
        $this->_documentProcessor = $documentProcessor ?? new DocumentAttachmentProcessor(
            $this->_fileInfoDetector,
            $extractorRegistry
        );
    }

    /**
     * Enrich messages with file attachments. 
     * Processes files and adds them to message content as text or image_url parts.
     *
     * @param array $messages
     * @param array $files
     * @return array
     */
    public function enrich(array $messages, array $files): array
    {
        if (empty($files)) {
            return $messages;
        }

        return array_map(
            function ($message) use ($files) {
                $contentParts = [
                    [
                        'type' => 'text',
                        'text' => $message['content']
                    ]
                ];

                foreach ($files as $filePath) {
                    $fileContent = $this->_processFile($filePath);
                    if ($fileContent['type'] === 'text') {
                        $contentParts[0]['text'] .= $fileContent['text'];
                    } else {
                        $contentParts[] = $fileContent;
                    }
                }

                return [
                    'role'    => $message['role'],
                    'content' => $contentParts,
                ];
            },
            $messages
        );
    }

    /**
     * Process a file and route it to the appropriate processor (image or document).
     *  Checks for custom extractors first to support custom file types.
     *
     * @param string $filePath
     * @return array
     * @throws AIServiceException
     */
    private function _processFile(string $filePath): array
    {
        $fileInfo = $this->_fileInfoDetector->detect($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (FileTypeChecker::isImage($mimeType, $extension)) {
            return $this->_imageProcessor->process($filePath);
        }
        
        $extractor = $this->_extractorRegistry->getByMimeTypeAndExtension($mimeType, $extension);

        if ($extractor !== null || FileTypeChecker::isDocument($mimeType, $extension)) {
            return $this->_documentProcessor->process($filePath);
        }

        throw new AIServiceException(sprintf('Unsupported file type: %s', $mimeType), $filePath);
    }
}
