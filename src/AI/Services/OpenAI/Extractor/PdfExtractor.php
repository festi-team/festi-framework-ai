<?php

namespace AI\Services\OpenAI\Extractor;

use AI\Services\OpenAI\File\FileVerifier;
use Smalot\PdfParser\Parser;
use SystemException;
use Throwable;

/**
 * PDF document extractor using smalot/pdfparser library.
 * Requires: composer require smalot/pdfparser
 */
class PdfExtractor implements IDocumentExtractor
{
    private const MIME_TYPE_PDF = 'application/pdf';
    private const EXTENSION_PDF = 'pdf';

    /**
     * Extract text content from a PDF file.
     *
     * @param string $filePath Full path to the PDF file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws SystemException If extraction fails or library is not available
     */
    public function extract(string $filePath, string $mimeType, string $extension): string
    {
        if (!class_exists('\Smalot\PdfParser\Parser')) {
            throw new SystemException(
                "PDF extraction requires 'smalot/pdfparser' package.".
                "Install it with: composer require smalot/pdfparser"
            );
        }

        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();

            if (empty($text)) {
                throw new SystemException('No text content found in PDF file: '.$filePath);
            }

            return $text;
        } catch (Throwable $exception) {
            throw new SystemException('Failed to extract text from PDF: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Check if this extractor supports the given file type.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return bool True if this extractor supports the file type
     */
    public function isSupportFileType(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);

        return $extension === static::EXTENSION_PDF || $mimeType === static::MIME_TYPE_PDF;
    }
}
