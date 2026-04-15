<?php

declare(strict_types=1);

namespace Warband\ServersCollector;

use DOMDocument;
use UnexpectedValueException;

class GameServer
{
    /**
     * @var string
     */
    public const DEFAULT_PORT = 7240;

    /**
     * @var string
     */
    public string $ip;

    /**
     * @var string
     */
    public int $port;

    // XML mapped properties
    public ?string $Name = null;
    public ?string $ModuleName = null;
    public ?string $MultiplayerVersionNo = null;
    public ?string $ModuleVersionNo = null;
    public ?string $MapID = null;
    public ?string $MapName = null;
    public ?string $MapTypeID = null;
    public ?string $MapTypeName = null;
    public ?string $NumberOfActivePlayers = null;
    public ?string $MaxNumberOfPlayers = null;
    public ?string $HasPassword = null;
    public ?string $IsDedicated = null;
    public ?string $HasSteamAntiCheat = null;
    public ?string $ModuleSetting0 = null;
    public ?string $ModuleSetting1 = null;
    public ?string $ModuleSetting2 = null;
    public ?string $ModuleSetting3 = null;
    public ?string $ModuleSetting4 = null;
    public ?string $ModuleSetting5 = null;
    public ?string $ModuleSetting6 = null;
    public ?string $ModuleSetting7 = null;
    public ?string $ModuleSetting8 = null;
    public ?string $ModuleSetting9 = null;
    public ?string $ModuleSetting10 = null;
    public ?string $ModuleSetting11 = null;
    public ?string $ModuleSetting12 = null;
    public ?string $ModuleSetting13 = null;
    public ?string $ModuleSetting14 = null;
    public ?string $ModuleSetting15 = null;

    /**
     * Fillable properties.
     *
     * @var array
     */
    protected array $fillable = [
        'Name',
        'ModuleName',
        'MultiplayerVersionNo',
        'ModuleVersionNo',
        'MapID',
        'MapName',
        'MapTypeID',
        'MapTypeName',
        'NumberOfActivePlayers',
        'MaxNumberOfPlayers',
        'HasPassword',
        'IsDedicated',
        'HasSteamAntiCheat',
        'ModuleSetting0',
        'ModuleSetting1',
        'ModuleSetting2',
        'ModuleSetting3',
        'ModuleSetting4',
        'ModuleSetting5',
        'ModuleSetting6',
        'ModuleSetting7',
        'ModuleSetting8',
        'ModuleSetting9',
        'ModuleSetting10',
        'ModuleSetting11',
        'ModuleSetting12',
        'ModuleSetting13',
        'ModuleSetting14',
        'ModuleSetting15'
    ];

    public function __construct(string $ip, int $port = self::DEFAULT_PORT)
    {
        $this->ip = $ip;
        $this->port = $port ?: self::DEFAULT_PORT;
    }

    /**
     * @return string
     */
    public function fullAddress(): string
    {
        return $this->ip . ':' . $this->port;
    }

    /**
     * Create a new instance from the xml.
     *
     * @param string $xml
     * @param string $ip
     * @param integer $port
     * @return static
     */
    public static function fromXml(string $xml, string $ip, ?int $port = self::DEFAULT_PORT): static
    {
        return new static($ip, $port)->importDataFromXml($xml);
    }

    /**
     * @param string $xml
     * @return self
     */
    public function importDataFromXml(string $xml): self
    {
        if (trim($xml) === '') {
            throw new UnexpectedValueException('XML string cannot be empty');
        }

        $previousInternalErrors = libxml_use_internal_errors(true);

        try {
            $doc = new DOMDocument();
            $options = LIBXML_NOENT | LIBXML_DTDLOAD | LIBXML_DTDATTR | LIBXML_NONET;

            if (!$doc->loadXML($xml, $options)) {
                $error = libxml_get_last_error();

                if ($error === false) {
                    throw new UnexpectedValueException('Unknown XML parsing error');
                }

                throw new UnexpectedValueException(
                    sprintf('XML parsing failed: %s (Line: %d)', $error->message, $error->line),
                    $error->level
                );
            }

            $serverStatsNodes = $doc->getElementsByTagName('ServerStats');
            if ($serverStatsNodes->length === 0) {
                throw new UnexpectedValueException('Missing required root element: ServerStats');
            }

            $rootNode = $serverStatsNodes->item(0);
            if ($rootNode === null) {
                throw new UnexpectedValueException('Failed to retrieve ServerStats node');
            }

            $nodes = $rootNode->childNodes;
            $fillableMap = array_flip($this->fillable);

            foreach ($nodes as $node) {
                // Skip non-elements (text nodes, comments, etc.)
                if ($node->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }

                $nodeName = $node->nodeName;

                // Check if property is fillable
                if (!isset($fillableMap[$nodeName])) {
                    continue;
                }

                if (!property_exists($this, $nodeName)) {
                    continue;
                }

                $this->{$nodeName} = trim($node->nodeValue);
            }

            return $this;
        } finally {
            libxml_use_internal_errors($previousInternalErrors);

            // Clear errors to prevent memory leaks or stale state
            libxml_clear_errors();
        }
    }
}
