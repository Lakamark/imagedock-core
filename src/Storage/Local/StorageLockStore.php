<?php

declare(strict_types=1);

namespace ImageDock\Core\Storage\Local;

use ImageDock\Core\Attributes\Internal;
use Symfony\Component\Lock\BlockingSharedLockStoreInterface;
use Symfony\Component\Lock\BlockingStoreInterface;
use Symfony\Component\Lock\Exception\LockConflictedException;
use Symfony\Component\Lock\Exception\LockStorageException;
use Symfony\Component\Lock\Key;

/**
 * Provides Symfony locks on the existing ImageDock storage lock file.
 *
 * The file handle is kept in the key until the lock is released.
 * Shared locks open the existing file for reading. Exclusive locks
 * create the file when necessary.
 *
 * @internal
 */
#[Internal]
final readonly class StorageLockStore implements BlockingStoreInterface, BlockingSharedLockStoreInterface
{
    /**
     * @param string $path The path to the storage lock file.
     */
    public function __construct(
        private string $path,
    ) {
    }

    /**
     * Acquire an exclusive lock without waiting.
     *
     * @throws LockConflictedException If another handle holds an incompatible lock.
     * @throws LockStorageException If the lock cannot be acquired.
     */
    public function save(Key $key): void
    {
        $this->acquire($key, read: false);
    }

    /**
     * Acquire a shared lock without waiting.
     *
     * @throws LockConflictedException If another handle holds an exclusive lock.
     * @throws LockStorageException If the lock cannot be acquired.
     */
    public function saveRead(Key $key): void
    {
        $this->acquire($key, read: true);
    }

    /**
     * Release the lock associated with the key by closing its file handle.
     */
    public function delete(Key $key): void
    {
        if (!$this->exists($key)) {
            return;
        }

        $state = $key->getState(self::class);
        $key->removeState(self::class);

        fclose($state['handle']);
    }

    /**
     * Determine whether the key already holds a lock from this store.
     */
    public function exists(Key $key): bool
    {
        return $key->hasState(self::class);
    }

    /**
     * Leave the lock lifetime unchanged because flock locks do not expire.
     */
    public function putOffExpiration(Key $key, float $ttl): void
    {
        // The lock remains held until the file handle is closed.
    }

    /**
     * Wait for an exclusive lock on the storage file.
     *
     * @throws LockStorageException If the lock cannot be acquired.
     */
    public function waitAndSave(Key $key): void
    {
        $this->acquire($key, read: false, blocking: true);
    }

    /**
     * Wait for a shared lock on the storage file.
     *
     * @throws LockStorageException If the lock cannot be acquired.
     */
    public function waitAndSaveRead(Key $key): void
    {
        $this->acquire($key, read: true, blocking: true);
    }

    /**
     * Acquire a lock on the storage file and save its handle in the key.
     *
     * A key can reacquire its current mode. To switch modes, release the
     * current lock and acquire a new one.
     *
     * @param bool $read Whether to acquire a shared lock.
     * @param bool $blocking Whether to wait for the lock.
     * @throws LockConflictedException If the lock is already held in an incompatible mode.
     * @throws LockStorageException If the file cannot be locked or the key changes modes.
     */
    private function acquire(
        Key $key,
        bool $read,
        bool $blocking = false
    ): void {
        if ($this->exists($key)) {
            $state = $key->getState(self::class);

            if ($state['read'] !== $read) {
                throw new LockStorageException(
                    'Release the current storage lock before changing its mode.',
                );
            }

            return;
        }

        $handle = @fopen($this->path, $read ? 'rb' : 'c+b');

        if ($handle === false) {
            throw new LockStorageException("Could not open the storage lock: $this->path");
        }

        $stat = fstat($handle);

        if ($stat === false || ($stat['mode'] & 0170000) !== 0100000) {
            fclose($handle);

            throw new LockStorageException("The storage lock must be a regular file: $this->path");
        }

        $mode = ($read ? LOCK_SH : LOCK_EX) | ($blocking ? 0 : LOCK_NB);

        if (!flock($handle, $mode, $wouldBlock)) {
            fclose($handle);

            if ($wouldBlock === 1) {
                throw new LockConflictedException();
            }

            throw new LockStorageException("Could not acquire the storage lock: $this->path");
        }

        $key->setState(self::class, [
            'handle' => $handle,
            'read' => $read,
        ]);
        $key->markUnserializable();
    }
}
