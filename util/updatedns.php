<?php

$topdir=realpath(dirname(__FILE__) . "/..");
include("$topdir/config/database.php");

$res=mysql_query("SELECT IP FROM hosts");
while($r=mysql_fetch_array($res)){
    $name = gethost($r['IP']);
    if($name == "3(NXDOMAIN)\n"){
	$name = $r['IP'];
    }
    if(strpos($name, ".") !== false){
        list($host,$domain) = explode(".", $name, 2);
    } else {
        $host = $name;
        $domain = "";
    }
    if($host!="" && $host.".".$domain!=$r['IP']){
	print("$host: $domain\n");
	mysql_query("UPDATE hosts SET Hostname=\"$host\", Domain=\"$domain\" WHERE IP=\"$r[IP]\"") or die(mysql_error());
    } else {
	mysql_query("UPDATE hosts SET Hostname=\"\", Domain=\"\" WHERE IP=\"$r[IP]\"") or die(mysql_error());
    }
    
}

function gethost($ip){
    if(isPrivateSpace($ip)){
	$testhost = "10.0.32.32";
    } else {
//	return($ip);
	$testhost = "8.8.8.8";
    }
    $host = `host $ip $testhost| tail -n 1`;
    print $host;
    $value = (($host ? end ( explode (' ', $host)) : $ip));
    if($value=="3(NXDOMAIN)\n" || $value=="2(SERVFAIL)\n"){
	return($ip);
    }
    $value = substr(trim($value),0,-1);
    return($value);
}

function isPrivateSpace($ip){
    $isPrivate = false;
    $spaces = array(array("start"=>"10.0.0.0", "end"=>"10.255.255.255"),
		    array("start"=>"172.16.0.0", "end"=>"172.31.255.255"),
		    array("start"=>"192.168.0.0", "end"=>"192.168.255.255"));
    $decip = ip2long($ip);
    foreach($spaces as $space){
	$start = ip2long($space['start']);
	$end = ip2long($space['end']);
	if($decip>=$start && $decip<=$end){
	    $isPrivate = true;
	}
    }
/*    if($isPrivate==true){
	print("$ip is private\n");
    } */
    return($isPrivate);
}
?>
