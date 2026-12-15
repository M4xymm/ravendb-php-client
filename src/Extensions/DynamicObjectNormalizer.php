<?php

namespace RavenDB\Extensions;

use ArrayObject;
use RavenDB\Constants\DocumentsMetadata;
use stdClass;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class DynamicObjectNormalizer implements DenormalizerInterface, NormalizerInterface
{
    public function normalize(mixed $data, ?string $format = null, array $context = []): NormalizedJsonObject
    {
        return new NormalizedJsonObject();
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return NormalizedJsonObject::isEnabled($context)
            && ($data instanceof stdClass || (is_object($data) && $data::class === ArrayObject::class))
            && (array) $data === [];
    }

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
