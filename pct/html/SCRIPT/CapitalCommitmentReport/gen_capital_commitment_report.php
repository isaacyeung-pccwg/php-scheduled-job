<?php
// File holder Kevin @ Jul 2018 Task# 47293
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.apreport.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/email.inc.php"));


function d($m) {
	echo "$m\r\n";
}

$rptDateMonth = @date("d F Y");
//$expiryDate   = @date("Y-m-d", @strtotime(date("Y-m-d", @strtotime($StaringDate))." + 365 day"));

d("Start to generate report ... ");

genReportFile();

function genReportFile() {

	global $APReportDBLink;

	d("Generate Report");

	// For Report Header
	$apReportHeader = "Budget Request ID, Budget Description, Capex/Opex Ref. No, Project no.,SRNum, USN, WONum, Budget Item Type,";
	$apReportHeader .= "PO Num, Vendor Name, Vendor Code, Signed Co., Cost Item ID, Cost Item Status, Currency, Unit Cost, Quantity,";
	$apReportHeader .= "Item Code, Local Currency Amount, USD Amount, IS no, Multi IS, Invoice Status, Voucher Num, Voucher Post Date, GLCode,";
	$apReportHeader .= "Cost Item Description, Bill Period, UOM, Billing Start Date, Billing End Date, Received Qty, Receiving Date,";
	$apReportHeader .= "Reach Cost, Cost Cat, Cost Subcat, Nomenclate, CCC, Cost Type, Vendor Type, PO Line Num, Customer Name,";
	$apReportHeader .= "Core Product, Product, Sales Name, Sale Status, Centre Name, RequestUser, Rate";

	$RptName = "000317_Capital_Commitment_Report_".date("Y-m-d-H-i-s").".csv";
	$RptNameErr = "000317_Capital_Commitment_Report_".date("Y-m-d-H-i-s").".csv";

	//$RptPath = "../../../htdocs/ReportCenter/files/";
	$RptPath = __PCT_PHP_RPT_CENTER_FILES_CRYSTAL__;
	// $TmpPath = "./tmp/";
	$Rpt = $RptPath.$RptName;
	$RptErr = $RptPath.$RptNameErr;

	$fp = fopen($Rpt, "w");
	$fpe = fopen($RptErr, "w");

	fwrite($fp, $apReportHeader."\n");
	fwrite($fpe, $apReportHeader."\n");

	$q = "SELECT clb.BRID, clb.Description, clb.RefNum, clb.ProjectNum, clb.SRNum, clb.UniversalServiceNumber, clb.WONum, clb.BudgetType, clb.PONum, clb.SignedCo, clb.VendorName, ";
	$q .= "base.CostItemID, base.CostItemStatus, base.Currency, base.UnitCost, base.Quantity, base.ItemCode, ";
	$q .= "base.LocalCurAmount, base.USDAmount, cmi.ISNum, cmi.MultiIS, cmi.InvoiceStatus, cmi.VoucherNum, DATE_FORMAT(cmi.VoucherPostDate, '%Y-%b-%d') as VoucherPostDate, ";
	$q .= "base.GLCode, base.CostItemDesc, base.ReceivedQty, DATE_FORMAT(base.ReceivingDate, '%Y-%b-%d') as ReceivingDate, base.BillPeriodDesc, base.UOM, ";
	$q .= "DATE_FORMAT(base.BillingStartDate, '%Y-%b-%d') as BillingStartDate, DATE_FORMAT(base.BillingEndDate, '%Y-%b-%d') as BillingEndDate, base.ReachCost, ";
	$q .= "base.CostCatDesc, base.CostSubcatDesc, base.Nomenclate, base.CCC, base.VendorCode, base.CostTypeDesc, base.VendorType, base.POLineNum, base.CustomerName, ";
	$q .= "base.CoreProduct, base.ProductDesc, base.SalesName, base.SaleStatus, base.CentreName, base.RequestUser, base.Rate ";
	$q .= "FROM tblCapitalCommitmentBase base ";
	$q .= "left join tblCostItemMatchedIS cmi on cmi.CostItemID = base.CostItemID ";
	$q .= "left join tblCostItemLinkedBR clb on clb.CostItemID = base.CostItemID ";
	$q .= "group by base.CostItemID order by base.CostItemID";
	$q = mysqli_query($APReportDBLink, $q);


	if (mysqli_num_rows($q)) {
		$index = 0;
		while ($row = mysqli_fetch_object($q)) {
			$line  = "";

			$line .= "\"". $row->BRID ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->Description)) ."\",";
			$line .= "\"". $row->RefNum ."\",";
			$line .= "\"". $row->ProjectNum ."\",";
			$line .= "\"". $row->SRNum ."\",";
			$line .= "\"". $row->UniversalServiceNumber ."\",";
			$line .= "\"". $row->WONum ."\",";
			$line .= "\"". $row->BudgetType ."\",";
			$line .= "\"". $row->PONum ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->VendorName)) ."\",";
			$line .= "\"". $row->VendorCode ."\",";
			$line .= "\"". $row->SignedCo ."\",";
			$line .= "\"". $row->CostItemID ."\",";
			$line .= "\"". $row->CostItemStatus ."\",";
			$line .= "\"". $row->Currency ."\",";
			$line .= "\"". $row->UnitCost ."\",";
			$line .= "\"". $row->Quantity ."\",";
			$line .= "\"". $row->ItemCode ."\",";
			$line .= "\"". $row->LocalCurAmount ."\",";
			$line .= "\"". $row->USDAmount ."\",";
			$line .= "\"". $row->ISNum ."\",";
			$line .= "\"". $row->MultiIS ."\",";
			$line .= "\"". $row->InvoiceStatus ."\",";
			$line .= "\"". $row->VoucherNum ."\",";
			$line .= "\"". $row->VoucherPostDate ."\",";
			$line .= "\"". $row->GLCode ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CostItemDesc)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->BillPeriodDesc)) ."\",";
			$line .= "\"". $row->UOM ."\",";
			$line .= "\"". $row->BillingStartDate ."\",";
			$line .= "\"". $row->BillingEndDate ."\",";
			$line .= "\"". $row->ReceivedQty ."\",";
			$line .= "\"". $row->ReceivingDate ."\",";
			$line .= "\"". $row->ReachCost ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CostCatDesc)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CostSubcatDesc)) ."\",";
			$line .= "\"". $row->Nomenclate ."\",";
			$line .= "\"". $row->CCC ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CostTypeDesc)) ."\",";
			$line .= "\"". $row->VendorType ."\",";
			$line .= "\"". $row->POLineNum ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CustomerName)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CoreProduct)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->ProductDesc)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->SalesName)) ."\",";
			$line .= "\"". $row->SaleStatus ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->CentreName)) ."\",";
			$line .= "\"". replaceDoubleQuotes(removeNonASCIIChr($row->RequestUser)) ."\",";
			$line .= "\"". $row->Rate ."\",";

			fwrite($fp, $line."\n");
		}

		fclose($fp);
		fclose($fpe);

		// rename($Rpt, $RptPath.$RptName);
		// rename($RptErr, $RptPath.$RptNameErr);

