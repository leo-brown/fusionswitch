<?php
/**
  *
  * A call begins with a SIP Packet which has started the call
  *
  */
Class Call{

	// Array of all packets sent/received on the call leg
	private $packets = array();

	public $target_leg = false;

	// Server object
	private $server;

	// Call state - INIT, ROUTING, RINGING, ANSWERED, CLEARED
	const STATE_INIT = 0;
	const STATE_ROUTING = 1;
	const STATE_ACCEPTED = 2;
	const STATE_RINGING = 3;
	const STATE_ANSWERED = 4;
	const STATE_CLEARED = 5;

	public $state = 0;

	/**
	  * Runs the Call thread
	  *
	  * @author Leo Brown
	  */
	function state(){
		print "Call ". $this->getThreadId() ." State = ".$this->state. " Packets = " . count($this->packets) ."\n";
	}

	/**
	  * Starts a new call based on an INVITE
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
			case Call::STATE_INIT;
				if('INVITE' == $packet->verb){
					$this->logMessage('New INVITE', "From: ".$packet->getFrom()." To: ".$packet->getTo());
					$this->state = Call::STATE_ROUTING;
				}
				$this->route();
			break;

			// Handle BYE message
			case Call::STATE_ROUTING:
				if('BYE' == $packet->verb){
					$this->logMessage('Call Teardown', "From: ".$packet->getFrom()." To: ".$packet->getTo());
					$this->state = Call::STATE_CLEARED;
				}
			break;
		}	
	}

	/**
	  * Routes this call leg to another leg
	  *
	  *
	  */
	function route(){
		$msg = new SIPMessage();
		$msg->setFrom('abcd@example.com');
		$msg->setTo('12345@test.com');
		$newLeg = $this->target_leg = $msg;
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
