<?php
require_once __DIR__.'/Call.class.php';
require_once __DIR__.'/SIPMessage.class.php';
/**
  * Creates a server.
  *  - Constructed with array of Socket workers
  *  - Iterates Sockets picking off new packets
  *  - Converts packets to SIPMessage object format
  *  - Assigns packet to relevant Dialog, or creates new Dialog
  *  - Loads Routers for routing calls
  *  - Bridges dialogs together
  */
Class Server{

	public $sockets = array();
	public $dialogs = array();
	public $calls = array();

	// domain used for outgoing INVITEs etc
	private $domain = 'fusionswitch';

	/**
	  * Run the server.
	  *  - Getting new packets from network socket threads and processing them.
	  *  - Handling any state changes to the dialogs that occurred due to these new packets
	  *  - Monitoring any timers to reroute/teardown dialogs, calls or call attempts
	  *  - 
	  * 
	  */
	function __construct(&$sockets){

		$this->sockets = &$sockets;

		while(1){
			$idleLoop=true;

			// iterate sockets getting packets
                        foreach($this->sockets as $address => $socket){

				if(!$packet = $socket->shift()) continue;

				// load packet into message object
				$message = $this->loadNewPacket($packet);

				// add to_ip/to_port
				list($ip, $port) = explode(':', $address);
				$message->setLocalIP($ip);
				$message->setLocalPort($port);

				// process into SIPMessage object
				$this->process($message);

				$idleLoop=false;
                        }

			// iterate calls seeing if they need action
			foreach($this->dialogs as $call_id => &$dialogs){

				foreach($dialogs as $from_tag => &$dialog){

					// check state change
					if($dialog->getStateChanged()){

						// Deal with the type of new state
						switch($dialog->getState()){

							// if we have a call awaiting routing, lets route it
							// i.e. create new dialog(s) and create a call
							case Dialog::STATE_ROUTING:

								// reply with a 100 Trying - get INVITE to base on
								$lastInvite = $dialog->getLastInvite();

								// construct reply
								$reply = new SIPMessage();
								$reply->setResponse('100', 'Trying');
								$reply->setFrom($lastInvite->getFromString());
								$reply->setTo($lastInvite->getToString());
								$reply->setCseq($lastInvite->getCSeq() . ' '. $lastInvite->getMethod());

								// queue reply
								$dialog->send($reply);

								$this->route($call_id, $from_tag);
							break;

							// The dialog has been linked to a call but the Call needs
							// to take action
							case Dialog::STATE_CONNECTING:

							break;

							// linked to a dialog, ask the Call to take any action
							case Dialog::STATE_CONNECTING:
							break;

							// the dialog has been requested to clear, so we need to
							// clear down any dialogs directly linked to it
							case Dialog::STATE_CLEARING:
								print "Clearing dialog {$call_id}/{$from_tag}\n";
							break;

							// if our dialog is now cleared down, remove it from memory
							case Dialog::STATE_CLEARED:
								print "Removing cleared dialog {$call_id}/{$from_tag}\n";
								unset($this->dialogs[$call_id][$from_tag]);
							break;
						}
						$idleLoop=false;
					}

				}

				// process any outbound packets
				while($packet = $dialog->getQueuedPacket()){

					$to_host = $dialog->getRemoteIp();
					$to_port = $dialog->getRemotePort();

					// Send this back out
					$socket = stream_socket_server("udp://0.0.0.0:5060", $errno, $errstr, STREAM_SERVER_BIND);
					stream_socket_sendto($socket, $packet->getPayload(), 0, $to_host.':'.$to_port);
					fclose($socket);

					// we did something
					$idleLoop=false;
				}

			}


			// Sleep for a while before checking all processes, 1000000 = 1 second
			// default = 100000, or 1/10th of a second
			if($idleLoop) usleep(100000);
else{
	print count($this->dialogs)." active calls\n";
	if($this->dialogs) foreach($this->dialogs as $call_id => &$dialogs){
		print "--> Call $call_id has ".count($dialogs)." active dialogs\n";
		if($dialogs) foreach($dialogs as $dialog_id => &$dialog){
			$packets = $dialog->getPacketTrace();
			print "--> Dialog $dialog_id has ".count($packets['received'])." received and ".count($packets['sent'])." sent packets\n";
		}
	}
}
                }
	}

	/**
	  * Processes a new packet
	  *  - Receives SIPMessage packet
	  *  - Assigns to a call or creates a new dialog
	  */
	function process($message){

		// shortcuts to the id and tag
		$call_id = $message->getCallId();
		$from_tag = $message->getFromTag();

		// if no existing dialog, create a new dialog based on this message and attach it to a call
		if(!isset($this->dialogs[$call_id][$from_tag])){
			$dialog = new Dialog($message, $this);
			$this->dialogs[$call_id][$from_tag] = $dialog;
		}
		else{
			// if we have a Dialog by this ID, update the dialog with the new packet
			$this->dialogs[$call_id][$from_tag]->receive($message);
// create call also...?
		}

		// Update remote address of dialog if it changed - or at least warn
		$this->dialogs[$call_id][$from_tag]->setRemoteIP($message->getRemoteIp());
		$this->dialogs[$call_id][$from_tag]->setRemotePort($message->getRemotePort());
	}

	/**
	  * Loads a SIP payload array into a SIPMessage object
	  * @author Leo Brown
	  * @param Array $message SIP Payload (data, from_ip, from_port, to_ip, to_port)
	  */
	function loadNewPacket($message){

		if(!@$message['data']) return false;
		$msg = new SIPMessage(
			$message['data'],
			$message['to_ip'],
			$message['to_port'],
			$message['from_ip'],
			$message['from_port']
		);
	
		return $msg;
	}

	/**
	  * Determines routing info for an inbound dialog based on INVITE,
	  * in turn creating a Call, thus linking it to a target leg or legs. 
	  * @author Leo Brown
	  */
	function route($call_id, $source_dialog_from_tag){

		// Get the invite from the source dialog and use it to create a new invite
		$invite = $this->dialogs[$call_id][$source_dialog_from_tag]->getLastInvite();

		// Get our Call ID from the dialog that started the call - we could create a new one here?
		$call_id = $invite->getCallId();
		// $call_id = md5(uniqid(rand(), true));

		// routing is based on FROM peer and TO user
		// the TO peer and FROM user are metadata
		$from_peer = $invite->getFromDomain();
		$to_user   = $invite->getToNumber();

		// Update dialog state
		$this->dialogs[$call_id][$source_dialog_from_tag]->setState(Dialog::STATE_CONNECTING);

		// determine data for our outbound dialogs
		$destinations = array(
			array(
				'from' => array(
					'name'=>'Someone',
					'number'=>'01273000000',
					'domain'=>'fusionswitch.net'
				),
				'to'=>array(
					'number'=>$to_user,
					'domain'=>'in.netfuse.org',
				)
			)
		);

		$dest_dialog_ids = array();
		if($destinations) foreach($destinations as $destination){

			// create an INVITE for our new outbound dialog
// we should set networkign data in SIPMessage constructor
			$msg = new SIPMessage();
			$msg->setMethod('INVITE');
			$msg->setFromName($destination['from']['name']);
			$msg->setFromNumber($destination['from']['number']);
			$msg->setFromDomain($destination['from']['domain']);
			$msg->setToNumber($destination['to']['number']);
			$msg->setToDomain($destination['to']['domain']);

			// Set the call ID on the initial invite
			$msg->setCallId($call_id);

			// get the dialog IDs
			$dest_dialog_ids[] = $this->createDialog($msg);
		}

		// create a new internal call for this call ID
		$this->calls[$call_id] = new Call($source_dialog_from_tag, $dest_dialog_ids, $this);
	}

	/**
	  * Creates a new dialog optionally autogenerating Call ID
	  * @param SIPMessage $message The INVITE to based the call on
	  * @return String New Dialog ID for this dialog
	  * @author Leo Brown
	  */
	function createDialog($message){

		// We're about to create a new Dialog (SIP Dialog) so we need to
		// append a unique From tag to identify this dialog against incoming
		// requests

		// This needs to be cryptographically random by 32 bits which uniqid provides
		$from_tag = uniqid();
		$message->setFromTag($from_tag);

		// create the dialog and keep a record of it
		$dialog = new Dialog($message, $this, $tx=true);

		// set initial remote host and IP - TODO use DNS resolver
		$dns_result = dns_get_record($message->getToDomain());
		$dialog->setRemoteIp($dns_result[0]['host']);
		$dialog->setRemotePort(5060);

		// store dialog
		$this->dialogs[$message->getCallId()][$from_tag] = $dialog;

		return $from_tag;
	}
}
