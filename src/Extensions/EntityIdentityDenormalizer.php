<?php

namespace RavenDB\Extensions;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Identity\GenerateEntityIdOnTheClient;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class EntityIdentityDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    public const IDENTITY_SETTER = 'raven_identity_setter';

    public static function context(GenerateEntityIdOnTheClient $identitySetter): array
    {
        return [self::IDENTITY_SETTER => $identitySetter];
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $metadata = $data[DocumentsMetadata::KEY];
        unset($data[DocumentsMetadata::KEY]);

        $object = $this->denormalizer->denormalize($data, $type, $format, $context);

        /** @var GenerateEntityIdOnTheClient $identitySetter */
        $identitySetter = $context[self::IDENTITY_SETTER];
        if (is_object($object) && $identitySetter->hasStringIdentityProperty($object)) {
            $isProjection = ($metadata[DocumentsMetadata::PROJECTION] ?? false) === true;
            $identitySetter->trySetIdentity($object, $metadata[DocumentsMetadata::ID], $isProjection);
        }

        return $object;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return ($context[self::IDENTITY_SETTER] ?? null) instanceof GenerateEntityIdOnTheClient
            && !str_ends_with($type, '[]')
            && is_string($data[DocumentsMetadata::KEY][DocumentsMetadata::ID] ?? null);
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['*' => false];
    }
}
