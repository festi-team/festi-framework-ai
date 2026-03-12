<?php

namespace AI\Services\Claude\Message;

use AI\Message\IContentPart;

/**
 * Value object for Claude message content parts.
 * Factory methods produce Claude's multimodal format (text, image, document).
 */
class ContentPart implements IContentPart
{
    private const TYPE_TEXT        = 'text';
    private const TYPE_IMAGE       = 'image';
    private const TYPE_DOCUMENT    = 'document';
    private const FIELD_TYPE       = 'type';
    private const FIELD_TEXT       = 'text';
    private const FIELD_SOURCE     = 'source';
    private const SOURCE_BASE64    = 'base64';
    private const FIELD_MEDIA_TYPE = 'media_type';
    private const FIELD_DATA       = 'data';

    private string $_type;
    private array $_data;

    /**
     * @param string $type Part type: 'text', 'image', or 'document'
     * @param array $data Type-specific payload
     */
    public function __construct(string $type, array $data)
    {
        $this->_type = $type;
        $this->_data = $data;
    }

    /**
     * @return string Part type
     */
    public function getType(): string
    {
        return $this->_type;
    }

    /**
     * Get text content (only valid for 'text' type parts).
     *
     * @return string
     */
    public function getText(): string
    {
        return $this->_data[static::FIELD_TEXT] ?? '';
    }

    /**
     * Convert to array for API serialization.
     *
     * @return array
     */
    public function toArray(): array
    {
        return array_merge([static::FIELD_TYPE => $this->_type], $this->_data);
    }

    /**
     * Create a text content part.
     *
     * @param string $text
     * @return self
     */
    public static function text(string $text): self
    {
        return new self(static::TYPE_TEXT, [static::FIELD_TEXT => $text]);
    }

    /**
     * Create an image content part with base64 source.
     *
     * @param string $mediaType MIME type (e.g. 'image/jpeg')
     * @param string $base64 Base64-encoded image data
     * @return self
     */
    public static function image(string $mediaType, string $base64): self
    {
        return new self(
            static::TYPE_IMAGE,
            [
                static::FIELD_SOURCE => [
                    static::FIELD_TYPE       => static::SOURCE_BASE64,
                    static::FIELD_MEDIA_TYPE => $mediaType,
                    static::FIELD_DATA       => $base64,
                ],
            ]
        );
    }

    /**
     * Create a document content part with base64 source.
     *
     * @param string $mediaType MIME type (e.g. 'application/pdf')
     * @param string $base64 Base64-encoded document data
     * @return self
     */
    public static function document(string $mediaType, string $base64): self
    {
        return new self(
            static::TYPE_DOCUMENT,
            [
                static::FIELD_SOURCE => [
                    static::FIELD_TYPE       => static::SOURCE_BASE64,
                    static::FIELD_MEDIA_TYPE => $mediaType,
                    static::FIELD_DATA       => $base64,
                ],
            ]
        );
    }
}
