<?php
/**
  * A dialog begins with a SIP Packet which has started the dialog
  * This class simply serves as a log as inbound/outbound packets, and the state of the dialog
  * The dialog does not have actual intelligence to route and communicate, the server
  * manages this and logs the activity as part of the dialog.
  */
Class Dialog{

	// Arrays of all packets sent/received on the dialog
	private $packets_in = array();
	private $packets_out = array();
	private $outbound_queue = array();

	// Server object
	private $server;

	// Dialog state - INIT, ROUTING, CONNECTING, RINGING, CONNECTED, CLEARED
	const STATE_INIT       = 1;
	const STATE_ROUTING    = 2;
	const STATE_CONNECTING = 3;
	const STATE_RINGING    = 4;
	const STATE_CONNECTED  = 5;
	const STATE_CLEARING   = 6;
	const STATE_CLEARED    = 7;

	// State
	private $cseq = 1000;
	private $state = false;
	private $previous_state = false;

	// State changed since last check
	private $state_changed = false;

	/**
	  * Starts a new dialog based on an INVITE
	  *
	  * @param SIPMessage $invite INVITE packet to start the dialog
	  * @param Server $server Server object which owns the dialog
	  * @param Boolean $tx Whether the INVITE is received or to be sent
	  *
	  * @author Leo Brown
	  */
	function __construct($invite, &$server, $tx=false){
		$this->server = &$server;
		$this->setState(Dialog::STATE_INIT);
		if($tx){
			$this->send($invite);
		}
		else{
			$this->receive($invite);
		}
	}

	/**
	  * Sends a packet to the far end
	  *
	  * @author Leo Brown
	  */
	function send($packet){

		// Set cseq and increment if our packet is a request
		if($packet->getMethod()){
			$packet->setCseq($this->cseq++);
		}

		// store packet to the outbound queue
		$this->outbound_queue[microtime()] = $packet;

		// State of dialog when this packet has left
		$this->state = Dialog::STATE_CONNECTING;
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
		switch($packet->method){

			// Handle a new INVITE packet
			case 'INVITE': switch($this->state){
				case Dialog::STATE_INIT:

					// Move the dialog state to ROUTING which will
					// cause the server to route this call to other dialogs
					$this->setState(Dialog::STATE_ROUTING);

					// Log the new INVITE packet on this dialog
					$this->logMessage(
						'New INVITE',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
				break;
			} break;

			// Handle BYE message
			case 'BYE': switch($this->state){
				case Dialog::STATE_ROUTING:
				case Dialog::STATE_CONNECTING:
				case Dialog::STATE_RINGING:
				case Dialog::STATE_CONNECTED:
					$this->logMessage('Dialog Teardown',
						"From: ".$packet->getFromNumber()."@".$packet->getFromDomain()." ".
						"To: ".$packet->getToNumber()."@".$packet->getToDomain()
					);
					$this->setState(Dialog::STATE_CLEARED);
				break;
				case Dialog::STATE_CLEARED:
					// Got duplicate BYE signal
				break;
			} break;
		}	
	}

	/**
	  * Get any packets for the outbound queue and mark them as sent.
	  *
	  * @author Leo Brown
	  */
	public function getQueuedPacket(){
		if($this->outbound_queue){
			$packet_to_go = array_shift($this->outbound_queue);
			$this->packets_out[microtime()] = $packet_to_go;
			return $packet_to_go;
		}
		return false;
	}

	/**
	  * Gets most recent INVITE packet
	  * @author Leo Brown
	  */
	public function getLastInvite(){
		$item = end($this->packets_in);
		do if($item->method == 'INVITE') return $item;
		while ($item = prev($this->packets_in));
	}

	/**
	  * Sets dialog state
	  * @author Leo Brown
	  */
	function setState($newState){
		$this->previous_state = $this->state;
		$this->state = $newState;
		$this->state_changed = true;
	}

	/**
	  * Gets current dialog state
	  * @author Leo Brown
	  */
	function getState($markRead=true){
		if($markRead){
			$this->state_changed = false;
		}
		return $this->state;
	}

	/**
	  * Gets where dialog state has changed since last check
	  * @author Leo Brown
	  */
	function getStateChanged(){
		return $this->state_changed;
	}

	/**
	  * Gets list of all packets sent and received
	  * @author Leo Brown
	  */
	public function getPacketTrace(){
		return array(
			'sent' => $this->packets_out,
			'received' => $this->packets_in,
		);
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
