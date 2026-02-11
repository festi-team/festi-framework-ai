<?php

namespace AI\Services\OpenAI\Response;

use AI\Exceptions\AIServiceException;
use AI\Response\AIAnswer;
use AI\Response\Metadata;
use AI\Response\Usage;

/**
 * DTO for OpenAI chat completion API response.
 * Validates structure and provides typed access.
 */
class OpenAIChatResponse
{
    private const FIELD_ID                 = 'id';
    private const FIELD_MODEL              = 'model';
    private const FIELD_CHOICES            = 'choices';
    private const FIELD_USAGE              = 'usage';
    private const FIELD_INDEX              = 'index';
    private const FIELD_MESSAGE            = 'message';
    private const FIELD_CONTENT            = 'content';
    private const FIELD_ROLE               = 'role';
    private const FIELD_FINISH_REASON      = 'finish_reason';
    private const FIELD_TYPE               = 'type';
    private const FIELD_TEXT               = 'text';
    private const FIELD_PROMPT_TOKENS      = 'prompt_tokens';
    private const FIELD_COMPLETION_TOKENS  = 'completion_tokens';
    private const FIELD_TOTAL_TOKENS       = 'total_tokens';
    private const FIELD_CREATED            = 'created';
    private const FIELD_SYSTEM_FINGERPRINT = 'system_fingerprint';
    private const ENDPOINT_NA              = 'N/A';

    private string $_id;
    private string $_model;
    private array $_answers;
    private ?Usage $_usage;
    private Metadata $_metadata;

    /**
     * @param string $id
     * @param string $model
     * @param AIAnswer[] $answers
     * @param Usage|null $usage
     * @param Metadata $metadata
     */
    private function __construct(
        string $id,
        string $model,
        array $answers,
        ?Usage $usage,
        Metadata $metadata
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
     * @return Metadata
     */
    public function getMetadata(): Metadata
    {
        return $this->_metadata;
    }

    /**
     * @return AIAnswer|null
     */
    public function getFirstAnswer(): ?AIAnswer
    {
        return $this->_answers[0] ?? null;
    }

    /**
     * @param int $index
     * @return string|null
     */
    public function getContent(int $index = 0): ?string
    {
        if (!isset($this->_answers[$index])) {
            return null;
        }

        return $this->_answers[$index]->getContent();
    }

    /**
     * Convert to array for JSON serialization.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            static::FIELD_ID                 => $this->_id,
            static::FIELD_MODEL              => $this->_model,
            static::FIELD_CHOICES => array_map(
                fn(AIAnswer $answer) => $this->_answerToChoiceFormat($answer),
                $this->_answers
            ),
            static::FIELD_USAGE              => $this->_usage !== null ? $this->_usage->toArray() : null,
            static::FIELD_CREATED            => $this->_metadata->getCreated(),
            static::FIELD_SYSTEM_FINGERPRINT => $this->_metadata->getSystemFingerprint(),
        ];
    }

    /**
     * Parse and validate raw API response.
     *
     * @param array $data
     * @return self
     * @throws AIServiceException If required keys are missing
     */
    public static function fromArray(array $data): self
    {
        static::_verifyRequireField($data, static::FIELD_ID);
        static::_verifyRequireField($data, static::FIELD_MODEL);
        static::_verifyRequireField($data, static::FIELD_CHOICES, 'array');

        $answers = [];

        foreach ($data[static::FIELD_CHOICES] as $choice) {
            $answers[] = static::_parseChoice($choice);
        }

        $usage = static::_parseUsage($data[static::FIELD_USAGE] ?? null);
        $metadata = static::_parseMetadata($data);

        return new self($data[static::FIELD_ID], $data[static::FIELD_MODEL], $answers, $usage, $metadata);
    }

    /**
     * @param array $data
     * @param string $field
     * @param string $type
     * @return mixed
     * @throws AIServiceException
     */
    private static function _verifyRequireField(array $data, string $field, string $type = 'string'): mixed
    {
        if (!isset($data[$field])) {
            throw new AIServiceException('Response missing required "'.$field.'" field', static::ENDPOINT_NA);
        }

        $typeChecks = [
            'string' => 'is_string',
            'array'  => 'is_array',
        ];

        if (isset($typeChecks[$type]) && !$typeChecks[$type]($data[$field])) {
            throw new AIServiceException('"'.$field.'" must be a '.$type, static::ENDPOINT_NA);
        }

        return $data[$field];
    }

    /**
     * @param array $choice
     * @return AIAnswer
     * @throws AIServiceException
     */
    private static function _parseChoice(array $choice): AIAnswer
    {
        $message = $choice[static::FIELD_MESSAGE] ?? null;

        if (!is_array($message)) {
            throw new AIServiceException(
                'Choice missing required "'.static::FIELD_MESSAGE.'" field',
                static::ENDPOINT_NA
            );
        }

        if (!array_key_exists(static::FIELD_CONTENT, $message) || !array_key_exists(static::FIELD_ROLE, $message)) {
            $missing = !array_key_exists(static::FIELD_CONTENT, $message) ? static::FIELD_CONTENT : static::FIELD_ROLE;
            throw new AIServiceException('Choice message missing required "'.$missing.'" field', static::ENDPOINT_NA);
        }

        return new AIAnswer(
            (int) ($choice[static::FIELD_INDEX] ?? 0),
            static::_contentToString($message[static::FIELD_CONTENT]),
            (string) $message[static::FIELD_ROLE],
            $choice[static::FIELD_FINISH_REASON] ?? null
        );
    }

    /**
     * @param mixed $content
     * @return string
     */
    private static function _contentToString(mixed $content): string
    {
        if ($content === null) {
            $content = '';
        }

        if (is_string($content)) {
            return $content;
        }

        if (!is_array($content)) {
            return (string) $content;
        }

        $result = '';

        foreach ($content as $part) {
            if (static::_isTextPart($part)) {
                $result .= $part[static::FIELD_TEXT];
            }
        }

        return $result;
    }

    /**
     * @param mixed $part
     * @return bool
     */
    private static function _isTextPart(mixed $part): bool
    {
        return is_array($part)
            && isset($part[static::FIELD_TYPE])
            && $part[static::FIELD_TYPE] === static::FIELD_TEXT
            && isset($part[static::FIELD_TEXT]);
    }

    private function _answerToChoiceFormat(AIAnswer $answer): array
    {
        return [
            static::FIELD_INDEX         => $answer->getIndex(),
            static::FIELD_MESSAGE       => [
                static::FIELD_CONTENT => $answer->getContent(),
                static::FIELD_ROLE    => $answer->getRole(),
            ],
            static::FIELD_FINISH_REASON => $answer->getFinishReason(),
        ];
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

        return new Usage(
            (int) ($usage[static::FIELD_PROMPT_TOKENS] ?? 0),
            (int) ($usage[static::FIELD_COMPLETION_TOKENS] ?? 0),
            (int) ($usage[static::FIELD_TOTAL_TOKENS] ?? 0)
        );
    }

    /**
     * @param array $data
     * @return Metadata
     */
    private static function _parseMetadata(array $data): Metadata
    {
        return new Metadata(
            isset($data[static::FIELD_CREATED]) ? (int) $data[static::FIELD_CREATED] : null,
            $data[static::FIELD_SYSTEM_FINGERPRINT] ?? null
        );
    }
}
