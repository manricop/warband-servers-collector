<?php

declare(strict_types=1);

namespace Tests\Warband\ServersCollector;

use Exception;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Warband\ServersCollector\GameServersCollection;
use Warband\ServersCollector\Http\HttpHandlerInterface;
use Warband\ServersCollector\MasterServer;

#[CoversClass(MasterServer::class)]
#[AllowMockObjectsWithoutExpectations]
final class MasterServerTest extends TestCase
{
    private HttpHandlerInterface|MockObject $httpHandler;
    private MasterServer $masterServer;

    protected function setUp(): void
    {
        $this->httpHandler = $this->createMock(HttpHandlerInterface::class);
        $this->masterServer = new MasterServer();
        $this->masterServer->setHttpHandler($this->httpHandler);
    }

    public function testDefaultGametypeIsWarband(): void
    {
        $this->assertSame(MasterServer::GAMETYPE_WARBAND, $this->masterServer->gametype);
    }

    public function testForWarbandSetsGametype(): void
    {
        $this->masterServer->forWarband();

        $this->assertSame(MasterServer::GAMETYPE_WARBAND, $this->masterServer->gametype);
    }

    public function testForWithFireAndSwordSetsGametype(): void
    {
        $this->masterServer->forWithFireAndSword();

        $this->assertSame(MasterServer::GAMETYPE_WFAS, $this->masterServer->gametype);
    }

    public function testUrlReturnsBaseWithWarbandParam(): void
    {
        $expected = 'https://warbandmain.taleworlds.com/handlerservers.ashx?type=list&gametype=wb';
        $this->assertSame($expected, $this->masterServer->url());
    }

    public function testUrlUpdatesWithWfasParam(): void
    {
        $this->masterServer->forWithFireAndSword();
        $expected = 'https://warbandmain.taleworlds.com/handlerservers.ashx?type=list&gametype=wfas';
        $this->assertSame($expected, $this->masterServer->url());
    }

    public function testExtractGameServersWithSingleServer(): void
    {
        $input = '100.200.101.201:7240';
        $collection = $this->masterServer->extractGameServers($input);

        $this->assertCount(1, $collection);
        $server = $collection[0];
        $this->assertSame('100.200.101.201', $server->ip);
        $this->assertSame(7240, $server->port);
    }

    public function testExtractGameServersWithMultipleServers(): void
    {
        $input = '100.200.101.201:7240|101.201.102.202:7260';
        $collection = $this->masterServer->extractGameServers($input);

        $this->assertCount(2, $collection);

        $this->assertSame('100.200.101.201', $collection[0]->ip);
        $this->assertSame(7240, $collection[0]->port);

        $this->assertSame('101.201.102.202', $collection[1]->ip);
        $this->assertSame(7260, $collection[1]->port);
    }

    public function testExtractGameServersDefaultsPortWhenMissing(): void
    {
        $input = '100.200.101.201|101.201.102.202:7260';
        $collection = $this->masterServer->extractGameServers($input);

        $this->assertCount(2, $collection);
        $this->assertSame(7240, $collection[0]->port); // Default port
        $this->assertSame(7260, $collection[1]->port); // Specified port
    }

    public function testExtractGameServersIgnoresEmptyStringsAndWhitespace(): void
    {
        $input = '100.200.101.201:7240||  | 101.201.102.202:7260 |';
        $collection = $this->masterServer->extractGameServers($input);

        $this->assertCount(2, $collection);
        $this->assertSame('100.200.101.201', $collection[0]->ip);
        $this->assertSame('101.201.102.202', $collection[1]->ip);
    }

    public function testExtractGameServersReturnsEmptyCollectionForEmptyInput(): void
    {
        $this->assertEmpty($this->masterServer->extractGameServers(''));
        $this->assertEmpty($this->masterServer->extractGameServers('   '));
        $this->assertEmpty($this->masterServer->extractGameServers('|||'));
    }

    public function testExtractGameServersThrowsOnInvalidIp(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid IP address: 'not-an-ip'");

        $this->masterServer->extractGameServers('not-an-ip:7240');
    }

    public function testExtractGameServersThrowsOnEmptyIp(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid IP address: ''");

        $this->masterServer->extractGameServers(':7240');
    }

    public function testExtractGameServersThrowsOnPortTooLow(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Invalid port number: 0/');

        $this->masterServer->extractGameServers('100.200.101.201:0');
    }

    public function testExtractGameServersThrowsOnPortTooHigh(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Invalid port number: 65536/');

        $this->masterServer->extractGameServers('100.200.101.201:65536');
    }

    public function testExtractGameServersThrowsOnNegativePort(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Invalid port number: -1/');

        $this->masterServer->extractGameServers('100.200.101.201:-1');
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

        $collection = $this->masterServer->collectServers();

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

        $this->masterServer->collectServers();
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

        $this->masterServer->collectServers();
    }
}
