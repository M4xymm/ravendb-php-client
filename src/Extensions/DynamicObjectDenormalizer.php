<?php

namespace RavenDB\Extensions;

use ArrayObject;
use RavenDB\Constants\DocumentsMetadata;
use stdClass;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class DynamicObjectDenormalizer implements DenormalizerInterface
{
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        unset($data[DocumentsMetadata::KEY]);

        return $type === ArrayObject::class ? new ArrayObject($data) : (object) $data;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return is_array($data) && ($type === stdClass::class || $type === ArrayObject::class);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [stdClass::class => false, ArrayObject::class => false];
    }
}
