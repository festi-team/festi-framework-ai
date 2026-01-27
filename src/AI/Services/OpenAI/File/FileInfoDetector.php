<?php

namespace AI\Services\OpenAI\File;

/**
 * Default file information detector using PHP built-in functions.
 */
class FileInfoDetector implements IFileInfoDetector
{
    /**
     * Get file information (MIME type and extension).
     *
     * @param string $filePath
     * @return FileInfo
     */
    public function get(string $filePath): FileInfo
    {
        return new FileInfo(
            mime_content_type($filePath),
            strtolower(pathinfo($filePath, PATHINFO_EXTENSION))
        );
    }
}
