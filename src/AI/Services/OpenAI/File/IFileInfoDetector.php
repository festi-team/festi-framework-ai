<?php

namespace AI\Services\OpenAI\File;

/**
 * Interface for detecting file information (MIME type and extension).
 */
interface IFileInfoDetector
{
    /**
     * Detect file information.
     *
     * @param string $filePath
     * @return FileInfo
     */
    public function detect(string $filePath): FileInfo;
}
