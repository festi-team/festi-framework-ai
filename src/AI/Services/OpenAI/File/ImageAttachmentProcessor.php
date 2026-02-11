<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;
use AI\Services\OpenAI\Message\ContentPart;
use AI\Utils\File\FileInfo;
use AI\Utils\File\FileVerifier;

/**
 * Processor for image file attachments.
 * Converts images to base64-encoded data URLs.
 */
class ImageAttachmentProcessor implements IFileAttachmentProcessor
{

    /**
     * Process an image file and return its base64-encoded representation.
     *
     * @param string $filePath
     * @return ContentPart
     * @throws AIServiceException
     */
    public function getFileContent(string $filePath): ContentPart
    {
        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        $fileInfo = FileInfo::fromPath($filePath);
        $mimeType = $fileInfo->getMimeType();
        $extension = $fileInfo->getExtension();

        if (!FileInfo::isImage($mimeType, $extension)) {
            throw new AIServiceException(sprintf('File is not an image: %s', $mimeType), 'N/A');
        }

        $fileData = base64_encode(file_get_contents($filePath));
        $dataUrl = sprintf('data:%s;base64,%s', $mimeType, $fileData);

        return ContentPart::imageUrl($dataUrl);
    }
}
