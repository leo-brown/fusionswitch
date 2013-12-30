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
	public $packet_count = 0;

	/**
	  * Run the server, getting new packets and processing them.
	  * 
	  */
	function __construct(&$sockets){
		$this->sockets = $sockets;

		$calls = array();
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
				$this->process($message, $calls);
				$this->packet_count++;
                        }

			// iterate calls seeing if they need any action
			foreach($calls as &$call){
				if('SIPMessage' == @get_class($call->target_leg)){
//					$call->target_leg = $this->createCallLeg($call->target_leg, $calls);
				}
			}

			// process outbound queue
			// stream_socket_sendto($socket, $content, 0, $peer);

			// Sleep for a while before retrying the sockets
			usleep(10000);
                }
	}

	/**
	  * Creates a new channel optionally autogenerating Call ID
	  * 
	  * @author Leo Brown
	  */
	function createChannel($message, &$calls){
		if(!$call_id = $message->getCallId()){
			$call_id = md5(rand(0,9999999999999));
			$message->setCallId($call_id);
		}
		$call = new Channel($message, $this);
		$calls[$call_id] = $call;
		return $call;
	}

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new channel
	  */
	function process($message, &$calls){

		// add message if needed
		if(@$calls[$message->call_id]){
			$calls[$message->call_id]->receive($message);
			if($calls[$message->call_id]->state == 5){
				print "Clearing dead call {$message->call_id}\n";
				unset($calls[$message->call_id]);
			}
		}
		else{
			$call = new Channel($message, $this);
			$calls[$message->call_id] = $call;
		}

/**
		print "[{$this->packet_count}] {$message->from_ip}:{$message->from_port} -> {$message->to_ip}:{$message->to_port}\n";

		if($message->verb){
			print "[$message->call_id] {$message->verb} {$message->uri}\n";
		}
		else{
			print "[$message->call_id] {$message->code} {$message->status}\n";
		}
**/
		// if we have a Call by this ID, update the Call
		// otherwise, create a new channel based on this message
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
	  * Determines routing info for this call
	  * linking it to a target leg or legs. 
	  *
	  */
	function route($invite, $call){

		// routing is based on FROM peer and TO user
		// the TO peer and FROM user are metadata
		$from_peer = $invite->getFrom();
		$to_user   = $invite->getTo();

print " --> Routing call $from_peer to $to_user\n";

		$msg = new SIPMessage();
		$msg->setFrom('abcd@example.com');
		$msg->setTo('12345@test.com');
	}
}
