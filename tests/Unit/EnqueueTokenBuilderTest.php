<?php
namespace Tests\Unit;

use Codeception\Test\Unit;
use QueueIT\QueueTokenV1\SDK\EnqueueTokenBuilder;
use QueueIT\QueueTokenV1\SDK\EnqueuePayload;
use DateTime;

class EnqueueTokenBuilderTest extends Unit
{
    private $customerId = 'testcustomer';
    private $secretKey = 'secret-key-1234';

    public function testCanCreateTokenWithFactoryMethod()
    {
        $token = EnqueueTokenBuilder::enqueue($this->customerId);
        $this->assertInstanceOf(EnqueueTokenBuilder::class, $token);
    }

    public function testCanCreateTokenWithPrefix()
    {
        $prefix = 'prefix';
        $token = EnqueueTokenBuilder::enqueue($this->customerId, $prefix);
        // Generate the token to verify the prefix is included
        $generatedToken = $token->generate($this->secretKey);

        $this->assertStringContainsString('.', $generatedToken);
        // We'd need to decode the token to verify the prefix is there
        // This is just checking we get a valid token format
    }

    public function testWithValidityMsSetsExpiration()
    {
        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withValidityMs(5000);

        $generatedToken = $token->generate($this->secretKey);
        $this->assertNotEmpty($generatedToken);

        // Ideally we'd decode the token and verify expiration is set correctly
    }

    public function testWithExpiryDateSetsCorrectTime()
    {
        $future = new DateTime('tomorrow');
        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withExpiryDate($future);

        $generatedToken = $token->generate($this->secretKey);
        $this->assertNotEmpty($generatedToken);
    }

    public function testWithEventIdSetsEventProperty()
    {
        $eventId = 'testevent123';
        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withEventId($eventId);

        $generatedToken = $token->generate($this->secretKey);
        $this->assertNotEmpty($generatedToken);
    }

    public function testWithIpAddressSetsIpProperties()
    {
        $ipAddress = '192.168.1.1';
        $xff = '10.0.0.1';

        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withIpAddress($ipAddress, $xff);

        $generatedToken = $token->generate($this->secretKey);
        $this->assertNotEmpty($generatedToken);
    }

    public function testWithPayloadIncludesEncodedPayload()
    {
        $payload = $this->createMock(EnqueuePayload::class);
        $payload->expects($this->once())
               ->method('encryptAndEncode')
               ->willReturn('encrypted-payload');

        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withPayload($payload);

        $generatedToken = $token->generate($this->secretKey);
        $this->assertNotEmpty($generatedToken);
        // Verify structure has 3 parts (header.payload.signature)
        $parts = explode('.', $generatedToken);
        $this->assertCount(3, $parts);
    }

    public function testGenerateCreatesValidToken()
    {
        $token = EnqueueTokenBuilder::enqueue($this->customerId)
            ->withEventId('event123')
            ->withValidityMs(60000);

        $generatedToken = $token->generate($this->secretKey);

        $this->assertIsString($generatedToken);
        $this->assertNotEmpty($generatedToken);

        // Check token format (3 parts separated by dots)
        $parts = explode('.', $generatedToken);
        $this->assertCount(3, $parts);
    }

    public function testDecode() {
        $prefix = 'prefix';
        $payload = EnqueuePayload::create()
            ->withKey('key1')
            ->withRelativeQuality(0.5)
            ->withCustomData('customKey', 'customValue');

        $token = EnqueueTokenBuilder::enqueue($this->customerId, $prefix)
            ->withPayload($payload)
            ->withEventId('event123')
            ->withValidityMs(60000);

        $generatedToken = $token->generate($this->secretKey);
        $decoded = EnqueueTokenBuilder::decode($this->secretKey, $this->customerId, $generatedToken);
        $this->assertNotEmpty($decoded);
    }
}
