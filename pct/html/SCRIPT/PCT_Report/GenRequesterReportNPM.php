<?php
echo __FILE__." start\n";
/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

Pre-SIT URL
https://dev-ninha1-hht5.it.pccwglobal.com/nis7-dev/isdReports/php-script/ISD/html/SCRIPT/ISD2PFMS/PFMS_Usage_list.php

 */

include_once realpath(__DIR__ . "/../Rpt_Common/Rpt_init.inc.php");

//include_once phpInc_root . "email.inc.php";
//include_once isd_rpt_common . "mail_functions.php";

/*
Setup db connection
===================================================================
 */

$rpt_cfg_file_01 = phpInc_root . "/config.inc.php";
/*
$cfg_name_01 = "/config.inc.isdreport_01.php";
$cfg_name_02 = "/config.inc.cost_report_02.php";
$cfg_name_03 = "/config.inc.cost_report_03.php";

$rpt_cfg_file_01 = phpInc_root . $cfg_name_01;
$rpt_cfg_file_02 = phpInc_root . $cfg_name_02;
$rpt_cfg_file_03 = phpInc_root . $cfg_name_03;	*/

//$rpt_cfg_file = __DIR__ . $cfg_name;
if (file_exists($rpt_cfg_file_01)) {

	include $rpt_cfg_file_01;
	$insightDBConn_01 = $insightDBConn;

	//include $rpt_cfg_file_02;
	//$insightDBConn_02 = $insightDBConn;
} else {
	echo "$rpt_cfg_file_01 cannot be found$lf";
	echo script_file . "$lf";
	exit();
}

$insightDBConn = $insightDBConn_01;
mysqli_set_charset($insightDBConn, "utf8");

//$script_path = "/var/www/WebHynet/htdocs/SCRIPT/PCT_Report";
//$command = "mysql -u $dbuser -p$dbpassword -h $updatehost -D $updatedatabase < $script_path";
//$output = exec($command . '/RequesterReportNPM.sql');

$query_01 = "TRUNCATE TABLE tblTempPRRequesterReportData";
mysqli_query($insightDBConn, $query_01);
echo "query 01 executed\n";

$query_02 = "insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
	select h.ID, 'PRType', 'I', count(d.ID), d.OrderType from tblPCReqHeader h
	inner join tblPCReqDetail d on d.ReqID = h.ID
	group by h.ID
	having count(if(d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), d.ID, null)) > count(if(d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), d.ID, null))
";
mysqli_query($insightDBConn, $query_02);
echo "query 02 executed\n";

$query_03 = "insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
	select h.ID, 'PRType', 'D', count(d.ID), d.OrderType from tblPCReqHeader h
	inner join tblPCReqDetail d on d.ReqID = h.ID
	group by h.ID
	having count(if(d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), d.ID, null)) <= count(if(d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), d.ID, null))
";
mysqli_query($insightDBConn, $query_03);
echo "query 03 executed\n";

$query_04 = "insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
	select b.ID, 'BRType', 'I', count(l.ID), l.OrderType from tblBRBudget b
	inner join tblBRBudgetLine l on l.BRID = b.ID
	group by b.ID
	having count(if(l.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), l.ID, null)) > count(if(l.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), l.ID, null))
";
mysqli_query($insightDBConn, $query_04);
echo "query 04 executed\n";

