<?php

/**********************************
Calling Pre-conditions:  Ensure database connection established before calling function "getJobRecipients($jobname)"
Input: Job name (refer to table value "tblScheduleJobs.jobname")
Output: An associative array of 3 elements
	$output[S] = Success email recipients list - concat rows of tblJobsRecipients.email with delimiter
	$output[F] = Failure email recipients list - concat rows of tblJobsRecipients.email with delimiter
	$output[R] = Job/report results email recipients list - concat rows of tblJobsRecipients.email with delimiter
Remarks: this function would not use to send any email out
**********************************/

define("debug", 0, true);
define("delimiter",",", true);

function getJobRecipients($jobname) {
	echo "<br> Jobname " . $jobname;
	$s_sql = "select distinct email from (select distinct r.email
				from tblScheduleJobs j
				join tblJobsRecipients r on j.executionSuccessTo = 'Y' and j.id = r.jobid and r.emailtype = 'S' and r.category = 'N' 
				where j.jobname = '" . $jobname . "'
			 union
			 select distinct s.email
				from tblScheduleJobs j
				join tblJobsRecipients r2 on j.executionSuccessTo = 'Y' and j.id = r2.jobid and r2.emailtype = 'S' and  r2.category = 'S' 
				join tblStaffInfo s on s.loginname = r2.loginname and datequit is null
				where j.jobname = '" . $jobname . "') a
			  where a.email <> ''";
	if (debug) echo "<br> SQL = ". $s_sql;						
	$s_result = mysqli_query($insightDBConn, $s_sql);
	while($row = mysqli_fetch_object($s_result)) { 
		if (!is_null($row->email)) {
			if (is_null($s_output)) { $s_output = $row->email; }
			else $s_output = $s_output . delimiter .  $row->email;
		}
	}
	mysqli_free_result($s_result);
	
	if (debug) echo "<br> success send to : ". $s_output;
				
	$f_sql = "select distinct email from (select distinct r.email
				from tblScheduleJobs j
				join tblJobsRecipients r on j.executionFailedTo = 'Y' and j.id = r.jobid and r.emailtype = 'F' and r.category = 'N' 
				where j.jobname = '" . $jobname . "'
			 union
			 select distinct s.email
				from tblScheduleJobs j
				join tblJobsRecipients r2 on j.executionFailedTo = 'Y' and j.id = r2.jobid and r2.emailtype = 'F' and  r2.category = 'S' 
				join tblStaffInfo s on s.loginname = r2.loginname and datequit is null
				where j.jobname = '" . $jobname . "') a
			  where a.email <> ''";					
	if (debug) echo "<br> SQL = ". $f_sql;						
	$f_result = mysqli_query($insightDBConn, $f_sql);
	while($row = mysqli_fetch_object($f_result)) { 
		if (!is_null($row->email)) {
			if (is_null($f_output)) { $f_output = $row->email; }
			else $f_output = $f_output . delimiter.  $row->email;
		}
	}
	mysqli_free_result($f_result);	
	
	if (debug) echo "<br> failure send to : ". $f_output;	
					
	$r_sql = "select distinct email from (select distinct r.email
				from tblScheduleJobs j
				join tblJobsRecipients r on j.resultTo = 'Y' and j.id = r.jobid and r.emailtype = 'R' and r.category = 'N' 
				where j.jobname = '" . $jobname . "'
			 union
			 select distinct s.email
				from tblScheduleJobs j
				join tblJobsRecipients r2 on j.resultTo = 'Y' and j.id = r2.jobid and r2.emailtype = 'R' and  r2.category = 'S' 
				join tblStaffInfo s on s.loginname = r2.loginname and datequit is null
				where j.jobname = '" . $jobname . "') a
			  where a.email <> ''";
	if (debug) echo "<br> SQL = ". $r_sql;					
	$r_result = mysqli_query($insightDBConn, $r_sql);
	while($row = mysqli_fetch_object($r_result )) { 
		if (!is_null($row->email)) {
			if (is_null($r_output)) { $r_output = $row->email; }
			else $r_output = $r_output . delimiter .  $row->email;
		}
	}
	mysqli_free_result($r_result);
		
	if (debug) echo "<br> result send to : ". $r_output;	
	
	$output['S'] = $s_output;
	$output['F'] = $f_output;
	$output['R'] = $r_output;
	return $output;
}

