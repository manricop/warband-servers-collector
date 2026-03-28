<?php

namespace Warband\ServersCollector\Http;

use CurlHandle;

interface HttpHandlerInterface
{
    public function withOptions(array $options): self;
    public function setOption(int $option, mixed $value): self;
    public function execute(): string|false;
    public function getErrorMessage(): ?string;
    public function getCurlHandle(): CurlHandle;
}
