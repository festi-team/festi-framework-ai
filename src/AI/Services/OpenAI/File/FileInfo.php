<?php

namespace AI\Services\OpenAI\File;

/**
 * File information object containing MIME type and extension.
 */
class FileInfo
{
    private string $_mimeType;
    private string $_extension;

    /**
     * Initialize file information.
     *
     * @param string $mimeType
     * @param string $extension
     */
    public function __construct(string $mimeType, string $extension)
    {
        $this->_mimeType = $mimeType;
        $this->_extension = $extension;
    }

    /**
     * Get MIME type of the file.
     *
     * @return string
     */
    public function getMimeType(): string
    {
        return $this->_mimeType;
    }

    /**
     * Get file extension.
     *
     * @return string
     */
    public function getExtension(): string
    {
        return $this->_extension;
    }
}
