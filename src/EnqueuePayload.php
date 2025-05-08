<?php
namespace QueueIT\QueueTokenV1\SDK;

use QueueIT\QueueTokenV1\SDK\Models\PayloadDto;

/**
 * Builder for enqueue‑token payload.
 */
class EnqueuePayload
{
    private $dto;

    public function __construct()
    {
        $this->dto = new PayloadDto();
    }

    public static function create()
    {
        return new self();
    }

    public static function fromJson(string $json)
    {
        $instance = static::create();
        $instance->dto = PayloadDto::fromJson($json);
        return $instance;
    }

    public function withKey(string $key)
    {
        $this->dto->k = $key;
        return $this;
    }

    public function withRelativeQuality(float $q)
    {
        $this->dto->r = $q;
        return $this;
    }

    public function withCustomData(string $name, string $value)
    {
        $this->dto->cd[$name] = $value;
        return $this;
    }

    /**
     * @return string JSON‑encoded DTO
     */
    public function serialize()
    {
        return $this->dto->serialize();
    }

    /**
     * @return string AES‑256‑CBC encrypted & Base64‑URL encoded payload
     */
    public function encryptAndEncode(string $secretKey, string $tokenIdentifier)
    {
        $json = $this->serialize();

        $key = Utils::deriveKey($secretKey);
        $iv  = Utils::deriveIV($tokenIdentifier);
        $cipher = Utils::aesEncrypt($json, $key, $iv);
        return Utils::base64UrlEncode($cipher);
    }

    /**
     * @return EnqueuePayload
     * @throws \InvalidArgumentException
     */
    public static function decodeAndDecrypt(string $secretKey, string $tokenIdentifier, string $payload)
    {
        $key = Utils::deriveKey($secretKey);
        $iv  = Utils::deriveIV($tokenIdentifier);
        $cipher = Utils::base64UrlDecode($payload);
        $json = Utils::aesDecrypt($cipher, $key, $iv);
        if ($json === false) {
            throw new \InvalidArgumentException('Failed to decrypt payload: '. $secretKey . ' ' . $tokenIdentifier . ' ' . $payload);
        }
        return self::fromJson($json);
    }
}
