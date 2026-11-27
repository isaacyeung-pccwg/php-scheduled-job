<?php

include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/CopyToAPReportTemp.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.apreport.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));


$scriptBasename = basename(__FILE__, ".php");
$executeDatetime = $now = date("Y-m-d H:i:s");
$logPrefix = "$scriptBasename@$executeDatetime: ";


d("start");

copyToAPReportTemp();
genCostItemBaseTable();                    // Geneate Base Table for collection Cost Item Information
genCostItemMatchedISTable();            // Geneate CostItemMatchedIS Table for collection Cost Item matched with which IS
genCostItemLinkedBRTable();                // Geneate CostItemLinkedBR Table for collection Cost Item linked with which BR

genReportFile();

d("finished");

function genCostItemBaseTable()
{
    global $APReportDBLink;

    mysqli_query($APReportDBLink, "START TRANSACTION");

    d("Create tblCapitalCommitmentBase ...");

    mysqli_query($APReportDBLink, "DROP TABLE tblCapitalCommitmentBase");

    // Extract Cost Item Information
    $q = "CREATE TABLE tblCapitalCommitmentBase (ID INT AUTO_INCREMENT PRIMARY KEY) ";
    $q .= "select c.ID as CostItemID, c.ReqDetailID, c.BudgetItemID, v.CoName as VendorName,c.VendorCode as VendorCode,s.CoName as SignedCo, ";
    $q .= "c.PONum,c.POLineNum,c.GLCode,c.CCC,c.SRNum,c.UniversalServiceNumber,c.WONum,c.ProjectNum,ct.Description as CostTypeDesc,c.VendorType, ";
    $q .= "c.ReachCost,cc.Description as CostCatDesc,cs.Description as CostSubcatDesc,c.Nomenclate,REPLACE(c.Description,'\"','') as CostItemDesc,b.Description as BillPeriodDesc, ";
    $q .= "u.Description as UOM,c.Currency,c.UnitCost,x.Rate,c.Quantity,(c.UnitCost*c.Quantity) as LocalCurAmount,c.USDAmount,c.StartDate as BillingStartDate, ";
    $q .= "c.EndDate as BillingEndDate,cu.CustomerName,pr.CoreProduct,pr.ProductDescription as ProductDesc, c.TotalReceiveQty as ReceivedQty, c.FirstReceiveDate as ReceivingDate, ";
    $q .= "concat(bdm.StaffNameLast,', ',bdm.StaffNameFirst,' ',bdm.StaffNickname) as SalesName,st.StatusName as SaleStatus,pc.CentreName, ";
    $q .= "concat(rq.StaffNameLast,', ',rq.StaffNameFirst,' ',rq.StaffNickname) as RequestUser,c.ItemStatus as CostItemStatus,c.ItemCode,c.BudgetType, now() as createDate ";
    $q .= "from tblPCCostItem c FORCE INDEX (ItemStatus_idx8) ";
    $q .= "left join tblVendor v on v.EpicorCode = c.VendorCode ";
    $q .= "left join tblRegisteredCo s on s.ID = c.SignedCo ";
    $q .= "left join tblGenericCode ct on ct.CodeType = 'CostType' and ct.CodeValue = c.CostType ";
    $q .= "left join tblGenericCode cc on cc.CodeType = 'CostCat' and cc.CodeCat = ct.CodeCat and cc.CodeValue = c.CostCat ";
    $q .= "left join tblGenericCode cs on cs.CodeType = 'CostSubcat' and cs.CodeCat = cc.CodeValue and cs.CodeValue = c.CostSubcat ";
    $q .= "left join tblGenericCode b on b.CodeType = 'BillPeriod' and b.CodeValue = c.BillingPeriod ";
    $q .= "left join tblExchange x on x.CurrencyFrom = c.Currency and x.CurrencyTo = 'USD' ";
    $q .= "left join tblGenericCode u on u.CodeType = 'UOM' and u.CodeValue = c.UOM ";
    $q .= "left join tblSale sr on sr.ID = c.SRNum ";
    $q .= "left join tblCustomer cu on cu.ID = sr.CustomerID ";
    $q .= "left join tblProduct pr on pr.ID = sr.ProductID ";
    $q .= "left join tblReportingLevel rr on rr.LoginName = sr.SignedBDM ";
    $q .= "left join tblStaffRegion rg on rg.ID = rr.StaffRegionID ";
    $q .= "left join tblStaffInfo bdm on bdm.LoginName = sr.SignedBDM ";
    $q .= "left join tblSaleStatus st on st.ID = sr.SaleStatusID ";
    $q .= "left join tblProvisioningCtr pc on pc.ID = sr.ImplAt ";
    $q .= "left join tblStaffInfo rq on rq.LoginName = c.RequestUser ";
    $q .= "where c.ItemStatus not in ('Void') ";
    $q .= "limit 25000";
    if (!mysqli_query($APReportDBLink, $q)) {
        exit("Error !! No record find in extract Cost Item Information.\r\n");
    }
    mysqli_query($APReportDBLink, "COMMIT");
}