$query_05 = "insert into tblTempPRRequesterReportData (ID, Action, Description, Amount, Description1)
	select b.ID, 'BRType', 'D', count(l.ID), l.OrderType from tblBRBudget b
	inner join tblBRBudgetLine l on l.BRID = b.ID
	group by b.ID
	having count(if(l.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE'), l.ID, null)) <= count(if(l.OrderType in ('RENEW','ASSIGNMENT','CONTINUE'), l.ID, null))
";

mysqli_query($insightDBConn, $query_05);
echo "query 05 executed\n";

$query_06 = "insert into tblTempPRRequesterReportData (ID, Action, Description)
	select t.ID, 'CTType', 'I' from tblPCTermReq t
	inner join tblPCCostItem c on c.id = t.prevcostitemid
	inner join tblPCReqDetail d on d.id = c.ReqDetailID
	where d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE')
";
mysqli_query($insightDBConn, $query_06);
echo "query 06 executed\n";

$query_07 = "insert into tblTempPRRequesterReportData (ID, Action, Description)
	select t.ID, 'CTType', 'D' from tblPCTermReq t
	inner join tblPCCostItem c on c.id = t.prevcostitemid
	inner join tblPCReqDetail d on d.id = c.ReqDetailID
	where d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE')
";
mysqli_query($insightDBConn, $query_07);
echo "query 07 executed\n";

$query_08 = "insert into tblTempPRRequesterReportData (ID, Action, Description)
	select c.ID, 'CIType', 'I' from tblPCCostItem c
	inner join tblPCReqDetail d on d.id = c.ReqDetailID
	where d.OrderType in ('NEW_GOODS','NEW_SERVIC','REPLACE','UPGRADE','DOWNGRADE','RELOCATE')
";
mysqli_query($insightDBConn, $query_08);
echo "query 08 executed\n";

$query_09 = "insert into tblTempPRRequesterReportData (ID, Action, Description)
	select c.ID, 'CIType', 'D' from tblPCCostItem c
	inner join tblPCReqDetail d on d.id = c.ReqDetailID
	where d.OrderType in ('RENEW','ASSIGNMENT','CONTINUE')
";
mysqli_query($insightDBConn, $query_09);
echo "query 09 executed\n";

$query_10 = "insert into tblTempPRRequesterReportData (Amount, Action, Description, LogDate)
	select l.ReferenceID, 
	CASE 
	WHEN (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) THEN 'PRSubmit'
	WHEN (l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit')) THEN 'CTSubmit'
	END AS 'Action',
	l.LogUser,
	l.LogDate 
	from tblPCEventLog l
	inner join tblStaffGps pcc on pcc.LoginName = l.LogUser and pcc.GroupID = 'PCC'
	inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
	WHERE (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) or 
	(l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit'))
	group by 
	(CASE 
	WHEN (l.LevelInd = 'ReqHeader' and ((l.Action = 'Submit' AND l.Description = 'Submitted') OR l.Action = 'ReSubmit')) THEN 'PRSubmit'
	WHEN (l.LevelInd = 'TermHeader' and ((l.Action = 'Submit' AND  l.Description = 'Submit') OR l.Action = 'ReSubmit')) THEN 'CTSubmit'
	END), l.ID";
mysqli_query($insightDBConn, $query_10);
echo "query 10 executed\n";

$query_11 = "insert into tblTempPRRequesterReportData (Amount, Action, Description, LogDate)
	select r.CostItemID, 'CIReceived', r.CreateUser, r.CreateDate from tblPCReceipts r
	inner join tblStaffGps pcc on pcc.LoginName = r.CreateUser and pcc.GroupID = 'PCC'
	inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1 and pcc.Region = g.CodeCat
	group by r.CostItemID, r.CreateUser, date(r.CreateDate)";
mysqli_query($insightDBConn, $query_11);
echo "query 11 executed\n";

$query_12 = "insert into tblTempPRRequesterReportData (ID, Action, Description, LogDate)
	select h.ID, 'PRCreated', h.CreateUser, h.CreateDate from tblPCReqHeader h
	inner join tblStaffGps pcc on pcc.LoginName = h.CreateUser and pcc.GroupID = 'PCC'
	inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
";
mysqli_query($insightDBConn, $query_12);
echo "query 12 executed\n";

$query_13 = "insert into tblTempPRRequesterReportData (ID, Action, Description, LogDate)
	select b.ID, 'BRCreated', b.CreateUser, b.CreateDate from tblBRBudget b
	inner join tblStaffGps pcc on pcc.LoginName = b.CreateUser and pcc.GroupID = 'PCC'
	inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
";
mysqli_query($insightDBConn, $query_13);
echo "query 13 executed\n";

$query_14 = "insert into tblTempPRRequesterReportData (ID, Action, Description)
	select c.ID, 'CIAwtReceipt', c.RequestUser
	from tblPCCostItem c 
	inner join tblStaffGps pcc on pcc.LoginName = c.RequestUser and pcc.GroupID = 'PCC'
	inner join tblGenericCode g on g.CodeType = 'ReqGrpName' and pcc.Region = g.CodeCat and g.ActiveFlag = 1
	where c.ItemStatus = 'Ordered'
";
mysqli_query($insightDBConn, $query_14);
echo "query 14 executed\n";

$query_15 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRSubmitI', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
	where p.Action = 'PRType' and p.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_15);
echo "query 15 executed\n";

$query_16 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRSubmitD', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
	where p.Action = 'PRType' and p.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_16);
echo "query 16 executed\n";

$query_17 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRLSubmitI', u.Description, u.LogDate, sum(p.Amount) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
	where p.Action = 'PRType' and p.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_17);
echo "query 17 executed\n";

$query_18 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRLSubmitD', u.Description, u.LogDate, sum(p.Amount) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRSubmit' and u.Amount = p.ID
	where p.Action = 'PRType' and p.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_18);
