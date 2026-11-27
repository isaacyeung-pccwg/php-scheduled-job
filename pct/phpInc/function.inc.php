<?php
	
	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20180518
		=======================================================================================================
	*/

	
	function readDate($inputdate){
		$Ary_D = explode("-", $inputdate);
		$Date_Y = $Ary_D[0];
		$Date_M = $Ary_D[1];
		$Date_D = $Ary_D[2];
		
		$tmp_date = mktime(0,0,0,$Date_M,$Date_D,$Date_Y);
		return date("d-M-Y", $tmp_date);
	}


	function getGatherDate_2($dataName, $setDefault='') {
		$year  = $_POST[$dataName.'_year'];
		$month = $_POST[$dataName.'_month'];
		$day   = $_POST[$dataName.'_day'];

		if($setDefault=='Y') {
			if($year=='')  { $year  = date('Y');}
            if($month=='') { $month = date('m');}
            if($day=='')   { $day   = date('d');}
        }
		if($year=='' || $month == '' || $day=='' ) {
			return "NULL";
		}
		return $year."-".$month."-".$day;
	}


	function unichr($dec) {
		if ($dec < 128) {
			$utf = chr($dec);
		} else if ($dec < 2048) {
			$utf = chr(192 + (($dec - ($dec % 64)) / 64));
			$utf .= chr(128 + ($dec % 64));
		} else {
			$utf = chr(224 + (($dec - ($dec % 4096)) / 4096));
			$utf .= chr(128 + ((($dec % 4096) - ($dec % 64)) / 64));
			$utf .= chr(128 + ($dec % 64));
		}
		return $utf;
	}

	
	function href_index() {
		global $insight_root;
		echo "
		<img name='hrefindex' src='" . $insight_root . "/Btn/href-index.gif' width='210' height='47' border='0' usemap='#m_href-index'>
		<map name='m_href-index'>
		<area shape='rect' coords='190,30,200,40' href='#Z' >
		<area shape='rect' coords='175,30,185,40' href='#Y' >
		<area shape='rect' coords='160,30,170,40' href='#X' >
		<area shape='rect' coords='145,30,155,40' href='#W' >
		<area shape='rect' coords='130,30,140,40' href='#V' >
		<area shape='rect' coords='115,30,125,40' href='#U' >
		<area shape='rect' coords='100,30,110,40' href='#T' >
		<area shape='rect' coords='85,30,95,40' href='#S' >
		<area shape='rect' coords='70,30,80,40' href='#R' >
		<area shape='rect' coords='55,30,65,40' href='#Q' >
		<area shape='rect' coords='40,30,50,40' href='#P' >
		<area shape='rect' coords='25,30,35,40' href='#O' >
		<area shape='rect' coords='10,30,20,40' href='#N' >
		<area shape='rect' coords='190,15,200,25' href='#M' >
		<area shape='rect' coords='175,15,185,25' href='#L' >
		<area shape='rect' coords='160,15,170,25' href='#K' >
		<area shape='rect' coords='145,15,155,25' href='#J' >
		<area shape='rect' coords='130,15,140,25' href='#I' >
		<area shape='rect' coords='115,15,125,25' href='#H' >
		<area shape='rect' coords='100,15,110,25' href='#G' >
		<area shape='rect' coords='85,15,95,25' href='#F' >
		<area shape='rect' coords='70,15,80,25' href='#E' >
		<area shape='rect' coords='55,15,65,25' href='#D' >
		<area shape='rect' coords='40,15,50,25' href='#C' >
		<area shape='rect' coords='25,15,35,25' href='#B' >
		<area shape='rect' coords='10,15,20,25' href='#A' >
		</map>
		";
	}


	function LvSplitDate($str) {
		$str=trim($str);		//e.g. 14-Feb-2001 (PM)
		
		$first = strpos($str, '-');
		$second = strrpos($str, '-');
		
		$start = strpos($str, '(') + 1;
		$len = strpos($str, ')') - $start;
			
		$SplitDate[day] = substr($str, 0, $first);		//e.g. 14
		$SplitDate[month] = substr($str, $first+1, $second-$first-1);		//e.g. Feb
		$SplitDate[year] = trim(substr($str, $second+1, 4));		//e.g. 2001
		$SplitDate[daytime] = substr($str, $start, $len);		//e.g. PM
		
		return $SplitDate;
	}

	function popDateImg($TextBoxObj) {
		// * modified by Bun on 12 Nov 2018, change to relateive path referencing the final deployment structure
		echo "
		<img src='../html/images/popdate.gif' onClick='getCalendarFor($TextBoxObj);' class='hand' align='absmiddle'>
		";
	}


	function Index_Query($SelectQ, $FromQ, $JoinQ, $WhereQ, $OrderQ, $Tbl_Item, $SortBy){
		// get refno, creator, req date, no of day, leave type and status from db

		global $PHP_AUTH_USER;


		$SQL = "SELECT ";

		if(sizeof($SelectQ)>1){
			for($i=0;$i<sizeof($SelectQ)-1;$i++)
			$SQL .= $SelectQ[$i] . ", ";
		}
		$SQL .= $SelectQ[sizeof($SelectQ)-1]." FROM ".$FromQ." ";

		for($k=0;$k<sizeof($JoinQ);$k++)
		$SQL .= "LEFT JOIN " . $JoinQ[$k] . " ";
		$SQL .= " WHERE ";

		if(sizeof($WhereQ)>1){
			for($j=0;$j<sizeof($WhereQ)-1;$j++)
			$SQL .= $WhereQ[$j] . " AND ";
		}    
		$SQL .= $WhereQ[sizeof($WhereQ)-1]." ".$OrderQ;

		//echo $SQL;

		$result = mysqli_query($insightDBConn, $SQL);
		while($row = mysqli_fetch_object($result)){
			$Array[$row->$SortBy][ID][] = $row->ID;
			for($m=0;$m<sizeof($Tbl_Item);$m++){
				$Array[$row->$SortBy][$Tbl_Item[$m]][] = $row->$Tbl_Item[$m];
			}
		}

		return $Array;
	} 

	function Specific_Query ($SelectQ, $FromQ, $JoinQ, $WhereQ, $ShowItem){
		global $insightDBConn;
		global $PHP_AUTH_USER;

		$SQL = "SELECT ";

		if(sizeof($SelectQ)>1){
			for($i=0;$i<sizeof($SelectQ)-1;$i++)
			$SQL .= $SelectQ[$i] . ", ";
		}  
		$SQL .= $SelectQ[sizeof($SelectQ)-1] . " FROM " . $FromQ . " ";

		for($k=0;$k<sizeof($JoinQ);$k++)
			$SQL .= "LEFT JOIN ".$JoinQ[$k] . " ";
		$SQL .= " WHERE ";

		if(sizeof($WhereQ)>1){
			for($j=0;$j<sizeof($WhereQ)-1;$j++)
				$SQL .= $WhereQ[$j] . " AND ";
		}    
		$SQL .= $WhereQ[sizeof($WhereQ)-1];

		$result = mysqli_query($insightDBConn, $SQL); 
		$creatrow = mysqli_fetch_object($result);

		for($i=0;$i<sizeof($ShowItem);$i++){
			$Array[$ShowItem[$i]] = $creatrow->$ShowItem[$i];
		}

		return $Array;
	}


	function Common_Query($SelectQ, $FromQ, $JoinQ, $WhereQ, $Tbl_Item, $OrderQ){
		global $insightDBConn;
		// get refno, creator, req date, no of day, leave type and status from db

		global $PHP_AUTH_USER;


		$SQL = "SELECT ";

		if(sizeof($SelectQ)>1){
			for($i=0;$i<sizeof($SelectQ)-1;$i++)
			$SQL .= $SelectQ[$i].", ";
		}  
		$SQL .= $SelectQ[sizeof($SelectQ)-1] . " FROM " . $FromQ . " ";

		for($k=0;$k<sizeof($JoinQ);$k++)
			$SQL .= "LEFT JOIN " . $JoinQ[$k] . " ";

		if(sizeof($WhereQ)){
			$SQL .= " WHERE ";

			if(sizeof($WhereQ) > 1){
				for($j=0;$j<sizeof($WhereQ)-1;$j++)
					$SQL .= $WhereQ[$j] . " AND ";
			}    
			$SQL .= $WhereQ[sizeof($WhereQ)-1];
		}
		$SQL .= $OrderQ;


		$result = mysqli_query($insightDBConn, $SQL); 
		while($row = mysqli_fetch_object($result)){
			for($m=0;$m<sizeof($Tbl_Item);$m++){
				$Array[$Tbl_Item[$m]][] = $row->$Tbl_Item[$m];
			}
		}

		return $Array;
	} 


	function easycrypt($password) //encryption for ".htpasswd"
	{
		global $insightDBConn;
		srand(date('s'));
		while($i<2){
			$String.=chr((mt_rand()%26)+97);
			$i++;
		}
		return crypt($password,$String);
	}
	

	function mod($divisor,$number) { 
		return ($number - ((floor($number/$divisor)) * $divisor)); 
	}


	function ChkLogin($username, $password){
		//#36512			-- begin --
		global $LDAP_HOST;				
		global $LDAP_BASE_DN;			
		
		$dn = "uid=" . $username . ",ou=People," . $LDAP_BASE_DN;			
		$ls = ldap_connect($LDAP_HOST, "389");								
		ldap_set_option($ls, LDAP_OPT_PROTOCOL_VERSION, 3);		
		
		if (ldap_bind($ls, $dn, $password)) {
			return 1;
		} else {
			return 0;
		}
	}


	function Update_AuditLog($tablename,$primary_key_name,$primary_key_value)
	{
		global $insightDBConn;
		global $PHP_AUTH_USER;
		$currdatetime = date("Y-m-d H:i:s");
		//echo "<br>-$tablename,$primary_key_name,$primary_key_value-$PHP_AUTH_USER-$currdatetime";
		//now create a string of field names of this table

		$str_fieldname = $primary_key_name; //this string will always contain first field name as the name of the primary key field - like LoginName or ID etc.

		$str_fieldname_log = 'XactionID'; //this string will always contain first field name as XactionID

		$sql = "select * from $tablename where $primary_key_name = '$primary_key_value'";
		//echo "<br>hi1-$sql1<br>";
		$qry = mysqli_query($insightDBConn, $sql);
		$numfields = mysqli_num_fields($qry);

		for($i=0;$i<$numfields;$i++){  
			if($primary_key_name != mysqli_field_name($qry,$i)){
				$str_fieldname .= ",".mysqli_field_name($qry,$i);
				$str_fieldname_log .= ",".mysqli_field_name($qry,$i);
			}
		}

		$sql = "select $str_fieldname from $tablename where $primary_key_name = '$primary_key_value'";
		//echo "<br>2-".$sql."<br>"; //this string will ALWAYS contain VALUE of first field as the primary field value of the table and then other fields.

		$qry = mysqli_query($insightDBConn, $sql);
		$arr = mysqli_fetch_array($qry);

		for($i=0;$i<$numfields;$i++){
			$arr[$i] = str_replace("'","\'", $arr[$i]);
			$arr[$i] = str_replace('"','\"', $arr[$i]);

			$str_fieldvalue .= ",'".$arr[$i]."' ";
		}


		$str_fieldvalue = substr($str_fieldvalue,1);
		//echo "<br>".$str_fieldvalue;


		//now insert a record in log table 
		$sql = "insert into ".$tablename."_AuditLog($str_fieldname_log) values($str_fieldvalue)";
		//echo "<br>hi3-$sql<br>";
		if(!mysqli_query($insightDBConn, $sql))
		$error_msg = mysqli_error($insightDBConn);

		if($error_msg){
			echo "<br>$error_msg<br>";
			return false;
		}else return true;

	}//end of function

	function Update_AuditLog2($tablename,$GroupID) //for tblStaffGps
	{
		global $insightDBConn;
		global $PHP_AUTH_USER;
		$currdatetime = date("Y-m-d H:i:s");

		$sql = "select * from $tablename where GroupID = '$GroupID'";
		$qry = mysqli_query($insightDBConn, $sql);
		$numfields = mysqli_num_fields($qry);

		$str_fieldname="";
		for($i=0;$i<$numfields;$i++)
			$str_fieldname .= ",".mysqli_field_name($qry,$i);

		$str_fieldname = substr($str_fieldname,1);

		$sql = "select count(*) from $tablename"."_AuditLog where GroupID  ='$GroupID'";
		$qry = mysqli_query($insightDBConn, $sql);
		$arr = mysqli_fetch_array($qry);
		if($arr[0]>0){
			$sql = "delete from $tablename"."_AuditLog where GroupID = '$GroupID'";
			$qry = mysqli_query($insightDBConn, $sql);
			if(!$qry)
			$error_msg = "<br>could not delete from $tablename"."_AuditLog -".mysqli_error($insightDBConn);
		}//end of $arr[0]

		$sql = "select * from $tablename where GroupID = '$GroupID'";
		$qry = mysqli_query($insightDBConn, $sql);
		while($arr = mysqli_fetch_array($qry)){
			$str_fieldvalue = "";
			for($i=0;$i<$numfields;$i++){
				$arr[$i] = str_replace("'","\'", $arr[$i]);
				$arr[$i] = str_replace('"','\"', $arr[$i]);

				$str_fieldvalue .= ",'".$arr[$i]."' "; 
			}

			$str_fieldvalue = substr($str_fieldvalue,1);
			$sql2 = "insert into $tablename"."_AuditLog($str_fieldname) values($str_fieldvalue)";
			if(!mysqli_query($insightDBConn, $sql2))
			$error_msg = "<br>could not insert into $tablename_"."AuditLog ".mysqli_error($insightDBConn);
		}

		if($error_msg){
			echo "<br>$error_msg<br>";
			return false;
		}else return true;

	}//end of function 2

	function Update_AuditLog3($tablename) //for table tblSR_MA_SO
	{
		global $insightDBConn;
		global $PHP_AUTH_USER;
		$currdatetime=date("Y-m-d H:i:s");

		$sql = "select max(ID) from $tablename";
		$qry = mysqli_query($insightDBConn, $sql);
		$arr = mysqli_fetch_array($qry);
		$maxid = $arr[0];

		$sql = "select * from $tablename where ID = '$maxid'";
		$qry = mysqli_query($insightDBConn, $sql);
		$numfields = mysqli_num_fields($qry);
	 
		$str_fieldname = "";
		for($i=0;$i<$numfields;$i++)
			$str_fieldname .= "," . mysqli_field_name($qry,$i);

		$str_fieldname = substr($str_fieldname,1);
		
		$sql = "delete from $tablename"."_AuditLog";
		$qry = mysqli_query($insightDBConn, $sql);
		if(!$qry)
			$error_msg = "<br>could not delete from $tablename"."_AuditLog -".mysqli_error($insightDBConn);
		

		$sql = "select * from $tablename ";
		$qry = mysqli_query($insightDBConn, $sql);
		while($arr=mysqli_fetch_array($qry)){
			$str_fieldvalue = "";
			for($i=0;$i<$numfields;$i++){ 
				$arr[$i] = str_replace("'","\'", $arr[$i]);
				$arr[$i] = str_replace('"','\"', $arr[$i]);

				$str_fieldvalue .= ",'".$arr[$i]."' ";
			}

			$str_fieldvalue = substr($str_fieldvalue,1);
			$sql2 = "insert into $tablename"."_AuditLog($str_fieldname) values($str_fieldvalue)";
			if(!mysqli_query($insightDBConn, $sql2))
				$error_msg = "<br>could not insert into $tablename_"."AuditLog ".mysqli_error($insightDBConn);
		}
		
		if($error_msg){
			echo "<br>$error_msg<br>";
			return false;
		}else return true;
		
	}//end of function 3


	function getFileNameFromFullPath($fullPathFileName) {
		if(strrpos($fullPathFileName, '/')) {
			return substr($fullPathFileName, strrpos($fullPathFileName, "/")+1);
		} else {
			return $fullPathFileName;
		}
	}


	include_once('classes/load.php');

/* Jan 25, 2019 Added by Joseph mysqli_field_name to to fix mysql_field_name function. This function was deprecated in PHP 5.5.0, and it was removed in PHP 7.0.0. */
function mysqli_field_name($result, $field_offset)
{
    $properties = mysqli_fetch_field_direct($result, $field_offset);
    return is_object($properties) ? $properties->name : false;
}

// added by Alvin Leung, 2018-08-29 #51022
function cleanQuery($string) {
	global $insightDBConn;
	// prevents duplicate backslashes
	$string = stripslashes($string);

	$string = mysqli_real_escape_string($insightDBConn, $string);
	return $string;
}

// added by alvin, 2019-Jun-20 #54877
function getPwdMinLength() {
	global $insightDBConn;
	$SQL = "SELECT SYS_CONFIG_VALUE 
				FROM SYS_CONFIG 
				WHERE SYS_CONFIG_KEY = 'PASSWORD_MINLENGTH'
				AND STATE = 'ACTIVE'";
	$res = mysqli_query($insightDBConn, $SQL);
	if($row = mysqli_fetch_object($res)){
		return $row->SYS_CONFIG_VALUE;
	}else {
		return FALSE;
	}
}
// end added by alvin, 2019-Jun-20 #54877
