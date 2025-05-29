<?php
namespace QueueIT\QueueTokenV1\SDK\Models;

abstract class Dto
{
    /**
     * Serializes the DTO to a JSON string.
     *
     * @return string The serialized JSON string.
     */
    abstract public function serialize();

    public static function fromJson(string $json)
    {
        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Invalid JSON string: ' . json_last_error_msg() . ' - ' . $json);
        }

        return self::create($data);
    }

    public static function create(array $initialValues)
    {
        $dto = new static();
        if ($initialValues) {
            foreach ($initialValues as $key => $value) {
                if (property_exists($dto, $key)) {
                    $dto->$key = $value;
                }
            }
        }
        return $dto;
    }
}
