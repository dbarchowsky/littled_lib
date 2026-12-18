<?php

namespace Littled\ETL;


class ETLLinkedMigrator extends ETLMigrator
{
    /**
     * @inheritDoc
     */
    protected function formatInsertQuery(string $idColumn = ''): array
    {
        if (empty($idColumn) && count($this->insertColumns) === 2) {
            $query = "INSERT IGNORE INTO `{$this->getTableName()}` (`" .
                implode('`,`', $this->insertColumns) .
                '`) VALUES (' .
                rtrim(str_repeat('?,', count($this->insertColumns ?? [])), ',') .
                ') ';
            return [ $query, $this->typeStr];
        }
        else {
            return parent::formatInsertQuery($idColumn);
        }
    }
}