echo "query 18 executed\n";

$query_19 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'CIReceivedI', u.Description, u.LogDate, count(distinct(c.ID)) from tblTempPRRequesterReportData c
	inner join tblTempPRRequesterReportData u on u.Action = 'CIReceived' and u.Amount = c.ID
	where c.Action = 'CIType' and c.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_19);
echo "query 19 executed\n";

$query_20 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'CIReceivedD', u.Description, u.LogDate, count(distinct(c.ID)) from tblTempPRRequesterReportData c
	inner join tblTempPRRequesterReportData u on u.Action = 'CIReceived' and u.Amount = c.ID
	where c.Action = 'CIType' and c.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_20);
echo "query 20 executed\n";

$query_21 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'CTSubmitI', u.Description, u.LogDate, count(t.ID) from tblTempPRRequesterReportData t
	inner join tblTempPRRequesterReportData u on u.Action = 'CTSubmit' and u.Amount = t.ID
	where t.Action = 'CTType' and t.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_21);
echo "query 21 executed\n";

$query_22 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'CTSubmitD', u.Description, u.LogDate, count(t.ID) from tblTempPRRequesterReportData t
	inner join tblTempPRRequesterReportData u on u.Action = 'CTSubmit' and u.Amount = t.ID
	where t.Action = 'CTType' and t.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_22);
echo "query 22 executed\n";

$query_23 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'BRCreatedI', u.Description, u.LogDate, count(b.ID) from tblTempPRRequesterReportData b
	inner join tblTempPRRequesterReportData u on u.Action = 'BRCreated' and u.ID = b.ID
	where b.Action = 'BRType' and b.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_23);
echo "query 23 executed\n";

$query_24 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'BRCreatedD', u.Description, u.LogDate, count(b.ID) from tblTempPRRequesterReportData b
	inner join tblTempPRRequesterReportData u on u.Action = 'BRCreated' and u.ID = b.ID
	where b.Action = 'BRType' and b.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_24);
echo "query 24 executed\n";

$query_25 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRCreatedI', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRCreated' and u.ID = p.ID
	where p.Action = 'PRType' and p.Description = 'I'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_25);
echo "query 25 executed\n";

$query_26 = "insert into tblTempPRRequesterReportData (Action, Description, LogDate, Amount)
	select 'PRCreatedD', u.Description, u.LogDate, count(p.ID) from tblTempPRRequesterReportData p
	inner join tblTempPRRequesterReportData u on u.Action = 'PRCreated' and u.ID = p.ID
	where p.Action = 'PRType' and p.Description = 'D'
	group by u.Description, u.LogDate
";
mysqli_query($insightDBConn, $query_26);
echo "query 26 executed\n";

$query_27 = "truncate table tblTempPRRequesterReport";
mysqli_query($insightDBConn, $query_27);
echo "query 27 executed\n";

$query_28 = "insert into tblTempPRRequesterReport (LogDate, LoginName)
	select d.LogDate, d.Description from tblTempPRRequesterReportData d
	where d.Action in ('PRSubmit', 'CTSubmit', 'PRCreated', 'BRCreated')
	group by d.Description, d.LogDate
";
mysqli_query($insightDBConn, $query_28);
echo "query 28 executed\n";

