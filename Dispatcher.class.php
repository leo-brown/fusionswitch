<?php
require_once __DIR__.'/Listener.class.php';

/**
  * Creates a server, and listeners, and dispatches inbound/outbound requests to/from the network
  *  - Listens on interface(s)
  *  - Starts Listeners for each socket to wait for packets
  *  - Receives packets from Listeners
  *  - Passes packets to server
  *  - Relays outbound packets from server to network (TBC)
  */
Class Dispatcher{

	// bind addresses
	var $bind_addresses=false;

	/**
	  * Constructor
	  *
	  */
	function __construct($bind_addresses=array()){

		// create a server
		$this->server = new Server();

		// create listeners
		$listeners = array();
		foreach($bind_addresses as $address){
			$listener = new Listener($address);
			$this->listeners[] = $listener;
			$listener->start();
		}

		while(1){
			usleep(1000);

			// look for data in network processor
			foreach($this->listeners as $listener){
				if($packet = $listener->shift()){
					$this->receive($packet);
				}
			}
		}
	}

	/**
	  *
	  *
	  */
	function receive($message){

		if(!@$message['data']) return false;

		$msg = new SIPMessage(
			$message['data'],
			$message['from_ip'],
			$message['from_port'],
			$message['to_ip'],
			$message['to_port']
		);

		$this->server->process($msg);
		return true;
	}
}
