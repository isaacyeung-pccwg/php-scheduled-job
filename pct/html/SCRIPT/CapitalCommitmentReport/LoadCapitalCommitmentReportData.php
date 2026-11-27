<?php
// File holder Kevin @ Jul 2018 Task# 47293

//Increase PHP memory limit
ini_set("memory_limit", "512M");

include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.apreport.php"));

function d($m) {
	echo "$m\r\n";
}

d("Init ...");

// main function
genCostItemBaseTable();					// Geneate Base Table for collection Cost Item Information
genCostItemMatchedISTable();			// Geneate CostItemMatchedIS Table for collection Cost Item matched with which IS
genCostItemLinkedBRTable();				// Geneate CostItemLinkedBR Table for collection Cost Item linked with which BR

d("Completed ...");

function genCostItemBaseTable() {
	global $APReportDBLink;

	mysqli_query($APReportDBLink,"START TRANSACTION");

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

function genCostItemMatchedISTable() {
	global $APReportDBLink;

	mysqli_query($APReportDBLink,"START TRANSACTION");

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
		mysqli_query($APReportDBLink,"ALTER TABLE tblCostItemMatchedIS ADD INDEX (`CostItemID`)");
	}
	mysqli_query($APReportDBLink, "COMMIT");
}

function genCostItemLinkedBRTable() {
	global $APReportDBLink;

	mysqli_query($APReportDBLink,"START TRANSACTION");

	d("Create tblCostItemLinkedBR ...");

	mysqli_query($APReportDBLink,"DROP TABLE tblCostItemLinkedBR");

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
		mysqli_query($APReportDBLink,"ALTER TABLE tblCostItemLinkedBR ADD INDEX (`CostItemID`)");
	}
	mysqli_query($APReportDBLink,"COMMIT");
}
