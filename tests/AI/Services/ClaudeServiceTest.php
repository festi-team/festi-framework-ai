<?php

namespace AI\Services;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Prompt\Prompt;
use AI\Response\AIAnswer;
use AI\Response\AIResponse;
use AI\Response\Usage;
use AI\Services\Claude\IClaudeClient;
use AI\Services\Claude\Request\ClaudeMessageRequest;
use PHPUnit\Framework\TestCase;

class ClaudeServiceTest extends TestCase
{
    private IAIConfig $_mockConfig;
    private IClaudeClient $_mockClient;

    protected function setUp(): void
    {
        $this->_mockConfig = $this->createMock(IAIConfig::class);
        $this->_mockConfig->method('getApiKey')->willReturn('test-api-key');
        $this->_mockConfig->method('getModel')->willReturn('claude-sonnet-4-20250514');

        $this->_mockClient = $this->createMock(IClaudeClient::class);
    }

    public function testConnectReturnsTrue(): void
    {
        $service = new ClaudeService($this->_mockConfig, $this->_mockClient);

        $this->assertTrue($service->connect());
    }

    public function testConnectThrowsWhenApiKeyMissing(): void
    {
        $config = $this->createMock(IAIConfig::class);
        $config->method('getApiKey')->willReturn(null);
        $config->method('getModel')->willReturn('claude-sonnet-4-20250514');

        $service = new ClaudeService($config, $this->_mockClient);

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Claude API key is required');

        $service->connect();
    }

    public function testConnectThrowsWhenApiKeyEmpty(): void
    {
        $config = $this->createMock(IAIConfig::class);
        $config->method('getApiKey')->willReturn('');
        $config->method('getModel')->willReturn('claude-sonnet-4-20250514');

        $service = new ClaudeService($config, $this->_mockClient);

        $this->expectException(AIServiceException::class);
        $service->connect();
    }

    public function testAskThrowsWhenNotConnected(): void
    {
        $service = new ClaudeService($this->_mockConfig, $this->_mockClient);
        $prompt = new Prompt();
        $prompt->addCondition('What is 2+2?');
        $prompt->setTemplate('{conditions}');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Not connected to Claude');

        $service->ask($prompt);
    }

    public function testAskExtractsRoleAsSystem(): void
    {
        $capturedRequest = null;

        $expectedResponse = new AIResponse(
            'msg_test',
            'claude-sonnet-4-20250514',
            [new AIAnswer(0, 'The answer is 4.', 'assistant', 'end_turn')],
            new Usage(10, 5, 15)
        );

        $this->_mockClient->method('sendMessage')
            ->willReturnCallback(function (ClaudeMessageRequest $request) use (&$capturedRequest, $expectedResponse) {
                $capturedRequest = $request;
                return $expectedResponse;
            });

        $service = new ClaudeService($this->_mockConfig, $this->_mockClient);
        $service->connect();

        $prompt = new Prompt();
        $prompt->setRole('You are a math tutor');
        $prompt->addCondition('What is 2+2?');
        $prompt->setTemplate('{conditions}');

        $response = $service->ask($prompt);

        $this->assertSame('You are a math tutor', $capturedRequest->getSystem());
        $this->assertSame('claude-sonnet-4-20250514', $capturedRequest->getModel());
        $this->assertCount(1, $capturedRequest->getMessages());
        $this->assertSame('user', $capturedRequest->getMessages()[0]->getRole());
        $this->assertSame('The answer is 4.', $response->getAnswer()->getContent());
    }

    public function testAskDelegatesToClient(): void
    {
        $expectedResponse = new AIResponse(
            'msg_test',
            'claude-sonnet-4-20250514',
            [new AIAnswer(0, 'Hello!', 'assistant', 'end_turn')],
            new Usage(5, 3, 8)
        );

        $this->_mockClient->expects($this->once())
            ->method('sendMessage')
            ->willReturn($expectedResponse);

        $service = new ClaudeService($this->_mockConfig, $this->_mockClient);
        $service->connect();

        $prompt = new Prompt();
        $prompt->addCondition('Hello');
        $prompt->setTemplate('{conditions}');

        $result = $service->ask($prompt);

        $this->assertSame($expectedResponse, $result);
    }

    public function testDisconnectResetsConnection(): void
    {
        $service = new ClaudeService($this->_mockConfig, $this->_mockClient);
        $service->connect();
        $service->disconnect();

        $prompt = new Prompt();
        $prompt->addCondition('Test');
        $prompt->setTemplate('{conditions}');

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Not connected to Claude');

        $service->ask($prompt);
    }
}