//		$rptDateMonth = @date("d F Y");
//		$expiryDate   = @date("Y-m-d", @strtotime(date("Y-m-d", @strtotime($StaringDate))." + 365 day"));

		//if (addToReportCenter($RptName, $rptDateMonth, $expiryDate)) {
			if (sendCCReportEmail()) {
				return true;
			} else {
				d("Error !! Can't send email to recipients, please check it.");
				return false;
			}
		//} else {
			//d("Error !! Can't add to Report Center, please check it. [{$RptName}]");
			//return false;
		//}

	} else {
		d("Warning !! No report data be generated, please check it.");
		return false;
	}
}

//function addToReportCenter($reportName, $rptDateMonth, $expiryDate, $verDesc = "") {
//	global $insightDBConn, $apVersion;
//
//	$reportID = 317;
//
//	if (!mysqli_query($insightDBConn,"INSERT INTO tblReportFile (ReportID, FileName, Description, ExpiryDate) VALUES ('317', 'files/{$reportName}', '{$rptDateMonth} {$verDesc}', '{$expiryDate}')")) {
//		d("Insert Error: 317-{$reportName}-{$rptDateMonth} {$verDesc}-{$expiryDate}");
//		return false;
//	}
//	return true;
//}

function sendCCReportEmail() {
	global $insightDBConn, $APReportDBLink, $argv;

	$groupID = "R307";
	$subject = "Monthly Capital Commitment Report has been uploaded to INsight successfully";
	$emailList = [];

	//send Email
	if (isset($argv[1]) && $argv[1] == "test") {
		$emailList = ["valenswong@pccwglobal.com"/*, "klaw@pccwglobal.com"*/];
	} else {
		$q = mysqli_query($insightDBConn,"select email from tblStaffGps g, tblStaffInfo s where g.loginname = s.loginname and s.DateQuit IS NULL AND g.groupid = '{$groupID}'");
		if (mysqli_num_rows($q)) {
			$i = 0;
			while ($r = mysqli_fetch_object($q)) {
				$emailList[$i++] = $r->email;
			}
		} else {
			d("Error !! No recipient found.");
			return false;
		}
	}

	$message = "Dear Insight User,\r\n\r\n";
	//$message .= "Please be informed that this report has been uploaded to INsight successfully. If you have any problems viewing the report, please let IT know at insight@pccwglobal.com.\r\n\r\n";
	$message .= "Please be informed that this report has been uploaded to INsight successfully.\r\n";
	$message .= "To access the report, please login to Insight and follow below steps to the report page.\r\n";
	$message .= "\t1.\tFrom main menu, choose 'Portals and Tools'.\r\n";
	$message .= "\t2.\tChoose 'Reports' under the 'Portals and Tools' menu.\r\n";
	$message .= "\r\nIf you have any problems viewing the report, please let IT know at insight@pccwglobal.com.\r\n\r\n";
	$message .= "Regards,\r\n";
	$message .= "PCCW global - IT\r\n";

	if (isset($argv[1]) && $argv[1] == "test") {
		$emailList = ["valenswong@pccwglobal.com" /*, "klaw@pccwglobal.com"*/];
	}
	
	return smtp_mailcc($emailList, $emailList, $subject, $message, "insight-noreply@pccwglobal.com", "Insight Report", []);
}

function removeNonASCIIChr($str) {
	return preg_replace('/[^(\x20-\x7F)]*/','', $str);
}

function replaceDoubleQuotes($str) {
	return str_replace('"', '`', $str);
}
