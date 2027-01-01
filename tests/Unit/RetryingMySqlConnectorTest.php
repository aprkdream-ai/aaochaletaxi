<?php

namespace Tests\Unit;

use App\Support\Database\RetryingMySqlConnector;
use Illuminate\Support\Sleep;
use PDO;
use PDOException;
use Tests\TestCase;

class RetryingMySqlConnectorTest extends TestCase
{
    private function connector(int $failures, string $message): RetryingMySqlConnector
    {
        return new class($failures, $message) extends RetryingMySqlConnector
        {
            public int $calls = 0;

            public function __construct(private int $failures, private string $message) {}

            protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
            {
                if (++$this->calls <= $this->failures) {
                    throw new PDOException($this->message);
                }

                return new PDO('sqlite::memory:');
            }
        };
    }

    public function test_temporary_refusal_is_retried(): void
    {
        Sleep::fake();
        $c = $this->connector(3, 'SQLSTATE[HY000] [2002] Operation not permitted');

        $this->assertInstanceOf(PDO::class, $c->createConnection('x', [], []));
        $this->assertSame(4, $c->calls);
        Sleep::assertSleptTimes(3);
    }

    public function test_it_gives_up_when_the_database_stays_down(): void
    {
        Sleep::fake();
        $this->expectException(PDOException::class);
        $this->connector(99, 'SQLSTATE[HY000] [2002] Operation not permitted')->createConnection('x', [], []);
    }

    public function test_permanent_errors_fail_at_once(): void
    {
        Sleep::fake();
        $c = $this->connector(99, "SQLSTATE[HY000] [1049] Unknown database 'x'");
        try {
            $c->createConnection('x', [], []);
            $this->fail('Expected an exception');
        } catch (PDOException) {
            $this->assertSame(1, $c->calls);
            Sleep::assertNeverSlept();
        }
    }

    public function test_it_is_used_for_mysql(): void
    {
        $this->assertInstanceOf(RetryingMySqlConnector::class, $this->app->make('db.connector.mysql'));
    }
}
