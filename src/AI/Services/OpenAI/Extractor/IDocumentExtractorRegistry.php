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
     * Clear all registered document extractors.
     *
     * @return self For method chaining
     */
    public function clear(): self;
}
