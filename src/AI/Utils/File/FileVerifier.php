<?php

namespace AI\Utils\File;

use AI\Exceptions\AIServiceException;

/**
 * File verification utility.
 * Provides static methods to verify file existence and readability.
 * Resolves paths with realpath() to prevent directory traversal.
 */
class FileVerifier
{
    /**
     * Verify that a file exists and optionally that it is under an allowed base path.
     *
     * @param string $filePath Path to the file
     * @param string|null $allowedBasePath If set, resolved path must be under this directory
     * @throws AIServiceException If file does not exist or path is outside allowed base
     */
    public static function verifyExists(string $filePath, ?string $allowedBasePath = null): void
    {
        $resolved = realpath($filePath);

        if ($resolved === false) {
            throw new AIServiceException(sprintf('File does not exist: %s', $filePath), 'N/A');
        }

        if ($allowedBasePath !== null) {
            $baseResolved = realpath($allowedBasePath);

            if ($baseResolved === false) {
                throw new AIServiceException(sprintf('Allowed base path does not exist: %s', $allowedBasePath), 'N/A');
            }

            $basePath = $baseResolved.DIRECTORY_SEPARATOR;

            if (strpos($resolved, $basePath) !== 0 && $resolved !== $baseResolved) {
                throw new AIServiceException(sprintf('File path is outside allowed base: %s', $filePath), 'N/A');
            }
        }
    }

    /**
     * Verify that a file is readable.
     * Uses resolved path from realpath() when available to avoid traversal.
     *
     * @param string $filePath Path to the file
     * @throws AIServiceException If file is not readable
     */
    public static function verifyReadable(string $filePath): void
    {
        $resolved = realpath($filePath);

        $pathToCheck = $resolved !== false ? $resolved : $filePath;

        if (!is_readable($pathToCheck)) {
            throw new AIServiceException(sprintf('File is not readable: %s', $filePath), 'N/A');
        }
    }
}
