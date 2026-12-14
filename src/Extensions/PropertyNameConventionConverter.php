<?php

namespace RavenDB\Extensions;

use RavenDB\Documents\Conventions\DocumentConventions;
use ReflectionClass;

class PropertyNameConventionConverter extends DotNetNamingConverter
{
    private array $propertyNamesByConvertedName = [];

    public function __construct(
        private readonly DocumentConventions $conventions
    ) {
    }

    public function normalize(string $propertyName, ?string $class = null, ?string $format = null, array $context = []): string
    {
        $convertedName = $this->conventions->getConvertedPropertyNameFor($propertyName, $class);

        return $convertedName !== $propertyName ? $convertedName : parent::normalize($propertyName, $class, $format, $context);
    }

    public function denormalize(string $propertyName, ?string $class = null, ?string $format = null, array $context = []): string
    {
        if ($class !== null && class_exists($class)) {
            $this->propertyNamesByConvertedName[$class] ??= $this->mapPropertyNamesByConvertedName($class);

            if (array_key_exists($propertyName, $this->propertyNamesByConvertedName[$class])) {
                return $this->propertyNamesByConvertedName[$class][$propertyName];
            }
        }

        return parent::denormalize($propertyName, $class, $format, $context);
    }

    private function mapPropertyNamesByConvertedName(string $class): array
    {
        $propertyNames = [];
        foreach ((new ReflectionClass($class))->getProperties() as $property) {
            $convertedName = $this->conventions->getConvertedPropertyNameFor($property->getName(), $class);
            if ($convertedName !== $property->getName()) {
                $propertyNames[$convertedName] = $property->getName();
            }
        }

        return $propertyNames;
    }
}