function genCostItemMatchedISTable()
{
    global $APReportDBLink;

    mysqli_query($APReportDBLink, "START TRANSACTION");

    d("Create tblCostItemMatchedIS ...");

    mysqli_query($APReportDBLink, "DROP TABLE tblCostItemMatchedIS");

    // Extract Cost Item matched with IS
    $q = "CREATE TABLE tblCostItemMatchedIS (ID INT AUTO_INCREMENT PRIMARY KEY) ";
    $q .= "select base.CostItemID, isl.InvoiceID as ISNum , case when count(isl.InvoiceID) > 1 THEN 'Y' ELSE 'N' END as MultiIS, ";
    $q .= "isi.InvoiceStatus, isv.VoucherNum, isv.VoucherPostDate ";
    $q .= "from tblCapitalCommitmentBase base ";
    $q .= "left join tblISMatchCI ic on ic.CostItemID = base.CostItemID ";
    $q .= "left join tblISInvLine isl on isl.ID = ic.InvLineID ";
    $q .= "left join tblISInvoice isi on isi.ID = isl.InvoiceID ";
    $q .= "left join tblISVoucher isv on isv.InvoiceID = isl.InvoiceID ";
    $q .= "where ic.Amount > 0 and ic.VoucherID > 0 and isv.PaymentSeq = 1 and isv.VoucherAmt > 0 ";
    $q .= "group by base.CostItemID order by base.CostItemID";
    if (!mysqli_query($APReportDBLink, $q)) {
        exit("Error !! No record find in extract Cost Item matched with Invoice Settlement Information.\r\n");
    } else {
        mysqli_query($APReportDBLink, "ALTER TABLE tblCostItemMatchedIS ADD INDEX (`CostItemID`)");
    }
    mysqli_query($APReportDBLink, "COMMIT");
}

function genCostItemLinkedBRTable()
{
    global $APReportDBLink;

    mysqli_query($APReportDBLink, "START TRANSACTION");

    d("Create tblCostItemLinkedBR ...");

    mysqli_query($APReportDBLink, "DROP TABLE tblCostItemLinkedBR");

    // Extract Cost Item linked with BR
    $q = "CREATE TABLE tblCostItemLinkedBR (ID INT AUTO_INCREMENT PRIMARY KEY) ";
    $q .= "select base.CostItemID, pcrd.ReqID, br.ID as BRID, br.Description, brl.RefNum, pcrd.ProjectNum, ";
    $q .= "pcrd.SRNum, pcrd.UniversalServiceNumber, pcrd.WONum, base.BudgetType, base.PONum, base.SignedCo, base.VendorName ";
    $q .= "from tblCapitalCommitmentBase base ";
    $q .= "left join tblPCReqDetail pcrd on pcrd.ID = base.ReqDetailID ";
    $q .= "left join tblBRBudgetLine brl on brl.ID = base.BudgetItemID ";
    $q .= "left join tblBRBudget br on br.ID = brl.BRID ";
    $q .= "left join tblPCReqHeader pcrh on pcrh.ID = pcrd.ReqID ";
    $q .= "group by base.CostItemID order by base.CostItemID ";
    if (!mysqli_query($APReportDBLink, $q)) {
        exit("Error !! No record find in extract Cost Item linked with Budget Request Information.\r\n");
    } else {
        mysqli_query($APReportDBLink, "ALTER TABLE tblCostItemLinkedBR ADD INDEX (`CostItemID`)");
    }
    mysqli_query($APReportDBLink, "COMMIT");
}

