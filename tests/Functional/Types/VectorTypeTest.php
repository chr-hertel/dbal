<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Tests\Functional\Types;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\MariaDB110700Platform;
use Doctrine\DBAL\Platforms\MySQL90Platform;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Tests\FunctionalTestCase;
use Doctrine\DBAL\Types\Types;
use Doctrine\DBAL\Types\VectorType;

use function sprintf;

final class VectorTypeTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $platform = $this->connection->getDatabasePlatform();
        if (! $platform instanceof MariaDB110700Platform && ! $platform instanceof MySQL90Platform) {
            self::markTestSkipped('Vector type is only supported on MariaDB 11.7+ and MySQL 9.0+.');
        }

        $table = Table::editor()
            ->setUnquotedName('vector_test_table')
            ->setColumns(
                Column::editor()
                    ->setUnquotedName('id')
                    ->setTypeName(Types::INTEGER)
                    ->create(),
                Column::editor()
                    ->setUnquotedName('my_vector')
                    ->setTypeName(Types::VECTOR)
                    ->setLength(3)
                    ->create(),
            )
            ->create();

        $this->dropAndCreateTable($table);
    }

    public function testInsertAndSelect(): void
    {
        $this->insert(1, [0.1, 0.2, 0.3]);
        $this->insert(2, [47.11, 8.15, 3.14159]);

        self::assertEqualsWithDelta([0.1, 0.2, 0.3], $this->select(1), .00001);
        self::assertEqualsWithDelta([47.11, 8.15, 3.14159], $this->select(2), .00001);
    }

    public function testIntrospectionReportsTheDimensionCount(): void
    {
        $column = $this->connection
            ->createSchemaManager()
            ->introspectTable('vector_test_table')
            ->getColumn('my_vector');

        self::assertInstanceOf(VectorType::class, $column->getType());
        self::assertSame(3, $column->getLength());
    }

    public function testAnIntrospectedVectorColumnDoesNotDiffAgainstItself(): void
    {
        $schemaManager = $this->connection->createSchemaManager();

        $table = $schemaManager->introspectTable('vector_test_table');

        self::assertTrue(
            $schemaManager->createComparator()->compareTables($table, $table)->isEmpty(),
        );
    }

    /** @param list<float> $value */
    private function insert(int $id, array $value): void
    {
        $platform = $this->connection->getDatabasePlatform();

        $result = $this->connection->executeStatement(
            sprintf(
                'INSERT INTO vector_test_table (id, my_vector) VALUES (?, %s)',
                $platform->getVectorParameterSQL('?'),
            ),
            [$id, $value],
            [ParameterType::INTEGER, Types::VECTOR],
        );

        self::assertSame(1, $result);
    }

    /** @return list<float> */
    private function select(int $id): array
    {
        $value = $this->connection->fetchOne(
            sprintf(
                'SELECT %s FROM vector_test_table WHERE id = ?',
                $this->connection->getDatabasePlatform()->getVectorSelectSQL('my_vector'),
            ),
            [$id],
            [ParameterType::INTEGER],
        );

        $convertedValue = $this->connection->convertToPHPValue($value, Types::VECTOR);
        self::assertIsList($convertedValue);

        return $convertedValue;
    }
}
