<?php

namespace Tests\Feature;

use PDO;
use Tests\TestCase;

class PostgresConnectionTest extends TestCase
{
    public function test_postgres_connection_uses_emulated_prepares(): void
    {
        if (! extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped('The PostgreSQL PDO extension is not installed.');
        }

        $this->assertTrue(config('database.connections.pgsql.options')[PDO::ATTR_EMULATE_PREPARES] ?? false);
    }
}
