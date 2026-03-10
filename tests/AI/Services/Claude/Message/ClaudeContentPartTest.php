<?php

namespace AI\Services\Claude\Message;

use PHPUnit\Framework\TestCase;

class ClaudeContentPartTest extends TestCase
{
    public function testTextFactory(): void
    {
        $part = ClaudeContentPart::text('Hello world');

        $this->assertSame('text', $part->getType());
        $this->assertSame([
            'type' => 'text',
            'text' => 'Hello world',
        ], $part->toArray());
    }

    public function testImageFactory(): void
    {
        $part = ClaudeContentPart::image('image/jpeg', 'base64data');

        $this->assertSame('image', $part->getType());
        $this->assertSame([
            'type'   => 'image',
            'source' => [
                'type'       => 'base64',
                'media_type' => 'image/jpeg',
                'data'       => 'base64data',
            ],
        ], $part->toArray());
    }

    public function testDocumentFactory(): void
    {
        $part = ClaudeContentPart::document('application/pdf', 'pdfbase64');

        $this->assertSame('document', $part->getType());
        $this->assertSame([
            'type'   => 'document',
            'source' => [
                'type'       => 'base64',
                'media_type' => 'application/pdf',
                'data'       => 'pdfbase64',
            ],
        ], $part->toArray());
    }
}
