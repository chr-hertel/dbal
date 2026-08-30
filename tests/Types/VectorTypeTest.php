<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Tests\Types;

use Doctrine\DBAL\Platforms\MariaDB110700Platform;
use Doctrine\DBAL\Platforms\MySQL90Platform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\Exception\ValueNotConvertible;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use PHPUnit\Framework\TestCase;

final class VectorTypeTest extends TestCase
{
    private Type $type;

    protected function setUp(): void
    {
        $this->type = Type::getType(Types::VECTOR);
    }

    public function testConvertToDatabaseValue(): void
    {
        self::assertSame(
            '[0.5,-0.25,0]',
            $this->type->convertToDatabaseValue([0.5, -0.25, 0.0], new PostgreSQLPlatform()),
        );
    }

    public function testConvertToPHPValue(): void
    {
        self::assertEqualsWithDelta(
            [0.418708, 0.809902, 0.823193],
            $this->type->convertToPHPValue('[0.418708,0.809902,0.823193]', new PostgreSQLPlatform()),
            .0001,
        );
    }

    public function testNullSurvivesBothDirections(): void
    {
        $platform = new PostgreSQLPlatform();

        self::assertNull($this->type->convertToDatabaseValue(null, $platform));
        self::assertNull($this->type->convertToPHPValue(null, $platform));
    }

    public function testIntegerComponentsAreAccepted(): void
    {
        self::assertSame('[1,2]', $this->type->convertToDatabaseValue([1, 2], new PostgreSQLPlatform()));
    }

    public function testNonNumericComponentsAreRejected(): void
    {
        $this->expectException(InvalidType::class);

        $this->type->convertToDatabaseValue(['not a number'], new PostgreSQLPlatform());
    }

    public function testGarbageFromTheDatabaseIsRejected(): void
    {
        $this->expectException(ValueNotConvertible::class);

        $this->type->convertToPHPValue('not a vector', new PostgreSQLPlatform());
    }

    public function testEachPlatformWrapsParametersItsOwnWay(): void
    {
        self::assertSame('?', $this->type->convertToDatabaseValueSQL('?', new PostgreSQLPlatform()));
        self::assertSame('?', $this->type->convertToDatabaseValueSQL('?', new SQLitePlatform()));
        self::assertSame('VEC_FromText(?)', $this->type->convertToDatabaseValueSQL('?', new MariaDB110700Platform()));
        self::assertSame('STRING_TO_VECTOR(?)', $this->type->convertToDatabaseValueSQL('?', new MySQL90Platform()));
    }

    public function testEachPlatformUnwrapsSelectsItsOwnWay(): void
    {
        self::assertSame('v', $this->type->convertToPHPValueSQL('v', new PostgreSQLPlatform()));
        self::assertSame('VEC_ToText(v)', $this->type->convertToPHPValueSQL('v', new MariaDB110700Platform()));
        self::assertSame('VECTOR_TO_STRING(v)', $this->type->convertToPHPValueSQL('v', new MySQL90Platform()));
    }
}
