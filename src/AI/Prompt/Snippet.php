<?php

namespace AI\Prompt;

class Snippet implements ISnippet
{
    private string $_title;
    private string $_content;

    public function __construct(string $title, string $content)
    {
        $this->_title = $title;
        $this->_content = $content;
    }

    public function format(): string
    {
        return $this->_title.":\n".$this->_content;
    }

    public function toArray(): array
    {
        return [
            'title' => $this->_title,
            'content' => $this->_content,
        ];
    }

    public static function fromArray(array $data): ISnippet
    {
        $title = '';
        $content = '';

        if (array_key_exists('title', $data)) {
            $title = (string)$data['title'];
        }

        if (array_key_exists('content', $data)) {
            $content = (string)$data['content'];
        }

        return new self($title, $content);
    }
}

