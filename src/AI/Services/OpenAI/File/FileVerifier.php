<?php

namespace AI\Services\OpenAI\File;

use AI\Exceptions\AIServiceException;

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
     * @throws AIServiceException If file does not exist
     */
    public static function verifyExists(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new AIServiceException(sprintf('File does not exist: %s', $filePath), $filePath);
        }
    }

    /**
     * Verify that a file is readable.
     *
     * @param string $filePath Path to the file
     * @throws AIServiceException If file is not readable
     */
    public static function verifyReadable(string $filePath): void
    {
        if (!is_readable($filePath)) {
            throw new AIServiceException(sprintf('File is not readable: %s', $filePath), $filePath);
        }
    }
}
