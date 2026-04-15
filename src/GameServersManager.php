<?php

declare(strict_types=1);

namespace Warband\ServersCollector;

use Exception;
use UnexpectedValueException;
use Warband\ServersCollector\Http\HttpHandlerFactory;
use WeakMap;

class GameServersManager
{
    use HttpHandlerFactory;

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
}
