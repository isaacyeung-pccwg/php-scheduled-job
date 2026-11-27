<?php
function dupCIcheckByReqID ($ReqID) {
	global $insightDBConn;
	if (!isset($ReqID))
		return false;
	if ($ReqID == 0)
		return false;
	$sql = "SELECT COUNT(*) FROM tblPCReqDetail A, tblPCCostItem B WHERE A.ID = B.ReqDetailID AND A.ReqID = '$ReqID'";
	$result = mysqli_query($insightDBConn, $sql);
	$array = mysqli_fetch_row($result);
	$count = $array[0];
	if ($count > 0)
		return true;
	return false;
}

function dupCIcheckByReqDetailID ($ReqDetailID) {
	global $insightDBConn;
	if (isset($ReqDetailID))
		return false;
	if ($ReqDetailID == 0)
		return false;
	$sql = "SELECT COUNT(*) FROM tblPCCostItem WHERE ReqDetailID = '$ReqDetailID'";
	$result = mysqli_query($insightDBConn, $sql);
	$array = mysqli_fetch_row($result);
	$count = $array[0];
	if ($count > 0)
		return true;
	return false;
}


