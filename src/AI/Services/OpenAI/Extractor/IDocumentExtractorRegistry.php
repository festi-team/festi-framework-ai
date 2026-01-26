<?php

namespace AI\Services\OpenAI\Extractor;

/**
 * Interface for document extractor registry.
 * Manages registration and lookup of document extractors.
 */
interface IDocumentExtractorRegistry
{
    /**
     * Register a document extractor.
     *
     * @param IDocumentExtractor $extractor The extractor to register
     * @return self For method chaining
     */
    public function register(IDocumentExtractor $extractor): self;

    /**
     * Register multiple document extractors.
     *
     * @param array $extractors Array of IDocumentExtractor instances
     * @return self For method chaining
     */
    public function registerMultiple(array $extractors): self;

    /**
     * Find an extractor that supports the given file type.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension
     * @return IDocumentExtractor|null The first matching extractor, or null if none found
     */
    public function getByMimeTypeAndExtension(string $mimeType, string $extension): ?IDocumentExtractor;

    /**
     * Disable the default extractor and remove it from registered extractors.
     *
     * @return self For method chaining
     */
    public function disableDefaultExtractor(): self;

    /**
     * Enable the default extractor and add it if not present.
     *
     * @return self For method chaining
     */
    public function enableDefaultExtractor(): self;

    /**
     * Clear all registered document extractors and disable default extractor.
     *
     * @return self For method chaining
     */
    public function clear(): self;

    /**
     * Check if default extractor is enabled.
     *
     * @return bool True if default extractor is enabled
     */
    public function hasDefaultExtractor(): bool;
}
