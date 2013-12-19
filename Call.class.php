<?php
/**
  *
  * A call begins with a SIP Packet which has started the call
  *
  */
Class Call extends Thread{

	// Array of all packets sent/received on the call
	private $packets=array();

	// Call state - INIT, ROUTING, RINGING, ANSWERED, CLEARED
	const STATE_INIT = 0;
	const STATE_ROUTING = 1;
	const STATE_ACCEPTED = 2;
	const STATE_RINGING = 3;
	const STATE_ANSWERED = 4;
	const STATE_CLEARED = 5;

	private $state = STATE_INIT;

	/**
	  * Starts a new call based on an INVITE
	  *
	  * @author Leo Brown
	  */
	function Call($invite){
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
			case STATE_INIT;
				if('INVITE' == $packet->verb){
					$this->log('New INVITE', "From: $packet->from To: $packet->to");
				}
				$this->state = STATE_ROUTING;
			}
		}		
	}

	/**
	  * Logs a message
	  *
	  * @author Leo Brown
	  */
	function log($title, $message, $level){
		print "$title -> $message\n";
	}
}
