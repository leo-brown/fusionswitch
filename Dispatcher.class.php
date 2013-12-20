<?php
require_once __DIR__.'/Socket.class.php';

/**
  * Creates a server, and sockets, and dispatches inbound/outbound requests to/from the network
  *  - Listens on interface(s)
  *  - Starts Sockets for each interface to wait for packets
  *  - Receives packets from Sockets
  *  - Passes packets to server
  *  - Relays outbound packets from server to network (TBC)
  */
Class Dispatcher{

	// bind addresses
	var $sockets = array();

	/**
	  * Constructor
	  *
	  */
	function __construct($bind_addresses=array()){

		// create sockets
		foreach($bind_addresses as $address){
			$socket = new Socket($address);
			$this->sockets[$address] = $socket;
			$socket->start();
		}

		// create a server
		$this->server = new Server($this->sockets);
	}
}
