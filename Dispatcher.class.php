<?php
require __DIR__.'/Listener.class.php';

/**
  * Creates a server, and listeners, and dispatches inbound/outbound requests to/from the network
  *  - Listens on interface(s)
  *  - Starts Listeners for each socket to wait for packets
  *  - Receives packets from Listeners
  *  - Passes packets to server
  *  - Relays outbound packets from server to network (TBC)
  */
Class Dispatcher{

	var $listeners=array();
	var $server=false;
	var $bind_addresses=false;

	/**
	  * Constructor
	  *
	  */
	function Dispatcher($bind_addresses=array()){

		$this->bind_addresses = $bind_addresses;

		// load libs
		if(!@require_once(__DIR__.'/SIPMessage.class.php')){
			return false;
		}
		// loop bind addresses and listen on them
		foreach((array) $this->bind_addresses as $address){

			list($bind_ip, $bind_port) = explode(':', $address);
			print "Listening on $address\n";

			$this->listeners[] = new Listener($address, $dispatcher);
		}

		foreach($this->listeners as &$listener){
			$listener->start();
		}

		// create a server
		$this->server = new Server();
		$this->server->start();

		// output
		print "Started.\n";
	}

	/**
	  *
	  *
	  */
	function receive($message){
		$msg = new SIPMessage(
			$message['data'],
			$message['from_ip'],
			$message['from_port'],
			'123',
			'456'
		);
		$this->server->process($msg);
		return true;
	}
}
