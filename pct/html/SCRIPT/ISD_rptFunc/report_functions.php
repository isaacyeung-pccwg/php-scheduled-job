<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Lung 20200317
=======================================================================================================

 */

function get_rpt_id($rpt_cd)
{
	global $insightDBConn;

	$rpt_id = 0;
	$SQL_ACL_Rpt = "
			Select CodeValue
			from tblGenericCode
			where CodeType = 'RptMaster' and CodeCat = '$rpt_cd' and ActiveFlag = '1'
		";
	$a_row = mysqli_query($insightDBConn, $SQL_ACL_Rpt);
	$num_rows = mysqli_num_rows($a_row);
	if ($num_rows) {
		$a_res = mysqli_fetch_object($a_row);
		$rpt_id = $a_res->CodeValue;
	}
	return $rpt_id;
}

function Upd_Jobs_Result($jobname, $rpt_start_dt, $php_name)
{
	global $insightDBConn;
	global $msg_body, $msg_body_array;
	$lf = "\r\n";
	if ($jobname) {
		$s_sql = "
				select id from tblScheduleJobs where jobname = '$jobname' limit 1
			";

		$s_row = mysqli_query($insightDBConn, $s_sql);
		$num_rows = mysqli_num_rows($s_row);
		if ($num_rows) {
			$row = mysqli_fetch_object($s_row);

			$jobid = $row->id;

			//$m_starttime = now();
			$m_endtime = gmdate("Y-m-d H:i:s", time() + 8 * 3600);
			$m_createdate = gmdate("Y-m-d H:i:s", time() + 8 * 3600);
			$m_lastupdatedate = gmdate("Y-m-d H:i:s", time() + 8 * 3600);
			$m_status = 1;
			$m_results = "COMPLETE";

			$sql_i = "
					INSERT INTO tblJobsResults (
						jobid, starttime, endtime, status, results,
						createdate, createby, lastupdatedate, lastupdateby
					) VALUES (
						$jobid, '$rpt_start_dt', '$m_endtime', $m_status, '$m_results',
						'$m_createdate', 'SYSTEM', '$m_lastupdatedate', 'SYSTEM'
					)
				";

			$a_row = mysqli_query($insightDBConn, $sql_i);

			//echo "$sql_i";
			if ($a_row) {
				// Echo "Success";
				// House keep 100 day START
				// =========================================
				$d_sql = "
						Delete
						from tblJobsResults
						where jobid = '$jobid' and datediff( now(), createdate) >= 100
					";
				$out_str = "********************************************************************$lf";
				$hk_row = mysqli_query($insightDBConn, $d_sql);
				// =========================================
				// House keep END
				if ($hk_row) {
					$out_str .= "tblJobsResults updated$lf";
				} else {
					$out_str .= "tblJobsResults updated failed$lf";
				}
			}
		} else {
			// $a_row = mysqli_query($insightDBConn, $sql_i);
			// weekly base
			// executionSuccessTo = executionFailedTo = resultTo = "N"
			// $php_script_name = realpath(__FILE__);
			$php_script_name = $php_name;
			$out_str = "********************************************************************$lf";
			$out_str .= "
					INSERT INTO tblScheduleJobs (
						`system` ,module,`type`,jobname,tool,callpath,frequency,executionSuccessTo,executionFailedTo,resultTo,createdate,createby,lastupdatedate,lastupdateby
					) VALUES (
						'INSIGHT','ISD','REPORT','$jobname','PHP','$php_script_name','16 1 * * *','N','N','N',now(),'created_by',now(),'created_by')
				";
			$out_str .= "$lf";
		}
		$out_str .= "********************************************************************$lf";
		upd_msg_body($out_str);
	}

	return;
}

