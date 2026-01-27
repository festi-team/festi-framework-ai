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

    /**
     * Convert the snippet into an array representation for serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
