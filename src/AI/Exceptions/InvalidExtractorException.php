<?php

namespace AI\Exceptions;

use Exception;

/**
 * Exception thrown when an invalid extractor type is provided to the registry.
 */
class InvalidExtractorException extends Exception
{
    private int $_index;
    private string $_expectedType;
    private string $_actualType;

    /**
     * Initialize invalid extractor exception.
     *
     * @param int $index
     * @param string $expectedType
     * @param string $actualType
     * @param Exception|null $previous
     */
    public function __construct(int $index, string $expectedType, string $actualType, ?Exception $previous = null)
    {
        $this->_index = $index;
        $this->_expectedType = $expectedType;
        $this->_actualType = $actualType;

        $message = sprintf(
            'Invalid extractor type at index %d: expected %s, got %s',
            $index,
            $expectedType,
            $actualType
        );

        parent::__construct($message, 0, $previous);
    }

    /**
     * Get the index where the invalid extractor was found.
     *
     * @return int
     */
    public function getIndex(): int
    {
        return $this->_index;
    }

    /**
     * Get the expected type.
     *
     * @return string
     */
    public function getExpectedType(): string
    {
        return $this->_expectedType;
    }

    /**
     * Get the actual type that was provided.
     *
     * @return string
     */
    public function getActualType(): string
    {
        return $this->_actualType;
    }
}
