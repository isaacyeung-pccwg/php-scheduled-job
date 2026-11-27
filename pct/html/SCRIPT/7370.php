<?php
include_once(realpath(__DIR__ . "/common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));

echo "html/SCRIPT/7370.php start\n";
global $insightDBConn;
$SQL_ins="update tblISVoucher set VoucherNum = '', VoucherPostDate = null WHERE VoucherNum LIKE 'VO%' AND Notes LIKE '%not yet posted%';";
mysqli_query($insightDBConn, $SQL_ins);
echo "html/SCRIPT/7370.php end\n";

