<?php
require_once __DIR__.'/Call.class.php';

/**
  * Creates a server.
  *  - Receives new SIPMessage Objects
  *  - 
  */
Class Server extends Worker{

	var $calls=array();

	/**
	  *
	  *
	  */
	function run(){
		while(true){
			print "Calls: ". count($this->calls). "\n";
			sleep(5);
		};
	}

	/**
	  * Constructor
	  *
	  */
	function Server(){

	}

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new call
	  */
	function process($message){

print "Creator: ".$this->getCreatorId()."\n";
print "Thread: ".$this->getThreadId()."\n";

		if(!$this->calls[$message->call_id]){
			$call = new Call($message);
			$call->start();
		}
		else{
			$calls[$message->call_id]->receive($message);
		}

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
