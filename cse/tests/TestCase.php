<?php

namespace Cse\Tests;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase as BaseTestCase;

/**
 * CSE Pathway tests: the site's own `cse` connection is an in-memory
 * database of its own, so its tables are built for every test and each
 * test runs inside a transaction on both connections.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * @var list<string|null>
     */
    protected $connectionsToTransact = [null, 'cse'];

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::connection('cse')->hasTable('cse_universities')) {
            foreach (glob(dirname(__DIR__).'/database/migrations/*.php') as $migration) {
                (require $migration)->up();
            }
        }
    }
}
