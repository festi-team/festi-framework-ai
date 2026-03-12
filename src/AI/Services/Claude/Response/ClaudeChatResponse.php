<?php

namespace AI\Services\Claude\Response;

use AI\Exceptions\AIServiceException;
use AI\Response\AIAnswer;
use AI\Response\Metadata;
use AI\Response\Usage;
use AI\Services\Claude\Message\ChatMessage;

/**
 * DTO for Claude Messages API response.
 * Validates structure and provides typed access.
 */
class ClaudeChatResponse
{
    private const FIELD_ID            = 'id';
    private const FIELD_MODEL         = 'model';
    private const FIELD_CONTENT       = 'content';
    private const FIELD_ROLE          = 'role';
    private const FIELD_STOP_REASON   = 'stop_reason';
    private const FIELD_USAGE         = 'usage';
    private const FIELD_TYPE          = 'type';
    private const FIELD_TEXT          = 'text';
    private const TYPE_TEXT           = 'text';
    private const FIELD_INPUT_TOKENS  = 'input_tokens';
    private const FIELD_OUTPUT_TOKENS = 'output_tokens';
    private const ENDPOINT_NA         = 'N/A';

    private string   $_id;
    private string   $_model;
    private array    $_answers;
    private ?Usage   $_usage;
    private ?Metadata $_metadata;

    /**
     * @param string $id
     * @param string $model
     * @param AIAnswer[] $answers
     * @param Usage|null $usage
     * @param Metadata|null $metadata
     */
    private function __construct(
        string $id,
        string $model,
        array $answers,
        ?Usage $usage,
        ?Metadata $metadata
    )
    {
        $this->_id = $id;
        $this->_model = $model;
        $this->_answers = $answers;
        $this->_usage = $usage;
        $this->_metadata = $metadata;
    }

    /**
     * @return string
     */
    public function getID(): string
    {
        return $this->_id;
    }

    /**
     * @return string
     */
    public function getModel(): string
    {
        return $this->_model;
    }

    /**
     * @return AIAnswer[]
     */
    public function getAnswers(): array
    {
        return $this->_answers;
    }

    /**
     * @return Usage|null
     */
    public function getUsage(): ?Usage
    {
        return $this->_usage;
    }

    /**
     * @return Metadata|null
     */
    public function getMetadata(): ?Metadata
    {
        return $this->_metadata;
    }

    /**
     * Parse and validate raw Claude API response.
     *
     * @param array $data
     * @return self
     * @throws AIServiceException If required keys are missing
     */
    public static function fromArray(array $data): self
    {
        static::_verifyRequiredField($data, static::FIELD_ID);
        static::_verifyRequiredField($data, static::FIELD_CONTENT, 'array');

        $model = $data[static::FIELD_MODEL] ?? '';
        $role = $data[static::FIELD_ROLE] ?? ChatMessage::ROLE_ASSISTANT;
        $stopReason = $data[static::FIELD_STOP_REASON] ?? null;

        $content = static::_getTextContent($data[static::FIELD_CONTENT]);

        $answers = [
            new AIAnswer(0, $content, $role, $stopReason),
        ];

        $usage = static::_parseUsage($data[static::FIELD_USAGE] ?? null);

        return new self($data[static::FIELD_ID], $model, $answers, $usage, null);
    }

    /**
     * @param array $data
     * @param string $field
     * @param string $type
     * @throws AIServiceException
     */
    private static function _verifyRequiredField(array $data, string $field, string $type = 'string'): void
    {
        if (!isset($data[$field])) {
            throw new AIServiceException(
                'Response missing required "'.$field.'" field',
                static::ENDPOINT_NA
            );
        }

        $typeChecks = [
            'string' => 'is_string',
            'array'  => 'is_array',
        ];

        if (isset($typeChecks[$type]) && !$typeChecks[$type]($data[$field])) {
            throw new AIServiceException(
                '"'.$field.'" must be a '.$type,
                static::ENDPOINT_NA
            );
        }
    }

    /**
     * Extract and concatenate text from Claude content blocks.
     *
     * @param array $contentBlocks
     * @return string
     */
    private static function _getTextContent(array $contentBlocks): string
    {
        $result = '';

        foreach ($contentBlocks as $block) {
            if (is_array($block)
                && isset($block[static::FIELD_TYPE])
                && $block[static::FIELD_TYPE] === static::TYPE_TEXT
                && isset($block[static::FIELD_TEXT])) {
                $result .= $block[static::FIELD_TEXT];
            }
        }

        return $result;
    }

    /**
     * @param array|null $usage
     * @return Usage|null
     */
    private static function _parseUsage(?array $usage): ?Usage
    {
        if (!is_array($usage)) {
            return null;
        }

        $inputTokens = (int) ($usage[static::FIELD_INPUT_TOKENS] ?? 0);
        $outputTokens = (int) ($usage[static::FIELD_OUTPUT_TOKENS] ?? 0);

        return new Usage($inputTokens, $outputTokens, $inputTokens + $outputTokens);
    }
}
