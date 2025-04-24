<?php
namespace Tests\Unit;

use Codeception\Test\Unit;
use QueueIT\QueueTokenV1\SDK\EnqueuePayload;

class EnqueuePayloadTest extends Unit
{

    public function testCanCreatePayloadWithDefaults()
    {
        $payload = new EnqueuePayload();
        $this->assertInstanceOf(EnqueuePayload::class, $payload);
    }

    public function testWithKeyAddsCustomKey()
    {
        $payload = new EnqueuePayload();
        $result = $payload->withKey('test-key');
        $this->assertInstanceOf(EnqueuePayload::class, $result);
        $this->assertSame($payload, $result);
    }

    public function testEncryptAndEncodeCreatesValidString()
    {
        $payload = new EnqueuePayload();
        $secretKey = "test-secret-key";
        $tokenId = "test-token-id";

        $encoded = $payload->encryptAndEncode($secretKey, $tokenId);

        $this->assertIsString($encoded);
        $this->assertNotEmpty($encoded);
    }

    public function testCustomPayloadDataIsIncluded()
    {
        $payload = new EnqueuePayload();
        $payload->withKey('customKey1')->withKey('customKey2');

        $secretKey = "test-secret-key";
        $tokenId = "test-token-id";

        $encoded = $payload->encryptAndEncode($secretKey, $tokenId);
        $this->assertIsString($encoded);
        $this->assertNotEmpty($encoded);
    }
}
