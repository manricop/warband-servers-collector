<?php

declare(strict_types=1);

namespace Tests\Warband\ServersCollector;

use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Warband\ServersCollector\GameServersManager;
use Warband\ServersCollector\MasterServer;
use Warband\ServersCollector\GameServer;
use Warband\ServersCollector\GameServersCollection;
use Warband\ServersCollector\Http\HttpHandlerInterface;
use Warband\ServersCollector\Http\HttpMultiHandlerInterface;
use Exception;
use UnexpectedValueException;

#[CoversClass(GameServersManager::class)]
#[AllowMockObjectsWithoutExpectations]
final class GameServersManagerTest extends TestCase
{
    private GameServersManager $manager;
    private HttpHandlerInterface|MockObject $httpHandler;
    private HttpMultiHandlerInterface|MockObject $httpMultiHandler;

    protected function setUp(): void
    {
        $this->httpHandler = $this->createMock(HttpHandlerInterface::class);
        $this->httpMultiHandler = $this->createMock(HttpMultiHandlerInterface::class);

        $this->manager = new GameServersManager();
        $this->manager->setHttpHandler($this->httpHandler);
        $this->manager->setHttpMultiHandler($this->httpMultiHandler);
    }

    public function testWithMaxRequestsSetsValue(): void
    {
        $this->manager->withMaxRequests(20);

        $this->assertSame(20, $this->manager->getMaxRequests());
    }

    public function testWithRequestTimeoutSetsValue(): void
    {
        $this->manager->withRequestTimeout(10);

        $this->assertSame(10, $this->manager->getRequestTimeout());
    }

    public function testSetHttpHandlerSetsHandler(): void
    {
        $mockHandler = $this->createStub(HttpHandlerInterface::class);
        $result = $this->manager->setHttpHandler($mockHandler);

        $this->assertInstanceOf(GameServersManager::class, $result);
    }

    public function testSetHttpMultiHandlerSetsHandler(): void
    {
        $mockHandler = $this->createStub(HttpMultiHandlerInterface::class);
        $result = $this->manager->setHttpMultiHandler($mockHandler);

        $this->assertInstanceOf(GameServersManager::class, $result);
    }

    public function testCollectServersReturnsGameServersCollectionOnSuccess(): void
    {
        $masterServer = new MasterServer();
        $serverList = '100.200.101.201:7240|101.201.102.202:7260';

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->with(CURLOPT_URL, $masterServer->url())
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn($serverList);

        $collection = $this->manager->collectServers($masterServer);

        $this->assertInstanceOf(GameServersCollection::class, $collection);
        $this->assertCount(2, $collection);
    }

    public function testCollectServersThrowsExceptionOnExecutionFailure(): void
    {
        $masterServer = new MasterServer();

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn(false);

        $this->httpHandler
            ->expects($this->once())
            ->method('getErrorMessage')
            ->willReturn('Connection refused');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Request to master server failed with error: Connection refused');

        $this->manager->collectServers($masterServer);
    }

    public function testCollectServersThrowsExceptionWithoutErrorMessage(): void
    {
        $masterServer = new MasterServer();

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn(false);

        $this->httpHandler
            ->expects($this->once())
            ->method('getErrorMessage')
            ->willReturn(null);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Request to master server failed');

        $this->manager->collectServers($masterServer);
    }

    private function createValidXml(): string
    {
        return <<<XML
<ServerStats>
    <Name>Test Siege</Name>
    <ModuleName>Native</ModuleName>
    <MultiplayerVersionNo>1174</MultiplayerVersionNo>
    <ModuleVersionNo>1210</ModuleVersionNo>
    <MapID>1</MapID>
    <MapName>Hailes Castle</MapName>
    <MapTypeID>9</MapTypeID>
    <MapTypeName>Siege</MapTypeName>
    <NumberOfActivePlayers>28</NumberOfActivePlayers>
    <MaxNumberOfPlayers>200</MaxNumberOfPlayers>
    <HasPassword>No</HasPassword>
    <IsDedicated>Yes</IsDedicated>
    <HasSteamAntiCheat>No</HasSteamAntiCheat>
    <ModuleSetting0>8</ModuleSetting0>
    <ModuleSetting1>7</ModuleSetting1>
    <ModuleSetting2>0</ModuleSetting2>
    <ModuleSetting3>0</ModuleSetting3>
    <ModuleSetting4>1</ModuleSetting4>
    <ModuleSetting5>1</ModuleSetting5>
    <ModuleSetting6>0</ModuleSetting6>
    <ModuleSetting7>100</ModuleSetting7>
    <ModuleSetting8>0</ModuleSetting8>
    <ModuleSetting9>1</ModuleSetting9>
    <ModuleSetting10>4</ModuleSetting10>
    <ModuleSetting11>120</ModuleSetting11>
    <ModuleSetting12>300</ModuleSetting12>
    <ModuleSetting13>0</ModuleSetting13>
    <ModuleSetting14>1000</ModuleSetting14>
    <ModuleSetting15>3</ModuleSetting15>
</ServerStats>
XML;
    }

