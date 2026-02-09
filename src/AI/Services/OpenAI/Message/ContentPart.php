<?php

namespace AI\Services\OpenAI\Message;

use AI\Exceptions\AIServiceException;

/**
 * Value object for OpenAI message content parts.
 * Represents text, image_url, or file content parts in multimodal messages.
 */
class ContentPart
{
    private const TYPE_TEXT = 'text';
    private const TYPE_IMAGE_URL = 'image_url';
    private const TYPE_FILE = 'file';
    private const FIELD_TYPE = 'type';
    private const FIELD_TEXT = 'text';
    private const FIELD_IMAGE_URL = 'image_url';
    private const FIELD_URL = 'url';
    private const FIELD_FILE = 'file';
    private const FIELD_FILENAME = 'filename';
    private const FIELD_FILE_DATA = 'file_data';
    private const ENDPOINT_NA = 'N/A';

    public function __construct(
        private readonly string $_type,
        private readonly array $_data
    ) 
    {
    }

    public function getType(): string
    {
        return $this->_type;
    }

    public function getData(): array
    {
        return $this->_data;
    }

    /**
     * Get text content (only valid for 'text' type).
     *
     * @return string
     * @throws AIServiceException If not a text content part
     */
    public function getText(): string
    {
        if ($this->_type !== static::TYPE_TEXT) {
            $msg = 'Cannot get text from non-text ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, static::ENDPOINT_NA);
        }

        return $this->_data[static::FIELD_TEXT];
    }

    /**
     * Get image URL (only valid for 'image_url' type).
     *
     * @return string
     * @throws AIServiceException If not an image_url content part
     */
    public function getImageUrl(): string
    {
        if ($this->_type !== static::TYPE_IMAGE_URL) {
            $msg = 'Cannot get image URL from non-image ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, static::ENDPOINT_NA);
        }

        return $this->_data[static::FIELD_IMAGE_URL][static::FIELD_URL];
    }

    /**
     * Get file name (only valid for 'file' type).
     *
     * @return string
     * @throws AIServiceException If not a file content part
     */
    public function getFileName(): string
    {
        if ($this->_type !== static::TYPE_FILE) {
            $msg = 'Cannot get file name from non-file ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, static::ENDPOINT_NA);
        }

        return $this->_data[static::FIELD_FILE][static::FIELD_FILENAME];
    }

    /**
     * Get file data (only valid for 'file' type).
     *
     * @return string Data URL with base64-encoded content
     * @throws AIServiceException If not a file content part
     */
    public function getFileData(): string
    {
        if ($this->_type !== static::TYPE_FILE) {
            $msg = 'Cannot get file data from non-file ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, static::ENDPOINT_NA);
        }

        return $this->_data[static::FIELD_FILE][static::FIELD_FILE_DATA];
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
     * Create an image_url content part.
     *
     * @param string $url Data URL or HTTP URL to image
     * @return self
     */
    public static function imageUrl(string $url): self
    {
        return new self(
            static::TYPE_IMAGE_URL,
            [static::FIELD_IMAGE_URL => [static::FIELD_URL => $url]]
        );
    }

    /**
     * Create a file content part (for document attachments).
     *
     * @param string $filename
     * @param string $fileData Data URL with base64-encoded content
     * @return self
     */
    public static function file(string $filename, string $fileData): self
    {
        return new self(
            static::TYPE_FILE,
            [static::FIELD_FILE => [static::FIELD_FILENAME => $filename, static::FIELD_FILE_DATA => $fileData]]
        );
    }
}
