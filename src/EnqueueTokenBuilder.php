<?php
namespace QueueIT\QueueTokenV1\SDK;

use QueueIT\QueueTokenV1\SDK\Models\HeaderDto;

class EnqueueTokenBuilder
{
    private $header;
    private $payload;

    private function __construct(string $customerId, ?string $prefix = null)
    {
        $this->header = new HeaderDto();
        $this->header->iss = Utils::utcNowMs();
        $this->header->exp = null; // default = no expiry
        // generate unique token ID (UUID v4)
        $id = $prefix
            ? $prefix . '~' . self::generateUuidV4()
            : self::generateUuidV4();
        $this->header->ti = $id;
        $this->header->c  = $customerId;
    }

    /** Start building: required customerId, optional identifier prefix */
    public static function enqueue(string $customerId, ?string $identifierPrefix = null)
    {
        return new self($customerId, $identifierPrefix);
    }

    public function withValidityMs(int $milliseconds)
    {
        $this->header->exp = $this->header->iss + $milliseconds;
        return $this;
    }

    public function withExpiryDate(\DateTime $dt)
    {
        // convert to ms UTC
        $this->header->exp = (int)$dt->format('Uv');
        return $this;
    }

    public function withEventId(string $eventId)
    {
        $this->header->e = $eventId;
        return $this;
    }

    public function withIpAddress(string $ip, ?string $xff = null)
    {
        $this->header->ip  = $ip;
        $this->header->xff = $xff;
        return $this;
    }

    public function withPayload(EnqueuePayload $payload)
    {
        $this->payload = $payload;
        return $this;
    }

    /**
     * Finalize token generation.
     * @param string $secretKey Shared secret for encryption & signing
     * @param bool   $omitPayloadReencrypt If true, assume payloadSegment already encrypted
     */
    public function generate(string $secretKey)
    {
        $payloadSegment = '';
        // encrypt payload
        if (!empty($this->payload)) {
            $payloadSegment = $this->payload->encryptAndEncode($secretKey, $this->header->ti);
        }
        // sign header + "." + payload
        $headerSeg = $this->header->serialize();
        $body = $headerSeg . '.' . $payloadSegment;
        // compute SHA256(body + secretKey)
        $rawHash = hash('sha256', $body . $secretKey, true);
        $sig = Utils::base64UrlEncode($rawHash);
        return $body . '.' . $sig;
    }

    /** UUID v4 generator */
    private static function generateUuidV4()
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function decode(string $secretKey, string $tokenIdentifier, string $token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \InvalidArgumentException('Invalid token format');
        }

        list($headerSegment, $payloadSegment, $signature) = $parts;

        if ($headerSegment === null || $payloadSegment === null  || $signature === null) {
            throw new \InvalidArgumentException('Invalid token segments');
        }
        $rawHash = hash('sha256', $headerSegment . '.' . $payloadSegment . $secretKey, true);
        $expectedSignature = Utils::base64UrlEncode($rawHash);
        if ($signature !== $expectedSignature) {
            throw new \InvalidArgumentException('Invalid token signature');
        }

        // Decode the header and payload
        $headerDecoded = Utils::base64UrlDecode($headerSegment);
        $header = HeaderDto::fromJson($headerDecoded);
        if ($header === null) {
            throw new \InvalidArgumentException('Invalid header segment: '. $headerDecoded);
        }

        $payload = EnqueuePayload::decodeAndDecrypt($secretKey, $header->ti, $payloadSegment);
        if (!$payload instanceof EnqueuePayload) {
            throw new \InvalidArgumentException('Invalid payload segment');
        }

        return [$header, $payload];
    }
}
