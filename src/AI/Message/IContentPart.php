<?php

namespace AI\Message;

/**
 * Common interface for provider-specific content parts.
 */
interface IContentPart
{
    /**
     * @return string Part type (e.g. 'text', 'image', 'document', 'image_url', 'file')
     */
    public function getType(): string;

    /**
     * Get text content (only valid for 'text' type parts).
     *
     * @return string
     */
    public function getText(): string;

    /**
     * Convert to array for API serialization.
     *
     * @return array
     */
    public function toArray(): array;
}