$query_29 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRSubmitI on PRSubmitI.Action = 'PRSubmitI' and PRSubmitI.Description = d.LoginName and PRSubmitI.LogDate = d.LogDate
	set d.PRSubmitI = PRSubmitI.Amount
";
mysqli_query($insightDBConn, $query_29);
echo "query 29 executed\n";

$query_30 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRSubmitD on PRSubmitD.Action = 'PRSubmitD' and PRSubmitD.Description = d.LoginName and PRSubmitD.LogDate = d.LogDate
	set d.PRSubmitD = PRSubmitD.Amount
";
mysqli_query($insightDBConn, $query_30);
echo "query 30 executed\n";

$query_31 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRLSubmitI on PRLSubmitI.Action = 'PRLSubmitI' and PRLSubmitI.Description = d.LoginName and PRLSubmitI.LogDate = d.LogDate
	set d.PRLSubmitI = PRLSubmitI.Amount
";
mysqli_query($insightDBConn, $query_31);
echo "query 31 executed\n";

$query_32 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRLSubmitD on PRLSubmitD.Action = 'PRLSubmitD' and PRLSubmitD.Description = d.LoginName and PRLSubmitD.LogDate = d.LogDate
	set d.PRLSubmitD = PRLSubmitD.Amount
";
mysqli_query($insightDBConn, $query_32);
echo "query 32 executed\n";

$query_33 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData CTSubmitI on CTSubmitI.Action = 'CTSubmitI' and CTSubmitI.Description = d.LoginName and CTSubmitI.LogDate = d.LogDate
	set d.CTSubmitI = CTSubmitI.Amount
";
mysqli_query($insightDBConn, $query_33);
echo "query 33 executed\n";

$query_34 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData CTSubmitD on CTSubmitD.Action = 'CTSubmitD' and CTSubmitD.Description = d.LoginName and CTSubmitD.LogDate = d.LogDate
	set d.CTSubmitD = CTSubmitD.Amount
";
mysqli_query($insightDBConn, $query_34);
echo "query 34 executed\n";

$query_35 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData BRCreatedI on BRCreatedI.Action = 'BRCreatedI' and BRCreatedI.Description = d.LoginName and BRCreatedI.LogDate = d.LogDate
	set d.BRCreatedI = BRCreatedI.Amount
";
mysqli_query($insightDBConn, $query_35);
echo "query 35 executed\n";

$query_36 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData BRCreatedD on BRCreatedD.Action = 'BRCreatedD' and BRCreatedD.Description = d.LoginName and BRCreatedD.LogDate = d.LogDate
	set d.BRCreatedD = BRCreatedD.Amount
";
mysqli_query($insightDBConn, $query_36);
echo "query 36 executed\n";

$query_37 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRCreatedI on PRCreatedI.Action = 'PRCreatedI' and PRCreatedI.Description = d.LoginName and PRCreatedI.LogDate = d.LogDate
	set d.PRCreatedI = PRCreatedI.Amount
";
mysqli_query($insightDBConn, $query_37);
echo "query 37 executed\n";

$query_38 = "update tblTempPRRequesterReport d 
	inner join tblTempPRRequesterReportData PRCreatedD on PRCreatedD.Action = 'PRCreatedD' and PRCreatedD.Description = d.LoginName and PRCreatedD.LogDate = d.LogDate
	set d.PRCreatedD = PRCreatedD.Amount
";
mysqli_query($insightDBConn, $query_38);
echo "query 38 executed\n";

$query_39 = "update tblTempPRRequesterReportData u
	inner join tblTempPRRequesterReportData c on c.ID = u.Amount and c.Action = 'CIType'
	set u.Description1 = c.Description
	where u.Action = 'CIReceived'
";
mysqli_query($insightDBConn, $query_39);
echo "query 39 executed\n";

$query_40 = "update tblTempPRRequesterReportData u
	inner join tblTempPRRequesterReportData c on c.ID = u.ID and c.Action = 'CIType'
	set u.Description1 = c.Description
	where u.Action = 'CIAwtReceipt'
";
mysqli_query($insightDBConn, $query_40);
echo "query 40 executed\n";

close_connection();
echo __FILE__." end\n";