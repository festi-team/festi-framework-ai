<?php

namespace AI\Prompt;

/**
 * Interface for constructing prompts with conditions, snippets, templates, and role definitions.
 */
interface IPrompt
{
    /**
     * Add a condition or line to the prompt.
     *
     * @param string $condition A condition or instruction to be included in the prompt.
     * @return IPrompt The current instance for method chaining.
     */
    public function addCondition(string $condition): IPrompt;

    /**
     * Set the main template for the prompt.
     *
     * @param string $template The template string that defines the structure of the prompt.
     * @return IPrompt The current instance for method chaining.
     */
    public function setTemplate(string $template): IPrompt;

    /**
     * Set the role for the prompt.
     *
     * @param string $role The role to define the persona or context for the prompt (e.g., "You are an assistant").
     * @return IPrompt The current instance for method chaining.
     */
    public function setRole(string $role): IPrompt;

    /**
     * Add a snippet to the prompt.
     *
     * @param ISnippet $snippet A snippet instance to be included in the prompt.
     * @return IPrompt The current instance for method chaining.
     */
    public function addSnippet(ISnippet $snippet): IPrompt;

    /**
     * Set the desired result format for the prompt output.
     *
     * @param string $resultFormat The format in which the result should be
     * returned (e.g., "JSON", "Code", "Plain text").
     * @return IPrompt The current instance for method chaining.
     */
    public function setResultFormat(string $resultFormat): IPrompt;

    /**
     * Convert the prompt to a formatted string.
     *
     * @return string The final constructed prompt as a string.
     */
    public function __toString(): string;

    /**
     * Add a file to the prompt.
     *
     * @param string $filePath The path to the file to be added to the prompt.
     * @return IPrompt The current instance for method chaining.
     */
    public function addFile(string $filePath): IPrompt;

    /**
     * Get the list of files attached to the prompt.
     *
     * @return array List of file paths
     */
    public function getFiles(): array;

    /**
     * Get the role for the prompt.
     *
     * @return string|null The role, or null if not set.
     */
    public function getRole(): ?string;

}
