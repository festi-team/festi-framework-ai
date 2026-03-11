<?php

namespace AI\Message;

/**
 * Base class for building message content with file attachments.
 * Encapsulates the shared algorithm for injecting file content into the last user message.
 * Provider-specific details (content part creation, file processing) are delegated to abstract hooks.
 */
abstract class AbstractMessageContentBuilder implements IMessageContentBuilder
{
    protected const ROLE_USER = 'user';
    protected const CONTENT_TYPE_TEXT = 'text';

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
        $textContent = is_string($message->getContent()) ? $message->getContent() : '';
        $nonTextParts = [];

        foreach ($files as $filePath) {
            $fileContent = $this->getPreparedFileContent($filePath);

            if ($fileContent->getType() === static::CONTENT_TYPE_TEXT) {
                $textContent .= $this->getTextFromFileContent($fileContent);
            } else {
                $nonTextParts[] = $fileContent->toArray();
            }
        }

        $contentParts = [];

        if (!empty($textContent)) {
            $contentParts[] = $this->createTextContentPart($textContent);
        }

        $contentParts = array_merge($contentParts, $nonTextParts);

        return $this->createMessage($message->getRole(), $contentParts);
    }

    /**
     * Process a file and return a provider-specific content part.
     *
     * @param string $filePath
     * @return mixed Provider-specific ContentPart
     */
    abstract protected function getPreparedFileContent(string $filePath);

    /**
     * Extract text string from a text-type file content part.
     *
     * @param mixed $fileContent Provider-specific ContentPart
     * @return string
     */
    abstract protected function getTextFromFileContent($fileContent): string;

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
}
