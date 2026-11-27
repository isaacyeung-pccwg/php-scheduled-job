<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20200310
		=======================================================================================================
		
		
	*/
	
	/*
		***********************************************************
		*  Purpose		: Update Report
		*  Owner  		: Johnny Tam
		*  Create Date : 2012-10-08
		*  IT Request  : 
		***********************************************************
	*/
	
	//include_once('../../phpInc/config.inc.php');
	
	function updReport($p1,$p2,$p3,$groupID){
		
		global $_production;
		global $insightDBConn;
		//global $report_center_path;
		global $msg_body, $msg_body_array;
		
		//echo getfdate("d","+30","U")."<br>";
		
		$lf = "\r\n";
		
		$rptDesc = getfdate("d","-1","S");
		$ExpiryD = getfdate("d","+30","U");
		//echo $p1." -- ../../ReportCenter/files/$p2<br>";
		$tarfileym = "../../ReportCenter/files/$p2";
		//$tarfileymd = "../../ReportCenter/files/$p3";
		
		
		$tarfileymd = report_center_path . "/files/$p3";
		//$tarfileymd = report_center_path . "/files/$p3";
		
		
		if (is_file($tarfileymd)){
			//echo "Delete file<br>";
			unlink($tarfileymd);
			$out_str = "unlink file $tarfileymd";
		}else{
			$out_str = "Check Ok, destination file does not exist";
		}
		upd_msg_body($out_str);
		
		//$sql_q = "select * from tblReportFile where ReportID = '$val_0' and Description = '$rptDesc'";
		$sql_q = "select * from tblReportFile where ReportID = '$groupID' and Description = '$rptDesc'";
		// evo-dev.pccwglobal.com/ReportCenter/files/Log/ACL_Report_20120724.csv
		$sql_u = "Update tblReportFile set FileName = 'files/$p3', ExpiryDate = '$ExpiryD' where ReportID = '$groupID' and Description = '$rptDesc'";
		$sql_i = "Insert into tblReportFile(ReportID,FileName,Description,ExpiryDate) values ('$groupID','files/$p3','$rptDesc','$ExpiryD')";
		
		if (!is_file($tarfileymd)){
			$out_str = "Copy file $lf from $p1 $lf to $tarfileymd";
			upd_msg_body($out_str);
			if(copy("$p1",$tarfileymd)){
				//echo $sql_i."<br>";
				$a_row1 = mysqli_query($insightDBConn, $sql_q);
				$num_rows1 = mysqli_num_rows($a_row1);
				if ($num_rows1){
					$a_row = mysqli_query($insightDBConn, $sql_u);
					if ($a_row){
						$out_str = "File copied, unlink tmp file $p1";
					}else{
						$out_str = mysqli_error($insightDBConn) . "$lf" ;
					}
				}else{
					$a_row = mysqli_query($insightDBConn, $sql_i);
					if ($a_row){
						$out_str = "File copied, unlink tmp file $p1";
					}else{
						$out_str = mysqli_error($insightDBConn) . "$lf" ;
					}
				}
				upd_msg_body($out_str);
				//echo "<br>";
				//if ($_production){}
				unlink($p1);
				$out_str = "File copied, unlink tmp file $p1";
				upd_msg_body($out_str);
				
			}else{
				$out_str = "Copy failure ... $lf";
				upd_msg_body($out_str);
			}
			//echo "Completed<br>";
		}
		//mysqli_free_result($a_row);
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
	
	function getfdate($type,$duration,$format) {
		$date = date("Y-m-d");// current date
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
		if ($format=="U"){
			$retu_dt = $date6["year"] . "-" . $date6["mon"] . "-" . $date6["mday"];
		} else {
			$retu_dt = str_pad($date6["mday"],2,"0",STR_PAD_LEFT) . " " . $date6["month"] . " " . $date6["year"];
		}
		return $retu_dt;
	}
	
