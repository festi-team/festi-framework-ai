<?php

namespace AI\Services\Claude\Response;

use AI\Exceptions\AIServiceException;
use PHPUnit\Framework\TestCase;

class ClaudeChatResponseTest extends TestCase
{
    private function _getValidResponseData(): array
    {
        return [
            'id'          => 'msg_01XFDUDYJgAACzvnptvVoYEL',
            'type'        => 'message',
            'role'        => 'assistant',
            'model'       => 'claude-sonnet-4-20250514',
            'content'     => [
                ['type' => 'text', 'text' => 'Hello! How can I help you today?'],
            ],
            'stop_reason' => 'end_turn',
            'usage'       => [
                'input_tokens'  => 25,
                'output_tokens' => 15,
            ],
        ];
    }

    public function testFromArrayParsesValidResponse(): void
    {
        $data = $this->_getValidResponseData();
        $response = ClaudeChatResponse::fromArray($data);

        $this->assertSame('msg_01XFDUDYJgAACzvnptvVoYEL', $response->getID());
        $this->assertSame('claude-sonnet-4-20250514', $response->getModel());

        $answers = $response->getAnswers();
        $this->assertCount(1, $answers);
        $this->assertSame('Hello! How can I help you today?', $answers[0]->getContent());
        $this->assertSame('assistant', $answers[0]->getRole());
        $this->assertSame('end_turn', $answers[0]->getFinishReason());
        $this->assertSame(0, $answers[0]->getIndex());
    }

    public function testFromArrayConcatenatesMultipleTextBlocks(): void
    {
        $data = $this->_getValidResponseData();
        $data['content'] = [
            ['type' => 'text', 'text' => 'Part one. '],
            ['type' => 'text', 'text' => 'Part two.'],
        ];

        $response = ClaudeChatResponse::fromArray($data);

        $this->assertSame('Part one. Part two.', $response->getAnswers()[0]->getContent());
    }

    public function testFromArrayParsesUsageTokens(): void
    {
        $data = $this->_getValidResponseData();
        $response = ClaudeChatResponse::fromArray($data);

        $usage = $response->getUsage();
        $this->assertNotNull($usage);
        $this->assertSame(25, $usage->getPromptTokens());
        $this->assertSame(15, $usage->getCompletionTokens());
        $this->assertSame(40, $usage->getTotalTokens());
    }

    public function testFromArrayMetadataIsNull(): void
    {
        $data = $this->_getValidResponseData();
        $response = ClaudeChatResponse::fromArray($data);

        $metadata = $response->getMetadata();
        $this->assertNull($metadata->getCreated());
        $this->assertNull($metadata->getSystemFingerprint());
    }

    public function testFromArrayThrowsOnMissingId(): void
    {
        $data = $this->_getValidResponseData();
        unset($data['id']);

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Response missing required "id" field');

        ClaudeChatResponse::fromArray($data);
    }

    public function testFromArrayThrowsOnMissingContent(): void
    {
        $data = $this->_getValidResponseData();
        unset($data['content']);

        $this->expectException(AIServiceException::class);
        $this->expectExceptionMessage('Response missing required "content" field');

        ClaudeChatResponse::fromArray($data);
    }

    public function testFromArrayMapsStopReasonEndTurn(): void
    {
        $data = $this->_getValidResponseData();
        $data['stop_reason'] = 'end_turn';

        $response = ClaudeChatResponse::fromArray($data);
        $this->assertSame('end_turn', $response->getAnswers()[0]->getFinishReason());
    }

    public function testFromArrayMapsStopReasonMaxTokens(): void
    {
        $data = $this->_getValidResponseData();
        $data['stop_reason'] = 'max_tokens';

        $response = ClaudeChatResponse::fromArray($data);
        $this->assertSame('max_tokens', $response->getAnswers()[0]->getFinishReason());
    }

    public function testFromArrayHandlesNullUsage(): void
    {
        $data = $this->_getValidResponseData();
        unset($data['usage']);

        $response = ClaudeChatResponse::fromArray($data);
        $this->assertNull($response->getUsage());
    }
}
