<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use PHPUnit\Framework\TestCase;

class ClaudeMessageContentBuilderTest extends TestCase
{
    public function testGetPreparedWithFilesThrowsOnNonExistentFile(): void
    {
        $builder = new ClaudeMessageContentBuilder();
        $messages = [new ClaudeMessage('user', 'Analyze this file')];

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('File does not exist');

        $builder->getPreparedWithFiles($messages, ['/non/existent/file.txt']);
    }

    public function testGetPreparedWithFilesThrowsOnBinaryFile(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_binary_');
        file_put_contents($tmpFile, random_bytes(256));

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn(null);

        $builder = new ClaudeMessageContentBuilder($mockRegistry);
        $messages = [new ClaudeMessage('user', 'Analyze this')];

        try {
            $this->expectException(AIServiceException::class);
            $this->expectExceptionMessage('appears to be binary');

            $builder->getPreparedWithFiles($messages, [$tmpFile]);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesProcessesTextFile(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_text_');
        file_put_contents($tmpFile, 'Hello, this is a text file.');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn(null);

        $builder = new ClaudeMessageContentBuilder($mockRegistry);
        $messages = [new ClaudeMessage('user', 'Analyze this')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $this->assertCount(1, $result);
            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $textParts = array_filter($content, fn($part) => $part['type'] === 'text');
            $combinedText = implode('', array_column($textParts, 'text'));
            $this->assertStringContainsString('Hello, this is a text file.', $combinedText);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithEmptyFilesReturnsOriginalMessages(): void
    {
        $builder = new ClaudeMessageContentBuilder();
        $messages = [new ClaudeMessage('user', 'Hello')];

        $result = $builder->getPreparedWithFiles($messages, []);

        $this->assertSame($messages, $result);
    }
}
