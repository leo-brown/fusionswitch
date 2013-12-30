<?php
/**
  *
  * A channel begins with a SIP Packet which has started the channel
  *
  */
Class Channel{

	// Array of all packets sent/received on the channel
	private $packets = array();

	// Server object
	private $server;

	// Channel state - INIT, ROUTING, RINGING, ANSWERED, CLEARED
	const STATE_INIT = 0;
	const STATE_ROUTING = 1;
	const STATE_ACCEPTED = 2;
	const STATE_RINGING = 3;
	const STATE_ANSWERED = 4;
	const STATE_CLEARED = 5;

	public $state = 0;

	/**
	  * Starts a new channel based on an INVITE
	  *
	  * @author Leo Brown
	  */
	function __construct($invite, &$server){
		$this->server = &$server;
		$this->receive($invite);
	}

	/**
	  * Processes a received packet and takes action as required.
	  *
	  * @author Leo Brown
	  */
	function receive($packet){

		// store packet to the log
		$this->packets[] = $packet;

		// process packet based on state and packet type
		switch($this->state){
			case Channel::STATE_INIT;
				if('INVITE' == $packet->verb){
					$this->logMessage('New INVITE', "From: ".$packet->getFrom()." To: ".$packet->getTo());
					$this->state = Channel::STATE_ROUTING;
				}
				$this->server->route($packet, $this);
			break;

			// Handle BYE message
			case Channel::STATE_ROUTING:
				if('BYE' == $packet->verb){
					$this->logMessage('Channel Teardown', "From: ".$packet->getFrom()." To: ".$packet->getTo());
					$this->state = Channel::STATE_CLEARED;
				}
			break;
		}	
	}

	/**
	  * Logs a message
	  *
	  * @author Leo Brown
	  */
	function logMessage($title, $message, $level=0){
		print "$title -> $message\n";
	}

}
