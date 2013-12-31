<?php
require_once __DIR__.'/Call.class.php';
require_once __DIR__.'/SIPMessage.class.php';
/**
  * Creates a server.
  *  - Constructed with array of Socket workers
  *  - Iterates Sockets picking off new packets
  *  - Converts packets to SIPMessage object format
  *  - Assigns packet to relevant Channel, or creates new Channel
  *  - Loads Routers for routing calls
  *  - Bridges channels together
  */
Class Server{

	public $sockets = array();
	public $channels = array();
	public $calls = array();

	/**
	  * Run the server, getting new packets and processing them.
	  * 
	  */
	function __construct(&$sockets){
		$this->sockets = $sockets;

		while(1){

			// iterate sockets to see if there are any new data
                        foreach($this->sockets as $address => $socket){

				// must have a packet for processing
				if(!$packet = $socket->shift()) continue;

				// load packet into message object
				$message = $this->load($packet);

				// add to_ip/to_port
				list($ip, $port) = explode(':', $address);
				$message->to_ip=$ip;
				$message->to_port=$port;

				// process into SIPMessage object
				$this->process($message);
                        }

			// iterate calls seeing if they changed state
			foreach($this->channels as $id=>&$channel){

				// check state change
				if($channel->getStateChanged())
				switch($channel->getState()){

					// if we have a call awaiting routing, lets route it
					// i.e. create new channel(s) and create a call
					case Channel::STATE_ROUTING:
						$this->route($id);
					break;

					// linked to a channel, ask the Call to take any action
					case Channel::STATE_CONNECTING:
					break;

					// if our channel is now cleared down, remove it from memory
					case Channel::STATE_CLEARED:
						print "Removing cleared channel {$id}\n";
						unset($this->channels[$id]);
					break;

				}
			}

			// process outbound queue
			// stream_socket_sendto($socket, $content, 0, $peer);

			// Sleep for a while before checking all processes, 1000000 = 1 second
			// default = 10000, or 1/100th of a second
			usleep(10000);
                }
	}

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new channel
	  */
	function process($message){

		// if we have a Channel by this ID, update the channel with the new packet
		$call_id = $message->getCallId();
		if(@$this->channels[$call_id]){
			$this->channels[$call_id]->receive($message);
		}
		// otherwise, create a new channel based on this message
		else{
			$call = new Channel($message, $this);
			$this->channels[$call_id] = $call;
		}
	}

	/**
	  * Loads a SIP payload array into a SIPMessage object
	  * @author Leo Brown
	  * @param Array $message SIP Payload (data, from_ip, from_port, to_ip, to_port)
	  */
	function load($message){

		if(!@$message['data']) return false;

		$msg = new SIPMessage(
			$message['data'],
			$message['from_ip'],
			$message['from_port'],
			$message['to_ip'],
			$message['to_port']
		);
	
		return $msg;
	}

	/**
	  * Determines routing info for a channel, in turn creating a call
	  * linking it to a target leg or legs. 
	  *
	  */
	function route($source_channel_id){

		// We need to route a channel by ID
		// Therefore we get the invite from that channel and use it to create a new invite
		// and assign that to a channel
		$invite = $this->channels[$source_channel_id]->getLastInvite();

		// routing is based on FROM peer and TO user
		// the TO peer and FROM user are metadata
		$from_peer = $invite->getFromDomain();
		$to_user   = $invite->getToNumber();

// During development we are doing static routing
// So all new calls will go to a testing number
print " --> Routing call from peer $from_peer to number $to_user\n";

		// Update channel state
		$this->channels[$source_channel_id]->setState(Channel::STATE_CONNECTING);

$from = '441273000000@fusionswitch.net';
$to = '442031379160@in.netfuse.org';

		// create a linked outbound channel
		$msg = new SIPMessage();
		$msg->setFrom($from);
		$msg->setTo($to);

		// get the channel ID
		$dest_channel_id = $this->createChannel($msg);

		// create a call
		$this->calls[] = new Call($source_channel_id, $dest_channel_id, $this);
	}

	/**
	  * Creates a new channel optionally autogenerating Call ID
	  * 
	  * @author Leo Brown
	  */
	function createChannel($message){
		if(!$call_id = $message->getCallId()){
			$call_id = md5(uniqid(rand(), true));
			$message->setCallId($call_id);
		}
		$channel = new Channel($message, $this);
		$this->channels[$call_id] = $channel;
		return $call_id;
	}
}
