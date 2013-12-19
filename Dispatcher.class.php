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

		// create listeners
		$listeners = array();
		foreach($bind_addresses as $address){
			$listener = new Listener($address);
			$this->listeners[$address] = $listener;
			$listener->start();
		}

		// create a server
		$this->server = new Server($this->listeners);
		$this->server->start();

	}
}
