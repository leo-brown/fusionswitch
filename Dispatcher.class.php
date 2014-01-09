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

		// create sockets to listen, but choose the first 
		foreach($bind_addresses as $address){

			// determine if socket is loopback, private, or public
			$oct = array_slice(explode('.', $address),0,2);
			$type='public';
			if($oct[0]==127) $type='loopback';
			elseif($oct[0]==10) $type='private';
			if($oct[0]==192 && $oct[1]==168) $type='private';
			elseif($oct[0]==172){
				if($oct[1] >= 16 && $oct[1] <= 31) $type='private';
			}

			$socket = new Socket($address);
			$this->sockets[$address] = $socket;
			$socket->start();
		}

		// create a server
		$this->server = new Server($this->sockets);
	}
}
