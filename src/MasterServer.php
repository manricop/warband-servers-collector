<?php

declare(strict_types=1);

namespace Warband\ServersCollector;

use Exception;
use InvalidArgumentException;
use Warband\ServersCollector\Http\HttpHandlerFactory;

class MasterServer
{
    use HttpHandlerFactory;

    /**
     * The available gametypes.
     */
    public const GAMETYPE_WARBAND = 'wb';
    public const GAMETYPE_WFAS = 'wfas';

    /**
     * The gametype parameter for the request.
     *
     * @var string
     */
    public string $gametype = self::GAMETYPE_WARBAND;

    /**
     * The url of the master server from which the servers list is retrieved.
     */
    public string $url = 'https://warbandmain.taleworlds.com/handlerservers.ashx?type=list';

    /**
     * Set the gametype to retrieve the warband servers.
     *
     * @return MasterServer
     */
    public function forWarband(): self
    {
        $this->gametype = self::GAMETYPE_WARBAND;

        return $this;
    }

    /**
     * Set the gametype to retrieve the wfas servers.
     *
     * @return MasterServer
     */
    public function forWithFireAndSword(): self
    {
        $this->gametype = self::GAMETYPE_WFAS;

        return $this;
    }

    /**
     * Returns the full url with the gametype.
     *
     * @return string
     */
    public function url(): string
    {
        return $this->url . '&gametype=' . $this->gametype;
    }

    /**
     * @param string $list
     * @return GameServersCollection
     */
    public function extractGameServers(string $list): GameServersCollection
    {
        if (trim($list) === '') {
            return new GameServersCollection([]);
        }

        $extractedServers = explode('|', $list);
        $servers = [];

        foreach ($extractedServers as $serverString) {
            $serverString = trim($serverString);

            if ($serverString === '') {
                continue;
            }

            $parts = explode(':', $serverString);
            [$ip, $port] = array_pad($parts, 2, GameServer::DEFAULT_PORT);
            $port = (int)$port;

            // Validate IP (Basic check - consider using filter_var for strict validation)
            if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
                throw new InvalidArgumentException(
                    "Invalid IP address: '{$ip}'"
                );
            }

            // Validate Port Range
            if ($port < 1 || $port > 65535) {
                throw new InvalidArgumentException(
                    "Invalid port number: {$port}. Must be between 1 and 65535."
                );
            }

            $servers[] = new GameServer($ip, $port);
        }

        return new GameServersCollection($servers);
    }

    /**
     * @return GameServersCollection
     * @throws Exception
     */
    public function collectServers(): GameServersCollection
    {
        $httpHandler = $this->createHttpHandler()
            ->setOption(CURLOPT_URL, $this->url());

        $output = $httpHandler->execute();

        if ($output === false) {
            $message = "Request to master server failed";
            if ($error = $httpHandler->getErrorMessage()) {
                $message .= " with error: {$error}";
            }

            throw new Exception($message);
        }

        return $this->extractGameServers($output);
    }
}
