<?php

namespace AI\Services\Claude\Message;

use PHPUnit\Framework\TestCase;

class ClaudeContentPartTest extends TestCase
{
    public function testTextFactory(): void
    {
        $part = ClaudeContentPart::text('Hello world');

        $this->assertSame('text', $part->getType());
        $expected = [
            'type' => 'text',
            'text' => 'Hello world',
        ];

        $this->assertSame($expected, $part->toArray());
    }

    public function testImageFactory(): void
    {
        $part = ClaudeContentPart::image('image/jpeg', 'base64data');

        $this->assertSame('image', $part->getType());
        $expected = [
            'type'   => 'image',
            'source' => [
                'type'       => 'base64',
                'media_type' => 'image/jpeg',
                'data'       => 'base64data',
            ],
        ];

        $this->assertSame($expected, $part->toArray());
    }

    public function testDocumentFactory(): void
    {
        $part = ClaudeContentPart::document('application/pdf', 'pdfbase64');

        $this->assertSame('document', $part->getType());
        $expected = [
            'type'   => 'document',
            'source' => [
                'type'       => 'base64',
                'media_type' => 'application/pdf',
                'data'       => 'pdfbase64',
            ],
        ];

        $this->assertSame($expected, $part->toArray());
    }
}
