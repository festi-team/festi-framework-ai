<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\File\FileVerifier;
use AI\Services\OpenAI\File\FileTypeChecker;
use AI\Services\OpenAI\File\IFileInfoDetector;
use SystemException;

/**
 * Processor for image file attachments.
 * Converts images to base64-encoded data URLs.
 */
class ImageAttachmentProcessor implements IFileAttachmentProcessor
{
    private IFileInfoDetector $_fileInfoDetector;

    /**
     * Initialize image attachment processor.
     *
     * @param IFileInfoDetector $fileInfoDetector
     */
    public function __construct(IFileInfoDetector $fileInfoDetector)
    {
        $this->_fileInfoDetector = $fileInfoDetector;
    }

    /**
     * Process an image file and return its base64-encoded representation.
     *
     * @param string $filePath
     * @return array
     * @throws AIServiceException
     * @throws SystemException
     */
    public function process(string $filePath): array
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = $this->_fileInfoDetector->detect($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (!FileTypeChecker::isImage($mimeType, $extension)) {
            throw new AIServiceException("File is not an image: {$mimeType}", $filePath);
        }

        $fileData = base64_encode(file_get_contents($filePath));

        return [
            'type'      => 'image_url',
            'image_url' => [
                'url' => "data:{$mimeType};base64,{$fileData}",
            ],
        ];
    }
}
