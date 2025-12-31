<?php

// | $style - Location of the style sheet to be specified in the header   |
// | $width - Width of the page                                           |
// | $icon - Location of graphic that appears on far left of header       |
// | $icon_alt - Alt text for the icon                                    |
// | $icon_url - Clicking on the icon will load this URL                  |
// | $title - Text that will appear as a graphic to the right of the icon |
// | $title_url - Clicking on the title graphic will load this URL        |
// | $logo - Location of graphic that will appear on the far right of the |
// |      header                                                          |
// | $logo_alt - Alt text for the logo                                    |
// | $logo_url - Clicking on the logo will load this URL                  |
// | $breadcrumb - The breadcrumb trail will stop at the file's directory |
// |      by default.  If you'd like the file name to also be listed, set |
// |      this to file                                                    |
// | $maintainer - The name of the maintainer of the file                 |
// | $maintainer_url - Clicking on the maintainer's name will load this   |
// |      URL                                                             |
// |                                                                      |
// | The following accessor functions are provided to set these           |
// | variables:                                                           |
// |                                                                      |
// | SetStyle()                                                           |
// | SetWidth()                                                           |
// | SetIcon()                                                            |
// | SetIconAlt()                                                         |
// | SetIconURL()                                                         |
// | SetTitle()                                                           |
// | SetTitleURL()                                                        |
// | SetLogo()                                                            |
// | SetLogoAlt()                                                         |
// | SetLogoURL()                                                         |
// | SetBreadcrumb()                                                      |
// | SetMaintainer()                                                      |
// | SetMaintainerURL()                                                   |

//Include "View Source" button & template.php
include ("/var/www/lib/include/view_source.php");
include ("/var/www/lib/include/template.php");

//if ($view_source)
//{
//  view_source();
//  die;
//}

//Instantiate template class
$style_temp = new Template();

//Set variables used by template class
//$style_temp -> SetIcon ("");
$style_temp -> SetIconAlt ("php image");
$style_temp -> SetTitle ("Who Am I?");
$style_temp -> SetLogoURL ("/whoami2/");
$style_temp -> SetMaintainer ("Maintainer Name");
$style_temp -> SetMaintainerURL ("mailto:person@email.com");

//Display header
$style_temp -> display_head();

// MAIN BODY

include("config/database.php");

$sql="SELECT * FROM subnets";
$res=mysql_query($sql);
while($r=mysql_fetch_array($res)){
    print("$r[subnet]/$r[cidr]: $r[description]<BR>\n");
}

// END MAIN BODY

//Display footer
$style_temp -> display_foot();

?>
