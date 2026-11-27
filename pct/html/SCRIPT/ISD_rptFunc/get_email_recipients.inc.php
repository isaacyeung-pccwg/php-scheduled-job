<?php

	/* 
		=======================================================================================================
		php 7 upgrade project
		Modified by Lung 20191220
		=======================================================================================================
		
		Needed to define ReportCenter
		
	*/
	
	/*
		*********************************
		Calling Pre-conditions:  Ensure database connection established before calling function "getJobRecipients($jobname)"
		Input: Job name (refer to table value "tblScheduleJobs.jobname")
		Output: An associative array of 3 elements
		$output[S] = Success email recipients list - concat rows of tblJobsRecipients.email with delimiter
		$output[F] = Failure email recipients list - concat rows of tblJobsRecipients.email with delimiter
		$output[R] = Job/report results email recipients list - concat rows of tblJobsRecipients.email with delimiter
		Remarks: this function would not use to send any email out
		*********************************
	*/
	
	define("debug", 0 , true);
	define("delimiter", "," , true);
	
	$lf = "\r\n";
	
	function getJobRecipients($jobname) {
		global $insightDBConn;
		global $lf;
		if (debug){
			echo "$lf Jobname $jobname";
		}
		// r1.emailtype = 'S'
		$v_emailtype = "S";
		$s_sql = "
			Select distinct email from (
				Select 
					distinct r1.email
				from 
					tblScheduleJobs j1 
				left join tblJobsRecipients r1 
				on j1.executionSuccessTo = 'Y' and j1.id = r1.jobid and r1.emailtype = '$v_emailtype' and r1.category = 'N' 
				left join tblStaffInfo s1 
				on s1.loginname = r1.loginname and s1.datequit is null
				where j1.jobname = '$jobname'
				union
				Select 
					distinct r2.email
				from 
					tblScheduleJobs j2
				left join tblJobsRecipients r2 
				on j2.executionSuccessTo = 'Y' and j2.id = r2.jobid and r2.emailtype = '$v_emailtype' and  r2.category = 'S' 
				left join tblStaffInfo s2 
				on s2.loginname = r2.loginname and s2.datequit is null
				where j2.jobname = '$jobname'
			) a
			where a.email <> ''
		";
		if (debug){
			echo "$lf SQL = ". $s_sql;
		}
		
		$s_result = mysqli_query($insightDBConn, $s_sql);
		$s_output = "";
		while($row = mysqli_fetch_object($s_result)){
			if ($row->email){
				if ($s_output){
					$s_output = $s_output . delimiter .  $row->email;
				}else{
					$s_output = $row->email;
				}
			}
		}
		if (debug){
			echo "$lf success send to : $s_output";
		}
		
		// r1.emailtype = 'F'
		$v_emailtype = "F";
		$f_sql = "
			Select distinct email from (
				Select 
					distinct r1.email
				from 
					tblScheduleJobs j1 
				left join tblJobsRecipients r1 
				on j1.executionSuccessTo = 'Y' and j1.id = r1.jobid and r1.emailtype = '$v_emailtype' and r1.category = 'N' 
				left join tblStaffInfo s1 
				on s1.loginname = r1.loginname and s1.datequit is null
				where j1.jobname = '$jobname'
				union
				Select 
					distinct r2.email
				from 
					tblScheduleJobs j2
				left join tblJobsRecipients r2 
				on j2.executionSuccessTo = 'Y' and j2.id = r2.jobid and r2.emailtype = '$v_emailtype' and  r2.category = 'S' 
				left join tblStaffInfo s2 
				on s2.loginname = r2.loginname and s2.datequit is null
				where j2.jobname = '$jobname'
			) a
			where a.email <> ''
		";
		if (debug) {
			echo "$lf SQL = ". $f_sql;
		}
		$f_result = mysqli_query($insightDBConn, $f_sql);
		$f_output = "";
		while($row = mysqli_fetch_object($f_result)){
			if ($row->email){
				if ($f_output){ 
					$f_output = $f_output . delimiter.  $row->email;
				}else{
					$f_output = $row->email;
				}
			}
		}
		if (debug) echo "$lf failure send to : ". $f_output;
		
		// r1.emailtype = 'R'
		$v_emailtype = "R";
		$r_sql = "
			Select distinct email from (
				Select 
					distinct r1.email
				from 
					tblScheduleJobs j1 
				left join tblJobsRecipients r1 
				on j1.executionSuccessTo = 'Y' and j1.id = r1.jobid and r1.emailtype = '$v_emailtype' and r1.category = 'N' 
				left join tblStaffInfo s1 
				on s1.loginname = r1.loginname and s1.datequit is null
				where j1.jobname = '$jobname'
				union
				Select 
					distinct r2.email
				from 
					tblScheduleJobs j2
				left join tblJobsRecipients r2 
				on j2.executionSuccessTo = 'Y' and j2.id = r2.jobid and r2.emailtype = '$v_emailtype' and  r2.category = 'S' 
				left join tblStaffInfo s2 
				on s2.loginname = r2.loginname and s2.datequit is null
				where j2.jobname = '$jobname'
			) a
			where a.email <> ''
		";
		if (debug) echo "$lf SQL = ". $r_sql;
		$r_result = mysqli_query($insightDBConn, $r_sql);
		$r_output = "";
		while($row = mysqli_fetch_object($r_result )){
			if (($row->email)){
				if ($r_output){
					$r_output = $r_output . delimiter .  $row->email;
				}else{
					$r_output = $row->email;
				}
			}
		}
		if (debug) {
			echo "$lf result send to : $r_output";
		}
		
		$output["S"] = $s_output;
		$output["F"] = $f_output;
		$output["R"] = $r_output;
		
		return $output;
	}
	
	function send_sfr_mail($cheduleJob_name, $msg_subject){
		global $msg_body, $msg_body_array;
		$lf = "\r\n";
		$output = getJobRecipients($cheduleJob_name);
		
		if ($output['S']){
			$subject = "$msg_subject success (S)";
			$message = implode("\r\n",$msg_body_array);
			//$message = nl2br($message);
			$headers = "From: Insight@pccwglobal.com";
			if( mail($output['S'], $subject, $message, $headers)){
				echo "<p>Success email was sent.</p>";
			}else{
				echo "<p>There was an error in sending the mail.</p>";
			}
			echo "$lf";
		}
		
		if ($output['S'] || $output['F'] || $output['R'] ){
			$out_str = "$lf Success  To: " . $output['S']. " $lf Failure To: " . $output['F'] . "$lf Result To: " . $output['R'];
			upd_msg_body($out_str);
		}
		
	}

