<?php

namespace AI\Services\OpenAI\Extractor;

use AI\Exceptions\InvalidExtractorException;

/**
 * Registry for managing document extractors.
 * Registers SimpleTextExtractor and PdfExtractor by default.
 */
class DocumentTextExtractorRegistry implements IDocumentExtractorRegistry
{
    private array $_extractors = [];

    /**
     * Initialize registry with SimpleTextExtractor and PdfExtractor.
     */
    public function __construct()
    {
        $this->register(new SimpleTextExtractor());
        $this->register(new PdfExtractor());
    }

    /**
     * Register a document extractor.
     *
     * @param IDocumentExtractor $extractor
     * @return self
     */
    public function register(IDocumentExtractor $extractor): self
    {
        $this->_extractors[] = $extractor;

        return $this;
    }

    /**
     * Register multiple document extractors at once.
     *
     * @param array $extractors
     * @return self
     * @throws InvalidExtractorException If any array element is not an IDocumentExtractor instance
     */
    public function registerMultiple(array $extractors): self
    {
        foreach ($extractors as $index => $extractor) {
            if (!($extractor instanceof IDocumentExtractor)) {
                $type = is_object($extractor) ? get_class($extractor) : gettype($extractor);
                throw new InvalidExtractorException($index, 'IDocumentExtractor', $type);
            }
            $this->register($extractor);
        }

        return $this;
    }

    /**
     * Find an extractor that supports the given file type.
     *
     * @param string $mimeType
     * @param string $extension
     * @return IDocumentExtractor|null
     */
    public function getByMimeTypeAndExtension(string $mimeType, string $extension): ?IDocumentExtractor
    {
        foreach ($this->_extractors as $extractor) {
            if ($extractor->isSupportFileType($mimeType, $extension)) {
                return $extractor;
            }
        }

        return null;
    }

    /**
     * Clear all registered document extractors.
     *
     * @return self
     */
    public function clear(): self
    {
        $this->_extractors = [];

        return $this;
    }
}
