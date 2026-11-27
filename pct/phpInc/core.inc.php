<?php

	//==============================================================
	// File holder : Vicosys 2010-11-29
	//
	// PLEASE DO NOT TOUCH THIS FILE, NO TASK CONJUNCTION IS ALLOWED
	//
	//===============================================================


	$com_error_list = [];
	$com_message_list = [];

	function com_add_error($err_msg){
		global $com_error_list;

		if ($err_msg != "") {
			$com_error_list[] = $err_msg;
		}
	}//com_add_error()

	function com_add_message($msg){
		global $com_message_list;

		if ($msg != "") {
			$com_message_list[] = $msg;
		}
	}//com_add_message()

	function com_no_error(){
		global $com_error_list;

		if (count($com_error_list) > 0) {
			return false;
		}

		return true;
	}//com_no_error()

	function com_print_message(){
		global $com_message_list, $com_error_list;

		for ($i=0; $i<count($com_error_list); $i++) {
			echo "<span style='font-weight: bold; color: #FF0000'>" . $com_error_list[$i] . "</span><br>";
		}

		for ($i=0; $i<count($com_message_list); $i++) {
			echo "<span style='font-weight: bold; color: #0000FF'>" . $com_message_list[$i] . "</span><br>";
		}
	}

	# list query in array
	#
	# $sql: query_string
	#
	# return: $templist[$row][$column]=$value;

	function com_q($sql){
		global $insightDBConn;
		$result = mysqli_query($insightDBConn, $sql);

		if ($result === false) {
			echo $sql . "<br>";
			die(mysqli_error($insightDBConn));
		}

		//read result into array list
		$templist = [];
		while ($array = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
			$templist[] = $array;
		}

		return $templist;
	}//com_q()
	
	# list query in array
	#
	# $sql: query_string
	#
	# return: $templist[$row][$column]=$value;

	function com_q_0($sql){
		$result = mysql_query($sql);

		if ($result === false) {
			echo $sql . "<br>";
			die(mysql_error());
		}

		//read result into array list
		$templist = [];
		while ($array = mysql_fetch_array($result)) {
			$templist[] = $array;
		}

		return $templist;
	}//com_q_0()

	# execute insert / update
	#
	# $sql: query_string
	# $errmsg: store error message
	# $term_on_error: when error, terminate the program
	#
	# return: true on success, false otherwise
	function com_u($sql, &$errmsg, $term_of_error = true){
		global $insightDBConn;
		$errmsg = "";
		$result = mysqli_query($insightDBConn, $sql);
		
		if ($result === false) {
			$errmsg .= "Error: " .  mysqli_error($insightDBConn);
			if ($term_of_error) {
				die($errmsg);
			}
			return false;
		}
		return true;
	}//com_u()
	
	# execute insert / update
	#
	# $sql: query_string
	# $errmsg: store error message
	# $term_on_error: when error, terminate the program
	#
	# return: true on success, false otherwise
	function com_i($sql, &$errmsg, $term_of_error = true){
		global $insightDBConn;
		$errmsg = "";
		$result = mysqli_query($insightDBConn, $sql);

		if ($result === false) {
			$errmsg .= "Error: " .  mysqli_error($insightDBConn);
			if ($term_of_error) {
				die($errmsg);
			}
			return false;
		}else{
			$com_i_result = mysqli_insert_id($insightDBConn);
			return $com_i_result;
		}
		return true;
	}//com_i()
	
	# execute insert / update
	#
	# $sql: query_string
	# $errmsg: store error message
	# $term_on_error: when error, terminate the program
	#
	# return: true on success, false otherwise
	function com_u_0($sql, &$errmsg, $term_of_error = true){
		$errmsg = "";
		$result = mysql_query($sql);

		if ($result === false) {
			$errmsg .= "Error: " .  mysql_error();
			if ($term_of_error) {
				die($errmsg);
			}
			return false;
		}
		return true;
	}//com_u_0()

	function o_validateDate($date){
		$regex = "([0-9]{4})-([0-9]{1,2})-([0-9]{1,2})";
		if (ereg($regex, $date)) {
			$a = explode("-", $date);
			if ($a[0] < 1900) {
				return false;
			}
			return checkdate($a[1], $a[2], $a[0]);
		} else {
			return false;
		}
	}
	
	function validateDate($date){
		// e.g yyyy-mm-dd
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
			$year = $matches[1];
			$month = $matches[2];
			$day = $matches[3];
			//echo "$year, $month, $day<br>";
			if ($year < 1900) {
				return false;
			}else{
				return checkdate( $month, $day, $year );
			}
			
		} else {
			return false;
		}
	}
	
	function validateDecimal($string){
		$regex = "([0-9].[0-9]|[0-9])";
		if (ereg($regex, $string)) {
			return true;
		} else {
			return false;
		}
	}

	function requireGroups(){
		global $PHP_AUTH_USER;
		
		if ($PHP_AUTH_USER == "") {
			return false;
		}
		
		if (func_num_args() == 0) {
			return false;
		}
		
		$args = func_get_args();
		for ($i=0; $i<count($args); $i++) {
			$args[$i] = "'" . $args[$i] . "'";
		}
		
		$sql  = "SELECT A.LoginName ";
		$sql .= " FROM tblStaffInfo A ";
		$sql .= " LEFT JOIN tblStaffGps B ON A.LoginName = B.LoginName ";
		$sql .= " WHERE B.GroupID IN (" . join(",", $args) . ") ";
		$sql .= " AND A.LoginName = '" . $PHP_AUTH_USER . "' ";
		$list = com_q($sql);
		
		if (count($list) > 0) {
			return true;
		}
		return false;
	}
