<?php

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

//include('../../../phpInc/config.inc.php');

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


// Load the base list
genSRBaseList();

// Generate the full data
genSRFullList();

close_connection();


function genSRBaseList()
{
	global $insightDBConn;

	//Empty the temp table before inserting new set of data
	$trunc_sql = "TRUNCATE TABLE tblRptSRCost";

	mysqli_query($insightDBConn, $trunc_sql);

	if (!mysqli_query($insightDBConn, $trunc_sql)) {
		die("Truncate tblRptSRCost error.\n");
	} //end-if


	// Extract SR Cost Information

	$insert_sql  = "INSERT INTO tblRptSRCost (SRID,CustomerID,ProductID,SalesRegion,SignedBDM,SRStatusID,MRR_USD,NRR_USD,SR_Operation_Date,SR_Start_Billing_Date,CreateDate) ";
	$insert_sql .= "select S.ID as SRID, CC.ID as CustomerID, P.ID as ProductID, SR.ID as SalesRegion, S.SignedBDM as SignedBDM, ";
	$insert_sql .= "S.SaleStatusID as SRStatusID, S.Revenue as MRR_USD, S.OT_Revenue as NRR_USD, ";
	$insert_sql .= "S.OperationD as SR_Operation_Date, S.BillingD as SR_Start_Billing_Date, now() as CreateDate ";
	$insert_sql .= "from tblSale S,tblCustomer CC, tblProduct P, tblSaleStatus SS, tblStaffInfo SI, tblReportingLevel R, tblStaffRegion SR ";
	$insert_sql .= "where ";
	$insert_sql .= "S.SaleStatusID='OP' and S.CustomerID = CC.ID and S.ProductID=P.ID and S.SaleStatusID=SS.ID and ";
	$insert_sql .= "S.SignedBDM=SI.LoginName and R.LoginName=S.SignedBDM and SR.ID=R.StaffRegionID ";
	$insert_sql .= "union ";
	$insert_sql .= "select distinct S.ID as SRID, CC.ID as CustomerID, P.ID as ProductID, SR.ID as SalesRegion, S.SignedBDM as SignedBDM, ";
	$insert_sql .= "S.SaleStatusID as SRStatusID, S.Revenue as MRR_USD, S.OT_Revenue as NRR_USD, ";
	$insert_sql .= "S.OperationD as SR_Operation_Date, S.BillingD as SR_Start_Billing_Date, now() as CreateDate ";
	$insert_sql .= "from tblPCCostItem C,tblSale S, tblCustomer CC, tblProduct P, tblSaleStatus SS, tblStaffInfo SI, tblReportingLevel R, tblStaffRegion SR ";
	$insert_sql .= "where ";
	$insert_sql .= "(C.ItemStatus = 'Active' or C.ItemStatus = 'Ordered' and (C.PrevID = 0 or C.PrevID is null)) ";
	$insert_sql .= "and C.SRNum>0 and C.SRNum<10000000 and S.ID=C.SRNum and ";
	$insert_sql .= "S.SaleStatusID!='OP' and S.CustomerID = CC.ID and S.ProductID=P.ID and S.SaleStatusID=SS.ID and ";
	$insert_sql .= "S.SignedBDM=SI.LoginName and R.LoginName=S.SignedBDM and SR.ID=R.StaffRegionID";

	//echo "insert_sql : " . $insert_sql . "\n\n";

	if (!mysqli_query($insightDBConn, $insert_sql)) {

		die("Error !! No record find in extract SR Cost Information.\n");
	}
}


