<?php
require_once __DIR__.'/Call.class.php';
require_once __DIR__.'/SIPMessage.class.php';

/**
  * Creates a server.
  *  - Receives new SIPMessage Objects
  *  - 
  */
Class Server{

	public $calls=array();

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new call
	  */
	function process($message){

		// add message if needed
		if(@$this->calls[$message->call_id]){
print "Adding packet to call {$message->call_id}\n";
			$this->calls[$message->call_id]->receive($message);
		}
		else{
			$call = new Call($message);
			$call->start();
			$this->calls[$message->call_id]=$call;
		}

return true;

		print "{$message->from_ip}:{$message->from_port} -> {$message->to_ip}:{$message->to_port}\n";

		if($message->verb){
			print "[$message->call_id] {$message->verb} {$message->uri}\n";
		}
		else{
			print "[$message->call_id] {$message->code} {$message->status}\n";
		}

		// if we have a Call by this ID, update the Call
		// otherwise, create a new call based on this message
		// stream_socket_sendto($socket, date("D M j H:i:s Y\r\n"), 0, $peer);
	}
}
