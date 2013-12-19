<?php
/**
  *
  * A call begins with a SIP Packet which has started the call
  *
  */
Class Call extends Worker{

	// Array of all packets sent/received on the call
	private $packets = array();

	// Call state - INIT, ROUTING, RINGING, ANSWERED, CLEARED
	const STATE_INIT = 0;
	const STATE_ROUTING = 1;
	const STATE_ACCEPTED = 2;
	const STATE_RINGING = 3;
	const STATE_ANSWERED = 4;
	const STATE_CLEARED = 5;

	private $state = 0;

	/**
	  * Runs the Call thread
	  *
	  * @author Leo Brown
	  */
	function run(){
		while(true){
			print "Call ". $this->getThreadId() ." Packets = " . count($this->packets) ."\n";
			usleep(1000000);
		}
	}

	/**
	  * Starts a new call based on an INVITE
	  *
	  * @author Leo Brown
	  */
	function __construct($invite){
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
				}
				$this->state = Call::STATE_ROUTING;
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
