<?php

namespace App\Session;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Session\DatabaseSessionHandler;
use MongoDB\Driver\Exception\BulkWriteException;

class MongoSessionHandler extends DatabaseSessionHandler
{
    public function __construct(ConnectionInterface $connection, string $table, int $minutes, $container = null)
    {
        parent::__construct($connection, $table, $minutes, $container);
    }

    public function read($sessionId): string|false
    {
        $session = $this->getQuery()->where('id', $sessionId)->first();

        if ($session === null) {
            $this->exists = false;

            return '';
        }

        $session = (object) $session;
        $this->exists = true;

        if ($this->expired($session)) {
            return '';
        }

        return isset($session->payload) ? base64_decode($session->payload) : '';
    }

    protected function performInsert($sessionId, $payload)
    {
        try {
            return $this->getQuery()->upsert(
                array_merge($payload, ['id' => $sessionId]),
                ['id']
            );
        } catch (BulkWriteException $exception) {
            if (! $this->isDuplicateKeyWrite($exception)) {
                throw $exception;
            }

            return $this->performUpdate($sessionId, $payload);
        }
    }

    private function isDuplicateKeyWrite(BulkWriteException $exception): bool
    {
        foreach ($exception->getWriteResult()->getWriteErrors() as $writeError) {
            if ($writeError->getCode() === 11000) {
                return true;
            }
        }

        return false;
    }
}
