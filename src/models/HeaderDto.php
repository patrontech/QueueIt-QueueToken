<?php
namespace QueueIT\QueueTokenV1\SDK\Models;

use QueueIT\QueueTokenV1\SDK\Utils;

/**
 * Header DTO for enqueue token.
 * Fields:
 *  - typ (QT1)
 *  - enc (AES256)
 *  - iss (issued ms)
 *  - exp (expiry ms, optional)
 *  - ti (token id)
 *  - c (customer id)
 *  - e (event id, optional)
 *  - ip (IP, optional)
 *  - xff (X‑Forwarded‑For, optional)
 *
 */
class HeaderDto extends Dto
{
    public $typ;
    public $enc;
    public $iss;
    public $exp;
    public $ti;
    public $c;
    public $e;
    public $ip;
    public $xff;

    public function __construct()
    {
        // fixed values
        $this->typ = 'QT1';
        $this->enc = 'AES256';
    }

    /**
     * Serialize to Base64‑URL JSON
     */
    public function serialize()
    {
        // build associative array in the correct order
        $arr = [
            'typ' => $this->typ,
            'enc' => $this->enc,
            'iss' => $this->iss,
        ];
        if ($this->exp !== null) {
            $arr['exp'] = $this->exp;
        }
        $arr['ti'] = $this->ti;
        $arr['c']  = $this->c;
        if ($this->e) {
            $arr['e'] = $this->e;
        }
        if ($this->ip) {
            $arr['ip'] = $this->ip;
        }
        if ($this->xff) {
            $arr['xff'] = $this->xff;
        }
        $json = json_encode($arr);
        return Utils::base64UrlEncode($json);
    }
}
