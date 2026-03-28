<?php

declare(strict_types=1);

namespace Warband\ServersCollector\Http;

use CurlHandle;
use CurlMultiHandle;

class HttpMultiHandler implements HttpMultiHandlerInterface
{
    protected CurlMultiHandle $curlMultiHandle;

    public function __construct()
    {
        $this->curlMultiHandle = curl_multi_init();
    }

    public function getCurlMultiHandle(): CurlMultiHandle
    {
        return $this->curlMultiHandle;
    }

    /**
     * @param CurlHandle $curlHandle
     * @return integer
     */
    public function addHandle(CurlHandle $curlHandle): int
    {
        return curl_multi_add_handle($this->curlMultiHandle, $curlHandle);
    }

    /**
     * @param CurlHandle $curlHandle
     * @return integer
     */
    public function removeHandle(CurlHandle $curlHandle): int
    {
        return curl_multi_remove_handle($this->curlMultiHandle, $curlHandle);
    }

    /**
     * @param CurlHandle $curlHandle
     * @return string|null
     */
    public function getContent(CurlHandle $curlHandle): ?string
    {
        return curl_multi_getcontent($curlHandle);
    }

    /**
     * @param integer $stillRunning
     * @return integer
     */
    public function execute(&$stillRunning): int
    {
        return curl_multi_exec($this->curlMultiHandle, $stillRunning);
    }

    /**
     * @return array|boolean
     */
    public function getInfo(): array|false
    {
        return curl_multi_info_read($this->curlMultiHandle);
    }

    /**
     * @return string|null
     */
    public function getErrorMessage(): ?string
    {
        return curl_multi_strerror(curl_multi_errno($this->curlMultiHandle));
    }

    /**
     * @return integer
     */
    public function select(int $timeout = 1): int
    {
        return curl_multi_select($this->curlMultiHandle);
    }

    /**
     * @return void
     */
    public function close(): void
    {
        curl_multi_close($this->curlMultiHandle);
    }

    public function __clone()
    {
        $this->curlMultiHandle = curl_multi_init();
    }
}
