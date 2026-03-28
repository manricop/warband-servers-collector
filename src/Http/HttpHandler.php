<?php

declare(strict_types=1);

namespace Warband\ServersCollector\Http;

use CurlHandle;

class HttpHandler implements HttpHandlerInterface
{
    protected CurlHandle $curlHandle;

    public function __construct()
    {
        $this->curlHandle = curl_init();
    }

    public function getCurlHandle(): CurlHandle
    {
        return $this->curlHandle;
    }

    /**
     * @param integer $option
     * @param mixed $value
     * @return HttpHandler
     */
    public function setOption(int $option, mixed $value): self
    {
        curl_setopt($this->curlHandle, $option, $value);

        return $this;
    }

    /**
     * @param array $options
     * @return HttpHandler
     */
    public function withOptions(array $options): self
    {
        curl_setopt_array($this->curlHandle, $options);

        return $this;
    }

    /**
     * @return HttpHandler
     */
    public function resetOptions(): self
    {
        curl_reset($this->curlHandle);

        return $this;
    }

    public function execute(): string|false
    {
        return curl_exec($this->curlHandle);
    }

    public function getErrorMessage(): ?string
    {
        return curl_strerror(curl_errno($this->curlHandle));
    }

    public function __clone()
    {
        $this->curlHandle = curl_init();
    }
}
