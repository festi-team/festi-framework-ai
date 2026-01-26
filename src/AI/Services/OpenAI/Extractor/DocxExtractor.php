<?php

namespace AI\Services\OpenAI\Extractor;

use PhpOffice\PhpWord\IOFactory;
use SystemException;
use Throwable;

/**
 * DOCX/DOC document extractor using phpoffice/phpword library.
 * Requires: composer require phpoffice/phpword
 */
class DocxExtractor implements IDocumentExtractor
{
    /**
     * Extract text content from a DOCX or DOC file.
     *
     * @param string $filePath Full path to the document file
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension (lowercase)
     * @return string Extracted text content
     * @throws SystemException If extraction fails or library is not available
     */
    public function extract(string $filePath, string $mimeType, string $extension): string
    {
        if (!class_exists('\PhpOffice\PhpWord\IOFactory')) {
            throw new SystemException(
                "DOCX extraction requires 'phpoffice/phpword' package.".
                "Install it with: composer require phpoffice/phpword"
            );
        }

        try {
            $phpWord = IOFactory::load($filePath);
            $text = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $text .= $this->_extractTextFromElement($element);
                }
            }

            if (empty($text)) {
                throw new SystemException("No text content found in document file: {$filePath}");
            }

            return trim($text);
        } catch (Throwable $e) {
            throw new SystemException("Failed to extract text from document: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * Extract text from a PhpWord element recursively.
     *
     * @param mixed $element PhpWord element
     * @return string Extracted text
     */
    private function _extractTextFromElement($element): string
    {
        $text = '';

        if (method_exists($element, 'getText')) {
            $text .= $element->getText();
        } elseif (method_exists($element, 'getElements')) {
            foreach ($element->getElements() as $child) {
                $text .= $this->_extractTextFromElement($child);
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
    public function supports(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);
        $wordMimeTypes = [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword'
        ];
        return in_array($extension, ['docx', 'doc']) || in_array($mimeType, $wordMimeTypes);
    }
}
