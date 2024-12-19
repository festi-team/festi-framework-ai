<?php

namespace AI\Prompt;

class Prompt implements IPrompt
{
    private array $_conditions = [];
    private ?string $_template = null;
    private ?string $_role = null;
    private ?string $_resultFormat = null;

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
        return strtr($this->_template ?? '{conditions}', [
            '{role}' => $this->_role ?? 'a developer',
            '{conditions}' => $conditions,
            '{snippets}' => $formattedSnippets,
            '{resultFormat}' => $this->_resultFormat ?? 'a clear and concise explanation',
        ]);
    }
}
