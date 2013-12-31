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

	// State
	private $state = 0;

	// State changed since last check
	private $state_changed = false;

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
		switch($packet->verb){

			case 'INVITE': switch($this->state){
				case Channel::STATE_INIT:
					$this->logMessage(
						'New INVITE',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
					$this->state = Channel::STATE_ROUTING;
					$this->state_changed = true;
				break;
			} break;

			// Handle BYE message
			case 'BYE': switch($this->state){
				case Channel::STATE_ACCEPTED:
				case Channel::STATE_RINGING:
				case Channel::STATE_ANSWERED:
				case Channel::STATE_CLEARED:
				case Channel::STATE_ROUTING:
					$this->logMessage('Channel Teardown',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
					$this->state = Channel::STATE_CLEARED;
					$this->state_changed = true;
				break;
			} break;
		}	
	}

	/**
	  * Gets most recent INVITE packet
	  * @author Leo Brown
	  */
	public function getLastInvite(){
		$item = end($this->packets);
		do {
			if($item->verb == 'INVITE') return $item;
		}
		while ($item=prev($this->packets));
		return false;
	}

	/**
	  * Gets current channel state
	  * @author Leo Brown
	  */
	function getState($markRead=true){
		if($markRead){
			$this->state_changed = false;
		}
		return $this->state;
	}

	/**
	  * Gets where channel state has changed since last check
	  * @author Leo Brown
	  */
	function getStateChanged(){
		return $this->state_changed;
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
