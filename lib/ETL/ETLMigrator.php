<?php

namespace Littled\ETL;

use Littled\Database\MySQLConnection;
use Littled\Exception\ConfigurationUndefinedException;
use Littled\Exception\FailedQueryException;
use Littled\Exception\NotInitializedException;
use Littled\Log\Log;


/**
 * @method string[] getInsertColumns()
 * @method static string[] getInsertColumns()
 * @method object transformRow(object $row)
 * @method static object transformRow(object $row)
 */
abstract class ETLMigrator extends MySQLConnection
{
    use ETLConnectorTrait;

    public int                  $chunkSize = 500;
    /** @var string[] */
    protected array             $insertColumns;
    public int                  $offset = 0;
    protected string            $placeholders;
    protected string            $typeStr;

    /**
     * @param string $name
     * @param array $arguments
     * @return object|null
     */
    public function __call(string $name, array $arguments)
    {
        return match($name) {
            'getInsertColumns' => $this->_getInsertColumns(),
            'transformRow' => $this->_transformRow(...$arguments),
            default => null,
        };
    }

    /**
     * @param string $name
     * @param array $arguments
     * @return object|null
     */
    public static function __callStatic(string $name, array $arguments)
    {
        return match($name) {
            'getInsertColumns' => new static()->_getInsertColumns(),
            'transformRow' => new static()->_transformRow(...$arguments),
            default => null,
        };
    }

    /**
     * Fetches one batch of data from the table in the old database
     * @return array
     * @throws ConfigurationUndefinedException
     * @throws FailedQueryException
     */
    public function fetch(): array
    {
        $result = $this->legacyDB->fetchRecords($this->formatFetchQuery(), 'ii', $this->chunkSize, $this->offset);
        $this->offset += $this->chunkSize;
        return $result;
    }

    /**
     * Returns the query to use to fetch data from the table in the old database.
     * @return string
     * @throws ConfigurationUndefinedException
     */
    protected function formatFetchQuery(): string
    {
        return "SELECT * FROM `{$this->getTableName()}` LIMIT ? OFFSET ?";
    }

    /**
     * Returns the query to use to insert data into the table in the new database.
     * @param string $idColumn
     * @return string[]
     * @throws ConfigurationUndefinedException
     * @throws NotInitializedException
     */
    protected function formatInsertQuery(string $idColumn='id'): array
    {
        if (!isset($this->insertColumns)) {
            throw new NotInitializedException('Insert columns property has not been assigned a value in ' . Log::getClassBaseName($this::class) . '.');
        }
        if (!isset($this->typeStr)) {
            throw new NotInitializedException('Type string property has not been assigned a value in ' . Log::getClassBaseName($this::class) . '.');
        }
        $this->placeholders = '(' . str_repeat('?,', count($this->insertColumns));
        if ($idColumn) {
            $this->placeholders .= '?)';
        } else {
            $this->placeholders = rtrim($this->placeholders, ',') . ')';
        }


        $query =
            "INSERT INTO `{$this->getTableName()}` " .
            '(' . ($idColumn ? "`$idColumn`," : '') .
            '`' . implode('`,`', $this->getInsertColumns()) . '`) ' .
            "VALUES $this->placeholders ON DUPLICATE KEY UPDATE ";
        foreach($this->getInsertColumns() as $col) {
            $query .= "`$col`=VALUES(`$col`), ";
        }
        $query = rtrim($query, ', ');

        /** @noinspection SpellCheckingInspection */
        return [$query, $this->typeStr];
    }

    /**
     * Returns list of columns to insert data into the new database.
     * @return array|string[]
     */
    protected function _getInsertColumns(): array
    {
        return $this->insertColumns ?? [];
    }

    /**
     * Inserts data into the table in the new database.
     * @param object|array $data
     * @return void
     * @throws ConfigurationUndefinedException
     * @throws FailedQueryException
     * @throws NotInitializedException
     */
    public function insert(object|array $data): void
    {
        if (is_object($data)) {
            $args = array_values((array)$data);
        } else {
            $args = array_values($data);
        }
        $this->query(...$this->formatInsertQuery(), ...$args);
    }

    /**
     * Insert columns setter.
     * @param array $columns
     * @return $this
     */
    public function setInsertColumns(array $columns): static
    {
        $this->insertColumns = $columns;
        return $this;
    }

    /**
     * Returns a row of data suitable for insertion into the new database.
     * @param object|array $data
     * @return array
     */
    public function transform(object|array $data): array
    {
        // defaults to no transformation other than casting to array
        if (is_object($data)) {
            $src = (array)$data;
        } else {
            $src= $data;
        }

        $new = [];
        foreach($src as $row) {
            if ($this->validateRow($row)) {
                $new[] = $this->_transformRow($row);
            }
        }
        return $new;
    }

    /**
     * Transforms the data within a row before insertion into the new database.
     * @param object $row
     * @return object
     */
    protected function _transformRow(object $row): object
    {
        return $row;
    }

    /**
     * Validate data within a row before insertion into new database.
     * @param object $row
     * @return bool
     */
    protected function validateRow(object $row): bool
    {
        return count((array)$row) > 0;
    }
}