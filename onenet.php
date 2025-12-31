<?
print "<html><title>whoami</title>";

include("config/database.php");
include("config/admins.php");
include("include/subnet.php");

$ip=new IP;

if(!isset($_GET['action']) || $_GET['action']=='list'){
    // Figure out whether we need to display uptime information
    $network=$ip->dectodq($_GET['low']);
    $sql="SELECT monitored FROM subnets WHERE subnet=\"$network\"";
//    print($sql);
    $r=mysql_fetch_assoc(mysql_query("SELECT monitored FROM subnets WHERE subnet=\"$network\""));
    $monitored=$r['monitored'];
//    var_dump($monitored);
    
    if($monitored){
	// Get uptime information
	$r=mysql_fetch_assoc(mysql_query("SELECT SUM(Attempts) AS TotalUptimeAttempts FROM uptime_attempts WHERE Subnet=\"$network\"")) or die(mysql_error());
	$totaluptimeattempts=$r['TotalUptimeAttempts'];
	$r=mysql_fetch_assoc(mysql_query("SELECT Attempts FROM uptime_attempts WHERE Date=CURRENT_DATE()"));
	$uptimeattempts=$r['Attempts'];
	
	// Generate a nice array we can use to calculate uptime information
	$res=mysql_query("SELECT IP, SUM(Replies) AS TotalUptimeReplies FROM uptime GROUP BY IP");
	while($r=mysql_fetch_assoc($res)){
	    $uptimearray[$r['IP']]['Total']=$r['TotalUptimeReplies'];
	}
	$res=mysql_query("SELECT IP, Replies FROM uptime WHERE Date=CURRENT_DATE()");
	while($r=mysql_fetch_assoc($res)){
	    $uptimearray[$r['IP']]['Today']=$r['Replies'];
	}
    }
   
   // Display Table
   $sql="SELECT * FROM hosts WHERE IPnum >= $_GET[low] AND IPnum <= $_GET[high] ORDER BY IPnum";
   $result=mysql_query($sql);

   print "<TABLE >\n";
   print "  <TR><TH></TH>";
    if($monitored)
      print "<TH>Today</TH><TH>Eternity</TH>";
    print "<TH>IP</TH><TH>Name</TH><TH>Domain</TH><TH>Owner</TH><TH>Department</TH><TH>Notes</TH><TH>Type</TH></TR>\n";
   while($r=mysql_fetch_array($result)){
      print "  <TR";
      if($r['Purpose']=="dhcp")
        print " style=\"background-color: #DDAADD;\"";
      else {
	  $type_colors = array("infrastructure"=>"bbffbb", "qadev"=>"bbffff", "production"=>"bbbbff", "f5"=>"ddddff", "nfs"=>"ffaadd");
	  $dept_colors = array("upstream"=>"ffbbbb");
	  $color = "none";
	  if(array_key_exists($r['Purpose'], $type_colors)){
	      $color='#'.$type_colors[$r['Purpose']];
	  }
	  if(array_key_exists($r['Department'], $dept_colors)){
	      $color='#'.$dept_colors[$r['Department']];
	  }
	    print " style=\"background-color: $color;\"";
      }
      print ">\n";
      if (!isset($r['Owner']) || $r['Owner']=="") {
	 print "<TD><A HREF=\"$_SERVER[PHP_SELF]?action=claim&ip=".$r['IP']."&low=$_GET[low]&high=$_GET[high]\"><B>Claim</B></A></TD>\n";
      } else if (isset($_SERVER['PHP_AUTH_USER']) && $r['Owner']==$_SERVER['PHP_AUTH_USER']){
	 print "<TD><A HREF=\"?action=release&ip=".$r['IP']."&low=$_GET[low]&high=$_GET[high]\"><B>Release</B></A></TD>";
      } else if(isset($_SERVER['PHP_AUTH_USER']) && in_array($_SERVER['PHP_AUTH_USER'], $admins)){
	 print "<TD><A HREF=\"?action=release&ip=".$r['IP']."&low=$_GET[low]&high=$_GET[high]\"><B>Free</B></A></TD>";
      } else {
	 print "<TD></TD>";
      }
      // This is where we insert the uptime information
      if($monitored){
	  @print "    <TD>".number_format(($uptimearray[$r['IP']]['Today']/$uptimeattempts)*100,2)."%</TD>\n";
	  @print "    <TD>".number_format(($uptimearray[$r['IP']]['Total']/$totaluptimeattempts)*100,2)."%</TD>\n";
      }
      // End of insert of uptime information
      print "    <TD>".$r['IP']."</TD>\n";
      print "    <TD>".$r['Hostname']."</TD>\n";
      print "    <TD>".$r['Domain']."</TD>\n";
      print "    <TD>".$r['Owner']."</TD>\n";
      print "    <TD>".$r['Department']."</TD>\n";
      print "    <TD>".StripSlashes($r['Notes'])."</TD>\n";
      print "    <TD>".$r['Purpose']."</TD>\n";
      print "  </TR>\n";
   }
   print "</TABLE>\n";
} else if($_GET['action']=="claim") {
   if(!isset($_POST['department']) || !isset($_POST['purpose'])){
      print "<FONT SIZE=+2>Claiming $_GET[ip] for $_SERVER[REMOTE_USER]:</FONT><BR>\n";
      print "<TABLE><TR><TD VALIGN=TOP>";
      print "<FORM METHOD=POST ACTION=?action=claim&low=$_GET[low]&high=$_GET[high]>\n";
      print "<INPUT TYPE=HIDDEN NAME=ip VALUE=$_GET[ip]>\n";
      print "<B>Choose your department:</B><BR>";
      print "<INPUT TYPE=RADIO NAME=department VALUE=upstream>Upstream Provider<BR>\n";
      print "<INPUT TYPE=RADIO NAME=department CHECKED VALUE=sysadmin>System Administration<BR>\n";
      print "<INPUT TYPE=RADIO NAME=department VALUE=techsupp>Technical Support<BR>\n";
      print "<INPUT TYPE=RADIO NAME=department VALUE=dev>Development<BR>\n";
      print "<INPUT TYPE=RADIO NAME=department VALUE=qa>Quality Assurance<BR>\n";
      print "<INPUT TYPE=RADIO NAME=department VALUE=other>Some Other Department<BR>\n";
      print "</TD><TD VALIGN=TOP>";
      print "<B>Choose the machine's purpose:</B><BR>";
      print "<INPUT TYPE=RADIO NAME=purpose CHECKED VALUE=production>Production Linux Server (non-virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=productionvm>Production Linux Server (virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=qadev>Non-Production Linux Server (non-virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=qadevvm>Non-Production Linux Server (virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=windows>Windows Host (non-virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=windowsvm>Windows Host (virtual)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=infrastructure>Infrastructure (switches, APCs, etc)<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=f5>F5 Service IP<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=nfs>NFS Service IP<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=dhcp>DHCP Address<BR>\n";
      print "<INPUT TYPE=RADIO NAME=purpose VALUE=other>Other<BR>\n";
      print "</TD></TR>";
      print "<TR><TD COLSPAN=2>Add any notes you would like here (optional):<BR><INPUT TYPE=TEXT SIZE=80 NAME=notes></TD></TR>";
      print "<TR><TD COLSPAN=2><INPUT TYPE=SUBMIT VALUE='Claim this IP'></TD></TR>";
      print "</FORM>\n";
      print "</TD></TR></TABLE>";
   } else {
      $notes=AddSlashes($_POST['notes']);
      $sql="UPDATE hosts SET Department='$_POST[department]', Owner='$_SERVER[REMOTE_USER]', Notes='$notes', Purpose='$_POST[purpose]' WHERE IP='$_POST[ip]'";
      mysql_query($sql) or die ("Unable to update ($sql)");
       print ($sql."<BR>\n");
		    
      print "<META HTTP-EQUIV=REFRESH CONTENT='0; URL=\"?low=$_GET[low]&high=$_GET[high]\"'>Updated.<BR><A HREF=\"?low=$_GET[low]&high=$_GET[high]\">Click here to return to the listing</A>";
   }
} else if ($_GET[action]=="release") {
   $sql="UPDATE hosts SET Department='', Owner='', Notes='', Purpose='' WHERE IP='$_GET[ip]'";
   mysql_query($sql) or die ("Unable to release IP ($sql)");
   print "<META HTTP-EQUIV=REFRESH CONTENT='0; URL=\"?low=$_GET[low]&high=$_GET[high]\"'>Updated.<BR><A HREF=$PHP_SELF>Click here to return to the listing</A>";
}
?>