function genSRFullList()
{
	global $insightDBConn;
	$query_sql  = "";
	$query_sql .= "SELECT SRID from tblRptSRCost";


	$res = mysqli_query($insightDBConn, $query_sql);

	if (mysqli_num_rows($res)) {

		$index = 0;
		$arrSRID = [];

		while ($row = mysqli_fetch_object($res)) {

			$arrSRID[$index] = $row->SRID;

			$index++;
		}


		for ($key = 0; $key < sizeof($arrSRID); $key++) {

			$MADirectCostMRC_USD = 0;
			$MADirectCostNRC_USD = 0;
			$ActualDirectCostMRC_USD = 0;
			$ActualDirectCostNRC_USD = 0;
			$MRC_Variance = 0;
			$NRC_Variance = 0;
			$MRC_Variance_Percent = 0;
			$NRC_Variance_Percent = 0;

			$arrMADirectCost = [];
			$arrActualDirectCost = [];

			$MADirectCostMRC_USD = updateMADirectCostMRC($arrSRID[$key]);
			$MADirectCostNRC_USD = updateMADirectCostNRC($arrSRID[$key]);

			$ActualDirectCostMRC_USD = updateActualDirectCostMRC($arrSRID[$key]);
			$ActualDirectCostNRC_USD = updateActualDirectCostNRC($arrSRID[$key]);


			$MRC_Variance = $MADirectCostMRC_USD - $ActualDirectCostMRC_USD;
			$NRC_Variance = $MADirectCostNRC_USD - $ActualDirectCostNRC_USD;


			if ($MADirectCostMRC_USD == 0)
				{$MRC_Variance_Percent = 0;}
			else
				{$MRC_Variance_Percent = ($MRC_Variance / $MADirectCostMRC_USD) * 100;}
			
			if ($MADirectCostNRC_USD)
				{$NRC_Variance_Percent == 0;}
			else
				{$NRC_Variance_Percent = ($NRC_Variance / $MADirectCostNRC_USD) * 100;}
			

			updateVariance($arrSRID[$key], $MADirectCostMRC_USD, $MADirectCostNRC_USD, $ActualDirectCostMRC_USD, $ActualDirectCostNRC_USD, $MRC_Variance, $NRC_Variance, $MRC_Variance_Percent, $NRC_Variance_Percent);
		}
	}

	echo "Compeleted" . "\n\n";
}


function updateMADirectCostMRC($SRID)
{
	global $insightDBConn;
	$MADirectCostMRC_USD = 0;

	$query_sql  = "";
	$query_sql .= "SELECT D.SalesID AS SR_No, ifnull(sum( round( D.UnitCost * D.ExRate_USD / ge.Sequence, 2 ) ),0) AS MADirectCostMRC_USD ";
	$query_sql .= "FROM tblCostAnal_Details D ";
	$query_sql .= "INNER JOIN tblGenericCode ge ON ge.CodeType = 'MRCUOM' ";
	$query_sql .= "AND ge.CodeValue = D.UOM ";
	$query_sql .= "LEFT JOIN tblCirCost_Header CH ON CH.ID = D.HeaderID ";
	$query_sql .= "LEFT JOIN tblSale S ON S.ID = D.SalesID ";
	$query_sql .= "WHERE ";
	$query_sql .= "CH.ID is not NULL ";
	$query_sql .= "and D.VendorType in ('EXTERNAL','REACH','GROUP') ";
	$query_sql .= "and D.SalesID = " . $SRID;

	//echo "query_sql : " . $query_sql . "\n\n";

	$result = mysqli_query($insightDBConn, $query_sql);
	$resRow = mysqli_fetch_row($result);

	$resSRID = $resRow[0];
	$MADirectCostMRC_USD = $resRow[1];

	return $MADirectCostMRC_USD;
}

function updateMADirectCostNRC($SRID)
{
	global $insightDBConn;
	$MADirectCostNRC_USD = 0;

	$query_sql  = "";
	$query_sql .= "SELECT D.SalesID as SR_No, ifnull(sum(round(D.UnitCost*D.Quantity*D.ExRate_USD,2)),0) as MADirectCostNRC_USD ";
	$query_sql .= "FROM tblCostAnal_Details D ";
	$query_sql .= "LEFT JOIN tblCirCost_Header CH on CH.ID=D.HeaderID ";
	$query_sql .= "LEFT JOIN tblSale S on S.ID=D.SalesID ";
	$query_sql .= "WHERE ";
	$query_sql .= "CH.ID is not NULL ";
	$query_sql .= "and D.VendorType in ('EXTERNAL','REACH','GROUP') ";
	$query_sql .= "and D.UOM not in ('MM','3M','YR') ";
	$query_sql .= "and D.SalesID = " . $SRID;


	//echo "query_sql : " . $query_sql . "\n\n";

	$result = mysqli_query($insightDBConn, $query_sql);
	$resRow = mysqli_fetch_row($result);

	$resSRID = $resRow[0];
	$MADirectCostNRC_USD = $resRow[1];

	return $MADirectCostNRC_USD;
}

