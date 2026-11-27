<?php

function copyToECReportTemp()
{
  global $ECReportDBLink;
  global $DB_ECREPORT_SCHEMA;
  global $DB_INSIGHT_SCHEMA;

  $sql = "drop table if exists $DB_ECREPORT_SCHEMA.tblAppStatus;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblBRBudget;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblCo_Entities;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblDepartment;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblExpClaim;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblOvTrvl;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblStaffInfo;";
  $sql .= "drop table if exists $DB_ECREPORT_SCHEMA.tblVendor;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblAppStatus like $DB_INSIGHT_SCHEMA.tblAppStatus;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblBRBudget like $DB_INSIGHT_SCHEMA.tblBRBudget;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblCo_Entities like $DB_INSIGHT_SCHEMA.tblCo_Entities;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblDepartment like $DB_INSIGHT_SCHEMA.tblDepartment;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblExpClaim like $DB_INSIGHT_SCHEMA.tblExpClaim;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblOvTrvl like $DB_INSIGHT_SCHEMA.tblOvTrvl;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblStaffInfo like $DB_INSIGHT_SCHEMA.tblStaffInfo;";
  $sql .= "create table $DB_ECREPORT_SCHEMA.tblVendor like $DB_INSIGHT_SCHEMA.tblVendor;";

  $result = mysqli_multi_query($ECReportDBLink, $sql);
  $i = 1;
  if ($result) {
    while (mysqli_more_results($ECReportDBLink)) {
      if (mysqli_next_result($ECReportDBLink)) {
        echo "SQL[".$i++."] were executed successfully\n";
      } else {
        print_r(mysqli_error($ECReportDBLink));
      }
    }
  } else {
    print_r(mysqli_error($ECReportDBLink));
  }

  echo "$DB_ECREPORT_SCHEMA tables setup finished\n\n";

}