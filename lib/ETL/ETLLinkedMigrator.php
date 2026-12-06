<?php

namespace Littled\ETL;


class ETLLinkedMigrator extends ETLMigrator
{
    /**
     * @inheritDoc
     */
    protected function formatInsertQuery(string $idColumn = ''): array
    {
        return parent::formatInsertQuery($idColumn);
    }
}