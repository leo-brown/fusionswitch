<?php
/**
  * A channel begins with a SIP Packet which has started the channel
  * This class simply serves as a log as inbound/outbound packets, and the state of the channel
  * The channel does not have actual intelligence to route and communicate, the server
  * manages this and logs the activity as part of the channel.
  */
Class Channel{

	// Arrays of all packets sent/received on the channel
	private $packets_in = array();
	private $packets_out = array();

	// Server object
	private $server;

	// Channel state - INIT, ROUTING, CONNECTING, RINGING, CONNECTED, CLEARED
	const STATE_INIT       = 1;
	const STATE_ROUTING    = 2;
	const STATE_CONNECTING = 3;
	const STATE_RINGING    = 4;
	const STATE_CONNECTED  = 5;
	const STATE_CLEARED    = 6;

	// State
	private $state = false;
	private $previous_state = false;

	// State changed since last check
	private $state_changed = false;

	/**
	  * Starts a new channel based on an INVITE
	  *
	  * @author Leo Brown
	  */
	function __construct($invite, &$server){
		$this->server = &$server;
		$this->setState(Channel::STATE_INIT);
		$this->receive($invite);
	}

	/**
	  * Processes a received packet and takes action as required.
	  *
	  * @author Leo Brown
	  */
	function receive($packet){

		// store packet to the log
		$this->packets_in[microtime()] = $packet;

		// process packet based on state and packet type
		switch($packet->verb){

			case 'INVITE': switch($this->state){
				case Channel::STATE_INIT:
					$this->logMessage(
						'New INVITE',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
					$this->setState(Channel::STATE_ROUTING);
				break;
			} break;

			// Handle BYE message
			case 'BYE': switch($this->state){
				case Channel::STATE_ROUTING:
				case Channel::STATE_CONNECTING:
				case Channel::STATE_RINGING:
				case Channel::STATE_CONNECTED:
					$this->logMessage('Channel Teardown',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
					$this->setState(Channel::STATE_CLEARED);
				break;
				case Channel::STATE_CLEARED:
					// Got duplicate BYE signal
				break;
			} break;
		}	
	}

	/**
	  * Gets most recent INVITE packet
	  * @author Leo Brown
	  */
	public function getLastInvite(){
		$item = end($this->packets_in);
		do if($item->verb == 'INVITE') return $item;
		while ($item = prev($this->packets_in));
	}

	/**
	  * Sets channel state
	  * @author Leo Brown
	  */
	function setState($newState){
		$this->previous_state = $this->state;
		$this->state = $newState;
		$this->state_changed = true;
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
