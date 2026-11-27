<?php
//===============================================================
// File holder : jvillanueva 2026-04-16
// Task : xxx

//================================================================
 
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__DIR__ . "/../common/JobRecipientHelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
 
use PHPMailer\PHPMailer\PHPMailer;

 
//file_put_contents('php://stderr', "Testing jlogger\n");
//error_log("Trying to run checkpo......");
 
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

$logger = Logger::getLogger("poChecker"); 
$logger->info("Welcome to Missing PO Checker App by JM");
 
 
global $insightDBConn;
global $DB_EPICOR_HOST;
$PHP_SYS_USER = "insight";
$today = date("Y-m-d H:i:s", time());
$Date_Start = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+0, 1, date("Y")));
$Date_End = gmdate("Y-m-d", mktime(8, 0, 0, date("m")+1, 1, date("Y")));
$Todaym1 = gmdate("Y-m-d", mktime(8, 0, 0, date("m"), date("d")-1, date("Y")));
$isSysErr = False;
 
$jobRecipientEmails = getJobRecipientEmails($insightDBConn, 'checkPRPO', 'R');

$innrHtml= "<h3>Missing PO Checker ".$today."</h3>"; 
 

$sql = "SELECT ID,CostType,(Select CoName from tblRegisteredCo R where R.ID=SignedCo) as 'SignedCompany',PONum,
(SELECT DESCRIPTION FROM tblGenericCode WHERE CodeCat='PR' AND CodeType='Status' AND CodeValue=CurrentStep) as PRStatus,
VendorCode,
(SELECT CoName FROM tblVendor WHERE EpicorCode =VendorCode) as VendorName,
LastUpdUser,LastUpdDate,CreateUser,CreateDate FROM `tblPCReqHeader` WHERE ponum is null and CurrentStep in (4,5) and AfterTheFactFlag=0 and  createdate >='2026-03-10'";
//==================================================
$result = $insightDBConn->query($sql);
$totalresult=$result->num_rows;
 
if ($result && $totalresult > 0 ) {
    $innrHtml.= "<table border='1' cellpadding='10' cellspacing='0' width='100%' bgcolor='#f9f9f9'><thead><tr bgcolor='#333333' align='center'>";

    // 1. Get column names directly from mysqli metadata
    $columns = $result->fetch_fields();
    foreach ($columns as $column) {
        // Output the column name (e.g., 'username')
        $innrHtml.= "<th ><font color='#ffffff'>" . htmlspecialchars($column->name) . "</font></th>";
    }

    $innrHtml.= "</tr></thead><tbody>";

    // 2. Loop through rows and then loop through each cell
    while ($row = $result->fetch_assoc()) {
        $innrHtml.= "<tr>";
        foreach ($row as $value) {
            $innrHtml.= "<td>" . $value . "</td>";
        }
        $innrHtml.= "</tr>";
    }

    $innrHtml.= "</tbody></table>";
	$innrHtml.= "Total Result: ".$totalresult;
	$logger->info("\nthere are ".$totalresult." Missing PO found!\n now sending notification\n");
 
}else {
	$totalresult='no';
	 $innrHtml.= "There are no missing PO.";
	$logger->info("\nNo missing PO as of ".$today."\n");
	
}
 

 

//==================================================


 
 
 
 


//echo $innrHtml." ";
mysqli_free_result($result);
mysqli_close($insightDBConn);

$innrHtml1=$innrHtml;
 
 
 
//if ($totalresult > 0) {
try{
$mail = new PHPMailer(true);
$mail->SMTPDebug = 0; 

	$frm_title 	= "$intranet_naming System";
 
	$email_from	= $webhynet_email;
	$subject = "PR has ".$totalresult." missing PO as of ".$today;
	$Cc = null;
	
	$recipient = $jobRecipientEmails;
	$to_title = $jobRecipientEmails;
 	$recipientList=implode(', ',$recipient);

	//$recipient=0;
	sendMIMEMail($email_from, $recipient, $subject, $innrHtml1, null,	null); 
	echo "<hr>Email sent to ".$recipientList;
	 
	$logger->info("\n Missing PO notification sent to email: \n".$recipientList);
	}catch (Exception $e) {
		echo "<br>Missing PO Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
		$logger->error("\nMissing PO could not send email!: {$mail->ErrorInfo}");
	}
//}
?>
