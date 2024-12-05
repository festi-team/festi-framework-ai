<?php

namespace AI\Services;

use AI\Prompt\IPrompt;
use AI\Response\AiResponse;

interface IAIConnection
{
    /**
     * Establish a connection to the AI service.
     */
    public function connect(): bool;

    /**
     * Ask the AI a question and get a processed response.
     */
    public function ask(IPrompt $prompt): AIResponse;

    /**
     * Disconnect from the AI service.
     */
    public function disconnect(): void;
}
