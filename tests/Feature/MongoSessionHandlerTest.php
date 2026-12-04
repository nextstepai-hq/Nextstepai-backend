<?php

namespace Tests\Feature;

use App\Session\MongoSessionHandler;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MongoSessionHandlerTest extends TestCase
{
    public function test_session_read_and_write_use_the_session_id_field(): void
    {
        $testUri = env('MONGODB_TEST_URI');
        $testDatabase = env('MONGODB_TEST_DATABASE');

        if (
            ! extension_loaded('mongodb')
            || ! is_string($testUri)
            || $testUri === ''
            || ! is_string($testDatabase)
            || $testDatabase === ''
        ) {
            $this->markTestSkipped('MONGODB_TEST_URI, MONGODB_TEST_DATABASE, and the MongoDB PHP extension are required.');
        }

        $mongoConfig = config('database.connections.mongodb');
        $mongoConfig['dsn'] = $testUri;
        $mongoConfig['database'] = $testDatabase;
        config(['database.connections.mongodb_session_test' => $mongoConfig]);

        DB::purge('mongodb_session_test');
        $connection = DB::connection('mongodb_session_test');
        $table = 'session_handler_test_' . bin2hex(random_bytes(8));
        $collection = $connection->getCollection($table);
        $writer = new MongoSessionHandler($connection, $table, 120);
        $sessionId = bin2hex(random_bytes(20));
        $firstPayload = serialize(['state' => 'created']);
        $secondPayload = serialize(['state' => 'updated']);

        try {
            $collection->createIndex(['id' => 1], ['unique' => true]);
            $this->assertSame('', $writer->read($sessionId));
            $this->assertTrue($writer->write($sessionId, $firstPayload));
            $this->assertSame($firstPayload, (new MongoSessionHandler($connection, $table, 120))->read($sessionId));

            $nextRequest = new MongoSessionHandler($connection, $table, 120);
            $this->assertSame($firstPayload, $nextRequest->read($sessionId));
            $this->assertTrue($nextRequest->write($sessionId, $secondPayload));
            $this->assertSame($secondPayload, (new MongoSessionHandler($connection, $table, 120))->read($sessionId));
            $this->assertSame(1, $connection->table($table)->where('id', $sessionId)->count());
        } finally {
            $collection->drop();
            DB::purge('mongodb_session_test');
        }
    }
}
