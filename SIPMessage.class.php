<?php
require_once __DIR__.'/SDP.class.php';

/**
  * 
  * $type INVITE, ACK, CANCEL, OPTIONS, BYE, REFER, SUBSCRIBE, NOTIFY, INFO
  *
  */
Class SIPMessage{

	// Mandatory data
	private $version = 'SIP/2.0';

	// Request data
	public $verb;
	public $uri;

	// Response data
	public $code;
	public $status;

	// Networking data
	public $from_ip;
	public $from_port;
	public $to_ip;
	public $to_port;
	
	// Core SIP parameters
	public $call_id;
	private $max_forwards;
	private $from;
	private $to;
	private $via;
	private $record_route;
	private $contact;
	private $cseq;
	private $server;
	private $user_agent;
	private $proxy_authorization;
	private $date;
	private $allow;
	private $supported;
	private $content_type;
	private $content_length;

	// SDP data
	private $sdp;

	/**
	  * Constructor, optionally takes payload data.
	  * 
	  * @author Leo Brown
	  */
	function __construct($payload=false, $source_ip=false, $source_port=false, $dest_ip=false, $dest_port=false){
		$this->from_ip = $source_ip;
		$this->from_port = $source_port;
		$this->to_ip = $dest_ip;
		$this->to_port = $dest_port;
		$this->absorbPayload($payload);
	}

	/**
	  * Absorb string payload into the class
	  *
	  * @author Leo Brown
	  */
	function absorbPayload($payload){

		// normalise linebreaks in payload
		$payload = str_replace("\r", "", $payload);

		// break payload into lines to parse
		$payload=explode("\n", $payload);

		// get the SIP message type, error code, version etc
		$message_type = array_shift($payload);
		$this->loadMessageType($message_type);

		// iterate these lines getting key/value pairs
		$key_value_pairs = array();
		foreach($payload as &$line){
			if(trim($line)=='') break;
			$kvp = explode(':', $line);
			$kvp_key = array_shift($kvp);
			$kvp_val = implode(':', $kvp);
			$key_value_pairs[$kvp_key][] = $kvp_val;
			$line=null;
		}

		// remove processed SIP lines leaving just SDP in the payload
		$payload = implode("\n",array_filter($payload));

		// load SDP and attach to message
		$this->sdp = new SDP($payload);

		// iterate key value pairs and load them into SIP message
		foreach($key_value_pairs as $key => $values){
			switch(strtolower($key)){
				case 'via':
					foreach($values as $value){
						$this->addVia($value);
					}
				break;
				case 'max-forwards':
					$this->setMaxForwards(reset($values));
				break;
				case 'from':
					$this->setFrom(reset($values));
				break;
				case 'to':
					$this->setTo(reset($values));
				break;
				case 'contact':
					$this->setContact(reset($values));
				break;
				case 'call-id':
					$this->setCallId(reset($values));
				break;
				case 'cseq':
					$this->setCseq(reset($values));
				break;
				case 'user-agent':
					$this->setUserAgent(reset($values));
				break;
				case 'proxy-authorisation':
					$this->setProxyAuthorisation(reset($values));
				break;
				case 'date':
					$this->setDate(reset($values));
				break;
				case 'allow':
					$values = reset($values);
					$values = explode(', ',$values);
					foreach($values as $value){
						if(trim($value)) $this->addAllowed($value);
					}
				break;
				case 'supported':
					$values = reset($values);
					$values = explode(', ',$values);
					foreach($values as $value){
						if(trim($value)) $this->addSupported($value);
					}
				break;
				case 'content-type':
					$this->setContentType(reset($values));
				break;
			}
		}
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	private function loadMessageType($line){

		// version string length
		$verlen = strlen($this->version);

		// responses begin with version header
		if($this->version == substr($line,0,$verlen)){
			$this->verb = false;
			$this->code = substr($line, $verlen + 1, 3);
			$this->status = substr($line, $verlen + 5);
			return true;
		}

		// we have a standard invite, options etc
		if($this->version == substr($line,-$verlen)){
			$verbLength = strpos($line,' ');
			$this->verb = substr($line, 0, $verbLength);
			$this->uri = substr($line, $verbLength + 1, -$verlen);
		}

		return false;
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function addVia($via){
		$this->via[]=$via;
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setMaxForwards($max_fwds){
		$this->max_forwards = trim($max_fwds)+0;
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setFrom($from){
		$this->from = trim($from);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setTo($to){
		$this->to = trim($to);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setContact($contact){
		$this->contact = trim($contact);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	private function setCallId($call_id){
		$this->call_id = trim($call_id);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	private function setCseq($cseq){
		$this->cseq = trim($cseq);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setUserAgent($ua){
		$this->user_agent = trim($ua);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setProxyAuthorisation($authstring){
		$this->proxy_authorization = trim($authstring);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setDate($date){
		$this->date = trim($date);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function addAllowed($type){
		$this->allow[] = trim($type);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function addSupported($type){
		$this->supported[] = trim($type);
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setContentType($ctype){
		$this->content_type = trim($ctype);
	}

	/**
	  * Gets TO
	  *
	  * @author Leo Brown
	  */
	public function getTo(){
		return $this->to;
	}

	/**
	  * Gets From
	  *
	  * @author Leo Brown
	  */
	public function getFrom(){
		return $this->from;
	}
}
