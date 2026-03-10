<?php

namespace AI\Services\Claude;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Response\AIResponse;
use AI\Services\Claude\Message\ClaudeMessage;
use AI\Services\Claude\Request\ClaudeMessageRequest;
use AI\Utils\Transport\IHttpTransport;
use PHPUnit\Framework\TestCase;

class ClaudeClientTest extends TestCase
{
    private IAIConfig $_mockConfig;
    private IHttpTransport $_mockTransport;

    protected function setUp(): void
    {
        $this->_mockConfig = $this->createMock(IAIConfig::class);
        $this->_mockConfig->method('getApiKey')->willReturn('test-api-key');
        $this->_mockConfig->method('getEndpoint')->willReturn('https://api.anthropic.com/v1/');
        $this->_mockConfig->method('getTimeout')->willReturn(30);
        $this->_mockConfig->method('getModel')->willReturn('claude-sonnet-4-20250514');

        $this->_mockTransport = $this->createMock(IHttpTransport::class);
    }

    public function testSendMessageSendsCorrectPayload(): void
    {
        $capturedData = null;
        $capturedHeaders = null;

        $this->_mockTransport->method('send')
            ->willReturnCallback(function ($endpoint, $headers, $data) use (&$capturedData, &$capturedHeaders) {
                $capturedData = $data;
                $capturedHeaders = $headers;
                return [
                    'id'          => 'msg_test123',
                    'model'       => 'claude-sonnet-4-20250514',
                    'role'        => 'assistant',
                    'content'     => [['type' => 'text', 'text' => 'Test response']],
                    'stop_reason' => 'end_turn',
                    'usage'       => ['input_tokens' => 10, 'output_tokens' => 5],
                ];
            });

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);

        $messages = [new ClaudeMessage('user', 'Hello')];
        $request = new ClaudeMessageRequest($messages, 'claude-sonnet-4-20250514', 'You are helpful.', 2048);

        $response = $client->sendMessage($request);

        $this->assertInstanceOf(AIResponse::class, $response);
        $this->assertSame('msg_test123', $response->getId());

        // Verify payload structure
        $this->assertSame('claude-sonnet-4-20250514', $capturedData['model']);
        $this->assertSame(2048, $capturedData['max_tokens']);
        $this->assertSame('You are helpful.', $capturedData['system']);
        $this->assertCount(1, $capturedData['messages']);
        $this->assertSame('user', $capturedData['messages'][0]['role']);
    }

    public function testSendMessageUsesCorrectHeaders(): void
    {
        $capturedHeaders = null;

        $this->_mockTransport->method('send')
            ->willReturnCallback(function ($endpoint, $headers) use (&$capturedHeaders) {
                $capturedHeaders = $headers;
                return [
                    'id'      => 'msg_test',
                    'model'   => 'claude-sonnet-4-20250514',
                    'role'    => 'assistant',
                    'content' => [['type' => 'text', 'text' => 'Ok']],
                    'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
                ];
            });

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');
        $client->sendMessage($request);

        $this->assertContains('x-api-key: test-api-key', $capturedHeaders);
        $this->assertContains('anthropic-version: 2023-06-01', $capturedHeaders);
        $this->assertContains('Content-Type: application/json', $capturedHeaders);
    }

    public function testSendMessageOmitsSystemWhenNull(): void
    {
        $capturedData = null;

        $this->_mockTransport->method('send')
            ->willReturnCallback(function ($endpoint, $headers, $data) use (&$capturedData) {
                $capturedData = $data;
                return [
                    'id'      => 'msg_test',
                    'model'   => 'claude-sonnet-4-20250514',
                    'role'    => 'assistant',
                    'content' => [['type' => 'text', 'text' => 'Ok']],
                    'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
                ];
            });

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514', null);
        $client->sendMessage($request);

        $this->assertArrayNotHasKey('system', $capturedData);
    }

    public function testCustomAnthropicVersion(): void
    {
        $capturedHeaders = null;

        $this->_mockTransport->method('send')
            ->willReturnCallback(function ($endpoint, $headers) use (&$capturedHeaders) {
                $capturedHeaders = $headers;
                return [
                    'id'      => 'msg_test',
                    'model'   => 'claude-sonnet-4-20250514',
                    'role'    => 'assistant',
                    'content' => [['type' => 'text', 'text' => 'Ok']],
                    'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
                ];
            });

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport, '2024-01-01');
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');
        $client->sendMessage($request);

        $this->assertContains('anthropic-version: 2024-01-01', $capturedHeaders);
    }

    public function testDefaultAnthropicVersion(): void
    {
        $capturedHeaders = null;

        $this->_mockTransport->method('send')
            ->willReturnCallback(function ($endpoint, $headers) use (&$capturedHeaders) {
                $capturedHeaders = $headers;
                return [
                    'id'      => 'msg_test',
                    'model'   => 'claude-sonnet-4-20250514',
                    'role'    => 'assistant',
                    'content' => [['type' => 'text', 'text' => 'Ok']],
                    'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
                ];
            });

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');
        $client->sendMessage($request);

        $this->assertContains('anthropic-version: 2023-06-01', $capturedHeaders);
    }

    public function testSendMessageThrowsOnMissingIdField(): void
    {
        $this->_mockTransport->method('send')
            ->willReturn([
                'content' => [['type' => 'text', 'text' => 'Ok']],
                'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
            ]);

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Response missing required "id" field');

        $client->sendMessage($request);
    }

    public function testSendMessageThrowsOnMissingContentField(): void
    {
        $this->_mockTransport->method('send')
            ->willReturn([
                'id'    => 'msg_test',
                'usage' => ['input_tokens' => 1, 'output_tokens' => 1],
            ]);

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Response missing required "content" field');

        $client->sendMessage($request);
    }

    public function testSendMessageThrowsOnInvalidContentType(): void
    {
        $this->_mockTransport->method('send')
            ->willReturn([
                'id'      => 'msg_test',
                'content' => 'not an array',
                'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
            ]);

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('"content" must be a array');

        $client->sendMessage($request);
    }

    public function testSendMessageThrowsOnTransportError(): void
    {
        $this->_mockTransport->method('send')
            ->willThrowException(new AIServiceException('cURL error during request: https://api.anthropic.com/v1/messages', 'messages', 0, 'Connection timed out'));

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('cURL error');

        $client->sendMessage($request);
    }

    public function testSendMessageHandlesEmptyContentBlocks(): void
    {
        $this->_mockTransport->method('send')
            ->willReturn([
                'id'      => 'msg_test',
                'model'   => 'claude-sonnet-4-20250514',
                'role'    => 'assistant',
                'content' => [],
                'usage'   => ['input_tokens' => 1, 'output_tokens' => 1],
            ]);

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $response = $client->sendMessage($request);

        $this->assertInstanceOf(AIResponse::class, $response);
        $this->assertSame('', $response->getAnswers()[0]->getContent());
    }

    public function testSendMessageHandlesMissingUsage(): void
    {
        $this->_mockTransport->method('send')
            ->willReturn([
                'id'      => 'msg_test',
                'model'   => 'claude-sonnet-4-20250514',
                'role'    => 'assistant',
                'content' => [['type' => 'text', 'text' => 'Ok']],
            ]);

        $client = new ClaudeClient($this->_mockConfig, $this->_mockTransport);
        $request = new ClaudeMessageRequest([new ClaudeMessage('user', 'Hi')], 'claude-sonnet-4-20250514');

        $response = $client->sendMessage($request);

        $this->assertInstanceOf(AIResponse::class, $response);
        $this->assertNull($response->getUsage());
    }
}
