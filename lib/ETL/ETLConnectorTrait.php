<?php

namespace Littled\ETL;

use Littled\Database\MySQLConnection;
use Littled\Exception\ConfigurationUndefinedException;
use Littled\Exception\ConnectionException;
use Littled\Exception\FailedQueryException;

trait ETLConnectorTrait
{
    protected MySQLConnection   $legacyDB;
    protected string            $legacyTable;
    protected string            $table;

    /**
     * Overrides MysqlConnection::connectToDatabase() to use local connection settings.
     * @param string $host
     * @param string $user
     * @param string $password
     * @param string $schema
     * @param int|null $port
     * @return $this
     * @throws ConfigurationUndefinedException
     * @throws ConnectionException
     */
    public function connectToDatabase(
        string $host = '',
        string $user = '',
        string $password = '',
        string $schema = '',
        int|null $port = null): static
    {
        $this->connectToLegacy();
        $newSettings = static::resolveNewConnectionProperties();
        $newSettings[0] = $host ?: $newSettings[0];
        $newSettings[1] = $user ?: $newSettings[1];
        $newSettings[2] = $password ?: $newSettings[2];
        $newSettings[3] = $schema ?: $newSettings[3];
        $newSettings[4] = $port ?: $newSettings[4];
        /** @noinspection PhpMultipleClassDeclarationsInspection */
        parent::connectToDatabase(...$newSettings);
        return $this;
    }

    /**
     * @return $this
     * @throws ConfigurationUndefinedException
     * @throws ConnectionException
     */
    protected function connectToLegacy(): static
    {
        if (!isset($this->legacyDB) || !$this->legacyDB->hasConnection()) {
            $this->legacyDB = new MySQLConnection()
                ->withSharedConnection(false)
                ->connectToDatabase(...static::resolveLegacyConnectionProperties());
        }
        return $this;
    }

    /**
     * Confirms the name of the legacy database using the actual database connection.
     * @return string
     * @throws FailedQueryException
     */
    public function getCurrentLegacySchema(): string
    {
        $result = $this->legacyDB->fetchRecords('SELECT DATABASE() AS `schema`');
        return $result[0]->schema;
    }

    /**
     * Confirms the name of the current database using the actual database connection.
     * @return string
     * @throws FailedQueryException
     */
    public function getCurrentSchema(): string
    {
        $result = $this->fetchRecords('SELECT DATABASE() AS `schema`');
        return $result[0]->schema;
    }

    /**
     * Returns the name of the database setting being used to make the legacy database connection.
     * @return string
     */
    public function getLegacyHostSetting(): string
    {
        return static::resolveLegacyConnectionProperties()[0];
    }

    /**
     * Returns the name of the database setting being used to make the legacy database connection.
     * @return string
     */
    public function getLegacySchemaSetting(): string
    {
        return static::resolveLegacyConnectionProperties()[3];
    }

    /**
     * Returns the name of the legacy table.
     * @return string
     */
    public function getLegacyTable(): string
    {
        return $this->legacyTable ?? $this->getTableName();
    }

    /**
     * Returns the name of the database setting being used to make the new database connection.
     * @return string
     */
    public function getNewHostSetting(): string
    {
        return static::resolveNewConnectionProperties()[0];
    }

    /**
     * Returns the name of the database setting being used to make the legacy database connection.
     * @return string
     */
    public function getNewSchemaSetting(): string
    {
        return static::resolveNewConnectionProperties()[3];
    }

    /**
     * Returns the name of the name of the table being migrated.
     * @return string
     */
    public function getTableName(): string
    {
        return $this->table ?? '[TABLE-NAME-NOT-SET]';
    }

    /**
     * Returns true if the legacy and new database hosts are the same.
     * @return bool
     */
    public function hasSameDatabaseHost(): bool
    {
        return $this->getLegacyHostSetting() === $this->getNewHostSetting();
    }

    protected static function resolveLegacyConnectionProperties(): array
    {
        return [
            $_ENV['MYSQL_LEGACY_HOST'],
            $_ENV['MYSQL_USER'],
            $_ENV['MYSQL_PASS'],
            $_ENV['MYSQL_SCHEMA'],
            $_ENV['MYSQL_PORT'],
        ];
    }

    protected static function resolveNewConnectionProperties(): array
    {
        return [
            $_ENV['MYSQL_HOST'],
            $_ENV['MYSQL_USER'],
            $_ENV['MYSQL_PASS'],
            $_ENV['MYSQL_SCHEMA'],
            $_ENV['MYSQL_PORT'] ?? '',
        ];
    }

    /**
     * Table name setter.
     * @param string $table
     * @return $this
     */
    public function setTableName(string $table): static
    {
        $this->table = $table;
        return $this;
    }

    /**
     * Share legacy database connection with exiting connection.
     * @param MySQLConnection $conn
     * @return $this
     */
    public function withLegacyConnection(MySQLConnection $conn): static
    {
        if (!isset($this->legacyDB)) {
            $this->legacyDB = new MySQLConnection()->withSharedConnection(false);
        }
        $this->legacyDB->withConnection($conn);
        return $this;
    }
}