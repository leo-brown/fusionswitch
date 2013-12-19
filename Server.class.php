<?php
require_once __DIR__.'/Call.class.php';
require_once __DIR__.'/SIPMessage.class.php';

/**
  * Creates a server.
  *  - Receives new SIPMessage Objects
  *  - 
  */
Class Server extends Worker{

	public $listeners = array();
	public $packet_count = 0;

	/**
	  *
	  *
	  */
	function __construct($listeners){
		$this->listeners = $listeners;
	}

	/**
	  * Run the server, getting new packets and processing them.
	  * 
	  */
	function run(){
		$calls = array();
		while(1){
			usleep(1000);
                        foreach($this->listeners as $address => $listener){
				if($packet = $listener->shift()){
					$message = $this->load($packet);
					list($ip, $port) = explode(':', $address);
					$message->to_ip=$ip;
					$message->to_port=$port;
					$this->process($message, $calls);
					$this->packet_count++;
				}
                        }
                }

	}

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new call
	  */
	function process($message, &$calls){

		// add message if needed
		if($calls[$message->call_id]){
			$calls[$message->call_id]->receive($message);
			if($calls[$message->call_id]->state == 5){
				print "Clearing dead call {$message->call_id}\n";
				unset($calls[$message->call_id]);
			}
		}
		else{
			$call = new Call($message);
			$calls[$message->call_id] = $call;
		}

		print "[{$this->packet_count}] {$message->from_ip}:{$message->from_port} -> {$message->to_ip}:{$message->to_port}\n";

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

	/**
	  *
	  *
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
}