function updateActualDirectCostMRC($SRID)
{
	global $insightDBConn;
	$ActualDirectCostMRC_USD = 0;

	$query_sql  = "";
	$query_sql .= "SELECT c.SRNum, ifnull(sum( c.UnitCost * x.Rate / g.Sequence ),0) AS ActualDirectCostMRC_USD ";
	$query_sql .= "FROM tblPCCostItem c ";
	$query_sql .= "INNER JOIN tblExchange x ON x.CurrencyFrom = c.Currency AND x.CurrencyTo = 'USD' ";
	$query_sql .= "INNER JOIN tblGenericCode g ON g.CodeType = 'MRCUOM' AND g.CodeValue = c.UOM ";
	$query_sql .= "WHERE c.CostType = 'COSD' ";
	$query_sql .= "and (c.ItemStatus = 'Active' or c.ItemStatus = 'Ordered' and (c.PrevID = 0 or c.PrevID is null)) ";
	$query_sql .= "and c.SRNum = '" . $SRID . "' ";

	//echo "query_sql : " . $query_sql . "\n\n";

	$result = mysqli_query($insightDBConn, $query_sql);
	$resRow = mysqli_fetch_row($result);

	$resSRID = $resRow[0];
	$ActualDirectCostMRC_USD = $resRow[1];

	return $ActualDirectCostMRC_USD;
}


function updateActualDirectCostNRC($SRID)
{
	global $insightDBConn;
	$ActualDirectCostNRC_USD = 0;

	$query_sql  = "";
	$query_sql .= "SELECT c.SRNum, ifnull(sum( c.UnitCost * c.Quantity * x.Rate ),0) AS ActualDirectCostNRC_USD ";
	$query_sql .= "FROM tblPCCostItem c ";
	$query_sql .= "INNER JOIN tblExchange x ON x.CurrencyFrom = c.Currency AND x.CurrencyTo = 'USD' ";
	$query_sql .= "WHERE c.CostType = 'COSD' ";
	$query_sql .= "and c.UOM not in (select CodeValue from tblGenericCode where CodeType = 'MRCUOM') ";
	$query_sql .= "and (c.ItemStatus = 'Active' or c.ItemStatus = 'Ordered' and (c.PrevID = 0 or c.PrevID is null)) ";
	$query_sql .= "and c.SRNum = '" . $SRID . "' ";

	//echo "query_sql : " . $query_sql . "\n\n";

	$result = mysqli_query($insightDBConn, $query_sql);
	$resRow = mysqli_fetch_row($result);

	$resSRID = $resRow[0];
	$ActualDirectCostNRC_USD = $resRow[1];

	return $ActualDirectCostNRC_USD;
}


function updateVariance($SRID, $MADirectCostMRC_USD, $MADirectCostNRC_USD, $ActualDirectCostMRC_USD, $ActualDirectCostNRC_USD, $MRC_Variance, $NRC_Variance, $MRC_Variance_Percent, $NRC_Variance_Percent)
{
	global $insightDBConn;
	$update_sql  = "";
	$update_sql .= "UPDATE tblRptSRCost set ";
	$update_sql .= "MADirectCostMRC_USD = " . $MADirectCostMRC_USD . ",";
	$update_sql .= "MADirectCostNRC_USD = " . $MADirectCostNRC_USD . ",";
	$update_sql .= "ActualDirectCostMRC_USD = " . $ActualDirectCostMRC_USD . ",";
	$update_sql .= "ActualDirectCostNRC_USD = " . $ActualDirectCostNRC_USD . ",";
	$update_sql .= "MRC_Variance = " . $MRC_Variance . ",";
	$update_sql .= "NRC_Variance = " . $NRC_Variance . ", ";
	$update_sql .= "MRC_Variance_Percent = " . $MRC_Variance_Percent . ",";
	$update_sql .= "NRC_Variance_Percent = " . $NRC_Variance_Percent;
	$update_sql .= " WHERE SRID = " . $SRID;

	//echo "update_sql : " . $update_sql . "\n\n";

	mysqli_query($insightDBConn, $update_sql);
}
close_connection();