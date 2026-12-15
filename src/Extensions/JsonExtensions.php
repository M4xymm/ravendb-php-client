<?php

namespace RavenDB\Extensions;

use RavenDB\Constants\DocumentsMetadata;
use RavenDB\Documents\Conventions\DocumentConventions;
use RavenDB\Documents\Queries\IndexQuery;
use RavenDB\Documents\Session\EntityToJson;
use RavenDB\Type\ExtendedArrayObject;
use RavenDB\Utils\TimeUtils;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactory;
use Symfony\Component\Serializer\Mapping\Loader\AttributeLoader;
use Symfony\Component\Serializer\NameConverter\MetadataAwareNameConverter;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

class JsonExtensions
{
    public const REQUEST_JSON_ENCODE_OPTIONS =
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    private static ?EntityMapper $entityMapper = null;
    private static ?EntityMapper $defaultMapper = null;

    public static function getDefaultEntityMapper(array $normalizers = [], array $encoders = []): EntityMapper
    {
        if (self::$entityMapper == null) {
            self::$entityMapper = self::createDefaultEntityMapper($normalizers, $encoders);
            self::$entityMapper->setPropertyNamingStrategy(PropertyNamingStrategy::none());
        }

        return self::$entityMapper;
    }

    public static function createDefaultEntityMapper(
        array $normalizers = [],
        array $encoders = [],
        ?DotNetNamingConverter $dotNetNamingConverter = null
    ): EntityMapper {
        $dotNetNamingConverter ??= new DotNetNamingConverter();
        $dotNetNamingConverter->setEnabled(false);

        $classMetadataFactory = new ClassMetadataFactory(new AttributeLoader());
        $nameConverter = new MetadataAwareNameConverter($classMetadataFactory, $dotNetNamingConverter);

        $allNormalizers = array_merge($normalizers, self::getDefaultNormalizers($classMetadataFactory, $nameConverter));
        $allEncoders = array_merge($encoders, self::getDefaultEncoders());

        $entityMapper = new EntityMapper($allNormalizers, $allEncoders);
        $entityMapper->setDotNetNamingConvertor($dotNetNamingConverter);
        $entityMapper->setNameConverter($nameConverter);

        return $entityMapper;
    }

    private static function getDefaultNormalizers(
        ClassMetadataFactory $classMetadataFactory,
        MetadataAwareNameConverter $metadataAwareNameConverter
    ): array {
        return [
            new RavenArrayNormalizer(),
            new TypedArrayNormalizer(),
            new StringArrayNormalizer(),
            new ExtendedObjectArrayNormalizer(),
            new ValueObjectNormalizer(),
            new DurationNormalizer(),
            new UnitEnumNormalizer(),
            new RavenVectorNormalizer(),
            new DateTimeNormalizer([
                DateTimeNormalizer::FORMAT_KEY => 'Y-m-d\TH:i:s.u0p',
                DateTimeNormalizer::TIMEZONE_KEY => null
            ]),
            new EntityIdentityDenormalizer(),
            new DynamicObjectNormalizer(),
            new ObjectNormalizer(
                $classMetadataFactory,
                $metadataAwareNameConverter,
                new PropertyAccessor(),
                new ReflectionExtractor(),
                defaultContext: [AbstractObjectNormalizer::EXCLUDE_FROM_CACHE_KEY => [EntityIdentityDenormalizer::IDENTITY_SETTER]]
            ),
            new ArrayDenormalizer()
        ];
    }

    private static function getDefaultEncoders(): array
    {
        return [
            'json' => new JsonEncoder()
        ];
    }

    public static function getDefaultMapper(array $normalizers = [], array $encoders = []): EntityMapper
    {
        if (self::$defaultMapper == null) {
            self::$defaultMapper = self::createDefaultJsonSerializer($normalizers, $encoders);
            self::$defaultMapper->setPropertyNamingStrategy(PropertyNamingStrategy::none());
        }

        return self::$defaultMapper;
    }

