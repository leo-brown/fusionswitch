<?php
require_once __DIR__.'/Call.class.php';
require_once __DIR__.'/SIPMessage.class.php';

/**
  * Creates a server.
  *  - Receives new SIPMessage Objects
  *  - 
  */
Class Server extends Worker{

	public $listeners=array();

	function __construct($listeners){
		$this->listeners = $listeners;
	}

	function run(){

		$calls = array();
                while(1){
                        usleep(1000);
                        foreach($this->listeners as $listener){
                                if($packet = $listener->shift()){
					$message = $this->load($packet);
					$this->process($message, $calls);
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
print "Adding packet to call {$message->call_id}\n";
			$calls[$message->call_id]->receive($message);
		}
		else{
			$call = new Call($message);
			$call->start();
			$calls[$message->call_id]=$call;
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
