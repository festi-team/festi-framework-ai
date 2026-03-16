<?php

namespace AI\Utils\Extractor;

/**
 * Interface for clients that support document extraction.
 * Allows registering custom document extractors.
 */
interface IDocumentExtraction
{
    /**
     * Register a document extractor.
     *
     * @param IDocumentExtractor $extractor
     * @return self For method chaining
     */
    public function registerDocumentExtractor(IDocumentExtractor $extractor): self;

    /**
     * Register multiple document extractors.
     *
     * @param array $extractors Array of IDocumentExtractor instances
     * @return self For method chaining
     */
    public function registerDocumentExtractors(array $extractors): self;
}
