# Warband Servers Collector

A package to retrieve Mount&Blade Warband servers details.

## Usage

#### Retrieve the servers
 ```php
$masterServer = new MasterServer();
$serversManager = new GameServersManager();
$serversManager->collectServers($masterServer);
```

#### Retrieve servers data
 ```php
$masterServer = new MasterServer();
$serversManager = new GameServersManager();
$servers = $serversManager->collectServers($masterServer);
$serversManager->updateServersData($servers);
```

#### Retrieve a single server data
 ```php
$server = new GameServer('SERVER_IP', 7242);
$serversManager = new GameServersManager();
$serversManager->updateServerData($server);
```
