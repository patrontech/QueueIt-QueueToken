<?php
namespace Tests\Unit;

use Codeception\Test\Unit;
use QueueIT\QueueTokenV1\SDK\Utils;

class UtilsTest extends Unit
{
    public function testUtcNowMsReturnsCurrentTimeInMilliseconds()
    {
        $time = Utils::utcNowMs();
        $this->assertIsInt($time);

        // Should be close to current time
        $now = round(microtime(true) * 1000);
        $this->assertLessThanOrEqual($now, $time);
        $this->assertGreaterThan($now - 1000, $time); // Within 1 second
    }

    public function testBase64UrlEncodeCreatesValidFormat()
    {
        $testData = "Hello+World/=";
        $encoded = Utils::base64UrlEncode($testData);

        // URL-safe base64 shouldn't contain +, / or =
        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('+', $encoded);
        $this->assertStringNotContainsString('/', $encoded);
        $this->assertStringNotContainsString('=', $encoded);
    }

    public function testAesEncryptAndDecrypt()
    {
        $secretKey = "testSecretKey";
        $tokenIdentifier = "testTokenIdentifier";
        $plainText = "This is a test message.";

        // Derive key and IV
        $key = Utils::deriveKey($secretKey);
        $iv = Utils::deriveIV($tokenIdentifier);

        // Encrypt the plain text
        $encrypted = Utils::aesEncrypt($plainText, $key, $iv);
        $this->assertNotEmpty($encrypted, "Encryption failed, result is empty.");
        $this->assertNotEquals($plainText, $encrypted, "Encrypted text should not match plain text.");

        // Decrypt the encrypted text
        $decrypted = Utils::aesDecrypt($encrypted, $key, $iv);
        $this->assertEquals($plainText, $decrypted, "Encrypted text should not match plain text.");
    }

    public function testAesDecryptWithInvalidKeyOrIv()
    {
        $secretKey = "testSecretKey";
        $tokenIdentifier = "testTokenIdentifier";
        $plainText = "This is a test message.";

        // Derive key and IV
        $key = Utils::deriveKey($secretKey);
        $iv = Utils::deriveIV($tokenIdentifier);

        // Encrypt the plain text
        $encrypted = Utils::aesEncrypt($plainText, $key, $iv);
        // Attempt decryption with an invalid key
        $invalidKey = Utils::deriveKey("invalidSecretKey");
        $decryptedWithInvalidKey = Utils::aesDecrypt($encrypted, $invalidKey, $iv);
        $this->assertFalse($decryptedWithInvalidKey, "Decryption with an invalid key should fail.");

        // Attempt decryption with an invalid IV
        $invalidIv = Utils::deriveIV("invalidTokenIdentifier");

        $decryptedWithInvalidIv = Utils::aesDecrypt($encrypted, $key, $invalidIv);
        $this->assertNotEquals($decryptedWithInvalidIv, "Decryption with an invalid IV should fail, but instead" . $encrypted . " decrypts to:" . $decryptedWithInvalidIv);
    }
}
