<?php
//error_reporting(error_reporting() & ~E_WARNING);
//===============================================================
// File holder : jvillanueva 2026-08-11
// Task : SyncUSN CSCM-47498

//================================================================
 
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__DIR__ . "/../common/JobRecipientHelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
 
use PHPMailer\PHPMailer\PHPMailer;

 
//file_put_contents('php://stderr', "Testing jlogger\n");
//error_log("Trying to run SyncUSN......");
 
include_once(realpath(__DIR__ . "/../vendor/autoload.php"));

// Embed the XML configuration in a string
$config = [
    'appenders' => [
        'gcp-appender' => [
            'class' => 'LoggerAppenderConsole',
            'layout' => [
                'class' => 'LoggerLayoutJson',
            ],
            'params' => [
                'target' => 'php://stdout',
            ],
        ],
    ],
    'rootLogger' => [
        'levels' => 'INFO',
        'appenders' => ['gcp-appender'],
    ],
];

// Pass the array directly
Logger::configure($config);

$logger = Logger::getLogger("SyncUSN"); 
$logger->info("Welcome to >Sync USN App by JM");
 
 
global $insightDBConn;
global $DB_EPICOR_HOST;
$PHP_SYS_USER = "insight";
$today = date("Y-m-d H:i:s", time());
$Date_Start = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+0, 1, date("Y")));
$Date_End = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+1, 1, date("Y")));
$Todaym1 = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-1, date("Y")));
$isSysErr = False;
$jobRecipientEmails = getJobRecipientEmails($insightDBConn, 'SyncUSN', 'R');

$innrHtml='';

echo $subject= "Sync USN ".$today; 

echo "<BR>";
 
//================================================== UPDATE Costitem
$sqlC = "select c.ID as CostItemID,c.reqDetailId, c.srnum,c.UniversalServiceNumber as CI_USN,  s.UniversalServiceNumber as SR_USN , c.ItemStatus from tblPCCostItem c left join tblSale s on c.srnum=s.ID 
 where s.UniversalServiceNumber is not null and not (c.UniversalServiceNumber <=> s.UniversalServiceNumber) and  c.ItemStatus in ('Active','Ordered')  ";

$resultC = $insightDBConn->query($sqlC); 
$totalresultC=$resultC->num_rows;
while ($rowC = $resultC->fetch_assoc()) {
	  $CostItemID = $rowC['CostItemID'];
	  $CI_USN = $rowC['CI_USN'] ;
	  $SR_USN = $rowC['SR_USN'] ;
	  $sqlupdateC = "UPDATE tblPCCostItem  SET UniversalServiceNumber='{$SR_USN}' WHERE id={$CostItemID} limit 1";
	  $result = $insightDBConn->query($sqlupdateC);
	  $innrHtml.="CI ".$CostItemID." USN was updated from '".$CI_USN."' to '".$SR_USN."'<br>";
	  //$logger->info("Costitem ".$CostItemID." USN was updated from '".$CI_USN."' to '".$SR_USN."' \n"); 
}
$innrHtml.= "Total updated CostItems " . $totalresultC . "<br>";

 
 
//================================================== UPDATE PR
$sqlP = "select p.ID as PID,p.linenum as PLINE,p.reqid as PRID,p.srnum ,p.UniversalServiceNumber as PR_USN ,s.UniversalServiceNumber as SR_USN ,ph.CurrentStep from tblPCReqDetail p inner join tblSale s on p.srnum=s.ID inner join tblPCReqHeader ph on p.reqid=ph.id
where s.UniversalServiceNumber is not null and not (p.UniversalServiceNumber <=> s.UniversalServiceNumber) and ph.CurrentStep=5";

$resultP = $insightDBConn->query($sqlP); 
$totalresultP=$resultP->num_rows;
while ($rowP = $resultP->fetch_assoc()) {
	 
	  $PRID = $rowP['PRID'];
	  $PID = $rowP['PID'];
	  $PLINE = $rowP['PLINE'];
	  $PR_USN = $rowP['PR_USN'];
	  $SR_USN = $rowP['SR_USN'];
	  $sqlupdateP = "UPDATE tblPCReqDetail  SET UniversalServiceNumber='{$SR_USN}' WHERE id={$PID} limit 1";
	  $result = $insightDBConn->query($sqlupdateP);
	  $innrHtml.="PR ".$PRID." Line ".$PLINE." USN was updated from '".$PR_USN."' to '".$SR_USN."'<br>";
	  //$logger->info("PR ".$PRID." Line ".$PLINE." USN was updated from '".$PR_USN."' to '".$SR_USN."' \n"); 
}
$innrHtml.= "Total updated PR Line " . $totalresultP . "<br>";
//================================================== UPDATE BR
$sqlB = "select b.ID as BID,b.linenum as BLINE,b.BRID as BRID,b.srnum  ,b.UniversalServiceNumber as BR_USN ,s.UniversalServiceNumber as SR_USN ,  bh.CurrentStep from tblBRBudgetLine b inner join tblSale s on b.srnum=s.ID inner join tblBRBudget bh on b.BRID=bh.id 
where s.UniversalServiceNumber is not null and not (b.UniversalServiceNumber <=> s.UniversalServiceNumber) and bh.CurrentStep in (11,19)";

$resultB = $insightDBConn->query($sqlB); 
$totalresultB=$resultB->num_rows;
while ($rowB = $resultB->fetch_assoc()) {
	 
	  $BRID = $rowB['BRID'];
	  $BID = $rowB['BID'];
	  $BLINE = $rowB['BLINE'];
	  $BR_USN = $rowB['BR_USN'];
	  $SR_USN = $rowB['SR_USN'];
	  $sqlupdateB = "UPDATE tblBRBudgetLine  SET UniversalServiceNumber='{$SR_USN}' WHERE id={$BID} limit 1";
	  $result = $insightDBConn->query($sqlupdateB);
	  $innrHtml.="BR ".$BRID." Line ".$BLINE." USN was updated from '".$BR_USN."' to '".$SR_USN."'<br>";
	  //$logger->info("PR ".$PRID." Line ".$PLINE." USN was updated from '".$PR_USN."' to '".$SR_USN."' \n"); 
}
$innrHtml.= "Total updated BR Line " . $totalresultB . "<br>";
 
 
 
mysqli_close($insightDBConn);

echo $innrHtml1=$innrHtml;
 
 
 
 
try{
$mail = new PHPMailer(true);
$mail->SMTPDebug = 0; 

	$frm_title 	= "$intranet_naming System";
 
	$email_from	= $webhynet_email;
 
	$Cc = null;
	
	$recipient = $jobRecipientEmails;
	$to_title = $jobRecipientEmails;
 	$recipientList=implode(', ',$recipient);

	//$recipient=0;
	 sendMIMEMail($email_from, $recipient, $subject, $innrHtml1, null,	null); 
	echo "<hr>Email sent to ".$recipientList;
	 
	$logger->info("\n Sync USN notification sent to email: \n".$recipientList);
}catch (Exception $e) {
		echo "<br>Sync USN Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
		$logger->error("\nSync USN could not send email!: {$mail->ErrorInfo}");
}
 
 
?>