function updReport($p1, $p2, $p3, $groupID)
{
	global $_production;
	global $insightDBConn, $insightDBConn_01;
	//echo getfdate("d","+30","U")."<br>";
	global $msg_body, $msg_body_array;

	$lf = "\r\n";

	$rptDesc = getfdate("d", "-1", "S");
	$ExpiryD = getfdate("d", "+30", "U");
	//echo $p1." -- ../../ReportCenter/files/$p2<br>";
	$tarfileym = "../../ReportCenter/files/$p2";
	//$tarfileymd = "../../ReportCenter/files/$p3";

	$tarfileymd = report_center_path . "/files/$p3";

	$out_str = "Report ID = $groupID$lf";

	if (is_file($tarfileymd)) {
		//echo "Delete file<br>";
		unlink($tarfileymd);
		$out_str .= "unlink file $tarfileymd";
	} else {
		$out_str .= "Check Ok, destination file does not exist";
	}
	upd_msg_body($out_str);

	//$sql_q = "select * from tblReportFile where ReportID = '$val_0' and Description = '$rptDesc'";
	$sql_q = "select * from tblReportFile where ReportID = '$groupID' and Description = '$rptDesc'";
	// evo-dev.pccwglobal.com/ReportCenter/files/Log/ACL_Report_20120724.csv
	$sql_u = "Update tblReportFile set FileName = 'files/$p3', ExpiryDate = '$ExpiryD' where ReportID = '$groupID' and Description = '$rptDesc'";
	$sql_i = "Insert into tblReportFile(ReportID,FileName,Description,ExpiryDate) values ('$groupID','files/$p3','$rptDesc','$ExpiryD')";

	if (!is_file($tarfileymd)) {
		$out_str = "Copy file $lf from $p1 $lf to $tarfileymd";
		upd_msg_body($out_str);
		if (copy("$p1", $tarfileymd)) {
			//echo $sql_i."<br>";
			$a_row1 = mysqli_query($insightDBConn_01, $sql_q);
			$num_rows1 = mysqli_num_rows($a_row1);
			if ($num_rows1) {
				$a_row = mysqli_query($insightDBConn_01, $sql_u);
				if ($a_row) {
					$out_str = "$sql_u$lf";
				} else {
					$out_str = mysqli_error($insightDBConn_01) . "$lf";
				}

				//mysqli_free_result($a_row);
			} else {
				$a_row = mysqli_query($insightDBConn_01, $sql_i);
				if ($a_row) {
					$out_str = "$sql_i$lf";
				} else {
					$out_str = mysqli_error($insightDBConn_01) . "$lf";
				}
			}

			//echo "<br>";
			//if ($_production){}
			unlink($p1);
			$out_str .= "File copied, unlink tmp file $p1";
		} else {
			$out_str = "Copy failure ... $lf";
		}
		upd_msg_body($out_str);
		//echo "Completed<br>";
	}
	return;
}

/*
 ************************************
 * getfdate
 * $type     : d/w/m - day/week/month
 * $duration : -/+ - day difference
 * $format   : S/U
 *             S = 15 September 2012
 *             U = 2012-09-15
 ***********************************
 */

function getfdate($type, $duration, $format)
{
	$date = date("Y-m-d"); // current date
	$up1 = strtoupper($type);
	switch ($up1) {
		case "D":
			$date1 = strtotime(date("Y-m-d", strtotime($date)) . " $duration day");
			break;
		case "W":
			$date1 = strtotime(date("Y-m-d", strtotime($date)) . " $duration week");
			break;
		case "M":
			$date1 = strtotime(date("Y-m-d", strtotime($date)) . " $duration month");
			break;
	}

	$date6 = getdate($date1);
	if ($format == "U") {
		$retu_dt = $date6["year"] . "-" . $date6["mon"] . "-" . $date6["mday"];
	} else {
		$retu_dt = str_pad($date6["mday"], 2, "0", STR_PAD_LEFT) . " " . $date6["month"] . " " . $date6["year"];
	}
	return $retu_dt;
}

function show_path_info($the_cfg_name)
{
	/*
	echo "B";
	echo "DOCUMENT_ROOT == " . $_SERVER["DOCUMENT_ROOT"];echo "<br>";
	for ( $i = 1; $i<6; $i++){
	$path = dirname(__FILE__, $i);
	$dirs = array();
	// directory handle
	$dir = dir($path);

	$cfg_file = "$path/phpInc/$the_cfg_name";
	echo "$i :: $path";echo "<br>";
	if (file_exists($cfg_file)){
	echo "config file here :: $cfg_file<br>";
	}else{
	echo "config file $cfg_file does not exist<br>";
	}

	while (false !== ($entry = $dir->read())) {
	if ($entry != '.' && $entry != '..') {
	if (is_dir($path . '/' .$entry)) {
	$dirs[] = $entry;
	}
	}
	}

	echo "<pre>"; print_r($dirs);
	echo "<br>";
	}
	 */
	return;
}