function genReportFile()
{

    global $APReportDBLink;
    $tmp_log_path = "/tmp/SCRIPT_LOG/" . basename(__FILE__, ".php") . "/Log";
    if (!file_exists($tmp_log_path)) {
        d("trying to create temporary folder [$tmp_log_path]");
        if (!mkdir($tmp_log_path, 0777, true)) {
            d("failed to create temporary log folder");
            die;
        }
    }

    d("Generate Report");

    // For Report Header
    $apReportHeader = "Budget Request ID, Budget Description, Capex/Opex Ref. No, Project no.,SRNum, USN, WONum, Budget Item Type,";
    $apReportHeader .= "PO Num, Vendor Name, Vendor Code, Signed Co., Cost Item ID, Cost Item Status, Currency, Unit Cost, Quantity,";
    $apReportHeader .= "Item Code, Local Currency Amount, USD Amount, IS no, Multi IS, Invoice Status, Voucher Num, Voucher Post Date, GLCode,";
    $apReportHeader .= "Cost Item Description, Bill Period, UOM, Billing Start Date, Billing End Date, Received Qty, Receiving Date,";
    $apReportHeader .= "Reach Cost, Cost Cat, Cost Subcat, Nomenclate, CCC, Cost Type, Vendor Type, PO Line Num, Customer Name,";
    $apReportHeader .= "Core Product, Product, Sales Name, Sale Status, Centre Name, RequestUser, Rate";

    $RptName = "000317_Capital_Commitment_Report_" . date("Y-m-d-H-i-s") . ".csv";
    $RptNameErr = "000317_Capital_Commitment_Report_" . date("Y-m-d-H-i-s") . ".csv";

    //$RptPath = "../../../htdocs/ReportCenter/files/";
    $RptPath = __PCT_PHP_RPT_CENTER_FILES_CRYSTAL__;
    // $TmpPath = "./tmp/";
    $Rpt = $tmp_log_path . $RptName;
    $RptErr = $tmp_log_path . $RptNameErr;
    $TargetRptLoc = $RptPath . $RptName;

    $fp = fopen($Rpt, "w");
    $fpe = fopen($RptErr, "w");

    fwrite($fp, $apReportHeader . "\n");
    fwrite($fpe, $apReportHeader . "\n");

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

    $cnt = mysqli_num_rows($q);
    d("number of records={$cnt}\n");
    if ($cnt) {
        $index = 0;
        while ($row = mysqli_fetch_object($q)) {
            $line = "";

            $line .= "\"" . $row->BRID . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->Description)) . "\",";
            $line .= "\"" . $row->RefNum . "\",";
            $line .= "\"" . $row->ProjectNum . "\",";
            $line .= "\"" . $row->SRNum . "\",";
            $line .= "\"" . $row->UniversalServiceNumber . "\",";
            $line .= "\"" . $row->WONum . "\",";
            $line .= "\"" . $row->BudgetType . "\",";
            $line .= "\"" . $row->PONum . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->VendorName)) . "\",";
            $line .= "\"" . $row->VendorCode . "\",";
            $line .= "\"" . $row->SignedCo . "\",";
            $line .= "\"" . $row->CostItemID . "\",";
            $line .= "\"" . $row->CostItemStatus . "\",";
            $line .= "\"" . $row->Currency . "\",";
            $line .= "\"" . $row->UnitCost . "\",";
            $line .= "\"" . $row->Quantity . "\",";
            $line .= "\"" . $row->ItemCode . "\",";
            $line .= "\"" . $row->LocalCurAmount . "\",";
            $line .= "\"" . $row->USDAmount . "\",";
            $line .= "\"" . $row->ISNum . "\",";
            $line .= "\"" . $row->MultiIS . "\",";
            $line .= "\"" . $row->InvoiceStatus . "\",";
            $line .= "\"" . $row->VoucherNum . "\",";
            $line .= "\"" . $row->VoucherPostDate . "\",";
            $line .= "\"" . $row->GLCode . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CostItemDesc)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->BillPeriodDesc)) . "\",";
            $line .= "\"" . $row->UOM . "\",";
            $line .= "\"" . $row->BillingStartDate . "\",";
            $line .= "\"" . $row->BillingEndDate . "\",";
            $line .= "\"" . $row->ReceivedQty . "\",";
            $line .= "\"" . $row->ReceivingDate . "\",";
            $line .= "\"" . $row->ReachCost . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CostCatDesc)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CostSubcatDesc)) . "\",";
            $line .= "\"" . $row->Nomenclate . "\",";
            $line .= "\"" . $row->CCC . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CostTypeDesc)) . "\",";
            $line .= "\"" . $row->VendorType . "\",";
            $line .= "\"" . $row->POLineNum . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CustomerName)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CoreProduct)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->ProductDesc)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->SalesName)) . "\",";
            $line .= "\"" . $row->SaleStatus . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->CentreName)) . "\",";
            $line .= "\"" . replaceDoubleQuotes(removeNonASCIIChr($row->RequestUser)) . "\",";
            $line .= "\"" . $row->Rate . "\",";

            fwrite($fp, $line . "\n");
        }

        fclose($fp);
        fclose($fpe);

        if (!rename($Rpt, $TargetRptLoc)) {
            d("Fail to move temporary report [$Rpt] to target [$TargetRptLoc]");
            die;
        }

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

function sendCCReportEmail()
{
    global $insightDBConn, $APReportDBLink, $argv;

    $groupID = "R307";
    $subject = "Monthly Capital Commitment Report has been uploaded to INsight successfully";
    $emailList = [];

    //send Email
    if (isset($argv[1]) && $argv[1] == "test") {
        $emailList = ["klaw@pccwglobal.com", "valenswong@pccwglobal.com"];
    } else {
        $q = mysqli_query($insightDBConn, "select email from tblStaffGps g, tblStaffInfo s where g.loginname = s.loginname and s.DateQuit IS NULL AND g.groupid = '{$groupID}'");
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
        $emailList = ["klaw@pccwglobal.com", "valenswong@pccwglobal.com"];
    }

    return smtp_mailcc($emailList, $emailList, $subject, $message, "insight-noreply@pccwglobal.com", "Insight Report", []);
}

function removeNonASCIIChr($str)
{
    return preg_replace('/[^(\x20-\x7F)]*/', '', $str);
}

function replaceDoubleQuotes($str)
{
    return str_replace('"', '`', $str);
}

function d($m)
{
    global $logPrefix;
    echo "$logPrefix $m\r\n";
}
