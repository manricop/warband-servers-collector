<?php

declare(strict_types=1);

namespace Warband\ServersCollector;

use ArrayAccess;
use Countable;
use Iterator;

class GameServersCollection implements Iterator, Countable, ArrayAccess
{
    /**
     * @param GameServer[] $servers
     * @param integer $position
     */
    public function __construct(
        protected array $servers = [],
        protected int $position = 0
    ) {}

    public function rewind(): void
    {
        $this->position = 0;
    }

    #[\ReturnTypeWillChange]
    public function current()
    {
        return $this->servers[$this->position];
    }

    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->position;
    }

    public function next(): void
    {
        ++$this->position;
    }

    public function valid(): bool
    {
        return isset($this->servers[$this->position]);
    }

    public function count(): int
    {
        return count($this->servers);
    }

    public function offsetSet($offset, $value): void
    {
        if (is_null($offset)) {
            $this->servers[] = $value;
        } else {
            $this->servers[$offset] = $value;
        }
    }

    public function offsetExists($offset): bool
    {
        return isset($this->servers[$offset]);
    }

    public function offsetUnset($offset): void
    {
        unset($this->servers[$offset]);
    }

    public function offsetGet($offset): mixed
    {
        return isset($this->servers[$offset]) ? $this->servers[$offset] : null;
    }

    public function add(GameServer $server): self
    {
        $this->servers[] = $server;

        return $this;
    }

    /**
     * @return array
     */
    public function toArray(): array
    {

        return (array)$this->servers;
    }

    /**
     * @return string
     */
    public function toJson(): string
    {

        return json_encode($this->toArray());
    }
}
