<?php

namespace AI\Prompt;

interface IPrompt
{
    /**
     * Add a condition or line to the prompt.
     *
     * @param string $condition
     * @return IPrompt
     */
    public function addCondition(string $condition): IPrompt;

    /**
     * Convert the prompt to a formatted string.
     *
     * @return string
     */
    public function __toString(): string;
}
