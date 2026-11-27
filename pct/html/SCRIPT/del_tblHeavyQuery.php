<?php

include_once(realpath(__DIR__ . "/common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));

global $insightDBConn;

$SQL_ins="TRUNCATE TABLE tblHeavyQuery;";

mysqli_query($insightDBConn, $SQL_ins);

