<?php

// A very basic IP function base.
// 
// You have to supply $dq_ip and $cidr. Then call DoTheMath().
//
// This will populate all the other variables referenced here, for use as you see fit.
//
// Chris Moates
// Sept 9, 2002

class IP {
  // These are dotted quad
  var $dq_ip="10.0.8.1";
  var $dq_netmask;
  var $dq_network;
  var $dq_broadcast;

  var $cidr="25";
  
  // These are decimal
  var $dec_ip;
  var $dec_netmask;
  var $dec_network;
  var $dec_broadcast;

  // These are binary
  var $ip;
  var $netmask;
  var $network;
  var $broadcast;

  function DoTheMath(){
    $this->ip=$this->dqtobin($this->dq_ip);
    $this->netmask=$this->cidrtobin($this->cidr);
    $this->network=$this->network_address($this->ip, $this->netmask);
    $this->broadcast=$this->broadcast_address($this->ip, $this->netmask);
    $this->dq_netmask=$this->bintodq($this->netmask);
    $this->dq_network=$this->bintodq($this->network);
    $this->dq_broadcast=$this->bintodq($this->broadcast);
    $this->dec_ip=bindec($this->ip);
    $this->dec_netmask=bindec($this->netmask);
    $this->dec_network=bindec($this->network);
    $this->dec_broadcast=bindec($this->broadcast);
  }

  // Convert a dotted quad ip to binary
  function dqtobin($dq_ip){
//      return(decbin(ip2long($dq_ip)));
    $binary_ip="";
    $ip_parts=explode(".", $dq_ip);
    foreach($ip_parts as $part){
      $binary_ip.=str_pad(decbin($part),8,"0",STR_PAD_LEFT);
    }
    return $binary_ip;
  }
  
  // Convert a CIDR to binary
  function cidrtobin($cidr){
      $netmask="";
    for($i=1;$i<=$cidr;$i++){
      $netmask.="1";
    }
    $netmask=str_pad($netmask, 32, "0", STR_PAD_RIGHT);
    return $netmask;
  }
  
  // Calculate the network address, given an IP and netmask
  function network_address($ip, $netmask){
      $network="";
    for($i=0;$i<32;$i++){
      if(substr($ip,$i,1) && substr($netmask,$i,1)){
	$network.="1";
      } else {
	$network.="0";
      }
    }
    return $network;
  }
  
  // Calculate a broadcast address, given an IP and netmask
  function broadcast_address($ip, $netmask){
      $broadcast="";
    for($i=0;$i<32;$i++){
      if(substr($ip,$i,1) || !substr($netmask,$i,1)){
	$broadcast.="1";
      } else {
	$broadcast.="0";
      }
    }
    return $broadcast;
  }
  
    // Convert a binary IP to dotted quad
    function bintodq($ip){
	for($i=0;$i<32;$i+=8){
	    $quad[($i/8)]=bindec(substr($ip,$i,8));
	}
	return("$quad[0].$quad[1].$quad[2].$quad[3]");
    }
    
    // Convert a decimal IP to dotted quad
    function dectodq($dec){
	return long2ip($dec); //$this->bintodq($this->bigdecbin($dec));
    }

    function bigdecbin($number) {
	$binstring="";
	while ($number >= 256) {
	    $bytes[] = (($number / 256) - (floor($number / 256))) * 256;
	    $number = floor($number / 256);
	}
	$bytes[] = $number;
	for ($i=0;$i<count($bytes);$i++) {
	    $binstring = (($i == count($bytes) - 1) ? decbin($bytes[$i]) : str_pad(decbin($bytes[$i]), 8, "0", STR_PAD_LEFT)).$binstring;
	}
	return $binstring;
    }
}

?>
