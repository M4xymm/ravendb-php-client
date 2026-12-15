<?php

namespace RavenDB\Extensions;

use ArrayObject;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\TypeInfo\TypeIdentifier;

class EntityMapper extends Serializer
{
    private ?DotNetNamingConverter $dotNetNamingConvertor = null;
    private array $dynamicNormalizers = [];
    private ?NameConverterInterface $nameConverter = null;

    public function __construct(array $normalizers = [], array $encoders = [])
    {
        parent::__construct($normalizers, $encoders);
    }

    public function setPropertyNamingStrategy(PropertyNamingStrategy $strategy): void
    {
        if ($this->dotNetNamingConvertor) {
            $this->dotNetNamingConvertor->setEnabled($strategy->isDotNetNamingStrategy());
        }
    }

    public function isDotNetNamingStrategyEnabled(): bool
    {
        if ($this->dotNetNamingConvertor == null) {
            return false;
        }

        return $this->dotNetNamingConvertor->isEnabled();
    }


    public function convertPropertyName(string $propertyName, string $className): string
    {
        return $this->dotNetNamingConvertor?->normalize($propertyName, $className) ?? $propertyName;
    }

    public function setDotNetNamingConvertor(DotNetNamingConverter $dotNetNamingConvertor)
    {
        $this->dotNetNamingConvertor = $dotNetNamingConvertor;
    }

    public function setNameConverter(NameConverterInterface $nameConverter): void
    {
        $this->nameConverter = $nameConverter;
    }

    private const NON_FINITE_FLOATS_WRITTEN = 'raven_non_finite_floats_written';
    private const NON_FINITE_FLOAT_STRINGS = ['NaN' => NAN, 'Infinity' => INF, '-Infinity' => -INF];

    public function normalize(mixed $data, ?string $format = null, array $context = []): ArrayObject|array|string|int|float|bool|null
    {
        if (isset($context[self::NON_FINITE_FLOATS_WRITTEN])) {
            return parent::normalize($data, $format, $context);
        }

        $normalized = parent::normalize($data, $format, [self::NON_FINITE_FLOATS_WRITTEN => true] + $context);
        return self::writeNonFiniteFloatsAsStrings($normalized);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (is_array($data) && class_exists($type)) {
            $data = $this->readNonFiniteFloats($data, $type);
        }

        return parent::denormalize($data, $type, $format, $context);
    }

    private static function writeNonFiniteFloatsAsStrings(mixed $value): mixed
    {
        if (is_float($value)) {
            return is_finite($value) ? $value : (is_nan($value) ? 'NaN' : ($value > 0 ? 'Infinity' : '-Infinity'));
        }

        if (is_array($value) || $value instanceof ArrayObject) {
            foreach ($value as $key => $item) {
                $value[$key] = self::writeNonFiniteFloatsAsStrings($item);
            }
        }

        return $value;
    }

    // shortcut: float-typed properties only, float arrays keep the strings (the extractor sees no element types), add a phpdoc extractor if needed
    private function readNonFiniteFloats(array $data, string $class): array
    {
        $nonFiniteKeys = array_keys(array_filter($data, fn($value) => is_string($value) && isset(self::NON_FINITE_FLOAT_STRINGS[$value])));
        if (empty($nonFiniteKeys)) {
            return $data;
        }

        $extractor = new ReflectionExtractor();
        foreach ($extractor->getProperties($class) ?? [] as $property) {
            $key = $this->nameConverter?->normalize($property, $class) ?? $this->convertPropertyName($property, $class);
            if (!in_array($key, $nonFiniteKeys, true)) {
                continue;
            }

            $propertyType = $extractor->getType($class, $property);
            if ($propertyType?->isIdentifiedBy(TypeIdentifier::FLOAT) && !$propertyType->isIdentifiedBy(TypeIdentifier::STRING, TypeIdentifier::MIXED)) {
                $data[$key] = self::NON_FINITE_FLOAT_STRINGS[$data[$key]];
            }
        }

        return $data;
    }

    public function updateValue(object &$entity, array $document, array $context = [])
    {
        $this->denormalize($document, get_class($entity), null, [AbstractNormalizer::OBJECT_TO_POPULATE => $entity] + $context);
    }

    /**
     * @param SerializerAwareInterface|DenormalizerAwareInterface|NormalizerAwareInterface|NormalizerInterface|DenormalizerInterface $normalizer
     */
    public function registerNormalizer($normalizer)
    {

    }
}
