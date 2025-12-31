<?
// This tool is for determining the % uptime of a netblock of IP addresses.

// This particular script polls the hosts and updates the database. That's probably all it should do.

require("../config/database.php");

$sql="SELECT subnet, cidr FROM subnets WHERE monitored=1";
$res=mysql_query($sql) or die(mysql_error());
while($r=mysql_fetch_assoc($res)){
    print("Now scanning $r[subnet]\n");
    $iprange=$r['subnet']."/".$r['cidr'];
    $output=`./nmapcommand $iprange`;
    
    $output=split("\n", trim($output));
    
    // Update the number of times we have tried this today.
    mysql_query("INSERT INTO uptime_attempts (Date, Subnet, Attempts) VALUES (NOW(), \"$r[subnet]\", 0)");
    $sql="UPDATE uptime_attempts SET Attempts=Attempts+1 WHERE Date=CURRENT_DATE() AND Subnet = \"$r[subnet]\"";
//    print($sql);
    mysql_query($sql);
    
    // Update each IP's reply count for today.
    foreach($output as $ip){
	print("adding $ip as up\n");
	mysql_query("INSERT INTO uptime (Date, IP, Replies) VALUES (NOW(), \"$ip\", 0)");
	mysql_query("UPDATE uptime SET Replies=Replies+1 WHERE IP=\"$ip\" AND Date=CURRENT_DATE()") or die(mysql_error());
    }
}

?>
