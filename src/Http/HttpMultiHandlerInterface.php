<?php

namespace Warband\ServersCollector\Http;

use CurlHandle;

interface HttpMultiHandlerInterface
{
    public function addHandle(CurlHandle $handle): int;
    public function removeHandle(CurlHandle $handle): int;
    public function execute(&$stillRunning): int;
    public function getInfo(): array|false;
    public function getContent(CurlHandle $handle): ?string;
    public function getErrorMessage(): ?string;
    public function select(int $timeout = 1): int;
    public function close(): void;
}