    public static function createDefaultJsonSerializer(array $normalizers = [], array $encoders = []): EntityMapper
    {
        return self::createDefaultEntityMapper($normalizers, $encoders);
    }


    /**
     * Request options that send empty arrays as [] (except at $mapPaths), unless the conventions opt out.
     */
    public static function emptyArraysAsListsOptions(?DocumentConventions $conventions, array $mapPaths = []): array
    {
        return $conventions?->isSerializeEmptyArraysAsObjects() ? [] : ['json_map_paths' => $mapPaths];
    }

    /**
     * Without $mapPaths every empty array becomes {}.
     * With them, empty arrays become [] except at the map paths (dot-separated, "*" matches any key), which become {}.
     */
    public static function encodeRequestJson(
        mixed $json,
        ?array $mapPaths,
        int $jsonEncodeOptions = self::REQUEST_JSON_ENCODE_OPTIONS
    ): string {
        if ($mapPaths === null) {
            return self::getDefaultEntityMapper()->serialize($json, 'json', [
                'empty_array_as_object' => true,
                'json_encode_options' => $jsonEncodeOptions,
            ]);
        }

        $normalized = self::getDefaultEntityMapper()->normalize($json, 'json', [
            AbstractObjectNormalizer::PRESERVE_EMPTY_OBJECTS => true
        ]);

        foreach ($mapPaths as $path) {
            self::encodeEmptyMapsAsObjects($normalized, explode('.', $path));
        }

        return json_encode($normalized, $jsonEncodeOptions | JSON_THROW_ON_ERROR);
    }

    private static function encodeEmptyMapsAsObjects(mixed &$node, array $keys): void
    {
        if (empty($keys)) {
            if ($node === []) {
                $node = new \stdClass();
            }
            return;
        }

        if (!is_array($node)) {
            return;
        }

        $key = array_shift($keys);
        foreach ($node as $childKey => &$child) {
            if ($key === '*' || (string)$childKey === $key) {
                self::encodeEmptyMapsAsObjects($child, $keys);
            }
        }
    }

    public static function writeIndexQuery(DocumentConventions $conventions, IndexQuery $query): array
    {
        $data = [];

        $data['Query'] = $query->getQuery();

        if ($query->isPageSizeSet() && $query->getPageSize() >= 0) {
            $data['PageSize'] = $query->getPageSize();
        }

        if ($query->isWaitForNonStaleResults()) {
            $data["WaitForNonStaleResults"] = $query->isWaitForNonStaleResults();
        }

        if ($query->getStart() > 0) {
            $data["Start"] = $query->getStart();
        }

        if ($query->getWaitForNonStaleResultsTimeout() != null) {
            $data["WaitForNonStaleResultsTimeout"] = TimeUtils::durationToTimeSpan($query->getWaitForNonStaleResultsTimeout());
        }

        if ($query->isDisableCaching()) {
            $data["DisableCaching"] = $query->isDisableCaching();
        }

        if ($query->isSkipDuplicateChecking()) {
            $data["SkipDuplicateChecking"] = $query->isSkipDuplicateChecking();
        }

        if ($query->isSkipStatistics()) {
            $data["SkipStatistics"] = true;
        }

        $data["QueryParameters"] = [];
        if ($query->getQueryParameters() != null) {
            if ($query->getQueryParameters()->isNotEmpty()) {
                $data["QueryParameters"] = EntityToJson::convertEntityToJsonStatic($query->getQueryParameters(), $conventions, null);
            }
        }

        if ($query->getProjectionBehavior() != null && !$query->getProjectionBehavior()->isDefault()) {
            $data["ProjectionBehavior"] = $query->getProjectionBehavior()->getValue();
        }

        return $data;
    }

    public static function tryGetConflict(array $metadata): bool
    {
        if (array_key_exists(DocumentsMetadata::CONFLICT, $metadata)) {
            return $metadata[DocumentsMetadata::CONFLICT];
        }
        return false;
    }

    public static function reset(): void
    {
        self::$entityMapper = null;
        self::$defaultMapper = null;
    }
}
