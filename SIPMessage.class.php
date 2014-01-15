<?php
require_once __DIR__.'/SDP.class.php';

/**
  * This class provides encoding/decoding processes for SIP Messages.
  * $type INVITE, ACK, CANCEL, OPTIONS, BYE, REFER, SUBSCRIBE, NOTIFY, INFO
  *
  */
Class SIPMessage{

	// Mandatory data
	private $version = 'SIP/2.0';
	private $sip_address_pattern = '/^((\"(?P<name>.*?)\")?.*<sip:)?(?P<number>.*?)@(?P<domain>.*?)(>)?(;tag=(?P<tag>.*))?$/';

	// Request/Response state
	private $is_request = false;
	private $is_response = false;
	private $is_final_response = false;

	// Request data
	public $method;
	public $uri;

	// Response data
	private $code;
	private $status;

	// Networking data
	private $local_ip;
	private $local_port;
	private $remote_ip;
	private $remote_port;
	
	// Core SIP parameters
	private $call_id;
	private $max_forwards = 70;
	private $from_string;
	private $from_name;
	private $from_number;
	private $from_domain;
	private $from_tag;
	private $to_string;
	private $to_name;
	private $to_number;
	private $to_domain;
	private $to_tag;
	private $via;
	private $record_route;
	private $contact;
	private $branch_id;
	private $cseq;
	private $server;
	private $user_agent = 'Fusionswitch';
	private $proxy_authorization;
	private $date;
	private $allow = array('INVITE', 'ACK', 'CANCEL', 'OPTIONS', 'BYE');
	private $supported = array();
	private $content_type;
	private $content_length;

	// SDP data
	private $sdp;

	// Packet types for queries
	const SIP_REQUEST = 0;
	const SIP_RESPONSE = 1;
	const SIP_FINAL_RESPONSE = 2;

	/**
	  * Constructor, optionally takes payload data.
	  * 
	  * @author Leo Brown
	  */
	function __construct($payload=false, $local_ip=false, $local_port=false, $remote_ip=false, $remote_port=false){
		$this->local_ip = $local_ip;
		$this->local_port = $local_port;
		$this->remote_ip = $remote_ip;
		$this->remote_port = $remote_port;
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
	  * Gets the entire packet as a string
	  *
	  * @author Leo Brown
	  */
	function getPayload(){

		$lines = array();

		// The initial request line
		if($this->is_request){
			$lines[] = "{$this->method} sip:{$this->to_number}@{$this->to_domain} {$this->version}";
		}
		else{
			$lines[] = "{$this->version} {$this->code} {$this->status}";
		}

		// Add via line with local adapter details
		$branch_ip = $this->local_ip;
		$branch_port = $this->local_port;
		$this->branch_id = uniqid();

		$lines[] = 'Via: '            . $this->version.'/UDP ' . $branch_ip .':'. $branch_port . ';branch=z9hG4bK' . $this->branch_id;
		$lines[] = 'Max-Forwards: '   . $this->max_forwards;
		$lines[] = 'From: '           . $this->getFromString();
		$lines[] = 'To: '             . $this->getToString();
// determine correct contact
$lines[] = 'Contact: <sip:101@85.13.242.121>';
		$lines[] = 'Call-ID: '        . $this->getCallId();

		// CSeq for requests
		if($this->is_request){
			$lines[] = 'CSeq: '   . $this->cseq.' '.$this->method;
		}

		$lines[] = 'User-Agent: '     . $this->getUserAgent();
		$lines[] = 'Date: '           . date('d M Y H:i:s e');
		$lines[] = 'Allow: '          . implode(', ', $this->allow);
		$lines[] = 'Supported: '      . implode(', ', $this->supported);

		// New or updated SDP - only for requests except ACK
		if($this->is_request && !$this->method=='ACK'){
			$sdp = $this->getSDP();
			$lines[] = 'Content-type: '   . 'application/sdp';
		}
		else{
			$lines[] = 'Content-length: 0';
		}

		// normalise linebreaks in payload
		$payload = implode("\n", $lines)."\n\n";

		// add SDP payload
		if($this->is_request && isset($sdp)){
			$payload .= $sdp;
		}

		return $payload;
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

			// we know it's a response, so set our state vars
			$this->is_request = false;
			$this->is_response = true;
			$this->method = false;

			// set code and status vars
			$this->code = substr($line, $verlen + 1, 3);
			$this->status = substr($line, $verlen + 5);

			// as it's a response, lets test for final response state
			if($this->code > 199 && $this->code < 700){
				$this->is_final_response = true;
			}
			else $this->is_final_response = false;

			// we have a response, and we're done processing...
			return true;
		}

		// we have a standard invite, options etc
		if($this->version == substr($line,-$verlen)){
			$this->is_request = true;
			$this->is_response = false;
			$this->is_final_response = false;
			$methodLength = strpos($line,' ');
			$this->setMethod(substr($line, 0, $methodLength));
			$this->uri = substr($line, $methodLength + 1, -$verlen);
		}

		return false;
	}

	/**
	  * Sets the SIPMessage as as a response with status and message
	  */
	public function setResponse($code, $status=''){
		$this->code = $code;
		$this->status = $status;
		$this->is_response = true;
		$this->is_request = false;
	}

	/**
	  * Gets the packet type
	  * @return Packet type as class constant
	  * @author Leo Brown
	  */
	public function getPacketType(){
		if($this->is_request)        return SIPMessage::SIP_REQUEST;
		if($this->is_final_response) return SIPMessage::SIP_FINAL_RESPONSE;
		if($this->is_response)       return SIPMessage::SIP_RESPONSE;
	}

	/**
	  * Sets the Via: header
	  * @param String $via Via header string
	  * @return void
	  * @author Leo Brown
	  */
	public function addVia($via){
		$via = (array) $via;
		foreach($via as $via_line){
			$this->via[]=$via;
		}
	}

	/**
	  * Gets the Via: headers
	  * @return Array of via headers (strings)
	  * @author Leo Brown
	  */
	public function getVia(){
		return $this->via;
	}

	/**
	  * Sets the local IP the packet was received on
	  * @param String $ip IP Address
	  * @return void
	  * @author Leo Brown
	  */
	public function setLocalIp($ip){
		$this->local_ip = $ip;
	}

	/**
	  * Sets the local port the packet was received on
	  * @param String $port Port number 1-65535
	  * @return void
	  * @author Leo Brown
	  */
	public function setLocalPort($port){
		$this->local_port = $port;
	}

	/**
	  * Sets the remote IP the packet was received on
	  * @param String $ip IP Address
	  * @return void
	  * @author Leo Brown
	  */
	public function setRemoteIp($ip){
		$this->remote_ip = $ip;
	}

	/**
	  * Sets the remote port the packet was received on
	  * @param String $port Port number 1-65535
	  * @return void
	  * @author Leo Brown
	  */
	public function setRemotePort($port){
		$this->remote_port = $port;
	}

	/**
	  * Gets the remote IP
	  * @return String IP Address
	  * @author Leo Brown
	  */
	public function getRemoteIp(){
		return $this->remote_ip;
	}

	/**
	  * Gets the remote port
	  * @return Int port number
	  * @author Leo Brown
	  */
	public function getRemotePort(){
		return $this->remote_port;
	}

	/**
	  * Sets the method of this SIP packet
	  * @param String $method Method name
	  * @return void
	  * @author Leo Brown
	  */
	public function setMethod($method){
		if($method){
			$this->method = strtoupper(trim($method));
			$this->is_response = false;
			$this->is_request = true;
		}
		else{
			$this->is_response = true;
			$this->is_request = false;
		}
	}

	/**
	  * Gets the numeric response code of this SIP packet
	  * @return Int code number
	  * @author Leo Brown
	  */
	public function getCode(){
		return $this->code;
	}

	/**
	  * Gets the method of this SIP packet
	  * @return String method name
	  * @author Leo Brown
	  */
	public function getMethod(){
		return $this->method;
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

		// split to string
		$matches=array();
		preg_match($this->sip_address_pattern, trim($from), $matches);

		// set as vars
		$this->from_string = trim($from);
		$this->from_name = trim(@$matches['name']);
		$this->from_number = trim(@$matches['number']);
		$this->from_domain = trim(@$matches['domain']);
		$this->from_tag = trim(@$matches['tag']);
	}

	/**
	  * Sets the name of the From user
	  *
	  * @author Leo Brown
	  */
	public function setFromName($name){
		$this->from_name = $name;
	}

	/**
	  * Sets the number of the From user
	  *
	  * @author Leo Brown
	  */
	public function setFromNumber($number){
		$this->from_number = $number;
	}

	/**
	  * Sets the domain of the From user
	  *
	  * @author Leo Brown
	  */
	public function setFromDomain($domain){
		$this->from_domain = $domain;
	}

	/**
	  * Sets the tag of the From user
	  *
	  * @author Leo Brown
	  */
	public function setFromTag($tag){
		$this->from_tag = $tag;
	}

	/**
	  * Gets the Branch ID
	  *
	  * @author Leo Brown
	  */
	public function getBranchId(){
		return $this->branch_id;
	}

	/**
	  * Sets the Branch ID
	  *
	  * @author Leo Brown
	  */
	public function setBranchId($bid){
		$this->branch_id = $bid;
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setTo($to){

		// split to string
		$matches=array();
		preg_match($this->sip_address_pattern, trim($to), $matches);

		// set as vars
		$this->to_string = trim($to);
		$this->to_name = trim(@$matches['name']);
		$this->to_number = trim(@$matches['number']);
		$this->to_domain = trim(@$matches['domain']);
		$this->to_tag = trim(@$matches['tag']);
	}

	/**
	  * Sets the number of the To user
	  *
	  * @author Leo Brown
	  */
	public function setToNumber($number){
		$this->to_number = $number;
	}

	/**
	  * Sets the domain of the To user
	  *
	  * @author Leo Brown
	  */
	public function setToDomain($domain){
		$this->to_domain = $domain;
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
	  * Get call ID
	  *
	  * @author Leo Brown
	  */
	public function getCallId(){
		return $this->call_id;
	}

	/**
	  *
	  *
	  * @author Leo Brown
	  */
	public function setCallId($call_id){
		$this->call_id = trim($call_id);
	}

	/**
	  * Get command sequence
	  *
	  * @author Leo Brown
	  */
	public function getCseq(){
		return $this->cseq;
	}

	/**
	  * Sets Command sequence number
	  * @param Integer $cseq Sequence number
	  * @author Leo Brown
	  */
	public function setCseq($cseq){

		// split the method it's a sequence of and the actual sequence number
		$parts = explode(' ', trim($cseq));
		$this->cseq = $parts[0];

		// we have discarded the cseq method name.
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
	public function getUserAgent(){
		return $this->user_agent;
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
	  * Gets TO Number
	  *
	  * @author Leo Brown
	  */
	public function getToNumber(){
		return $this->to_number;
	}

	/**
	  * Gets TO Number
	  *
	  * @author Leo Brown
	  */
	public function getToString(){
		$result = "\"{$this->to_name}\" <sip:{$this->to_number}@{$this->to_domain}>";
		if(isset($this->to_tag)){
			$result .= ";tag={$this->to_tag}";
		}
		return $result;
	}

	/**
	  * Gets TO Domain
	  *
	  * @author Leo Brown
	  */
	public function getToDomain(){
		return $this->to_domain;
	}

	/**
	  * Gets TO Tag
	  *
	  * @author Leo Brown
	  */
	public function getToTag(){
		return $this->to_tag;
	}

	/**
	  * Gets TO Name
	  *
	  * @author Leo Brown
	  */
	public function getToName(){
		return $this->to_name;
	}

	/**
	  * Gets TO String
	  *
	  * @author Leo Brown
	  */
	public function getTo(){
		return $this->to_string;
	}

	/**
	  * Gets From string
	  *
	  * @author Leo Brown
	  */
	public function getFromString(){
		$result = "\"{$this->from_name}\" <sip:{$this->from_number}@{$this->from_domain}>";
		if(isset($this->from_tag)){
			$result .= ";tag={$this->from_tag}";
		}
		return $result;
	}

	/**
	  * Gets From name
	  *
	  * @author Leo Brown
	  */
	public function getFromName(){
		return $this->from_name;
	}

	/**
	  * Gets From Number
	  *
	  * @author Leo Brown
	  */
	public function getFromNumber(){
		return $this->from_number;
	}

	/**
	  * Gets From
	  *
	  * @author Leo Brown
	  */
	public function getFromDomain(){
		return $this->from_domain;
	}

	/**
	  * Gets From tag
	  *
	  * @author Leo Brown
	  */
	public function getFromTag(){
		return $this->from_tag;
	}

	/**
	  * Gets SDP Payload
	  *
	  * @author Leo Brown
	  */
	public function getSDP(){
		return "v=0
o=root 1027227727 1027227728 IN IP4 127.0.0.1
s=My SDP Manager
c=IN IP4 127.0.0.1
t=0 0
m=audio 12736 RTP/AVP 8 101
a=rtpmap:8 PCMA/8000
a=rtpmap:101 telephone-event/8000
a=fmtp:101 0-16
a=silenceSupp:off - - - -
a=ptime:20
a=sendrecv";
	}
}
