<?php

include_once(realpath(__DIR__ . "/../../common/common.inc.php"));
include_once(realpath(__DIR__."/../../common/dbhelper.inc.php"));
include_once(realpath(__DIR__."/../../../../../pct/phpInc/config_r1_ECReportTemp.php"));
include_once('generate_excel.php');
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__DIR__ . "/../../common/CopyToECReportTemp.php"));

copyToECReportTemp();

global $ECReportDBLink;
global $DB_ECREPORT_SCHEMA;
global $DB_INSIGHT_SCHEMA;

$insight_db_name = $DB_INSIGHT_SCHEMA;

$datetstr = date('Y-m-d-H-i-s');
$filename = __PCT_PHP_RPT_CENTER_FILES_CRYSTAL__."009001_weekly_ec_report_$datetstr.csv";

mysqli_query ($ECReportDBLink, "TRUNCATE TABLE ECReportTemp.tblTempECReport;");
mysqli_query ($ECReportDBLink,  "TRUNCATE TABLE ECReportTemp.tblTempECReportData;");

echo "Step 1: Insert Data to EC ECReportTemp.tblTempECReport\n";
mysqli_query ($ECReportDBLink,  "INSERT INTO ECReportTemp.tblTempECReport
(ECID, CreatedBy, Company, Requester, VendorCode, StaffID, RequestDate, CCC, Department, ECstatus, CorporateCard, TENo, ClaimType, ECCurrency, ECClaimAmount, Finapprover, CEOApprover, VoucherDate, PaymentDate, Processor, PaymentProcessor) 
SELECT 
e.ID AS 'EC ID',
CONCAT(c.StaffNameLast,', ',c.StaffNameFirst,' ',c.StaffNickname) as 'Created By',
n.CoName AS 'Company',
CONCAT(s1.StaffNameLast,', ',s1.StaffNameFirst,' ',s1.StaffNickname) as 'Requester',
v.EpicorCode as 'Vendor Code',
s1.StaffNo AS 'Staff ID',
e.ReqDate AS 'Request Date',
s1.CCC,
d.DeptName AS 'Department',
a.StatusName AS 'EC status',
e.CorpCardType AS 'Corporate Card',
e.OTRefNo AS 'TE No',
IF (e.OTRefNo = '', 'Othe expenses', 'T&E related expenses') AS 'Claim Type',
e.ExCcy1 AS 'EC Currency',
e.ExAmt1 AS 'EC Claim Amount',
CONCAT(s5.StaffNameLast,', ',s5.StaffNameFirst,' ',s5.StaffNickname) as 'Fin Approver',
CONCAT(s6.StaffNameLast,', ',s6.StaffNameFirst,' ',s6.StaffNickname) as 'CEO Approver',
e.VoucherProc as 'Voucher date',
e.ChqDelivery as 'Payment date',
CONCAT(s7.StaffNameLast,', ',s7.StaffNameFirst,' ',s7.StaffNickname) as 'Processor',
CONCAT(s8.StaffNameLast,', ',s8.StaffNameFirst,' ',s8.StaffNickname) as 'Payment Processor'
FROM $insight_db_name.tblExpClaim e
LEFT JOIN $insight_db_name.tblPCActFlow a1 ON a1.ReferenceID = e.ID AND a1.LevelInd = 'EC' AND a1.Sequence = 1
LEFT JOIN $insight_db_name.tblStaffInfo s1 ON s1.LoginName = a1.ActionUser
LEFT JOIN $insight_db_name.tblCo_Entities n ON n.CoCode = s1.Company
LEFT JOIN $insight_db_name.tblDepartment d ON d.ID = s1.Department
LEFT JOIN $insight_db_name.tblStaffInfo c ON c.LoginName = e.CreatedBy
LEFT JOIN $insight_db_name.tblAppStatus a on a.ID = e.FormStatus
LEFT JOIN $insight_db_name.tblVendor v ON v.ID = s1.VendorID
LEFT JOIN $insight_db_name.tblPCActFlow a5 ON a5.ReferenceID = e.ID AND a5.LevelInd = 'EC' AND a5.Role = 'Fin. Approver'
LEFT JOIN $insight_db_name.tblStaffInfo s5 ON s5.LoginName = a5.ActionUser
LEFT JOIN $insight_db_name.tblPCActFlow a6 ON a6.ReferenceID = e.ID AND a6.LevelInd = 'EC' AND a6.Role = 'CEO Approver'
LEFT JOIN $insight_db_name.tblStaffInfo s6 ON s6.LoginName = a6.ActionUser
LEFT JOIN $insight_db_name.tblPCActFlow a7 ON a7.ReferenceID = e.ID AND a7.LevelInd = 'EC' AND a7.Role = 'Processor'
LEFT JOIN $insight_db_name.tblStaffInfo s7 ON s7.LoginName = a7.ActionUser
LEFT JOIN $insight_db_name.tblPCActFlow a8 ON a8.ReferenceID = e.ID AND a8.LevelInd = 'EC' AND a8.Role = 'Payment Processor'
LEFT JOIN $insight_db_name.tblStaffInfo s8 ON s8.LoginName = a8.ActionUser

WHERE e.ID >= 100000 AND DATEDIFF  (NOW(), e.ReqDate) <= 730;
");

echo "Step 2: Insert Data to ECReportTemp.tblTempECReportData\n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, LogDate)
SELECT e.ReferenceID, 
CASE 
WHEN e.Description = 'EC Status New Creation' THEN 'CreateDate'
WHEN e.Description = 'EC Status > Awaiting for Verification' THEN 'SubmitDate'
WHEN e.Description = 'EC Status > Approved' THEN 'ECApprovedDate'
WHEN e.Description = 'EC Status > Awaiting CEO Approval' THEN 'AwtCEOApprovalDate'
WHEN e.Description = 'EC Status > Pre-processed' THEN 'PrerocessedDate'
WHEN e.Description = 'EC Status > Processed' THEN 'ProcessedDate'
WHEN e.Description = 'On Hold' THEN 'OnHoldDate'
WHEN e.Description = 'EC Status > Denied' THEN 'DeniedDate'
END AS 'Action',
DATE(MAX(e.LogDate))
FROM $insight_db_name.tblPCEventLog e
JOIN ECReportTemp.tblTempECReport r ON e.LevelInd = 'EC' AND e.DocType = 'STATUS' AND e.ReferenceID = r.ECID 
WHERE (
e.Description = 'EC Status New Creation' OR
e.Description = 'EC Status > Awaiting for Verification' OR
e.Description = 'EC Status > Approved' OR
e.Description = 'EC Status > Awaiting CEO Approval' OR
e.Description = 'EC Status > Pre-processed' OR
e.Description = 'EC Status > Processed' OR
e.Description = 'On Hold' OR
e.Description = 'EC Status > Denied' 
)
GROUP BY 
(CASE 
WHEN e.Description = 'EC Status New Creation' THEN 'CreateDate'
WHEN e.Description = 'EC Status > Awaiting for Verification' THEN 'SubmitDate'
WHEN e.Description = 'EC Status > Approved' THEN 'ECApprovedDate'
WHEN e.Description = 'EC Status > Awaiting CEO Approval' THEN 'AwtCEOApprovalDate'
WHEN e.Description = 'EC Status > Pre-processed' THEN 'PrerocessedDate'
WHEN e.Description = 'EC Status > Processed' THEN 'ProcessedDate'
WHEN e.Description = 'On Hold' THEN 'OnHoldDate'
WHEN e.Description = 'EC Status > Denied' THEN 'DeniedDate'
END), e.ReferenceID;");

echo "Step 3: Insert Data to ECReportTemp.tblTempECReportData Action = AwtCEOApprovalDate \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, LogDate)
SELECT f.ID, 'FinApprovedDate', f.LogDate
FROM ECReportTemp.tblTempECReportData f
WHERE f.Action = 'AwtCEOApprovalDate'");

echo "Step 4: Insert Data to ECReportTemp.tblTempECReportData Action FinApproved \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, LogDate)
SELECT f.ID, 'FinApprovedDate', f.LogDate
FROM ECReportTemp.tblTempECReportData f
LEFT JOIN ECReportTemp.tblTempECReportData c ON c.ID = f.ID AND c.Action = 'AwtCEOApprovalDate'
WHERE c.ID IS NULL AND f.Action = 'ECApprovedDate'");

echo "Step 5: Insert Data to ECReportTemp.tblTempECReportData Action CEOApproved \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, LogDate)
SELECT f.ID, 'CEOApprovedDate', f.LogDate
FROM ECReportTemp.tblTempECReportData f
INNER JOIN ECReportTemp.tblTempECReportData c ON c.ID = f.ID AND c.Action = 'AwtCEOApprovalDate'
WHERE f.Action = 'ECApprovedDate'");

echo "Step 6: Insert Data to ECReportTemp.tblTempECReportData Action tblPCEventLog.Description = Verified \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID,ReferenceID, Action, LogDate, ActionUser)
SELECT l.ID, l.ReferenceID, 'VerifierDate' AS 'Action', MAX(Date(l.LogDate)), l.LogUser
FROM ECReportTemp.tblTempECReport r
INNER JOIN $insight_db_name.tblPCEventLog l ON l.ReferenceID = r.ECID AND l.LevelInd = 'EC' AND l.DocType IN ('STATUS', 'ACTION')  AND l.Description = 'Verified'
GROUP BY r.ECID, l.LogUser;");

echo "Step 7: Insert Data to ECReportTemp.tblTempECReportData Action tblPCEventLog.Description = Approved \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID,ReferenceID, Action, LogDate, ActionUser)
SELECT l.ID, l.ReferenceID, 'ApproverDate' AS 'Action', MAX(Date(l.LogDate)), l.LogUser
FROM ECReportTemp.tblTempECReport r
INNER JOIN $insight_db_name.tblPCEventLog l ON l.ReferenceID = r.ECID AND l.LevelInd = 'EC' AND l.DocType IN ('STATUS', 'ACTION') AND l.Description = 'Approved'
WHERE r.ECID >= 100000 
GROUP BY r.ECID, l.LogUser;
");

echo "Step 8: Insert Data to ECReportTemp.tblTempECReportData Action tblPCEventLog.e.ID >= 100000 \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, ReferenceID, LogDate, Description)
SELECT e.ID,
e.DocType AS 'Action',
e.ReferenceID,
e.LogDate, e.Description
FROM $insight_db_name.tblPCEventLog e
JOIN ECReportTemp.tblTempECReport r ON e.LevelInd = 'EC' AND (e.DocType = 'DENY' OR e.DocType = 'HOLD') AND e.ReferenceID = r.ECID 
");

echo "Step 9: Insert Data to ECReportTemp.tblTempECReportData Action DENY and Reason \n";
mysqli_query($ECReportDBLink, "
INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, Description)
SELECT d.ID,
CONCAT(r.Action, 'Reason') AS 'Action',
GROUP_CONCAT(r.Description)
FROM ECReportTemp.tblTempECReportData d
INNER JOIN ECReportTemp.tblTempECReportData r ON r.ReferenceID = d.ID AND r.Action = 'DENY' 
WHERE d.Action = 'DeniedDate'
GROUP BY d.ID, d.LogDate
");

echo "Step 10: Insert Data to ECReportTemp.tblTempECReportData Action Hold\n";
mysqli_query($ECReportDBLink, "
INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, Description)
SELECT d.ID,
CONCAT(r.Action, 'Reason') AS 'Action',
GROUP_CONCAT(r.Description)
FROM ECReportTemp.tblTempECReportData d
INNER JOIN ECReportTemp.tblTempECReportData r ON r.ReferenceID = d.ID AND r.Action = 'HOLD' 
WHERE d.Action = 'OnHoldDate'
GROUP BY d.ID, d.LogDate
");

//echo "Step 11: Insert Data to ECReportTemp.tblTempECReportData Action pre-approve \n";
//mysqli_query($ECReportDBLink,
// "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, MasterOT, Description, ApprovedOpEx, AllocatedOpEx)
//SELECT o.ID, 'TE', o.MasterOT, o.OTRefNo, b.ApprovedOpEx, b.AllocatedOpEx
//FROM $insight_db_name.tblExpClaim e
//INNER JOIN $insight_db_name.tblOvTrvl o ON o.OTRefNo = e.OTRefNo AND o.FormStatus = 'A'
//INNER JOIN $insight_db_name.tblBRBudget b on b.OTNo = o.ID
//WHERE o.FormStatus = 'A'");

echo "Step 12: Insert Data to ECReportTemp.tblTempECReportData Action pre-approve have master \n";
mysqli_query($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, ApprovedOpEx, AllocatedOpEx)
SELECT r.ECID, 'TE' AS 'Action', SUM(b.ApprovedOpEx), SUM(b.AllocatedOpEx) 
FROM ECReportTemp.tblTempECReport r
INNER JOIN $insight_db_name.tblOvTrvl o ON o.OTRefNo = r.TENo AND o.FormStatus = 'A'
INNER JOIN $insight_db_name.tblOvTrvl o2 ON o2.ID = o.ID or o2.MasterOT = o.ID AND o2.FormStatus = 'A'
INNER JOIN $insight_db_name.tblBRBudget b ON b.OTNo = o2.ID
GROUP BY r.ECID;");

echo "Step 13: getActionUser = Verifier\n";
getActionUser('Verifier');
echo "Step 14: getActionUser = Approver\n";
getActionUser('Approver');
$sql = "SELECT 
e.ECID AS 'EC ID', 
e.CreatedBy AS 'Created By', 
e.Company AS 'Company', 
e.Requester AS 'Requester', 
e.VendorCode AS 'Vendor Code', 
e.StaffID AS 'Staff ID no.', 
CreateDate.LogDate AS 'Create Date',
SubmitDate.LogDate AS 'Submit Date', 
e.CCC, e.Department, 
e.ECstatus AS 'EC Status', 
e.CorporateCard AS 'Corporate Card', 
e.TENo AS 'T&E No', 
e.ClaimType AS 'Claim Type', 
TEBudget.ApprovedOpEx AS 'T&E budget amount in USD',
TEBudget.AllocatedOpEx AS 'T&E budget balance in USD',
e.ECCurrency AS 'EC Currency',
e.ECClaimAmount AS 'EC Claim Amount',
Verifier1.Description AS 'Verifier 1',
Verifier1Date.LogDate AS 'Verifier 1 Date',
Verifier2.Description AS 'Verifier 2',
Verifier2Date.LogDate AS 'Verifier 2 Date',
Verifier3.Description AS 'Verifier 3',
Verifier3Date.LogDate AS 'Verifier 3 Date',
Approver1.Description AS 'Approver 1',
Approver1Date.LogDate AS 'Approver 1 Date',
Approver2.Description AS 'Approver 2',
Approver2Date.LogDate AS 'Approver 2 Date',
Approver3.Description AS 'Approver 3',
Approver3Date.LogDate AS 'Approver 3 Date',
e.Finapprover AS 'Fin. Approver', 
FinApprovedDate.LogDate AS 'Fin. Approved Date',
e.CEOApprover AS 'CEO Approver',
CEOApprovedDate.LogDate AS 'CEO Approved Date',
e.VoucherDate AS 'Voucher Date', 
e.PaymentDate AS 'Payment Date', 
e.Processor AS 'Processor', 
PrerocessedDate.LogDate AS 'Prerocessed Date',
PaymentProcessor AS 'Payment Processor',
ProcessedDate.LogDate AS 'Processed Date',
DeniedDate.LogDate AS 'Denied Date',
OnHoldDate.LogDate AS 'On Hold Date',
ReasonforDeny.Description AS 'Reason for Deny',
ReasonforHold.Description AS 'Reason for Hold'
FROM ECReportTemp.tblTempECReport e
LEFT JOIN ECReportTemp.tblTempECReportData CreateDate ON CreateDate.ID = e.ECID AND CreateDate.Action = 'CreateDate'
LEFT JOIN ECReportTemp.tblTempECReportData SubmitDate ON SubmitDate.ID = e.ECID AND SubmitDate.Action = 'SubmitDate'
LEFT JOIN ECReportTemp.tblTempECReportData TEBudget ON TEBudget.ID = e.ECID AND TEBudget.Action = 'TE'
LEFT JOIN ECReportTemp.tblTempECReportData Verifier1 ON Verifier1.ID = e.ECID AND Verifier1.Action = 'Verifier1'
LEFT JOIN ECReportTemp.tblTempECReportData Verifier2 ON Verifier2.ID = e.ECID AND Verifier2.Action = 'Verifier2'
LEFT JOIN ECReportTemp.tblTempECReportData Verifier3 ON Verifier3.ID = e.ECID AND Verifier3.Action = 'Verifier3'
LEFT JOIN ECReportTemp.tblTempECReportData Verifier1Date ON Verifier1Date.ReferenceID = e.ECID AND Verifier1Date.Action = 'VerifierDate' AND Verifier1Date.ActionUser = Verifier1.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData Verifier2Date ON Verifier2Date.ReferenceID = e.ECID AND Verifier2Date.Action = 'VerifierDate' AND Verifier2Date.ActionUser = Verifier2.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData Verifier3Date ON Verifier3Date.ReferenceID = e.ECID AND Verifier3Date.Action = 'VerifierDate' AND Verifier3Date.ActionUser = Verifier3.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData Approver1 ON Approver1.ID = e.ECID AND Approver1.Action = 'Approver1'
LEFT JOIN ECReportTemp.tblTempECReportData Approver2 ON Approver2.ID = e.ECID AND Approver2.Action = 'Approver2'
LEFT JOIN ECReportTemp.tblTempECReportData Approver3 ON Approver3.ID = e.ECID AND Approver3.Action = 'Approver3'
LEFT JOIN ECReportTemp.tblTempECReportData Approver1Date ON Approver1Date.ReferenceID = e.ECID AND Approver1Date.Action = 'ApproverDate' AND Approver1Date.ActionUser = Approver1.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData Approver2Date ON Approver2Date.ReferenceID = e.ECID AND Approver2Date.Action = 'ApproverDate' AND Approver2Date.ActionUser = Approver2.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData Approver3Date ON Approver3Date.ReferenceID = e.ECID AND Approver3Date.Action = 'ApproverDate' AND Approver3Date.ActionUser = Approver3.ActionUser
LEFT JOIN ECReportTemp.tblTempECReportData FinApprovedDate ON FinApprovedDate.ID = e.ECID AND FinApprovedDate.Action = 'FinApprovedDate'
LEFT JOIN ECReportTemp.tblTempECReportData CEOApprovedDate ON CEOApprovedDate.ID = e.ECID AND CEOApprovedDate.Action = 'CEOApprovedDate'
LEFT JOIN ECReportTemp.tblTempECReportData PrerocessedDate ON PrerocessedDate.ID = e.ECID AND PrerocessedDate.Action = 'PrerocessedDate'
LEFT JOIN ECReportTemp.tblTempECReportData ProcessedDate ON ProcessedDate.ID = e.ECID AND ProcessedDate.Action = 'ProcessedDate'
LEFT JOIN ECReportTemp.tblTempECReportData DeniedDate ON DeniedDate.ID = e.ECID AND DeniedDate.Action = 'DeniedDate'
LEFT JOIN ECReportTemp.tblTempECReportData OnHoldDate ON OnHoldDate.ID = e.ECID AND OnHoldDate.Action = 'OnHoldDate'
LEFT JOIN ECReportTemp.tblTempECReportData ReasonforDeny ON ReasonforDeny.ID = e.ECID AND ReasonforDeny.Action = 'DENYReason'
LEFT JOIN ECReportTemp.tblTempECReportData ReasonforHold ON ReasonforHold.ID = e.ECID AND ReasonforHold.Action = 'HOLDReason'";

echo "Step 15: getSummary \n";
getSummary($sql, $filename);

function getActionUser ($Role) {
global $insight_db_name;
global $ECReportDBLink;
$sql = "
SELECT a.ReferenceID, a.Role, a.ActionUser, CONCAT(s.StaffNameLast,', ',s.StaffNameFirst,' ',s.StaffNickname) AS 'Name'
FROM $insight_db_name.tblPCActFlow a 
INNER JOIN ECReportTemp.tblTempECReport r ON a.LevelInd = 'EC' AND a.ActionUser != '' AND a.Role = '$Role' AND a.ReferenceID = r.ECID
LEFT JOIN $insight_db_name.tblStaffInfo s ON a.ActionUser = s.LoginName
ORDER BY a.ReferenceID, a.id;
";
$referenceID = 0;
$c = 0;
$result = mysqli_query($ECReportDBLink, $sql);
while ($row = mysqli_fetch_assoc($result)) {
  if ($referenceID != $row["ReferenceID"]) {
    $c = 1;
  } else {
    $c += 1;
  }
  $referenceID = $row["ReferenceID"];
  mysqli_query ($ECReportDBLink, "INSERT INTO ECReportTemp.tblTempECReportData (ID, Action, ActionUser, Description) values ($referenceID, '$row[Role]$c', '$row[ActionUser]', '$row[Name]');" );
}
}

