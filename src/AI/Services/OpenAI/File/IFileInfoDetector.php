<?php

namespace AI\Services\OpenAI\File;

/**
 * Interface for getting file information (MIME type and extension).
 */
interface IFileInfoDetector
{
    /**
     * Get file information.
     *
     * @param string $filePath
     * @return FileInfo
     */
    public function get(string $filePath): FileInfo;
}
