<?php

function copyToAPReportTemp() {
  global $APReportDBLink;
  global $DB_APREPORT_SCHEMA;
  global $DB_INSIGHT_SCHEMA;

  $sql="drop table if exists $DB_APREPORT_SCHEMA.tblReportFile ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblPCCostItem ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblVendor ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblRegisteredCo ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblGenericCode ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblExchange ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblSale ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblCustomer ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblProduct ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblReportingLevel ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblStaffRegion ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblStaffInfo ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblSaleStatus ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblProvisioningCtr ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblPCReceipts ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblISMatchReceipt ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblISMatchCI ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblISVoucher ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblISInvoice ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblISInvLine ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblStaffGps ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblVendorAttr ;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblPCReqDetail;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblPCReqHeader;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblBRBudget;";
  $sql.="drop table if exists $DB_APREPORT_SCHEMA.tblBRBudgetLine;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblReportFile like $DB_INSIGHT_SCHEMA.tblReportFile ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblPCCostItem like $DB_INSIGHT_SCHEMA.tblPCCostItem ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblVendor like $DB_INSIGHT_SCHEMA.tblVendor ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblRegisteredCo like $DB_INSIGHT_SCHEMA.tblRegisteredCo ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblGenericCode like $DB_INSIGHT_SCHEMA.tblGenericCode ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblExchange like $DB_INSIGHT_SCHEMA.tblExchange ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblSale like $DB_INSIGHT_SCHEMA.tblSale ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblCustomer like $DB_INSIGHT_SCHEMA.tblCustomer ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblProduct like $DB_INSIGHT_SCHEMA.tblProduct ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblReportingLevel like $DB_INSIGHT_SCHEMA.tblReportingLevel ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblStaffRegion like $DB_INSIGHT_SCHEMA.tblStaffRegion ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblStaffInfo like $DB_INSIGHT_SCHEMA.tblStaffInfo ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblSaleStatus like $DB_INSIGHT_SCHEMA.tblSaleStatus ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblProvisioningCtr like $DB_INSIGHT_SCHEMA.tblProvisioningCtr ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblPCReceipts like $DB_INSIGHT_SCHEMA.tblPCReceipts ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblISMatchReceipt like $DB_INSIGHT_SCHEMA.tblISMatchReceipt ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblISMatchCI like $DB_INSIGHT_SCHEMA.tblISMatchCI ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblISVoucher like $DB_INSIGHT_SCHEMA.tblISVoucher ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblISInvoice like $DB_INSIGHT_SCHEMA.tblISInvoice ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblISInvLine like $DB_INSIGHT_SCHEMA.tblISInvLine ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblStaffGps like $DB_INSIGHT_SCHEMA.tblStaffGps ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblVendorAttr like $DB_INSIGHT_SCHEMA.tblVendorAttr ;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblPCReqDetail like $DB_INSIGHT_SCHEMA.tblPCReqDetail;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblPCReqHeader like $DB_INSIGHT_SCHEMA.tblPCReqHeader;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblBRBudget like $DB_INSIGHT_SCHEMA.tblBRBudget;";
  $sql.="create table $DB_APREPORT_SCHEMA.tblBRBudgetLine like $DB_INSIGHT_SCHEMA.tblBRBudgetLine;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblReportFile select * from $DB_INSIGHT_SCHEMA.tblReportFile;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblPCCostItem select * from $DB_INSIGHT_SCHEMA.tblPCCostItem;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblVendor select * from $DB_INSIGHT_SCHEMA.tblVendor;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblRegisteredCo select * from $DB_INSIGHT_SCHEMA.tblRegisteredCo;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblGenericCode select * from $DB_INSIGHT_SCHEMA.tblGenericCode;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblExchange select * from $DB_INSIGHT_SCHEMA.tblExchange;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblSale select * from $DB_INSIGHT_SCHEMA.tblSale;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblCustomer select * from $DB_INSIGHT_SCHEMA.tblCustomer;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblProduct select * from $DB_INSIGHT_SCHEMA.tblProduct;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblReportingLevel select * from $DB_INSIGHT_SCHEMA.tblReportingLevel;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblStaffRegion select * from $DB_INSIGHT_SCHEMA.tblStaffRegion;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblStaffInfo select * from $DB_INSIGHT_SCHEMA.tblStaffInfo;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblSaleStatus select * from $DB_INSIGHT_SCHEMA.tblSaleStatus;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblProvisioningCtr select * from $DB_INSIGHT_SCHEMA.tblProvisioningCtr;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblPCReceipts select * from $DB_INSIGHT_SCHEMA.tblPCReceipts;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblISMatchReceipt select * from $DB_INSIGHT_SCHEMA.tblISMatchReceipt;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblISMatchCI select * from $DB_INSIGHT_SCHEMA.tblISMatchCI;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblISVoucher select * from $DB_INSIGHT_SCHEMA.tblISVoucher;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblISInvoice select * from $DB_INSIGHT_SCHEMA.tblISInvoice;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblISInvLine select * from $DB_INSIGHT_SCHEMA.tblISInvLine;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblStaffGps select * from $DB_INSIGHT_SCHEMA.tblStaffGps;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblVendorAttr select * from $DB_INSIGHT_SCHEMA.tblVendorAttr;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblPCReqDetail select * from $DB_INSIGHT_SCHEMA.tblPCReqDetail;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblPCReqHeader select * from $DB_INSIGHT_SCHEMA.tblPCReqHeader;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblBRBudget select * from $DB_INSIGHT_SCHEMA.tblBRBudget;";
  $sql.="insert into $DB_APREPORT_SCHEMA.tblBRBudgetLine select * from $DB_INSIGHT_SCHEMA.tblBRBudgetLine;";

  $result = mysqli_multi_query($APReportDBLink, $sql);
  $i = 1;
  if ($result) {
    while (mysqli_more_results($APReportDBLink)) {
      if (mysqli_next_result($APReportDBLink)) {
        echo "SQL[".$i++."] were executed successfully\n";
      } else {
        print_r(mysqli_error($APReportDBLink));
      }
    }
  } else {
    print_r(mysqli_error($APReportDBLink));
  }

  echo "$DB_APREPORT_SCHEMA tables setup finished\n\n";
}

