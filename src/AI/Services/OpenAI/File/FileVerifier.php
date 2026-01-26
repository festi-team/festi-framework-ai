<?php

namespace AI\Services\OpenAI\File;

use SystemException;

/**
 * File verification utility.
 * Provides static methods to verify file existence and readability.
 */
class FileVerifier
{
    /**
     * Verify that a file exists.
     *
     * @param string $filePath Path to the file
     * @throws SystemException If file does not exist
     */
    public static function verifyExists(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new SystemException("File does not exist: {$filePath}");
        }
    }

    /**
     * Verify that a file is readable.
     *
     * @param string $filePath Path to the file
     * @throws SystemException If file is not readable
     */
    public static function verifyReadable(string $filePath): void
    {
        if (!is_readable($filePath)) {
            throw new SystemException("File is not readable: {$filePath}");
        }
    }
}
