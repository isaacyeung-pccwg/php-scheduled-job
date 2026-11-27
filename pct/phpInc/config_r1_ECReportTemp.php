<?php
$DB_ECREPORT_HOST = "192.168.79.51";
$DB_ECREPORT_USERNAME = "devphp7ecreport";
$DB_ECREPORT_PASSWORD = "3XWfvkmpDJyexZCy_3";
$DB_ECREPORT_SCHEMA = "ECReportTemp";

$ECReportDBLink = mysqli_connect($DB_ECREPORT_HOST, $DB_ECREPORT_USERNAME, $DB_ECREPORT_PASSWORD, $DB_ECREPORT_SCHEMA) or die("Cannot connect to MySQL server (EC).");



