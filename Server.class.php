<?php
/**
  * Creates a server.
  */
Class Server{

	var $calls=array();

	/**
	  * Constructor
	  *
	  */
	function Server(){

	}

	/**
	  * Processes a new packet
	  *
	  */
	function process($message){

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
