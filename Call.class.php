<?php
require_once __DIR__.'/Dialog.class.php';

/**
  * Call Class
  * A call is a link between an inbound dialog and one or more outbound dialogs
  * @author Leo Brown
  */
Class Call{

	// Server object
	private $server;

	// Inbound and outbound legs
	private $inbound = false;
	private $outbound = array();

	// Timers (all in ms)
	var $connect_timeout = 120000; // two minute ring timeout

	/**
	  * Starts a new call
	  * 
	  * @author Leo Brown
	  */
	function __construct($inbound_dialog, $outbound_dialogs=array(), &$server){
		$this->server   = &$server;
		$this->inbound  = $inbound_dialog;
		$this->outbound = (array) $outbound_dialogs;

		print "Routing dialog $this->inbound to dialogs ".implode(' ', $this->outbound)."\n";
	}
}
