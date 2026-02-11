<?php

namespace AI\Response;

class AIResponse
{
    private string $id;
    private string $model;
    private array $answers;
    private ?Usage $usage;
    private ?Metadata $metadata;

    public function __construct(string $id, string $model, array $answers, ?Usage $usage, ?Metadata $metadata = null)
    {
        $this->id = $id;
        $this->model = $model;
        $this->answers = $answers;
        $this->usage = $usage;
        $this->metadata = $metadata;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getAnswers(): array
    {
        return $this->answers;
    }

    public function getAnswer(int $index = 0): ?AIAnswer
    {
        return $this->answers[$index] ?? null;
    }

    public function getUsage(): ?Usage
    {
        return $this->usage;
    }

    public function getMetadata(): ?Metadata
    {
        return $this->metadata;
    }
}
