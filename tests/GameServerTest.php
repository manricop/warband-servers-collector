<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Warband\ServersCollector\GameServer;

#[CoversClass(GameServer::class)]
final class GameServerTest extends TestCase
{
    private string $validXml;

    protected function setUp(): void
    {
        $this->validXml = <<<XML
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

    public function testFullAddressReturnsCorrectFormat(): void
    {
        $server = new GameServer('100.200.101.201', 7240);

        $this->assertSame('100.200.101.201:7240', $server->fullAddress());
    }

    public function testFromXmlCreatesInstanceWithIpAndPort(): void
    {
        $server = GameServer::fromXml($this->validXml, '100.200.101.201', 7240);

        $this->assertInstanceOf(GameServer::class, $server);
        $this->assertSame('100.200.101.201', $server->ip);
        $this->assertSame(7240, $server->port);
    }

    public function testFromXmlPopulatesAllProperties(): void
    {
        $server = GameServer::fromXml($this->validXml, '100.200.101.201');

        $this->assertEquals('Test Siege', $server->Name);
        $this->assertEquals('Native', $server->ModuleName);
        $this->assertEquals('1174', $server->MultiplayerVersionNo);
        $this->assertEquals('1210', $server->ModuleVersionNo);
        $this->assertEquals('1', $server->MapID);
        $this->assertEquals('Hailes Castle', $server->MapName);
        $this->assertEquals('9', $server->MapTypeID);
        $this->assertEquals('Siege', $server->MapTypeName);
        $this->assertEquals('28', $server->NumberOfActivePlayers);
        $this->assertEquals('200', $server->MaxNumberOfPlayers);
        $this->assertEquals('No', $server->HasPassword);
        $this->assertEquals('Yes', $server->IsDedicated);
        $this->assertEquals('No', $server->HasSteamAntiCheat);
        $this->assertEquals('8', $server->ModuleSetting0);
        $this->assertEquals('7', $server->ModuleSetting1);
        $this->assertEquals('0', $server->ModuleSetting2);
        $this->assertEquals('0', $server->ModuleSetting3);
        $this->assertEquals('1', $server->ModuleSetting4);
        $this->assertEquals('1', $server->ModuleSetting5);
        $this->assertEquals('0', $server->ModuleSetting6);
        $this->assertEquals('100', $server->ModuleSetting7);
        $this->assertEquals('0', $server->ModuleSetting8);
        $this->assertEquals('1', $server->ModuleSetting9);
        $this->assertEquals('4', $server->ModuleSetting10);
        $this->assertEquals('120', $server->ModuleSetting11);
        $this->assertEquals('300', $server->ModuleSetting12);
        $this->assertEquals('0', $server->ModuleSetting13);
        $this->assertEquals('1000', $server->ModuleSetting14);
        $this->assertEquals('3', $server->ModuleSetting15);
    }

    public function testImportDataFromXmlThrowsOnEmptyString(): void
    {
        $server = new GameServer('100.200.101.201');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('XML string cannot be empty');

        $server->importDataFromXml('');
    }

    public function testImportDataFromXmlThrowsOnWhitespaceOnly(): void
    {
        $server = new GameServer('100.200.101.201');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('XML string cannot be empty');

        $server->importDataFromXml('   ');
    }

    public function testImportDataFromXmlThrowsOnMissingServerStatsElement(): void
    {
        $invalidXml = '<OtherRoot><Name>Test</Name></OtherRoot>';
        $server = new GameServer('100.200.101.201');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Missing required root element: ServerStats');

        $server->importDataFromXml($invalidXml);
    }

    public function testImportDataFromXmlThrowsOnInvalidXmlSyntax(): void
    {
        $invalidXml = '<ServerStats><Name>Unclosed';
        $server = new GameServer('100.200.101.201');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessageMatches('/XML parsing failed:/');

        $server->importDataFromXml($invalidXml);
    }

    public function testNonFillablePropertiesAreIgnored(): void
    {
        $xmlWithExtraFields = <<<XML
<ServerStats>
    <Name>Test</Name>
    <UnknownField>ShouldBeIgnored</UnknownField>
    <AnotherUnknown>AlsoIgnored</AnotherUnknown>
</ServerStats>
XML;

        $server = new GameServer('100.200.101.201');
        $server->importDataFromXml($xmlWithExtraFields);

        $this->assertSame('Test', $server->Name);
        // Unknown fields should not be set as properties
        $this->assertFalse(property_exists($server, 'UnknownField'), 'UnknownField should not exist on the object');
        $this->assertFalse(property_exists($server, 'AnotherUnknown'), 'AnotherUnknown should not exist on the object');
    }

    public function testNonElementNodesAreSkipped(): void
    {
        $xmlWithComments = <<<XML
<ServerStats>
    <!-- This is a comment -->
    <Name>Test</Name>
    <?xml-stylesheet type="text/xsl" href="style.xsl"?>
</ServerStats>
XML;

        $server = new GameServer('100.200.101.201');

        $server->importDataFromXml($xmlWithComments);

        $this->assertSame('Test', $server->Name);
    }

    public function testEmptyElementValues(): void
    {
        $xmlWithEmptyElements = <<<XML
<ServerStats>
    <Name></Name>
    <ModuleName>Native</ModuleName>
</ServerStats>
XML;

        $server = new GameServer('100.200.101.201');
        $server->importDataFromXml($xmlWithEmptyElements);

        $this->assertSame('', $server->Name);
        $this->assertSame('Native', $server->ModuleName);
    }
}