    public function testUpdateServerDataReturnsUpdatedGameServer(): void
    {
        $gameServer = new GameServer('100.200.101.201', 7240);
        $xml = $this->createValidXml();

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->with(CURLOPT_URL, '100.200.101.201:7240')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn($xml);

        $updatedServer = $this->manager->updateServerData($gameServer);

        $this->assertInstanceOf(GameServer::class, $updatedServer);
        $this->assertSame('Test Siege', $updatedServer->Name);
        $this->assertSame('Native', $updatedServer->ModuleName);
        $this->assertSame('28', $updatedServer->NumberOfActivePlayers);
    }

    public function testUpdateServerDataThrowsExceptionOnExecutionFailure(): void
    {
        $gameServer = new GameServer('100.200.101.201', 7240);

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn(false);

        $this->httpHandler
            ->expects($this->once())
            ->method('getErrorMessage')
            ->willReturn('Connection timed out');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Request to 100.200.101.201:7240 failed with error: Connection timed out');

        $this->manager->updateServerData($gameServer);
    }

    public function testUpdateServerDataThrowsExceptionWithoutErrorMessage(): void
    {
        $gameServer = new GameServer('100.200.101.201', 7240);

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn(false);

        $this->httpHandler
            ->expects($this->once())
            ->method('getErrorMessage')
            ->willReturn(null);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Request to 100.200.101.201:7240 failed');

        $this->manager->updateServerData($gameServer);
    }

    public function testUpdateServerDataThrowsXmlParsingError(): void
    {
        $gameServer = new GameServer('100.200.101.201', 7240);
        $invalidXml = '<InvalidXml>';

        $this->httpHandler
            ->expects($this->once())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->once())
            ->method('execute')
            ->willReturn($invalidXml);

        $this->expectException(UnexpectedValueException::class);

