<?php
namespace QueueIT\QueueTokenV1\SDK;

class Utils
{
    /**
     * @return int Current UTC time in milliseconds since Unix epoch
     */
    public static function utcNowMs()
    {
        return (int)round(microtime(true) * 1000);
    }

    /**
     * @return int Maximum allowable JS Date in milliseconds (≈+/-285k years)
     */
    public static function maxDateMs()
    {
        return 8640000000000000;
    }

    /**
     * URL‑safe Base64 encode (no padding)
     */
    public static function base64UrlEncode($data)
    {
        $b64 = base64_encode($data);
        $url = strtr($b64, '+/', '-_');
        return rtrim($url, '=');
    }

    /**
     * URL‑safe Base64 decode
     */
    public static function base64UrlDecode($input)
    {
        $b64 = strtr($input, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        return base64_decode($b64);
    }

    /**
     * Derive a 256‑bit key as SHA256(secretKey)
     */
    public static function deriveKey($secretKey)
    {
        return hash('sha256', $secretKey, true);
    }

    /**
     * Derive a 128‑bit IV as first 16 bytes of MD5(tokenIdentifier)
     */
    public static function deriveIV($tokenIdentifier)
    {
        $md5 = md5($tokenIdentifier, true);
        return substr($md5, 0, 16);
    }

    /**
     * AES‑256‑CBC encrypt, raw output
     */
    public static function aesEncrypt($plainText, $key, $iv)
    {
        return openssl_encrypt($plainText, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }

    /**
     * AES‑256‑CBC decrypt, raw output
     */
    public static function aesDecrypt($cipherText, $key, $iv)
    {
        return openssl_decrypt($cipherText, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    }
}
