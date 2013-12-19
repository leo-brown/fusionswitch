<?php
require __DIR__.'/Server.class.php';

/**
  * Creates a server, and dispatches inbound/outbound requests to/from
  * the server.
  *  - 
  */
Class Listener extends Worker{

	private $address;
	private $dispatcher;

	public $socket;

	/**
	  * Thread starter
	  *
	  */
	function Listener(&$address, &$dispatcher){
		$this->address = $address;
		$this->dispatcher = $dispatcher;
	}

	/**
	  * Thread starter
	  *
	  */
	function run(){

		if(!$socket = stream_socket_server("udp://{$this->address}", $errno, $errstr, STREAM_SERVER_BIND)){
			print "Could not listen on $address\n";
			return false;
		}

		socket_set_blocking($socket, 0);
		while(true){

			usleep(1000);
			if(!$socket) continue;

			if($message = $this->read($this->address, $socket)){
				$dispatcher->receive($message);
			}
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
print $pkt;

			// Load SIPMessage class based on this packet
			return array(
				'from_ip'=>$peer[0],
				'from_port'=>$peer[1],
				'data'=>$pkt
			);
		}
	}
}
