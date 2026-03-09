<?php

namespace AI\Utils\Extractor;

use AI\Exceptions\AIServiceException;
use AI\Utils\File\FileVerifier;
use Smalot\PdfParser\Parser;
use Smalot\PdfParser\Document;
use Throwable;

/**
 * PDF document extractor using smalot/pdfparser library.
 * Requires: composer require smalot/pdfparser
 */
class PdfExtractor implements IDocumentExtractor
{
    private const ENCODING_UTF8 = 'UTF-8';
    private const MIME_TYPE_PDF = 'application/pdf';
    private const EXTENSION_PDF = 'pdf';

    /**
     * Get text content from a PDF file.
     *
     * @param string $filePath Full path to the PDF file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws AIServiceException If extraction fails or library is not available
     */
    public function getFileContent(string $filePath, string $mimeType, string $extension): string
    {
        if (!class_exists('\Smalot\PdfParser\Parser')) {
            $msg = 'PDF extraction requires \'smalot/pdfparser\' package. '.
            'Install it with: composer require smalot/pdfparser';

            throw new AIServiceException($msg, 'N/A');
        }

        FileVerifier::verifyExists($filePath);
        FileVerifier::verifyReadable($filePath);

        try {
            $text = $this->_getFileContent($filePath);

            if (!mb_check_encoding($text, static::ENCODING_UTF8)) {
                $text = mb_scrub($text, static::ENCODING_UTF8);
            }

            if (empty(trim($text))) {
                throw new AIServiceException(
                    sprintf('No text content found in PDF file: %s', $filePath),
                    'N/A'
                );
            }

            return $text;
        } catch (AIServiceException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new AIServiceException(
                sprintf('Failed to extract text from PDF: %s', $exception->getMessage()),
                'N/A',
                0,
                null,
                $exception
            );
        }
    }

    /**
     * Extract text using smalot/pdfparser library.
     *
     * @param string $filePath
     * @return string
     */
    private function _getFileContent(string $filePath): string
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);

        $text = $pdf->getText();

        if (!empty(trim($text))) {
            return $text;
        }

        return $this->_getFileContentByPage($pdf);
    }

    /**
     * Fallback: extract text page-by-page, which can succeed
     * when document-level getText() returns empty on complex PDFs.
     *
     * @param Document $pdf
     * @return string
     */
    private function _getFileContentByPage(Document $pdf): string
    {
        $text = '';

        foreach ($pdf->getPages() as $page) {
            if ($page === null) {
                continue;
            }

            $pageText = $page->getText();

            if (!empty(trim($pageText))) {
                $text .= $pageText."\n";
            }
        }

        return $text;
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
