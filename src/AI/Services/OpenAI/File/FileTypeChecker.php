<?php

namespace AI\Services\OpenAI\File;

/**
 * File type checking utility.
 * Provides static methods to check if a file is an image or document.
 */
class FileTypeChecker
{
    private static array $_imageMimeTypes = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/bmp',
    ];

    private static array $_imageExtensions = [
        'jpeg',
        'jpg',
        'png',
        'gif',
        'webp',
        'bmp',
    ];

    private static array $_documentMimeTypes = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/msword',
        'text/plain',
        'text/csv',
        'text/xml',
        'application/xml',
        'application/json',
        'text/markdown',
        'text/yaml',
        'text/x-yaml',
        'application/x-yaml',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ];

    private static array $_documentExtensions = [
        'pdf',
        'docx',
        'doc',
        'txt',
        'csv',
        'json',
        'xml',
        'md',
        'markdown',
        'log',
        'ini',
        'conf',
        'yaml',
        'yml',
        'xls',
        'xlsx'
    ];

    /**
     * Check if a file is an image based on MIME type and extension.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return bool True if the file is an image
     */
    public static function isImage(string $mimeType, string $extension): bool
    {
        return in_array($mimeType, static::$_imageMimeTypes) || in_array($extension, static::$_imageExtensions);
    }

    /**
     * Check if a file is a document based on MIME type and extension.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return bool True if the file is a document
     */
    public static function isDocument(string $mimeType, string $extension): bool
    {
        return in_array($mimeType, static::$_documentMimeTypes) || in_array($extension, static::$_documentExtensions);
    }
}
