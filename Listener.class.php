<?php
require __DIR__.'/Server.class.php';

/**
  * Creates a server, and dispatches inbound/outbound requests to/from
  * the server.
  *  - 
  */
Class Listener extends Worker{

	/**
	  * Thread starter
	  *
	  */
	function __construct($address){
		$this->address = $address;
	}

	/**
	  * Run thread
	  *
	  */
	function run(){

		// move bind address locally
		$bind = $this->address;
		unset($this->address);

		if(!$socket = stream_socket_server("udp://{$bind}", $errno, $errstr, STREAM_SERVER_BIND)){
			print "Could not listen on $address\n";
			return false;
		}

		socket_set_blocking($socket, 0);
		while(true){

			if(!$socket){
				print "No socket";
				continue;
			}

			if($message = $this->read($bind, $socket)){

				// add network info to the received message
				list($bind_ip, $bind_port) = explode($bind);
				$message['to_ip'] = $bind_ip;
				$message['to_port'] = $bind_port;

				$this[] = $message;
			}
			usleep(10000);
		}
	}

	/**
	  * Reads a packet from an interface/socket combo
	  *
	  */
	function read($address, &$socket){

		if (!$socket) return false;
		list($bind_ip, $bind_port) = explode(':', $address);

		// we should use socket_select() here to look for changes to sockets
		// ...

		$pkt = stream_socket_recvfrom($socket, 65535, 0, $peer);
		// listen for a packet
		if($pkt){

			// peer
			$peer = explode(':', $peer);

			// Load SIPMessage class based on this packet
			return array(
				'from_ip'=>$peer[0],
				'from_port'=>$peer[1],
				'data'=>$pkt
			);
		}
	}
}
