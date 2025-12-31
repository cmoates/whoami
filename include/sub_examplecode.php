<PRE>
<?php

include("subnet.php");

$IP=new IP;

$IP->dq_ip="207.69.180.24";
$IP->cidr="24";

$IP->DoTheMath();

function print_vars($obj) {
  $arr = get_object_vars($obj);
  while (list($prop, $val) = each($arr))
    echo "\t$prop = $val\n";
}

print_vars($IP);