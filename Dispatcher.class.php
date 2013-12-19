<?php
/**
  * Creates a server, and dispatches inbound/outbound requests to/from
  * the server.
  *  - Listens on interface(s)
  *  - Passes packets to server
  *  - Relays outbound packets from server to network
  */
Class Dispatcher{

	var $sockets=array();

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
			$this->sockets[$address] = stream_socket_server("udp://{$address}", $errno, $errstr, STREAM_SERVER_BIND);
		}

		// Read from sockets
		print "Started.\n";
		while(true)
		foreach($this->sockets as $address => $socket){
			$this->process($address, $socket);
			usleep(1000);
		}
	}

	/**
	  * Creates a new listener on an interface and port
	  *
	  */
	function process($address, $socket){

		list($bind_ip, $bind_port) = explode(':', $address);

		if (!$socket) return false;

		// disable blocking mode
		socket_set_blocking($socket, 0);

		while($pkt = stream_socket_recvfrom($socket, 65535, 0, $peer)){

			// peer
			$peer = explode(':', $peer);

			// Load SIPMessage class based on this packet
			$sip = new SIPMessage($pkt, $peer[0], $peer[1]);

			print "{$peer[0]}:{$peer[1]} -> {$bind_ip}:{$bind_port}\n";
			if($sip->verb){
				print "[$sip->call_id] {$sip->verb} {$sip->uri}\n";
			}
			else{
				print "[$sip->call_id] {$sip->code} {$sip->status}\n";
			}

			// if we have a Call by this ID, update the Call

			// otherwise, create a new call based on this message

			// stream_socket_sendto($socket, date("D M j H:i:s Y\r\n"), 0, $peer);

		}
	}

	function __descontruct(){
		foreach($this->sockets as $socket){
			socket_close($socket);
		}
	}
}
