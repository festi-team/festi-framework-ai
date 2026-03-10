<?php

namespace AI\Services\Claude\Message;

use PHPUnit\Framework\TestCase;

class ClaudeMessageTest extends TestCase
{
    public function testToArrayWithStringContent(): void
    {
        $message = new ClaudeMessage('user', 'Hello, Claude!');
        $result = $message->toArray();

        $expected = [
            'role'    => 'user',
            'content' => 'Hello, Claude!',
        ];

        $this->assertSame($expected, $result);
    }

    public function testToArrayWithArrayContent(): void
    {
        $content = [
            ['type' => 'text', 'text' => 'Describe this image.'],
            ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => 'abc123']],
        ];

        $message = new ClaudeMessage('user', $content);
        $result = $message->toArray();

        $this->assertSame('user', $result['role']);
        $this->assertSame($content, $result['content']);
    }

    public function testGetters(): void
    {
        $message = new ClaudeMessage('assistant', 'Response text');

        $this->assertSame('assistant', $message->getRole());
        $this->assertSame('Response text', $message->getContent());
    }
}
