<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Types;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;

use function is_array;
use function is_float;
use function is_int;
use function is_resource;
use function is_string;
use function stream_get_contents;

final class VectorType extends Type
{
    /** @inheritdoc */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getVectorTypeDeclarationSQL($column);
    }

    public function getBindingType(): ParameterType
    {
        return ParameterType::STRING;
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): string|null
    {
        if ($value === null) {
            return null;
        }

        if (! is_array($value)) {
            throw InvalidType::new(
                $value,
                static::class,
                ['null', 'array'],
            );
        }

        $vector = [];

        foreach ($value as $component) {
            if (! is_int($component) && ! is_float($component)) {
                throw InvalidType::new(
                    $value,
                    static::class,
                    ['null', 'list<float>'],
                );
            }

            $vector[] = (float) $component;
        }

        return $platform->convertVectorToDatabaseValue($vector);
    }

    /** @return list<float>|null */
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): array|null
    {
        if ($value === null) {
            return null;
        }

        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        if (! is_string($value)) {
            throw ValueNotConvertible::new($value, static::class);
        }

        return $platform->convertVectorToPHPValue($value);
    }

    public function convertToDatabaseValueSQL(string $sqlExpr, AbstractPlatform $platform): string
    {
        return $platform->getVectorParameterSQL($sqlExpr);
    }

    public function convertToPHPValueSQL(string $sqlExpr, AbstractPlatform $platform): string
    {
        return $platform->getVectorSelectSQL($sqlExpr);
    }
}
