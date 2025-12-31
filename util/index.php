<?php

//Include template.php
#include ("/var/www/lib/include/template.php");

//Instantiate template class
#$style_temp = new Template();

//Set variables used by template class
#include("config/template_vars.php");

//Display header
#$style_temp -> display_head();

// Include the whoami functions and classes
include("config/database.php");
include("include/subnet.php"); // The subnet class
include("config/admins.php"); // This admin list

// Determine which menu to present to the user, based on $_GET["action"], or, the main menu if nothing is set.
if(!isset($_GET["action"])){ // MAIN MENU
    $IP=new IP;
    print("<style type='text/css'>\n");
    print(".privateIP {background: #bfd;}");
    print(".laxIP {background: #bfb;}");
    print(".enaIP {background: #ffb;}");
    print(".hostingIP {background: #bbf;}");
    print(".blmIP {background: #8bf;}");
    print(".publicIP {background: #fbb;}");
    print("</style>\n");
    print("<table>\n");
    print("<tr><th>M</th><th>Subnet</th><th>Description</th></tr>");
    $res=mysql_query("select *, inet_aton(subnet) as network_address from subnets order by network_address asc");
    while($r=mysql_fetch_array($res)){
	$IP->dq_ip=$r["subnet"];
	$IP->cidr=$r["cidr"];
	$IP->DoTheMath();
	// Default IP space type.
	$ip_type = "publicIP";
	// Define the private RFC space, and color it blue if it's private
	$private_space = array("10.0.0.0/8", "172.16.0.0/12", "192.168.0.0/16");
	foreach($private_space as $subnet){
	    $IP2 = new IP;
	    list($IP2->dq_ip, $IP2->cidr) = explode("/", $subnet);
	    $IP2->DoTheMath();
	    if($r['network_address']>=$IP2->dec_network && $r['network_address']<=$IP2->dec_broadcast){
		$ip_type="privateIP";
	    }
	}
	// Recolor known internal spaces with their own unique colors
	$internal_space = array("laxIP"=>"10.0.32.0/19", "enaIP"=>"10.0.64.0/19", "hostingIP"=>"10.2.0.0/19", "blmIP"=>"10.4.0.0/19");
	foreach($internal_space as $class=>$subnet){
	    $IP2 = new IP;
	    list($IP2->dq_ip, $IP2->cidr) = explode("/", $subnet);
	    $IP2->DoTheMath();
	    if($r['network_address']>=$IP2->dec_network && $r['network_address']<=$IP2->dec_broadcast){
		$ip_type=$class;
	    }
	}
	print("<tr class='$ip_type'>\n");
	if($r["monitored"]){
	    print("  <TD>*</TD>\n");
	} else {
	    print("  <TD></TD>\n");
	}
	print("  <TD><A HREF=\"onenet.php?low=$IP->dec_network&high=$IP->dec_broadcast\">$r[subnet]/$r[cidr]</A></TD>\n");
	print("  <TD>$r[description]</TD>\n");
	if(isset($_SERVER["REMOTE_USER"]) && in_array($_SERVER["REMOTE_USER"], $admins)){
	    print("  <TD><A HREF=\"?subnet=$r[subnet]&action=edit\">Edit</A></TD>\n");
	    print("  <TD><A HREF=\"?subnet=$r[subnet]&action=delete&cidr=$r[cidr]\">Delete</A></TD>\n");
	}
	print("</TR>\n");
    }
    print("</TABLE>\n");
    if(isset($_SERVER["REMOTE_USER"]) && in_array($_SERVER["REMOTE_USER"], $admins)){
	print("<BR><BR><A HREF=?action=add>Add a new subnet</A>");
    }
} else if($_GET["action"]=="edit" && in_array($_SERVER['REMOTE_USER'], $admins)){ // EDIT DESCRIPTION OF A SUBNET
    if(isset($_POST['description'])){
	if(!isset($_POST['monitored'])) $_POST['monitored']=0;
	mysql_query("UPDATE subnets SET description=\"$_POST[description]\", monitored=$_POST[monitored] WHERE subnet=\"$_GET[subnet]\"");
	print("Your update has been executed. <A HREF=$_SERVER[PHP_SELF]>Return to index.</A>");
    } else {
	$res=mysql_query("SELECT * FROM subnets WHERE subnet=\"$_GET[subnet]\"");
	$r=mysql_fetch_assoc($res);
	print("<FORM METHOD=POST ACTION=\"?action=edit&subnet=$_GET[subnet]\">");
	print("$r[subnet]/$r[cidr] <INPUT TYPE=TEXT NAME=description VALUE=\"$r[description]\"><BR>\n");
	print("<INPUT TYPE=CHECKBOX NAME=monitored VALUE=1");
	if($r['monitored']==1){
	    print(" CHECKED");
	}
	print(">This subnet is monitored by WhoAmI<BR>\n");
	print("<INPUT TYPE=SUBMIT VALUE=\"Update Description\">");
	print "</FORM>";
    }
} else if($_GET["action"]=="delete" && in_array($_SERVER['REMOTE_USER'], $admins)){ // DELETE A SUBNET
    if(isset($_POST['confirm'])){
	mysql_query("DELETE FROM subnets WHERE subnet=\"$_GET[subnet]\"");
	// DELETE IPs FROM HOSTS TABLE
	$IP=new IP;
	$IP->dq_ip=$_GET['subnet'];
	$IP->cidr=$_GET['cidr'];
	$IP->DoTheMath();
	for($i=$IP->dec_network;$i<=$IP->dec_broadcast;$i++){
	    mysql_query("DELETE FROM hosts WHERE IPnum=$i") or die(mysql_error());
	}
	print("Your delete has been executed. <A HREF=$_SERVER[PHP_SELF]>Return to index.</A>");
    } else {
	print("Are you sure you want to delete this network?<BR>\n");
	print("<FORM METHOD=POST ACTION=\"?action=delete&subnet=$_GET[subnet]&cidr=$_GET[cidr]\">\n");
	print("<input type=hidden NAME='confirm' VALUE='1'>\n");
	print("<INPUT TYPE=SUBMIT VALUE=\"Delete $_GET[subnet]\"\n>");
	print("</FORM>\n");
    }
} else if($_GET["action"]=="add" && in_array($_SERVER["AUTHENTICATE_UID"], $admins)){ // ADD A SUBNET
    if(isset($_POST["description"])){
	$IP=new IP;
	$IP->dq_ip=$_POST["subnet"];
	$IP->cidr=$_POST["cidr"];
	$IP->DoTheMath();
	if($IP->dec_netmask!=0){ // Create the entries in the hosts table for each IP, and create the entry in subnets.
	    if(!isset($_POST['monitored'])) $_POST['monitored']=0;
	    mysql_query("INSERT INTO subnets (subnet, cidr, description, monitored) VALUES (\"$_POST[subnet]\", \"$_POST[cidr]\", \"".addslashes($_POST['description'])."\", $_POST[monitored])");
	    print("$_POST[monitored]<BR>");
	    // INSERT IPs INTO HOSTS TABLE
	    for($i=$IP->dec_network;$i<=$IP->dec_broadcast;$i++){
		mysql_query("INSERT INTO hosts (IP, IPnum) VALUES (\"".$IP->dectodq($i)."\", $i)");
	    }
	    print("Your add has been executed. <A HREF=$_SERVER[PHP_SELF]>Return to index.</A>");
	} else {
	    print("I'm sorry, those values don't appear to be valid.\n");
	}
    } else {
	print("<FORM METHOD=POST ACTION=\"?action=add\">\n");
	print("<INPUT TYPE=TEXT SIZE=15 NAME=subnet>/<INPUT TYPE=TEXT SIZE=2 NAME=cidr> subnet/cidr<BR>\n");
	print("<INPUT TYPE=TEXT NAME=description> description<BR>\n");
	print("<INPUT TYPE=CHECKBOX NAME=monitored VALUE=1>This subnet is monitored by WhoAmI<BR>\n");
	print("<INPUT TYPE=SUBMIT VALUE=\"Add This Subnet\">");
	print("</FORM>\n");
    }
} else { // NOT MAIN MENU, BUT NOT AN ADMIN. YELL AT THEM.
    print "You are not authorized to execute this ability. If you feel you are receiving this in error, please contact the maintainer.";
}


//Display footer
#$style_temp -> display_foot();

?>
