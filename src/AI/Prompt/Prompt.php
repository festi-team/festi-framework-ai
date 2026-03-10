<?php

namespace AI\Prompt;

use RuntimeException;

class Prompt implements IPrompt
{
    private array $_conditions = [];
    private ?string $_template = null;
    private ?string $_role = null;
    private ?string $_resultFormat = null;

    private array $_files = [];

    /**
     * @var ISnippet[]
     */
    private array $_snippets = [];

    /**
     * Add a condition or line to the prompt.
     *
     * @param string $condition
     * @return IPrompt
     */
    public function addCondition(string $condition): self
    {
        $this->_conditions[] = $condition;
        return $this;
    }

    /**
     * Set the main template for the prompt.
     *
     * @param string|null $template
     * @return Prompt
     */
    public function setTemplate(?string $template): self
    {
        $this->_template = $template;
        return $this;
    }

    /**
     * Add a snippet to the prompt.
     *
     * @param ISnippet $snippet
     * @return Prompt
     */
    public function addSnippet(ISnippet $snippet): self
    {
        $this->_snippets[] = $snippet;

        return $this;
    }

    /**
     * Set the role for the prompt.
     *
     * @param string|null $role
     * @return Prompt
     */
    public function setRole(?string $role): self
    {
        $this->_role = $role;
        return $this;
    }

    /**
     * Set the desired result format.
     *
     * @param string $resultFormat
     * @return Prompt
     */
    public function setResultFormat(string $resultFormat): self
    {
        $this->_resultFormat = $resultFormat;
        return $this;
    }

    /**
     * Convert the conditions, snippets, and template into a single formatted string.
     *
     * @return string
     */
    public function __toString(): string
    {
        $conditions = implode("\n", $this->_conditions);
        $snippets = array_map(fn(ISnippet $snippet) => $snippet->format(), $this->_snippets);
        $formattedSnippets = implode("\n\n", $snippets);

        // Prepare the final content using the template
        return strtr(
            $this->_template ?? '{conditions} {snippets} {resultFormat}',
            [
                '{role}' => $this->_role ?? 'a developer',
                '{conditions}' => $conditions,
                '{snippets}' => $formattedSnippets,
                '{resultFormat}' => $this->_resultFormat ?? 'a clear and concise explanation',
            ]
        );
    }

    /**
     * Save the Prompt object to a file in JSON format.
     *
     * @param string $filePath Path to save the prompt.
     * @return void
     * @throws RuntimeException If the file cannot be written.
     */
    public function saveToFile(string $filePath): void
    {
        $data = [
            'conditions' => $this->_conditions,
            'template' => $this->_template,
            'role' => $this->_role,
            'resultFormat' => $this->_resultFormat,
            'snippets' => array_map(fn(ISnippet $snippet) => $snippet->toArray(), $this->_snippets),
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Failed to serialize prompt: '.json_last_error_msg());
        }

        if (file_put_contents($filePath, $json) === false) {
            throw new RuntimeException('Failed to write prompt to file: '.$filePath);
        }
    }

    /**
     * Load a Prompt object from a file in JSON format.
     *
     * @param string $filePath Path to load the prompt from.
     * @return Prompt The loaded prompt object.
     * @throws RuntimeException If the file cannot be read or deserialized.
     */
    public static function loadFromFile(string $filePath): Prompt
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('File not found or not readable: '.$filePath);
        }

        $json = file_get_contents($filePath);
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Failed to parse prompt file: '.json_last_error_msg());
        }

        $prompt = new self();
        $prompt->_conditions = $data['conditions'] ?? [];
        $prompt->_template = $data['template'] ?? null;
        $prompt->_role = $data['role'] ?? null;
        $prompt->_resultFormat = $data['resultFormat'] ?? null;

        if (!empty($data['snippets'])) {
            foreach ($data['snippets'] as $snippetData) {
                $prompt->addSnippet(Snippet::fromArray($snippetData));
            }
        }

        return $prompt;
    }

    public function addFile(string $filePath): self
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('Image not found or not readable: '.$filePath);
        }

        $this->_files[] = $filePath;

        return $this;
    }

    public function getFiles(): array
    {
        return $this->_files;
    }

    public function getRole(): ?string
    {
        return $this->_role;
    }
}
