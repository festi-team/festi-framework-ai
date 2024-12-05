<?php

namespace AI\Prompt;

class Prompt implements IPrompt
{
    private array $_conditions = [];

    /**
     * Add a condition or line to the prompt.
     *
     * @param string $condition
     * @return IPrompt
     */
    public function addCondition(string $condition): IPrompt
    {
        $this->_conditions[] = $condition;
        return $this;
    }

    /**
     * Convert the conditions into a single formatted string.
     *
     * @return string
     */
    public function __toString(): string
    {
        return implode("\n", $this->_conditions);
    }
}
