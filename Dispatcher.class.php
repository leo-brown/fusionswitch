<?php
require __DIR__.'/Server.class.php';

/**
  * Creates a server, and dispatches inbound/outbound requests to/from
  * the server.
  *  - Listens on interface(s)
  *  - Passes packets to server
  *  - Relays outbound packets from server to network
  */
Class Dispatcher{

	var $sockets=array();
	var $server=false;

	/**
	  * Constructor
	  *
	  */
	function Dispatcher($bind_addresses=array()){

		// load libs
		if(!@require_once(__DIR__.'/SIPMessage.class.php')){
			return false;
		}

		// loop bind addresses and listen on them
		foreach((array) $bind_addresses as $address){
			list($bind_ip, $bind_port) = explode(':', $address);
			print "Listening on $address\n";
			$socket = stream_socket_server("udp://{$address}", $errno, $errstr, STREAM_SERVER_BIND);
			if($socket){
				socket_set_blocking($socket, 0);
				$this->sockets[$address] = $socket;
			}
		}

		if(!$this->sockets){
			die("No available interfaces.\n");
		}

		// create a server
		$this->server = new Server();

		// Read from sockets
		print "Started.\n";
		if($this->sockets){
			while(true) foreach($this->sockets as $address => $socket){
				if($message = $this->read($address, $socket)){
					$this->server->process($message);
				}
				usleep(1000);
			}
		}
	}

	/**
	  * Reads a packet from an interface/socket combo
	  *
	  */
	function read($address, $socket){

		if (!$socket) return false;
		list($bind_ip, $bind_port) = explode(':', $address);

		// we should use socket_select() here to look for changes to sockets
		// ...

		// listen for a packet
		if($pkt = stream_socket_recvfrom($socket, 65535, 0, $peer)){

			// peer
			$peer = explode(':', $peer);

			// Load SIPMessage class based on this packet
			return new SIPMessage($pkt, $peer[0], $peer[1], $bind_ip, $bind_port);
		}
	}

	function __descontruct(){
		foreach($this->sockets as $socket){
			socket_close($socket);
		}
	}
}
