<?php

declare(strict_types=1);

namespace Doctrine\DBAL\Platforms;

use function sprintf;

class MySQL90Platform extends MySQL84Platform
{
    /** @inheritdoc */
    public function getVectorTypeDeclarationSQL(array $column): string
    {
        return AbstractMySQLPlatform::getVectorTypeDeclarationSQL($column);
    }

    public function getVectorParameterSQL(string $sql): string
    {
        return sprintf('STRING_TO_VECTOR(%s)', $sql);
    }

    public function getVectorSelectSQL(string $sql): string
    {
        return sprintf('VECTOR_TO_STRING(%s)', $sql);
    }
}
