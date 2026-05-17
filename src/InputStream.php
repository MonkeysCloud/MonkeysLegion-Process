<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

use IteratorAggregate;
use Traversable;
use ArrayIterator;

/**
 * Writable stream for feeding stdin to a running process incrementally.
 *
 * @implements IteratorAggregate<int, string>
 */
final class InputStream implements IteratorAggregate
{
    /** @var list<string> */
    private array $chunks = [];

    private bool $closed = false;

    /**
     * Write data to the stream.
     */
    public function write(string $data): self
    {
        if ($this->closed) {
            throw new \RuntimeException('Cannot write to a closed InputStream.');
        }

        $this->chunks[] = $data;

        return $this;
    }

    /**
     * Close the stream — no more writes allowed.
     */
    public function close(): void
    {
        $this->closed = true;
    }

    /**
     * Whether the stream has been closed.
     */
    public function isClosed(): bool
    {
        return $this->closed;
    }

    /**
     * Get all written data as a single string.
     */
    public function getContents(): string
    {
        return implode('', $this->chunks);
    }

    /**
     * @return Traversable<int, string>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->chunks);
    }
}
