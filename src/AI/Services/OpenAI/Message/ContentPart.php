<?php

namespace AI\Services\OpenAI\Message;

use AI\Exceptions\AIServiceException;

/**
 * Value object for OpenAI message content parts.
 * Represents text, image_url, or file content parts in multimodal messages.
 */
class ContentPart
{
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
        if ($this->_type !== 'text') {
            throw new AIServiceException('Cannot get text from non-text ContentPart (type: '.$this->_type.')', 'N/A');
        }

        return $this->_data['text'];
    }

    /**
     * Get image URL (only valid for 'image_url' type).
     *
     * @return string
     * @throws AIServiceException If not an image_url content part
     */
    public function getImageUrl(): string
    {
        if ($this->_type !== 'image_url') {
            $msg = 'Cannot get image URL from non-image ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, 'N/A');
        }

        return $this->_data['image_url']['url'];
    }

    /**
     * Get file name (only valid for 'file' type).
     *
     * @return string
     * @throws AIServiceException If not a file content part
     */
    public function getFileName(): string
    {
        if ($this->_type !== 'file') {
            $msg = 'Cannot get file name from non-file ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, 'N/A');
        }

        return $this->_data['file']['filename'];
    }

    /**
     * Get file data (only valid for 'file' type).
     *
     * @return string Data URL with base64-encoded content
     * @throws AIServiceException If not a file content part
     */
    public function getFileData(): string
    {
        if ($this->_type !== 'file') {
            $msg = 'Cannot get file data from non-file ContentPart (type: '.$this->_type.')';
            throw new AIServiceException($msg, 'N/A');
        }

        return $this->_data['file']['file_data'];
    }

    /**
     * Convert to array for API serialization.
     *
     * @return array
     */
    public function toArray(): array
    {
        return array_merge(['type' => $this->_type], $this->_data);
    }

    /**
     * Create a text content part.
     *
     * @param string $text
     * @return self
     */
    public static function text(string $text): self
    {
        return new self('text', ['text' => $text]);
    }

    /**
     * Create an image_url content part.
     *
     * @param string $url Data URL or HTTP URL to image
     * @return self
     */
    public static function imageUrl(string $url): self
    {
        return new self('image_url', ['image_url' => ['url' => $url]]);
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
        return new self('file', ['file' => ['filename' => $filename, 'file_data' => $fileData]]);
    }
}
