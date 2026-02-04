<?php

namespace AI\Services\OpenAI\Extractor;

use AI\Exceptions\InvalidExtractorException;

/**
 * Registry for managing document extractors.
 * Auto-registers SimpleTextExtractor by default.
 */
class DocumentTextExtractorRegistry implements IDocumentExtractorRegistry
{
    private array $_extractors = [];
    private bool $_useDefaultExtractor = true;

    /**
     * Initialize registry with default SimpleTextExtractor.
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
     * Disable the default extractor and remove it from registered extractors.
     *
     * @return self
     */
    public function disableDefaultExtractor(): self
    {
        $this->_useDefaultExtractor = false;

        $this->_extractors = array_filter(
            $this->_extractors,
            function ($extractor) {
                return !($extractor instanceof SimpleTextExtractor);
            }
        );

        return $this;
    }

    /**
     * Enable the default extractor and add it if not present.
     *
     * @return self
     */
    public function enableDefaultExtractor(): self
    {
        $this->_useDefaultExtractor = true;

        if (!$this->_hasExtractorOfType(SimpleTextExtractor::class)) {
            $this->register(new SimpleTextExtractor());
        }

        return $this;
    }

    /**
     * Clear all registered document extractors and disable default extractor.
     *
     * @return self
     */
    public function clear(): self
    {
        $this->_extractors = [];
        $this->_useDefaultExtractor = false;

        return $this;
    }

    /**
     * Check if default extractor is enabled.
     *
     * @return bool
     */
    public function hasDefaultExtractor(): bool
    {
        return $this->_useDefaultExtractor;
    }

    /**
     * Check if an extractor of the specified class type is registered.
     *
     * @param string $className
     * @return bool
     */
    private function _hasExtractorOfType(string $className): bool
    {
        foreach ($this->_extractors as $extractor) {
            if (get_class($extractor) === $className) {
                return true;
            }
        }

        return false;
    }
}
