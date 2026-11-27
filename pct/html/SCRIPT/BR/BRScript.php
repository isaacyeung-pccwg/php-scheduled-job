<?php
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
include_once("functions_budget.php");

//include_once('../../Fin/Budget/functions_budget.php');

echo "pct/html/SCRIPT/BR/BRScript.php start\n";

global $insightDBConn;
global $server_path;

$today=date("Y-m-d H:i:s");
$numberOfDayBefore = 3;
$emailSubjectReminder = '[Reminder]';

$recipient = [];
$ToTitle = [];
$Subject = "[Reminder] BR Script";
global $webhynet_email;
$Headers = $webhynet_email;
global $intranet_naming;
$FromTitle = $intranet_naming . "System";
$Cc = [];

$today = date('Y-m-d H:i:s');

// Julian Day Count
$jd=cal_to_jd(CAL_GREGORIAN,date("m"),date("d"),date("Y"));
// 0 - Sunday
// 1 - Monday
// 2 - Tuesday
// 3 - Wednesday
// 4 - Thursday
// 5 - Friday
// 6 - Saturday
switch(jddayofweek($jd,0)) {
	case 0:
		// last friday
		$last_weekday = date('Y-m-d', strtotime($today .' -2 day'));
		break;
	case 1:
		// last friday
		$last_weekday = date('Y-m-d', strtotime($today .' -3 day'));
		break;
	default:
		// yesterday
		$last_weekday = date('Y-m-d', strtotime($today .' -1 day'));
		break;
}

$sql = "SELECT b.ID, b.CurrentStep, b.LastUpdUser, f.ActionUser, s.LoginName, s.Email, MAX(l.LogDate) logDate, datediff(now(), MAX(l.LogDate)) date_diff
		FROM tblBRBudget b, tblPCActFlow f, tblStaffInfo s, tblPCEventLog l
		WHERE b.CurrentStep > 1 AND b.CurrentStep < 10
			AND f.LevelInd = 'BR' 
			AND b.ID = f.ReferenceID 
			AND f.Sequence = b.CurrentStep 
			AND f.StatusName = 'NO'
			AND s.LoginName = f.ActionUser
			AND l.LevelInd = 'BR' 
			AND l.ReferenceID = b.ID 
			AND l.DocType = 'STATUS'
			AND l.ID not in (
				SELECT l.ID
				FROM tblPCEventLog l, tblPCActFlow f, tblBRBudget b
				WHERE l.LevelInd = 'BR' 
					AND l.DocType = 'STATUS'
					AND l.ReferenceID = b.ID 
					AND f.LevelInd = 'BR' 
					AND f.ReferenceID = b.ID 
					AND b.CurrentStep = f.Sequence
					AND l.LogUser = f.ActionUser 
					AND b.CurrentStep > 1)
		GROUP BY b.ID";
		//HAVING datediff(now(), MAX(l.LogDate)) >= $numberOfDayBefore";

$result = mysqli_query($insightDBConn, $sql);
echo 'Preparing email(s)...';
$awaitingApprovalBRCount = 0;

if($result) {
	while ($row = mysqli_fetch_assoc($result)) {
		$BRBudgetId = $row['ID'];
		$lastUpdUser = $row['LastUpdUser'];
		// substr the YYYY-MM-DD part
		$logDate = substr($row['logDate'], 0, 10);
		
		//$dateDiff = $row['date_diff'];

		$dateDiff = getWeekDays($logDate, $last_weekday);
		
		$emailSubject = 'Reminder BR Approval:  This BR is awaiting your approval for more than ' . $dateDiff . ' weekdays';
		$emailFirstSentence = 'This is a reminder to approve this BR since it\'s been waiting for ' . $dateDiff . ' weekdays';
		
		if($dateDiff >= $numberOfDayBefore) {
			sendEmailStatusChange($BRBudgetId, $lastUpdUser, NULL, NULL, "$server_path" . '/pct82/cir/budget-request/Fin/Budget/approval.php?id=' .$BRBudgetId, $emailSubject, $emailFirstSentence, TRUE);
			$awaitingApprovalBRCount++;
		}
	}
}

echo "\n" . $awaitingApprovalBRCount . ($awaitingApprovalBRCount<=1?' Budget Request':' Budget Requests') . " notification sent!\n";

function getWeekDays($startDate, $endDate){
	$begin = strtotime($startDate);
	$end = strtotime($endDate);
	
	if($begin>$end){
		echo "startdate is in the future! \n";
		return 0;
	}else{
		$no_days=0;
		$weekends=0;
		while($begin <= $end){
			$no_days++; // no of days in the given interval
			
			// Julian Day Count
//			echo "begin=".$begin.",m=".date('m', $begin).",d=".date('d', $begin).",Y=".date('Y', $begin)."\n";
			$month = idate('m', $begin);
			$day = idate('d', $begin);
			$year = idate('Y', $begin);
//			echo "m=$month, d=$day, y=$year\n";
			$jd = cal_to_jd(CAL_GREGORIAN, $month, $day, $year);
//			echo "cal_to_jd=".$jd."\n";
			$what_day = jddayofweek($jd, 0);

			if($what_day == 0 || $what_day == 6) { // 0 and 6 are weekend days
				$weekends = $weekends + 1;
			}
            $begin+=86400; // +1 day
		}
        $working_days = $no_days - $weekends;
		return $working_days;
	}
}

echo "pct/html/SCRIPT/BR/BRScript.php finish\n";

