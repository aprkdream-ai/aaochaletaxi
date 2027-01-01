<?php

namespace App\Support\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Support\Sleep;
use PDOException;
use Throwable;

/**
 * Shared hosting refuses MySQL connections for a moment when many requests arrive together
 * ("[2002] Operation not permitted"). Opening a connection has no side effects, so wait briefly and try again
 * instead of showing an error page. Permanent errors (wrong password, unknown database) are not waited for.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    /** Waits between attempts (ms); a random part is added so waiting requests do not retry together. */
    private const WAITS_MS = [60, 150, 300, 600];

    /** 2002 cannot connect, 2006 server gone, 1040 too many connections, 1203 user connection limit. */
    private const TEMPORARY = [2002, 2006, 1040, 1203];

    public function createConnection($dsn, array $config, array $options)
    {
        foreach (self::WAITS_MS as $wait) {
            try {
                return parent::createConnection($dsn, $config, $options);
            } catch (Throwable $e) {
                if (! self::isTemporary($e)) {
                    throw $e;
                }
                Sleep::usleep(($wait + random_int(0, $wait)) * 1000);
            }
        }

        return parent::createConnection($dsn, $config, $options);
    }

    private static function isTemporary(Throwable $e): bool
    {
        return $e instanceof PDOException
            && (in_array((int) ($e->errorInfo[1] ?? $e->getCode()), self::TEMPORARY, true)
                || preg_match('/\[('.implode('|', self::TEMPORARY).')\]/', $e->getMessage()) === 1);
    }
}
