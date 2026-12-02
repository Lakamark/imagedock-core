<?php

declare(strict_types=1);

namespace ImageDock\Tests\Core\Storage\Local;

use ImageDock\Tests\Support\BaseTestCase;
use Random\RandomException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

final class StorageLockTest extends BaseTestCase
{
    /**
     * @throws RandomException
     */
    public function testCoordinatesWithAnExistingStorageLockAcrossProcesses(): void
    {
        $root = $this->newStorageRootPath();
        $this->assertTrue(mkdir($root));

        $lockPath = $this->path($root, '.imagedock.lock');
        $legacyHandle = fopen($lockPath, 'c+b');
        $this->assertIsResource($legacyHandle);

        try {
            $this->assertTrue(flock($legacyHandle, LOCK_SH));
            $this->checkConcurrentLocking($root, $lockPath, $legacyHandle);
            $this->assertTrue(flock($legacyHandle, LOCK_EX | LOCK_NB));
        } finally {
            fclose($legacyHandle);
        }
    }

    /** @param resource $legacyHandle */
    private function checkConcurrentLocking(string $root, string $lockPath, $legacyHandle): void
    {
        $input = new InputStream();
        $process = new Process([
            PHP_BINARY,
            __DIR__ . '/../../../Fixtures/Core/storage-lock-worker.php',
            $root,
            $lockPath,
        ]);
        $process->setInput($input);
        $process->setTimeout(15);
        $process->start();

        try {
            $this->waitForSignal($process, $root, 'reading');

            $this->assertTrue(flock($legacyHandle, LOCK_UN));
            $this->assertFalse(flock($legacyHandle, LOCK_EX | LOCK_NB));
            $this->assertTrue(flock($legacyHandle, LOCK_SH | LOCK_NB));

            $input->write("\n");
            $this->waitForSignal($process, $root, 'waiting-to-write');
            $this->assertFalse($this->signalExists($process, $root, 'writing', 100_000_000));
            $this->assertTrue($process->isRunning(), $process->getErrorOutput());
            $this->assertTrue(flock($legacyHandle, LOCK_UN));

            $this->waitForSignal($process, $root, 'writing');
            $this->assertFalse(flock($legacyHandle, LOCK_SH | LOCK_NB));

            $input->close();
            $this->assertSame(0, $process->wait(), $process->getErrorOutput());
        } finally {
            flock($legacyHandle, LOCK_UN);
            $input->close();
            $process->stop(0);
        }
    }

    private function waitForSignal(Process $process, string $root, string $signal): void
    {
        $signaled = $this->signalExists($process, $root, $signal, 5_000_000_000);

        $this->assertTrue(
            $signaled,
            "Worker did not signal '$signal': " . $process->getErrorOutput(),
        );
    }

    private function signalExists(
        Process $process,
        string $root,
        string $signal,
        int $timeoutNanoseconds,
    ): bool {
        $path = $this->path($root, $signal);
        $deadline = hrtime(true) + $timeoutNanoseconds;

        do {
            clearstatcache(true, $path);
            if (is_file($path)) {
                return true;
            }

            if (!$process->isRunning()) {
                return false;
            }

            $process->checkTimeout();
            usleep(10_000);
        } while (hrtime(true) < $deadline);

        return false;
    }

    /**
     * @throws RandomException
     */
    public function testSymfonyLockRespectsExistingStorageLock(): void
    {
        $root = $this->newStorageRootPath();
        $this->assertTrue(mkdir($root));

        $handle = fopen($this->path($root, '.imagedock.lock'), 'c+b');
        $this->assertIsResource($handle);

        $worker = <<<'PHP'
        require $argv[1];

        $store = new \ImageDock\Core\Storage\Local\StorageLockStore($argv[2] . DIRECTORY_SEPARATOR . '.imagedock.lock');
        $factory = new \Symfony\Component\Lock\LockFactory($store);
        $lock = $factory->createLock('imagedock', null);

        exit($lock->acquire() ? 0 : 1);
        PHP;

        $process = new Process([
            PHP_BINARY,
            '-r',
            $worker,
            dirname(__DIR__, 4) . '/vendor/autoload.php',
            $root,
        ]);
        $process->setTimeout(5);

        try {
            $this->assertTrue(flock($handle, LOCK_EX));

            $exitCode = $process->run();
            $this->assertSame(1, $exitCode, 'The lock should be busy. ' . $process->getErrorOutput());

            $this->assertTrue(flock($handle, LOCK_UN));

            $exitCode = $process->run();
            $this->assertSame(0, $exitCode, 'The lock should be available. ' . $process->getErrorOutput());
        } finally {
            fclose($handle);
        }
    }
}