        $this->manager->updateServerData($gameServer);
    }

    public function testUpdateServersDataReturnsSameCollection(): void
    {
        $server1 = new GameServer('100.200.101.201', 7240);
        $server2 = new GameServer('101.201.102.202', 7260);
        $collection = new GameServersCollection([$server1, $server2]);

        $xml = $this->createValidXml();

        // Setup mock handles
        $handle1 = curl_init();
        $handle2 = curl_init();

        $this->httpHandler
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->method('getCurlHandle')
            ->willReturnOnConsecutiveCalls($handle1, $handle2);

        $this->httpMultiHandler
            ->method('addHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('execute')
            ->willReturnCallback(function (&$stillRunning) use ($handle1, $handle2) {
                static $callCount = 0;
                $callCount++;

                if ($callCount === 1) {
                    $stillRunning = 2;
                    return CURLM_OK;
                }

                $stillRunning = 0;
                return CURLM_OK;
            });

        $this->httpMultiHandler
            ->method('getInfo')
            ->willReturnCallback(function () use ($handle1, $handle2) {
                static $infoCallCount = 0;
                $infoCallCount++;

                // First two calls return done info for each handle
                if ($infoCallCount === 1) {
                    return ['msg' => CURLMSG_DONE, 'handle' => $handle1, 'result' => CURLE_OK];
                }
                if ($infoCallCount === 2) {
                    return ['msg' => CURLMSG_DONE, 'handle' => $handle2, 'result' => CURLE_OK];
                }

                // Subsequent calls return false to end the loop
                return false;
            });

        $this->httpMultiHandler
            ->method('getContent')
            ->willReturn($xml);

        $this->httpMultiHandler
            ->method('removeHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('select')
            ->willReturn(1);

        $this->httpMultiHandler
            ->expects($this->once())
            ->method('close');

        $result = $this->manager->updateServersData($collection);

        $this->assertSame($collection, $result);
    }

    public function testUpdateServersDataContinuesOnXmlParseError(): void
    {
        $server1 = new GameServer('100.200.101.201', 7240);
        $server2 = new GameServer('101.201.102.202', 7260);
        $collection = new GameServersCollection([$server1, $server2]);

        $validXml = $this->createValidXml();
        $invalidXml = '<Invalid>';

        $handle1 = curl_init();
        $handle2 = curl_init();

        $this->httpHandler
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->method('getCurlHandle')
            ->willReturnOnConsecutiveCalls($handle1, $handle2);

        $this->httpMultiHandler
            ->method('addHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('execute')
            ->willReturnCallback(function (&$stillRunning) {
                static $callCount = 0;
                $callCount++;
                if ($callCount === 1) {
                    $stillRunning = 2;
                    return CURLM_OK;
                }
                $stillRunning = 0;
                return CURLM_OK;
            });

        $this->httpMultiHandler
            ->method('getInfo')
            ->willReturnCallback(function () use ($handle1, $handle2) {
                static $infoCallCount = 0;
                $infoCallCount++;

                // First two calls return done info for each handle
                if ($infoCallCount === 1) {
                    return ['msg' => CURLMSG_DONE, 'handle' => $handle1, 'result' => CURLE_OK];
                }
                if ($infoCallCount === 2) {
                    return ['msg' => CURLMSG_DONE, 'handle' => $handle2, 'result' => CURLE_OK];
                }

                // Subsequent calls return false to end the loop
                return false;
            });

        $this->httpMultiHandler
            ->method('getContent')
            ->willReturnOnConsecutiveCalls($validXml, $invalidXml);

        $this->httpMultiHandler
            ->method('removeHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('select')
            ->willReturn(1);

        $this->httpMultiHandler
            ->expects($this->once())
            ->method('close');

        // Should not throw - errors are caught internally
        $result = $this->manager->updateServersData($collection);

        $this->assertSame($collection, $result);
    }

    public function testUpdateServersDataThrowsOnMultiExecuteError(): void
    {
        $server = new GameServer('100.200.101.201', 7240);
        $collection = new GameServersCollection([$server]);

        $handle = curl_init();

        $this->httpHandler
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->method('getCurlHandle')
            ->willReturn($handle);

        $this->httpMultiHandler
            ->method('addHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('execute')
            ->willReturn(CURLM_OUT_OF_MEMORY);

        $this->httpMultiHandler
            ->method('getErrorMessage')
            ->willReturn('Out of memory');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Out of memory');

        $this->manager->updateServersData($collection);
    }

    public function testUpdateServersDataThrowsOnSelectError(): void
    {
        $server = new GameServer('100.200.101.201', 7240);
        $collection = new GameServersCollection([$server]);

        $handle = curl_init();

        $this->httpHandler
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->method('getCurlHandle')
            ->willReturn($handle);

        $this->httpMultiHandler
            ->method('addHandle')
            ->willReturn(CURLM_OK);

        $this->httpMultiHandler
            ->method('execute')
            ->willReturnCallback(function (&$stillRunning) {
                $stillRunning = 1;
                return CURLM_OK;
            });

        $this->httpMultiHandler
            ->method('getInfo')
            ->willReturn(false);

        $this->httpMultiHandler
            ->method('select')
            ->willReturn(-1);

        $this->httpMultiHandler
            ->method('getErrorMessage')
            ->willReturn('Select failed');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Select failed');

        $this->manager->updateServersData($collection);
    }

    public function testFullWorkflowCollectThenUpdate(): void
    {
        $masterServer = new MasterServer();
        $serverList = '100.200.101.201:7240|101.201.102.202:7260';

        $this->httpHandler
            ->expects($this->atLeastOnce())
            ->method('setOption')
            ->willReturn($this->httpHandler);

        $this->httpHandler
            ->expects($this->atLeastOnce())
            ->method('execute')
            ->willReturnOnConsecutiveCalls($serverList, $this->createValidXml(), $this->createValidXml());

        $collection = $this->manager->collectServers($masterServer);
        $this->assertCount(2, $collection);

        $updatedServer = $this->manager->updateServerData($collection[0]);
        $this->assertSame('Test Siege', $updatedServer->Name);
    }
}
