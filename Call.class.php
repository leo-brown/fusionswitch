<?php
require_once __DIR__.'/Channel.class.php';

/**
  *
  * A call begins with a SIP Packet which has started the call
  *
  */
Class Call{

	// Server object
	private $server;

	// Inbound and outbound legs
	private $inbound = false;
	private $outbound = array();

	/**
	  * Starts a new call
	  *
	  * @author Leo Brown
	  */
	function __construct($inbound_channel, $outbound_channels=array(), &$server){
		$this->server = &$server;
		$this->inbound = $inbound_channel;
		$this->outbound = (array) $outbound_channels;

		print "Routing channel $this->inbound to channels ".implode(' ', $this->outbound)."\n";
	}
}
