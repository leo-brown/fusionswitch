<?php
/**
  * A dialog begins with a SIP Packet which has started the dialog.
  * This class primarily serves as a log as inbound/outbound packets, and the state of the dialog.
  * The dialog does not have actual intelligence to route and communicate, the server
  * manages this and logs the activity as part of the dialog (see README).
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

	// Networking
	private $local_ip;
	private $local_port;
	private $remote_ip;
	private $remote_port;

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
	  * @return void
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
	  * @param SIPMessage $packet to send to the far end
	  * @return void
	  * @author Leo Brown
	  */
	function send($packet){

		// Set cseq and increment if our packet is a request, unless it is an ACK
		if($packet->getPacketType() == SIPMessage::SIP_REQUEST){
			if($packet->getMethod() !== 'ACK'){
				$packet->setCseq($this->cseq++);
			}
		}

		// store packet to the outbound queue
		$this->outbound_queue[microtime()] = $packet;

		// State of dialog when this packet has left
		$this->state = Dialog::STATE_CONNECTING;
	}

	/**
	  * Processes a received packet and takes action as required.
	  * @param SIPMessage $packet New SIPMessage to process and store
	  * @author Leo Brown
	  */
	function receive($packet){

		// store packet to the log
		$this->packets_in[microtime()] = $packet;

		switch($packet->getPacketType()){
			case SIPMessage::SIP_REQUEST:
				$this->processRequest($packet);
			break;
			case SIPMessage::SIP_RESPONSE:
			case SIPMessage::SIP_FINAL_RESPONSE:
				$this->processResponse($packet);
			break;
			default:
				// Malformed packet
			break;
		}
	}

	/**
	  * Process SIP request
	  * @param SIPMessage $packet New SIPMessage to process
	  * @author Leo Brown
	  * @author Leo Brown
	  */
	function processRequest($packet){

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
	  * Processes a received response
	  * @param SIPMessage $packet New SIPMessage to process
	  * @author Leo Brown
	  */
	function processResponse($packet){

		// for a final response we need to send an ACK
		if($packet->getPacketType() == SIPMessage::SIP_FINAL_RESPONSE){

			// construct reply
			$reply = new SIPMessage();
			$reply->setMethod('ACK');
			$reply->setFrom($packet->getFromString());
			$reply->setTo($packet->getToString());
			$reply->addVia($packet->getVia());
			$reply->setCallId($packet->getCallId());
			$reply->setCseq($packet->getCSeq());

			// queue reply
			$this->send($reply);
		}

		// if it's an error condition, we must change Dialog state
		if($packet->getCode() > 299 and $packet->getCode() < 700){
			$this->setState(Dialog::STATE_CLEARED);
		}
	}

	/**
	  * Get any packets for the outbound queue and mark them as sent.
	  * @return SIPMessage First packet in the queue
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
	  * @param int $newState New channel state
	  * @author Leo Brown
	  * @return void
	  */
	function setState($newState){
		$this->previous_state = $this->state;
		$this->state = $newState;
		$this->state_changed = true;
	}

	/**
	  * Sets the remote IP addres
	  * @param String $ip New remote IP
	  * @author Leo Brown
	  * @return void
	  */
	function setRemoteIp($ip){
		$this->remote_ip = $ip;
	}

	/**
	  * Sets the remote port
	  * @param Int $port new port number
	  * @author Leo Brown
	  * @return void
	  */
	function setRemotePort($port){
		$this->remote_port = $port;
	}

	/**
	  * Gets the remote IP addres
	  * @author Leo Brown
	  * @return String IP
	  */
	function getRemoteIp(){
		return $this->remote_ip;
	}

	/**
	  * Gets the remote port
	  * @author Leo Brown
	  * @return Int port
	  */
	function getRemotePort(){
		return $this->remote_port;
	}

	/**
	  * Gets current dialog state
	  * @param Boolean $markRead Whether to mark this state change or preserve it
	  * @return Current dialog state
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
	  * @return Boolean Whether the dialog state has been changed
	  * @author Leo Brown
	  */
	function getStateChanged(){
		return $this->state_changed;
	}

	/**
	  * Gets list of all packets sent and received
	  * @return Array An associative array of sent and received packets (using sent/received keys)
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
	  * @param String $title Title of the log message
	  * @param String $message Content of the log message
	  * @param Int $level Log level to use
	  * @author Leo Brown
	  */
	function logMessage($title, $message, $level=0){
		print "$title -> $message\n";
	}

}
