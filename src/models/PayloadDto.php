<?php
namespace QueueIT\QueueTokenV1\SDK\Models;

/**
 * Payload DTO for enqueue token.
 * Fields:
 *   r => RelativeQuality (double, optional)
 *   k => Key (string)
 *   cd=> CustomData (map<string,string>, optional)
 *
 */
class PayloadDto extends Dto
{
    public $r;
    public $k;
    public $cd = [];

    public function serialize()
    {
        $arr = [];
        if ($this->r !== null) {
            $arr['r'] = $this->r;
        }
        if ($this->k !== null) {
            $arr['k'] = $this->k;
        }
        if (!empty($this->cd)) {
            $arr['cd'] = $this->cd;
        }
        $json = json_encode($arr);
        return $json;
    }
}
