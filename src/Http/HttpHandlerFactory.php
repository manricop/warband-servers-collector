<?php

declare(strict_types=1);

namespace Warband\ServersCollector\Http;

use Warband\ServersCollector\Http\HttpHandler;
use Warband\ServersCollector\Http\HttpHandlerInterface;
use Warband\ServersCollector\Http\HttpMultiHandler;
use Warband\ServersCollector\Http\HttpMultiHandlerInterface;

trait HttpHandlerFactory
{
    private ?HttpHandlerInterface $httpHandler = null;
    private ?HttpMultiHandlerInterface $httpMultiHandler = null;

    /**
     * Max concurrent curl requests.
     *
     * @var integer
     */
    protected int $maxRequests = 10;

    /**
     * Max seconds to wait before the curl request timeout.
     *
     * @var integer
     */
    protected int $requestTimeout = 2;

    public function withMaxRequests(int $requests): self
    {
        $this->maxRequests = $requests;

        return $this;
    }

    public function getMaxRequests(): int
    {
        return $this->maxRequests;
    }

    public function withRequestTimeout(int $seconds): self
    {
        $this->requestTimeout = $seconds;

        return $this;
    }

    public function getRequestTimeout(): int
    {
        return $this->requestTimeout;
    }

    public function setHttpHandler(HttpHandlerInterface $handler): self
    {
        $this->httpHandler = $handler;

        return $this;
    }

    public function setHttpMultiHandler(HttpMultiHandlerInterface $handler): self
    {
        $this->httpMultiHandler = $handler;

        return $this;
    }

    protected function createHttpHandler(): HttpHandlerInterface
    {
        if ($this->httpHandler === null) {
            $this->httpHandler = new HttpHandler();
        }

        $handler = clone $this->httpHandler;
        $handler->withOptions([
            CURLOPT_HEADER => false,
            CURLOPT_HTTP09_ALLOWED => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->requestTimeout,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_FOLLOWLOCATION => false
        ]);

        return $handler;
    }

    protected function createHttpMultiHandler() : HttpMultiHandlerInterface
    {
        if ($this->httpMultiHandler === null) {
            $this->httpMultiHandler = new HttpMultiHandler();
        }

        return clone $this->httpMultiHandler;
    }
}
