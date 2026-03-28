<?php

declare(strict_types=1);

namespace Warband\ServersCollector;

use Exception;
use UnexpectedValueException;
use Warband\ServersCollector\Http\HttpHandler;
use Warband\ServersCollector\Http\HttpHandlerInterface;
use Warband\ServersCollector\Http\HttpMultiHandler;
use Warband\ServersCollector\Http\HttpMultiHandlerInterface;
use WeakMap;

class GameServersManager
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

    /**
     * @return GameServersCollection
     * @throws Exception
     */
    public function collectServers(MasterServer $masterServer): GameServersCollection
    {
        $httpHandler = $this->createHttpHandler()
            ->setOption(CURLOPT_URL, $masterServer->url());

        $output = $httpHandler->execute();

        if ($output === false) {
            $message = "Request to master server failed";
            if ($error = $httpHandler->getErrorMessage()) {
                $message .= " with error: {$error}";
            }

            throw new Exception($message);
        }

        return $masterServer->extractGameServers($output);
    }

    /**
     * @param GameServer $gameServer
     * @return GameServer
     */
    public function updateServerData(GameServer $gameServer): GameServer
    {
        $httpHandler = $this->createHttpHandler()
            ->setOption(CURLOPT_URL, $gameServer->fullAddress());

        $output = $httpHandler->execute();

        if ($output === false) {
            $message = "Request to {$gameServer->fullAddress()} failed";
            if ($error = $httpHandler->getErrorMessage()) {
                $message .= " with error: {$error}";
            }

            throw new Exception($message);
        }

        return $gameServer->importDataFromXml($output);
    }

    /**
     * @param GameServersCollection $gameServers
     * @return GameServersCollection
     */
    public function updateServersData(GameServersCollection $gameServers): GameServersCollection
    {
        // Initialize the multi curl handler
        $httpMultiHandler = $this->createHttpMultiHandler();

        // Split the collection of servers into groups to be processed separately
        $chunkedServers = array_chunk($gameServers->toArray(), $this->maxRequests);

        foreach ($chunkedServers as $servers) {
            // Initialize a WeakMap to store servers associated with the curl handlers
            $map = new WeakMap();

            // Setup the curl handler for each server
            foreach ($servers as $server) {
                $httpHandler = $this->createHttpHandler();
                $httpHandler->setOption(CURLOPT_URL, $server->fullAddress());
                $ch = $httpHandler->getCurlHandle();
                $httpMultiHandler->addHandle($ch);
                $map[$ch] = $server;
            }

            do {
                $status = $httpMultiHandler->execute($unfinishedHandles);
                if ($status !== CURLM_OK) {
                    throw new Exception($httpMultiHandler->getErrorMessage());
                }

                while (($info = $httpMultiHandler->getInfo()) !== false) {
                    if ($info['msg'] === CURLMSG_DONE) {
                        /* @var $handle CurlHandle */
                        $handle = $info['handle'];

                        // Remove the handle from multi handle
                        $httpMultiHandler->removeHandle($handle);

                        if ($info['result'] === CURLE_OK) {
                            // Get the response and import the xml data
                            $xml = $httpMultiHandler->getContent($handle);

                            // Import the xml with silent errors to prevent blocking the other imports
                            try {
                                $map[$handle]->importDataFromXml($xml);
                            } catch (UnexpectedValueException) {
                            }
                        }
                    }
                }

                if ($unfinishedHandles && $httpMultiHandler->select() === -1) {
                    throw new Exception($httpMultiHandler->getErrorMessage());
                }
            } while ($unfinishedHandles);
        }

        $httpMultiHandler->close();

        return $gameServers;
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
