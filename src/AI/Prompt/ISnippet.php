<?php

namespace AI\Prompt;

interface ISnippet
{
    /**
     * Convert the snippet into a formatted string representation.
     *
     * @return string
     */
    public function format(): string;
}
