<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Tests\Functional\Types;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\Exception\NotSupported;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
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

        try {
            $platform->getVectorTypeDeclarationSQL(['length' => 3]);
        } catch (NotSupported) {
            self::markTestSkipped(sprintf('%s does not support vector columns.', $platform::class));
        }

        if ($platform instanceof PostgreSQLPlatform) {
            try {
                $this->connection->executeStatement('CREATE EXTENSION IF NOT EXISTS vector');
            } catch (Exception $e) {
                self::markTestSkipped('The pgvector extension is not available: ' . $e->getMessage());
            }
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
        if ($this->connection->getDatabasePlatform() instanceof SQLitePlatform) {
            self::markTestSkipped('SQLite has no vector type to introspect.');
        }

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
