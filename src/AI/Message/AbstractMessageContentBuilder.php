<?php

namespace AI\Message;

/**
 * Base class for building message content with file attachments.
 * Encapsulates the shared algorithm for injecting file content into the last user message.
 * Provider-specific details (content part creation, file processing) are delegated to abstract hooks.
 */
abstract class AbstractMessageContentBuilder implements IMessageContentBuilder
{
    protected const ROLE_USER         = 'user';
    protected const CONTENT_TYPE_TEXT = 'text';
    protected const FIELD_TYPE        = 'type';
    protected const FIELD_TEXT        = 'text';

    /**
     * @inheritDoc
     */
    public function getPreparedWithFiles(array $messages, array $files): array
    {
        if (empty($files)) {
            return $messages;
        }

        $lastUserIndex = $this->findLastUserMessageIndex($messages);

        if ($lastUserIndex === null) {
            return $messages;
        }

        $messages[$lastUserIndex] = $this->getPreparedWithContentParts(
            $messages[$lastUserIndex],
            $files
        );

        return $messages;
    }

    /**
     * Find the index of the last message with role 'user'.
     *
     * @param array $messages
     * @return int|null
     */
    protected function findLastUserMessageIndex(array $messages): ?int
    {
        $lastIndex = null;

        foreach ($messages as $index => $message) {
            if ($message->getRole() === static::ROLE_USER) {
                $lastIndex = $index;
            }
        }

        return $lastIndex;
    }

    /**
     * Assemble content parts for a single message with file attachments.
     *
     * @param IChatMessage $message
     * @param array $files
     * @return IChatMessage
     */
    protected function getPreparedWithContentParts(IChatMessage $message, array $files): IChatMessage
    {
        [$textContent, $existingContentParts] = $this->_splitContent($message);
        [$fileTextContent, $fileContentParts] = $this->_processFiles($files);

        $textContent .= $fileTextContent;

        $contentParts = $this->_buildContentParts($textContent, $existingContentParts, $fileContentParts);

        return $this->createMessage($message->getRole(), $contentParts);
    }

    /**
     * Process a file and return a provider-specific content part.
     *
     * @param string $filePath
     * @return IContentPart
     */
    abstract protected function getPreparedFileContent(string $filePath): IContentPart;

    /**
     * Extract text string from a text-type file content part.
     *
     * @param IContentPart $fileContent
     * @return string
     */
    abstract protected function getTextFromFileContent(IContentPart $fileContent): string;

    /**
     * Create a text content part array for the provider.
     *
     * @param string $text
     * @return array
     */
    abstract protected function createTextContentPart(string $text): array;

    /**
     * Create a provider-specific message from role and content parts.
     *
     * @param string $role
     * @param array $contentParts
     * @return IChatMessage
     */
    abstract protected function createMessage(string $role, array $contentParts): IChatMessage;

    /**
     * Split message content into text and non-text parts.
     *
     * @param IChatMessage $message
     * @return array{string, array}
     */
    private function _splitContent(IChatMessage $message): array
    {
        $content = $message->getContent();

        if (is_string($content)) {
            return [$content, []];
        }

        $textContent = '';
        $contentParts = [];

        foreach ($content as $part) {
            if ($this->_isTextContentPart($part)) {
                $textContent .= $part[static::FIELD_TEXT] ?? '';
            } else {
                $contentParts[] = $part;
            }
        }

        return [$textContent, $contentParts];
    }

    /**
     * Check if a content part is a text-type array entry.
     *
     * @param mixed $part
     * @return bool
     */
    private function _isTextContentPart(mixed $part): bool
    {
        return is_array($part)
            && ($part[static::FIELD_TYPE] ?? '') === static::CONTENT_TYPE_TEXT;
    }

    /**
     * Process file attachments into text and non-text parts.
     *
     * @param array $files
     * @return array{string, array}
     */
    private function _processFiles(array $files): array
    {
        $textContent = '';
        $contentParts = [];

        foreach ($files as $filePath) {
            $fileContent = $this->getPreparedFileContent($filePath);

            if ($fileContent->getType() === static::CONTENT_TYPE_TEXT) {
                $textContent .= $this->getTextFromFileContent($fileContent);
            } else {
                $contentParts[] = $fileContent->toArray();
            }
        }

        return [$textContent, $contentParts];
    }

    /**
     * Assemble final content parts array from text and non-text components.
     *
     * @param string $textContent
     * @param array $existingContentParts
     * @param array $fileContentParts
     * @return array
     */
    private function _buildContentParts(
        string $textContent,
        array $existingContentParts,
        array $fileContentParts
    ): array
    {
        $contentParts = [];

        if (!empty($textContent)) {
            $contentParts[] = $this->createTextContentPart($textContent);
        }

        return array_merge($contentParts, $existingContentParts, $fileContentParts);
    }
}
