<?php

namespace AI\Services\Claude\Message;

use AI\Exceptions\AIServiceException;
use AI\Utils\Extractor\IDocumentExtractor;
use AI\Utils\Extractor\IDocumentExtractorRegistry;
use PHPUnit\Framework\TestCase;

class MessageContentBuilderTest extends TestCase
{
    public function testGetPreparedWithFilesThrowsOnNonExistentFile(): void
    {
        $builder = new MessageContentBuilder();
        $messages = [new ChatMessage('user', 'Analyze this file')];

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

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Analyze this')];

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

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Analyze this')];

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
        $builder = new MessageContentBuilder();
        $messages = [new ChatMessage('user', 'Hello')];

        $result = $builder->getPreparedWithFiles($messages, []);

        $this->assertSame($messages, $result);
    }

    public function testGetPreparedWithFilesProcessesImageFile(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_img_').'.png';
        $pngHeader = "\x89PNG\r\n\x1a\n";
        file_put_contents($tmpFile, $pngHeader.random_bytes(64));

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn(null);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Analyze this image')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $this->assertCount(1, $result);
            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $imageParts = array_filter($content, fn($part) => $part['type'] === 'image');
            $this->assertNotEmpty($imageParts);

            $imagePart = reset($imageParts);
            $this->assertArrayHasKey('source', $imagePart);
            $this->assertEquals('base64', $imagePart['source']['type']);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesPdfUsesExtractorWhenAvailable(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_pdf_').'.pdf';
        file_put_contents($tmpFile, '%PDF-1.4 fake pdf content');

        $mockExtractor = $this->createMock(IDocumentExtractor::class);
        $mockExtractor->method('getFileContent')->willReturn('Extracted PDF text');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn($mockExtractor);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Read this PDF')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $textParts = array_filter($content, fn($part) => $part['type'] === 'text');
            $combinedText = implode('', array_column($textParts, 'text'));
            $this->assertStringContainsString('Extracted PDF text', $combinedText);

            $documentParts = array_filter($content, fn($part) => $part['type'] === 'document');
            $this->assertEmpty($documentParts);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesPdfFallsBackToDocumentWhenExtractorReturnsEmpty(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_pdf_').'.pdf';
        file_put_contents($tmpFile, '%PDF-1.4 secured pdf');

        $mockExtractor = $this->createMock(IDocumentExtractor::class);
        $mockExtractor->method('getFileContent')->willReturn('');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn($mockExtractor);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Read this PDF')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $documentParts = array_filter($content, fn($part) => $part['type'] === 'document');
            $this->assertNotEmpty($documentParts);

            $documentPart = reset($documentParts);
            $this->assertArrayHasKey('source', $documentPart);
            $this->assertEquals('base64', $documentPart['source']['type']);
            $this->assertEquals('application/pdf', $documentPart['source']['media_type']);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesPdfFallsBackToDocumentWhenNoExtractor(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_pdf_').'.pdf';
        file_put_contents($tmpFile, '%PDF-1.4 some pdf');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn(null);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Read this PDF')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $documentParts = array_filter($content, fn($part) => $part['type'] === 'document');
            $this->assertNotEmpty($documentParts);

            $documentPart = reset($documentParts);
            $this->assertEquals('application/pdf', $documentPart['source']['media_type']);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesUsesExtractorForSupportedType(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_doc_').'.docx';
        file_put_contents($tmpFile, 'fake docx content');

        $mockExtractor = $this->createMock(IDocumentExtractor::class);
        $mockExtractor->method('getFileContent')->willReturn('Extracted document text');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn($mockExtractor);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [new ChatMessage('user', 'Read this document')];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $content = $result[0]->getContent();
            $this->assertIsArray($content);

            $textParts = array_filter($content, fn($part) => $part['type'] === 'text');
            $combinedText = implode('', array_column($textParts, 'text'));
            $this->assertStringContainsString('Extracted document text', $combinedText);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesReturnsOriginalWhenNoUserMessage(): void
    {
        $builder = new MessageContentBuilder();
        $messages = [new ChatMessage('assistant', 'I can help')];

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_text_');
        file_put_contents($tmpFile, 'Some content');

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);
            $this->assertSame($messages, $result);
        } finally {
            unlink($tmpFile);
        }
    }

    public function testGetPreparedWithFilesAttachesToLastUserMessage(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_text_');
        file_put_contents($tmpFile, 'File content');

        $mockRegistry = $this->createMock(IDocumentExtractorRegistry::class);
        $mockRegistry->method('find')->willReturn(null);

        $builder = new MessageContentBuilder($mockRegistry);
        $messages = [
            new ChatMessage('user', 'First message'),
            new ChatMessage('assistant', 'Response'),
            new ChatMessage('user', 'Second message'),
        ];

        try {
            $result = $builder->getPreparedWithFiles($messages, [$tmpFile]);

            $this->assertCount(3, $result);
            $this->assertIsString($result[0]->getContent());
            $this->assertEquals('First message', $result[0]->getContent());
            $this->assertIsArray($result[2]->getContent());
        } finally {
            unlink($tmpFile);
        }
    }
}
