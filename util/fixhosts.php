<?

$topdir=realpath(dirname(__FILE__) . "/..");
include("$topdir/config/database.php");
include("$topdir/include/subnet.php");

$IP=new IP;
$IP->cidr=24;

$res=mysql_query("SELECT * FROM hosts");
while($r=mysql_fetch_array($res)){
    $IP->dq_ip=$r[IP];
    $IP->DoTheMath();
    print("$IP->dec_ip<BR>\n");
    mysql_query("UPDATE hosts SET IPnum=$IP->dec_ip WHERE IP=\"$r[IP]\"") or die(mysql_error());
}
?>
