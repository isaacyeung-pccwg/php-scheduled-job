<?php
// added by alvin, 2019-May-21
include_once(getenv("INSIGHT_CONFIG"));
// end added by alvin, 2019-May-21

# $PHP_AUTH_USER="hmcnew";

function getLinks($evouser)
{
	// added by alvin, 2019-May-21
	global $insightDBLink;
	global $insight_lib_url;
	// end added by alvin, 2019-May-21
	
	$stdattr="BGCOLOR, '#2D94F9', FGCOLOR, '#F6F7F9', BORDER, 2, STICKY, CAPTION, 'Operational Support', CLOSECOLOR, '#FFFFFF', 0, 0, 0, 200";
	$query = "SELECT * FROM tblOSSMappings WHERE evousername='$evouser' ORDER BY 'system'";
	// modified by alvin, 2019-May-21
    //    $glres = mysql_query($query);
	//$links = "";
	//while ( $row = mysql_fetch_assoc($glres) )
	$links = "";
	$result = mysqli_query($insightDBLink, $query);
	while ($row = mysqli_fetch_assoc($result))
	// end modified by alvin, 2019-May-21
	{
		switch ($row[system])
		{
			case "ccb":
				print ("
					<form name=\"ccb\" action=\"http://ccb.btnaccess.com/gui/index.php\" method=\"post\">
						<input type=\"hidden\" name=\"userid\" value=\"$row[username]\">
						<input type=\"hidden\" name=\"password\" value=\"$row[password]\">
					</form>
				");
				$links .= "<font size=1 color=\\'red\\'><a href=\\'javascript:document.ccb.submit()\\'>CCB</a></font><br>";
				break;
			case "peering":
				print ("
					<form name=\"peering\" action=\"http://peering.btnaccess.com/peering/jspLoginCheck.jsp\" method=\"post\">
						<input type=\"hidden\" name=\"login\" value=\"$row[username]\">
						<input type=\"hidden\" name=\"passwd\" value=\"$row[password]\">
					</form>
				");
				$links .= "<font size=1 color=\\'red\\'><a href=\\'javascript:document.peering.submit()\\'>Peering</a></font><br>";
				break;
			case "prov":
				//modified by karen 2004-08-27
				//$links .= "<font size=1 color=\\'red\\'><a href=\\'http://$row[username]:$row[password]@lithium.cais.net/\\'>Provisioning DB</a></font><br>";
				
				$links .= "<font size=1 color=\\'red\\'><a href=\\'http://lithium.cais.net/\\'>Provisioning DB</a></font><br>";
				
				break;
			case "tt":
				print ("
					<form name=\"tt\" action=\"http://squirtle.systems.cais.net/helpdesk/index.php\" method=\"post\">
						<input type=\"hidden\" name=\"user\" value=\"$row[username]\">
						<input type=\"hidden\" name=\"password\" value=\"$row[password]\">
						<input type=\"hidden\" name=\"login\" value=\"Submit\">
					</form>
				");
				$links .= "<font size=1 color=\\'red\\'><a href=\\'javascript:document.tt.submit()\\'>Trouble Ticketing</a></font><br>";
				break;
			case "webdb":
				print ("
					<form name=\"webdb\" action=\"https://webdb.cais.net/login.php3\" method=\"post\">
						<input type=\"hidden\" name=\"UNAME\" value=\"$row[username]\">
						<input type=\"hidden\" name=\"PWORD\" value=\"$row[password]\">
						<input type=\"hidden\" name=\"url\" value=\"index.php3\">
					</form>
				");
				$links .= "<font size=1 color=\\'red\\'><a href=\\'javascript:document.webdb.submit()\\'>WebDB</a></font><br>";
				break;
			default:
				break;
		}
	}
	$links .= "<font size=1 color=\\'red\\'><a href=\\'http://bigbro:bb321@overlord.cais.net/bb/\\' target=\\'new\\'>Big Brother</a></font><br>";
	$links .= "<font size=1 color=\\'red\\'><a href=\\'http://nmis:nmis321@ivy.cais.net/cgi-nmis/nmiscgi.pl\\' target=\\'new\\'>NMIS</a></font><br>";
	$retstring = "<font size=1>[ <a href=\"#\" onclick=\"return overlib('";
	$retstring .= $links;
	$retstring .= "', ";
	$retstring .= $stdattr;
	// modified by alvin, 2019-May-21
	//$retstring .=");\">Operational Support</a> ]</font> <img src=\"/Lib/arrow.gif\" border=0 valign=\"top\" align=\"absmiddle\">";
	$retstring .=");\">Operational Support</a> ]</font> <img src=\"" . $insight_lib_url . "/arrow.gif\" border=0 valign=\"top\" align=\"absmiddle\">";
	// end modified by alvin, 2019-May-21
	return $retstring;
}


