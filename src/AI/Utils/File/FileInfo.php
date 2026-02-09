<?php

namespace AI\Utils\File;

/**
 * File information (MIME type and extension) from a path.
 */
class FileInfo
{
    private string $_mimeType;
    private string $_extension;

    public function __construct(string $mimeType, string $extension)
    {
        $this->_mimeType = $mimeType;
        $this->_extension = $extension;
    }

    /**
     * Detect MIME type and extension for a file path.
     *
     * @param string $filePath
     * @return self
     */
    public static function fromPath(string $filePath): self
    {
        $mimeType = mime_content_type($filePath);

        if ($mimeType === false) {
            $mimeType = 'application/octet-stream';
        }

        return new self(
            $mimeType,
            strtolower((string) pathinfo($filePath, PATHINFO_EXTENSION))
        );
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

    /**
     * Whether the given MIME type and extension are an image (for routing/validation).
     *
     * @param string $mimeType
     * @param string $extension
     * @return bool
     */
    public static function isImage(string $mimeType, string $extension): bool
    {
        $mimes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        $extensions = ['jpeg', 'jpg', 'png', 'gif', 'webp', 'bmp'];

        return in_array($mimeType, $mimes) || in_array(strtolower($extension), $extensions);
    }
}
