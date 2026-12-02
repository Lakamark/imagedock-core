<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use RuntimeException;
use Symfony\Component\Lock\LockFactory;

/**
 * Coordinates concurrent access to local storage resources.
 *
 * The lock is released when the protected operation completes
 * or throws an exception.
 *
 * @internal
 */
#[Internal]
final readonly class StorageLock
{
    private LockFactory $lockFactory;

    /**
     * @param string $path The internal lock file path.
     */
    public function __construct(string $path)
    {
        $this->lockFactory = new LockFactory(new StorageLockStore($path));
    }

    /**
     * Execute an operation under the requested storage lock.
     *
     * @template T
     *
     * @param int<0, 7> $mode The lock mode.
     * @param callable(): T $operation The protected operation.
     * @param-immediately-invoked-callable $operation
     *
     * @return T The result of the protected operation.
     *
     * @throws RuntimeException If the lock is invalid, cannot be opened,
     *                          or cannot be acquired.
     */
    public function execute(int $mode, callable $operation): mixed
    {
        $lock = $this->lockFactory->createLock('imagedock', ttl: null);

        $acquired = $mode === LOCK_SH
            ? $lock->acquireRead(true)
            : $lock->acquire(true);

        if (!$acquired) {
            throw new RuntimeException('Could not acquire the storage lock.');
        }

        try {
            clearstatcache();

            return $operation();
        } finally {
            $lock->release();
        }
    }
}
