<?php

declare(strict_types=1);

use ImageDock\Core\Storage\Local\StorageLock;

require __DIR__ . '/../../../vendor/autoload.php';

$root = $_SERVER['argv'][1] ?? null;
$lockPath = $_SERVER['argv'][2] ?? null;

if (!is_string($root) || !is_string($lockPath)) {
    throw new InvalidArgumentException('Expected a storage directory and a lock path.');
}

$lock = new StorageLock($lockPath);

$signal = static function (string $name) use ($root): void {
    if (!touch($root . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException("Could not signal '$name'.");
    }
};

$lock->execute(LOCK_SH, static function () use ($signal): void {
    $signal('reading');
    fgets(STDIN);
});

$signal('waiting-to-write');

$lock->execute(LOCK_EX, static function () use ($signal): void {
    $signal('writing');
    fgets(STDIN);
});
