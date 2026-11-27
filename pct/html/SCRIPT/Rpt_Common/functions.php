<?php

/*
=======================================================================================================
php 7 upgrade project
Modified by Ming 20210122
=======================================================================================================

 */
// File holder Ken @ 06 Mar 2015 Task# 27664 
// File holder Ken @ 02 Jan 2014 Task# 21419


// 导入电邮处理
//include_once('../../../phpInc/email.inc.php');


/*if (substr_count($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip')){
	ob_start("ob_gzhandler");
}else{*/
//ob_start();
//}

ob_start();

// 附件保存路经
$ATTACH_SAVE_URL = 'file';

/** ------------------------------------- php 公共处理函数 ------------------ ---------------- */

/** 执行mysql查询, 并返回二维数组结果集
 * @param <string> $sql 输入的SQL语句
 * @param <string> $assoc 输出结果是否是关联数组，默认是输出关联数组
 * @@return <array> 返回二维结果集
 */
function getQueryResult($sql, $assoc = 'Y')
{
	global $insightDBConn;
	$resultArr = [];
	$result = mysqli_query($insightDBConn, $sql);

	if ($result) {
		if ($assoc == 'Y') {
			while ($row = mysqli_fetch_assoc($result)) {
				$resultArr[] = $row;
			}
		} elseif ($assoc == 'N') {
			while ($row = mysqli_fetch_row($result)) {
				$resultArr[] = $row;
			}
		}
	}
	return $resultArr;
}

/** 执行mysql查询, 并返回一行数组结果集
 * @param <string> $sql 输入的SQL语句
 * @param <string> $assoc 输出结果是否是关联数组，默认是输出关联数组
 * @@return <array> 返回一维数组结果集
 */
function ___getOneRow($sql, $assoc = 'Y')
{
	global $insightDBConn;
	$resultArr = [];
	$result = mysqli_query($insightDBConn, $sql);
	if ($result) {
		if ($assoc == 'Y') {
			$resultArr = mysqli_fetch_assoc($result);
		} elseif ($assoc == 'N') {
			$resultArr = mysqli_fetch_row($result);
		}
	}
	return $resultArr;
}

/** 执行mysql查询, 返回第一个单元的值
 * @param <string> $sql 输入的SQL语句
 * @@return <string> 返回字符串结果集
 */

function ___getOneCell($sql)
{
	$result = ___getOneRow($sql, $assoc = 'N');
	return $result[0];
}

/** 执行mssql查询, 并返回二维数组结果集
 * @param <string> $sql 输入的SQL语句
 * @param <string> $assoc 输出结果是否是关联数组
 */
function getMsQueryResult($sql, $assoc = '')
{
	global $EPI_CONN;
	$resultArr = [];
	$result = mssql_query($sql, $EPI_CONN);
	if ($result) {
		if ($assoc == 'Y') {
			while ($row = mssql_fetch_assoc($result)) {
				$resultArr[] = $row;
			}
		} else {
			while ($row = mssql_fetch_row($result)) {
				$resultArr[] = $row;
			}
		}
	}
	return $resultArr;
}

/** 在指定表格中插入一条记录
 * @param <string> $tableName 表格名称
 * @param <array> $data 一维关联数组集
 * @@return <bool> 返回是否成功新增
 */
function insertTable($tableName, $data)
{
	global $insightDBConn;
	$fields = '';
	foreach ($data as $k => $val) {
		$fields .= $k . "='" . $val . "',";
	}
	if ($fields != "") {
		$fields = substr($fields, 0, (strlen($fields) - 1));
		$insert_sql = "INSERT INTO " . $tableName . " SET " . $fields;
		$result = mysqli_query($insightDBConn, $insert_sql);
		//echo $insert_sql."<br>\n";
		//exit;
		return $result;
	}
	return false;
	//echo $update_sql;
}

/** 更新表格中指定行的数据，
 * @param <string> $tableName 表格名称
 * @param <array> $data 一维关联数组集
 * @param <string> $where 筛选记录条件
 * @return <boolean> 返回是否成功更新
 */
function updateTable($tableName, $data, $where)
{
	global $insightDBConn;
	$fields = '';
	foreach ($data as $k => $val) {
		$fields .= $k . "='" . $val . "',";
	}
	if ($fields != "") {
		$fields = substr($fields, 0, (strlen($fields) - 1));
		$update_sql = "UPDATE " . $tableName . " SET " . $fields . ' WHERE ' . $where;
		$result = mysqli_query($insightDBConn, $update_sql);
		//echo $update_sql;

		return $result;
	}
	//echo $update_sql;
	return false;
}

/** 输出货币数据集，可以输出 select 标签中 option 代码
 * @param <string> $outHtml
 * @param <string> $defaultVal
 * @return <mixed> 可以返回二维数组或是 html 代码
 */
function getCurrency($outHtml = 'Y', $defaultVal = '')
{
	// $sql = "select distinct Currency from tblCountry order by Currency";
	$sql = "select distinct a.CodeValue, b.Description from tblGenericCode a, tblGenericCode b " .
		" where a.CodeType = 'CompCurr' and b.CodeType = 'CurrCode' and b.CodeValue = a.CodeValue " .
		" and a.ActiveFlag=1 and b.ActiveFlag=1 order by  CodeValue";

	$result = getQueryResult($sql, 'N');
	// 处理货币的显示
	foreach ($result as $k => $row) {
		$result[$k][1] = $row[0] . " - " . $row[1];
	}
	// 输出结果处理
	if ($outHtml == 'Y') {
		return createOptionHtml($result, $defaultVal);
	}
	return $result;
}

/** 返回支付方式下拉框 */
function getPaymentType($outHtml = 'Y', $defaultVal = '')
{
	global $EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD, $EPI_CONN, $InvHeaderData;
	// 读取器公司ID
	$signed = $_REQUEST['SignedCo'];
	if ($signed == '') {
		$signed = $InvHeaderData['SignedCo'];
	}
	// 查询 数据库名称
	$sql1 = "SELECT lpad(CoCode, 3, '0') as dbName FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$signed'";
	$dbName = ___getOneCell($sql1);
	$EPI_DB_NAME = "BTN" . $dbName;
	$EPI_CONN = mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
	$resultArr  = [];
	if (mssql_select_db($EPI_DB_NAME, $EPI_CONN)) {
		$sql = "SELECT payment_code,description FROM appymeth ORDER BY payment_code ASC";
		$resultArr = getMsQueryResult($sql);
	}
	// 处理显示结构
	foreach ($resultArr as $k => $row) {
		$resultArr[$k][1] = $row[0] . " - " . $row[1];
	}
	// 输出结果处理
	if ($outHtml == 'Y') {
		return createOptionHtml($resultArr, $defaultVal);
	}
	return $resultArr;
}

/**  读取其它货币与美元的汇率  */
function getCurrencyExchange($currencyFrom, $currencyTo = 'USD')
{
	if ($currencyFrom == '') {
		$sql = "select CurrencyFrom,CurrencyTo,Rate from tblExchange where CurrencyTo='" . $currencyTo . "' order by CurrencyFrom ";
	} else {
		$sql = "select CurrencyFrom,CurrencyTo,Rate from tblExchange where CurrencyFrom='" . $currencyFrom . "' AND CurrencyTo='" . $currencyTo . "'";
	}
	$resultArr = getQueryResult($sql);
	$RateArr = [];
	foreach ($resultArr as $row) {
		$RateArr[$row['CurrencyFrom']] = $row['Rate'];
	}
	return $RateArr;
}

/** 输出 Vendor 数据
 * @param <string> $outHtml 是否输出 html
 * @param <string> $defaultVal 输出 html 时，selected 的值
 * @return <mixed> 可以返回二维数组或是 html 代码
 */
function getVendorCode($outHtml = 'Y', $defaultVal = '')
{
	global $defVendorType, $groupVendor;
	global $insightDBConn;
	$vendorTypeWhere = '';
	$vendorTypeWhere = " and vendor_type in (select CodeValue from tblGenericCode where CodeType = 'VendorType' and ActiveFlag = 1) ";
	$sql = "select EpicorCode,CoName,vendor_type as VendorType from tblVendor where vendor_status = 'A' " . $vendorTypeWhere .
		" and EpicorCode like 'VN%' order by CoName ";
	$result = mysqli_query($insightDBConn, $sql);

	while ($row = mysqli_fetch_row($result)) {
		// 去除带引号和爽引号
		$row[0] = str_replace(["\"", "\'"], '', $row[0]);
		// 去除换行符和转义html特殊字符
		$search_arr = ["\r\n", "\n", '"', "'"];
		$replace_arr = ['', '', '\\"', "\\'"];
		$row[1] = str_replace($search_arr, $replace_arr, $row[1]);

		$row[1] = $row[1] . ' (' . $row[0] . ')';
		$groupVendor['ALL'][] = $row;
		$groupVendor[$row[2]][] = $row;
		// 读取当前的类别
		if ($action == 'edit' && $defVendorType != '' && $row[2] == $defVendorType) {
			$row[2] = 'VendorType="' . $row[2] . '"';
			$resultArr[] = $row;
		} elseif ($action == '') {
			$row[2] = 'VendorType="' . $row[2] . '"';
			$resultArr[] = $row;
		}
	}
	if ($outHtml == 'Y' && $resultArr) {
		return createOptionHtml($resultArr, $defaultVal);
	}
	return $resultArr;
}


/** 构造 Select 中的 option 
 * @param array $optArr; $optArr[0] option的value, $optArr[1] option的描述,
 *        $optArr[2] 更具需要增加的属性值
 * @param string $sel
 * @return string
 */
function createOptionHtml($optArr, $sel = '')
{
	foreach ($optArr as $row) {
		$selected = ($sel == $row[0]) ? 'selected' : '';
		if ($row[1] == '') {
			$row[1] = $row[0];
		}
		$html .= '<option value="' . $row[0] . '" ' . $row[2] . ' ' . $selected . ' title="' . $row[1] . '" >' . $row[1] . '</option>';
	}
	return $html;
}

function createOptionHtml_1($optArr, $sel = '')
{
	$html = '<option value="" ></option>';
	foreach ($optArr as $row) {
		$selected = ($sel == $row[0]) ? 'selected' : '';
		if ($row[1] == '') {
			$row[1] = $row[0];
		}
		$html .= '<option value="' . $row[0] . '" ' . $row[2] . ' ' . $selected . ' title="' . $row[1] . '" >' . $row[1] . '</option>';
	}
	return $html;
}

/*
function createOptionHtml_SignedCo($optArr, $sel='') {
   $html = '<option value="" ></option>';
  foreach($optArr as $row) {
	$selected = ($sel==$row[0])?'selected':'';
	if($row[1]=='') { $row[1] = $row[0]; }
	$html.='<option value="'.$row[0].'" '.$row[2].' '.$selected.' title="'.$row[1].'" >'.$row[1].'</option>';
  }
  $html.= '<option value="0" title="Other">Other</option>';
  return $html;
}
*/

/**
 * 通过登录帐号或是用户注册信息返回用户姓名全称
 * @param <mixed> $userData 如果是字符串，则是用户登录帐号，如果是数组，则是用户基本信息
 * @return <string>  返回用户名全称
 */
function getUserFullName($userData)
{
	// 如果输入的是登录名称，则查询用户基本信息
	if (is_string($userData)) {
		$sql = "SELECT StaffNameFirst, StaffNameLast, StaffNickname FROM tblStaffInfo WHERE LoginName='" . $userData . "'";
		$userData = ___getOneRow($sql);
	}
	$fullName = '';
	if (($userData['StaffNameLast'] ?? '') != '') {
		$fullName = $userData['StaffNameLast'] . ", " . $userData['StaffNameFirst'];
	}
	if (($userData['StaffNickname'] ?? '')) {
		$fullName .= ", " . $userData['StaffNickname'];
	}

	return $fullName;
}

/** 读取通过日期空件输入的日期  */
function getInputDate($dataName, $setDefault = '')
{
	$year  = $_POST[$dataName . '_year'];
	$month = $_POST[$dataName . '_month'];
	$day   = $_POST[$dataName . '_day'];
	// 如果需要设置默认值
	if ($setDefault == 'Y') {
		if ($year == '') {
			$year = date('Y');
		}
        if ($month == '') {
			$month = date('m');
		}
        if ($day == '') {
			$day = date('d');
		}
    }
	if ($year == '' || $month == '' || $day == '') {
		return NULL;
	}
	return "'" . $year . "-" . $month . "-" . $day . "'";
}

function getInputDate_2($dataName, $setDefault = '')
{
	$year  = $_POST[$dataName . '_year'];
	$month = $_POST[$dataName . '_month'];
	$day   = $_POST[$dataName . '_day'];
	// 如果需要设置默认值
	if ($setDefault == 'Y') {
		if ($year == '') {
			$year = date('Y');
		}
        if ($month == '') {
			$month = date('m');
		}
        if ($day == '') {
			$day = date('d');
		}
    }
	if ($year == '' || $month == '' || $day == '') {
		return "''";
	}
	return "'" . $year . "-" . $month . "-" . $day . "'";
}

/** 读取公司列表
 * @param <string> $htmlOption 输入值是 Y 是则输入 Option html编码， 否则返回二维数组集
 * @param <type> $defaultVal 如果输出 Option html编码时， 可以指定一个默认值
 * @return <type>
 */
function getSignedCompany($InvID, $htmlOption = '', $defaultVal = '')
{
	global $insightDBConn;
	if ($InvID != "ALL") {
		if ($InvID == "") {
			global $PHP_AUTH_USER;
			$loginname = "'" . $PHP_AUTH_USER . "'";
		} else {
			$loginname = "(SELECT ActionUser FROM tblPCActFlow WHERE LevelInd = 'IS' AND Sequence = 1 AND ReferenceID = '" . $InvID . "')";
		}
		$Filtersql = "SELECT Filter1 FROM tblStaffGps WHERE GroupID = 'ISC' AND LoginName = $loginname";
		$Filter = ___getOneCell($Filtersql);


		if ($Filter == "ALL") {
			$Filter = "";
		} else {
			$Filter = "AND ID IN(" . $Filter . ")";
		}

		$valActivePay = "ActivePay=1 ";
	} else {
		$Filter = "";
		$valActivePay = "1=1 ";
	}

	//$sql = "select ID, CONCAT_WS(' - ',CoName,Branch) from tblRegisteredCo where ActivePay=1 $Filter order by CoName asc ";

	if ($defaultVal == '') {
		$sql = "select ID, CONCAT_WS(' - ',CoName,Branch) from tblRegisteredCo where $valActivePay $Filter order by CoName asc ";
	} else {
		$sql = "select ID, CONCAT_WS(' - ',CoName,Branch) from tblRegisteredCo where id=$defaultVal ";
	}

	$coResult = mysqli_query($insightDBConn, $sql);
	while ($row = mysqli_fetch_row($coResult)) {
		$dataArr[] = $row;
	}
	//add other option
	$dataArr[] = ["0", "Other"];
	// 如果需要直接输出 option
	if ($htmlOption == 'Y') {
		return createOptionHtml_1($dataArr, $defaultVal);
	}
	return $dataArr;
}

/** 解析二维数组为 json 对象
 * @param <> $arr_data 二维数组
 */
function dyadicArrayToJson($arr_data)
{
	$json = '[';
	foreach ($arr_data as $row) {
		$jsonrow = '{';
		foreach ($row as $k => $v) {
			//$k = str_replace(array("\r\n","\n","\""),'',$k);
			//$v = str_replace(array("\r\n","\n","\""),array("","","\""),$v);
			$k = str_replace(["\\", "/", "\n", "\t", "\r", "\b", "\f", '"'], ['\\\\', '\\/', '\\n', '\\t', '\\r', '\\b', '\\f', '\"'], $k);
			$v = str_replace(["\\", "/", "\n", "\t", "\r", "\b", "\f", '"'], ['\\\\', '\\/', '\\n', '\\t', '\\r', '\\b', '\\f', '\"'], $v);
			$jsonrow .= '"' . $k . '":"' . $v . '",';
		}
		// 过滤处理
		$jsonrow = (str_ends_with($jsonrow, ",")) ? (substr($jsonrow, 0, (strlen($jsonrow) - 1))) : $jsonrow;
		$jsonrow = $jsonrow . '},';
		$json .= $jsonrow;
	}
	$json = (str_ends_with($json, ',')) ? (substr($json, 0, (strlen($json) - 1))) : $json;
	$json = $json . ']';
	return $json;
}


/** 一维关联数据返回 json 对象  */
function assocArrayToJson($arr)
{
	if (is_array($arr) && count($arr) > 0) {
		$jsonCostCat = '';
		foreach ($arr as $k => $v) {
			$v = str_replace("\r\n", '', $v);
			$v = str_replace("\n", '', $v);
			$v = str_replace("\"", '\"', $v);
			$jsonCostCat .= '"' . $k . '":"' . $v . '",';
		}
		// 返回 json 字符串
		return '{' . substr($jsonCostCat, 0, -1) . '}';
	}
	return '';
}

// 读取 EventLog 类型
function getLogDocType($htmlOption = '')
{
	global $insightDBConn;
	/* edit fung */
	//$sql = "select CodeValue, Description from tblGenericCode where CodeType='DocType' and CodeCat='EventLogCI' and  ActiveFlag=1 order by Description";
	$sql = "select CodeValue, Description from tblGenericCode where CodeType='DocType' and CodeCat='EventISHdr' and  ActiveFlag=1 order by Sequence";
	/* edit fung end*/
	$result = mysqli_query($insightDBConn, $sql);
	while ($row = mysqli_fetch_row($result)) {
		$dataArr[] = $row;
	}
	if ($htmlOption == 'Y') {
		global $defVendorType;
		return createOptionHtml($dataArr, $defVendorType);
	}
	return $dataArr;
}

/* edit fung */
// 读取 EventISLin 类型
function getISLin($htmlOption = '')
{
	global $insightDBConn;
	$sql = "select CodeValue, Description from tblGenericCode where CodeType='DocType' and CodeCat='EventISLin' and  ActiveFlag=1 order by Description";
	$result = mysqli_query($insightDBConn, $sql);
	while ($row = mysqli_fetch_row($result)) {
		$dataArr[] = $row;
	}
	if ($htmlOption == 'Y') {
		global $defVendorType;
		return createOptionHtml($dataArr, $defVendorType);
	}
	return $dataArr;
}
/* edit fung end*/

/**
 * 格式化数字或是货币
 * @param <type> $num
 * @param <type> $len
 * @param <type> $currency
 */
/*function formatNumber($num, $len='4', $currency=0){
  if(strlen($num)==0) {
	return '';
  };
  $num_arr = explode('.', $num);
  if( strlen($num_arr[1])<$len ) {
	$num_arr[1] = $num_arr[1].str_repeat('0', $len-(strlen($num_arr[1])) );
  } else {
	$num_arr[1] = substr($num_arr[1], 0, $len);
  }
  // 如果是需要货币格式
  if($currency==1){
	$num_arr[0] = number_format($num_arr[0], 0, '.', ',');
  }
  return $num_arr[0].'.'.$num_arr[1];
  
}*/

function formatNumber($num, $len = '4', $currency = 0)
{

	if ($currency == 1) {
		return number_format($num, $len);
	}

	return number_format($num, $len, ".", "");
}

/**
 * 配合页面Js生成 tr 的ID， 算法与js算法一致
 */
function getTableRowId()
{
	// (new Date()).getTime()+""+Math.ceil(Math.random()*100);
	return 'row_' . time() . rand(10000, 99999);
}

/**
 * 读取 mssql 中的 Paytocode
 */
function getPayToCode()
{
	global $EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD, $EPI_CONN;
	$vendor = $_REQUEST['VendorCode'];
	$signed = $_REQUEST['SignedCo'];

	$poNum = $_REQUEST['SignedCo'];
	$poNum = intval(substr($poNum, -6));
	// 查询 数据库名称
	$sql1 = "SELECT lpad(CoCode, 3, '0') as dbName FROM tblRegisteredCo LEFT OUTER JOIN tblCo_Entities ON SignedCO = tblRegisteredCo.ID WHERE ID ='$signed'";
	$dbName = ___getOneCell($sql1);
	$EPI_DB_NAME = "BTN" . $dbName;
	$EPI_CONN = mssql_connect($EPI_HOSTNAME, $EPI_USERNAME, $EPI_PASSWORD);
	$resultArr  = [];
	if (mssql_select_db($EPI_DB_NAME, $EPI_CONN)) {
		$sql = "SELECT pay_to_code as PayToCode FROM apmaster_all WHERE vendor_code='" . $vendor . "' and pay_to_code!=''";
		$resultArr = getMsQueryResult($sql, 'Y');
	}
	return $resultArr;
}
// 读取状态列表
function getInvoiceStatus()
{
	$sql = "
		SELECT 
			s.Sequence,s.CodeValue as Button,s.Description as Status, r.CodeValue as Role, 
			r.Description as RoleName 
		FROM tblGenericCode as s 
		left join tblGenericCode as r on s.Sequence = r.Sequence and r.CodeType = 'ISStatus' and r.CodeCat = 'Role' 
		WHERE s.CodeType = 'ISStatus' AND (s.CodeCat='Status' or s.CodeCat = 'CNStatus') 
		GROUP BY s.Sequence 
		ORDER BY s.Sequence ASC
	";
	$StatusArr = getQueryResult($sql);
	return $StatusArr;
}

function getCreditNoteStatus()
{
	$sql = "SELECT Description FROM tblGenericCode 
	WHERE CodeType = 'CNStatus' AND CodeCat = 'Status' Order By Sequence AND ActiveFlag = 1";
	$StatusArr = getQueryResult($sql);
	return $StatusArr;
}

function getNextISSequence($currentISSequence, $CodeCat)
{
	if ($CodeCat == "Charge") {
		$CodeCat_cond = "CodeCat = 'Status'";
	} elseif ($CodeCat == "CN") {
		$CodeCat_cond = "CodeCat = 'CNStatus'";
	}
	$sql = "SELECT Sequence FROM tblGenericCode  WHERE CodeType = 'ISStatus' AND " . $CodeCat_cond . " AND ActiveFlag = 1 " .
		"AND Sequence > " . $currentISSequence . " ORDER BY Sequence ASC LIMIT 1;";
	$NextISSequence = ___getOneCell($sql);
	if ($NextISSequence == '') {
		$NextISSequence = $currentISSequence;
	}
	return $NextISSequence;
}

function getPerviousISSequence($currentISSequence, $CodeCat)
{
	if ($CodeCat == "Charge") {
		$CodeCat_cond = "CodeCat = 'Status'";
	} elseif ($CodeCat == "CN") {
		$CodeCat_cond = "CodeCat = 'CNStatus'";
	}
	$sql = "SELECT Sequence FROM tblGenericCode  WHERE CodeType = 'ISStatus' AND " . $CodeCat_cond . " AND ActiveFlag = 1 " .
		"AND Sequence < " . $currentISSequence . " ORDER BY Sequence DESC LIMIT 1;";
	$PerviousISSequence = ___getOneCell($sql);
	if ($PerviousISSequence == '') {
		$PerviousISSequence = $currentISSequence;
	}
	return $PerviousISSequence;
}

/** 读取用户角色信息
 * @global <string> $PHP_AUTH_USER 当前登录账号
 * @param <string> $repeat 是否允许重复角色出现
 * @return <array> 用户信息
 */
function getPaymentRole($noRepeat = 'Y')
{
	global $PHP_AUTH_USER;
	//$sql = "SELECT Sequence,CodeValue as Role, Description FROM tblGenericCode as g, tblStaffGps as s ".
	$sql = "SELECT Sequence,CodeValue, Description as Role, Region FROM tblGenericCode as g, tblStaffGps as s " .
		"WHERE CodeType='ISStatus' AND CodeCat='Role' and s.LoginName='" . $PHP_AUTH_USER . "' and s.GroupID=g.CodeValue ORDER BY g.Sequence";
	$RoleArr = getQueryResult($sql);
	if ($noRepeat == 'Y') {
		// 去除重复角色
		$roleList = [];
		foreach ($RoleArr as $k => $row) {
			$r = $row['Role'];
			//$r = $row['Description'];	  
			if (in_array($r, $roleList)) {
				unset($RoleArr[$k]);
			} else {
				array_push($roleList, $r);
			}
		}
	}
	return $RoleArr;
}

// 读取用户组别信息
function getAppUserGroup()
{
	$id = intval($_REQUEST['id']);
	$Role = '';
	if ($id > 0) {
		// 读取记录当前的流程, 然后查询用户组信息
		//$sql="SELECT CodeValue FROM tblGenericCode AS g, tblISPayment AS p WHERE g.CodeType='ISStatus' ".
		//"AND g.CodeCat='Role' AND g.ActiveFlag=1 AND p.CurrentStep=g.Sequence AND p.InvoiceID=".$id;	 
		$sql = "SELECT CodeValue FROM tblGenericCode AS g, tblISInvoice AS p WHERE g.CodeType='ISStatus' " .
			"AND g.CodeCat='Role' AND g.ActiveFlag=1 AND p.InvCurrentStep=g.Sequence AND p.ID=" . $id;
		$Role = ___getOneCell($sql);
	} else {
		// 那么此时属于新增过程, 则查询新增用户组
		$sql = "SELECT CodeValue FROM tblGenericCode WHERE CodeType='ISStatus' AND CodeCat='Role' AND Sequence=1 And ActiveFlag=1";
		$Role = ___getOneCell($sql);
	}
	return $Role;
}

function getAppUser()
{
	global $insightDBConn;
	global $PHP_AUTH_USER;
	$id = intval($_REQUEST['id']);
	if ($id > 0) {

		$sql = "
			SELECT DISTINCT(CodeValue), ActionUser 
			FROM tblPCActFlow as p, tblGenericCode as g 
			WHERE 
				p.Role = g.Description AND g.CodeType = 'ISStatus' AND g.CodeCat = 'Role' AND 
				p.LevelInd = 'IS' AND p.ReferenceID = '$id' AND p.ActionUser != ''
			";

		$Data = getQueryResult($sql);

		foreach ($Data as $k => $row) {
			$sql1 = "
				SELECT LoginName 
				FROM `tblStaffGps` 
				WHERE GroupID = '$row[CodeValue]' AND Region IN ( 
					SELECT Region 
					FROM tblStaffGps 
					WHERE (GroupID = '$row[CodeValue]' OR GroupID = 'ISO') AND 
					LoginName = '$row[ActionUser]')
				";
			if ($row["CodeValue"] == "ISC") {
				$isosql = "
					SELECT COUNT(*) FROM tblStaffGps 
					WHERE GroupID = 'ISO' AND 
					LoginName = '$PHP_AUTH_USER' AND (Filter1 LIKE concat('%',(
						SELECT Region 
						FROM tblStaffGps 
						WHERE GroupID = 'ISC' AND LoginName = '$row[ActionUser]'),'%') OR Filter1='ALL')
					";
				$ISOUser = ___getOneCell($sql1);
				if ($ISOUser) {
					$LoginName[] = $PHP_AUTH_USER;
					//echo $PHP_AUTH_USER;
				}
			}
			$UserList = getQueryResult($sql1);
			foreach ($UserList as $k => $row) {
				$LoginName[] = $row["LoginName"];
				//echo $row[LoginName]." ";
			}
		}
		$resultfound = in_array($PHP_AUTH_USER, $LoginName);
		//if(!$resultfound){
		//	$isosql = "SELECT * FROM `tblStaffGps` WHERE `GroupID` = 'ISO' AND ";

		//}

	} else {
		// 那么此时属于新增过程, 则查询新增用户组
		$sql = "
			SELECT LoginName  FROM `tblStaffGps` 
			WHERE GroupID IN (
				SELECT CodeValue 
				FROM tblGenericCode 
				WHERE CodeType='ISStatus' AND CodeCat='Role' AND Sequence=1 And ActiveFlag=1) AND LoginName = '" . $PHP_AUTH_USER . "'
			";
		$result = mysqli_query($insightDBConn, $sql);
		$resultfound = mysqli_num_rows($result);
	}


	if (!$resultfound) {
		echo "<font face='Arial'>";
		echo "<p><font color=red>Error!</font>You are not allowed to access this page.</p>";
		echo "</font>";
		exit();
	}
}

/**
 * 在跟目录下保存日志
 * @param <type> $str 日志内容
 */
function myLog($str)
{
	$log_path = realpath('.') . '/' . date('Ymd') . '.log';
	$f = fopen($log_path, 'a');
	$str = date('H:i:s ') . $str . "\n";
	fwrite($f, $str);
	fclose($f);
}

/**
 * 插入tblPCActFlow
 *
 */
function InsertPCActFlow($InvID, $uid)
{
	global $insightDBConn;
	$SQL = "SELECT s.Sequence,s.CodeValue as Button,s.Description as Status, r.CodeValue as Role, r.Description as RoleName " .
		"FROM tblGenericCode as s left join tblGenericCode as r on s.Sequence=r.Sequence and r.CodeType='ISStatus' and r.CodeCat='Role'" .
		" WHERE s.CodeType='ISStatus' AND (s.CodeCat='Status' or s.CodeCat='CNStatus') GROUP BY s.Sequence ORDER BY s.Sequence ASC";

	$res = getQueryResult($SQL);
	$len = count($res);

	for ($seq = 0; $seq < $len; $seq++) {
		$SQL = "INSERT INTO tblPCActFlow SET ";
		$SQL .= "LevelInd='IS',";
		$SQL .= "ReferenceID=" . $InvID . ",";
		$SQL .= "Sequence=" . $res[$seq]['Sequence'] . ",";

		$SQL .= "Role='" . $res[$seq]['RoleName'] . "',";
		$SQL .= "StatusName='" . $res[$seq]['Status'] . "',";
		if ($seq == 0) {
			$SQL .= "ActionUser='$uid'";
		} else {
			$SQL .= "ActionUser=''";
		}

		mysqli_query($insightDBConn, $SQL);
	}
}
/*
function InsertPCActFlow($InvID,$uid)
{
  $SQL = "SELECT s.Sequence,s.CodeValue as Button,s.Description as Status, r.CodeValue as Role, r.Description as RoleName ".
		 "FROM tblGenericCode as s left join tblGenericCode as r on s.Sequence=r.Sequence and r.CodeType='ISStatus' and r.CodeCat='Role'".
		 " WHERE s.CodeType='ISStatus' AND s.CodeCat='Status' ORDER BY s.Sequence ASC";
  
  $res = getQueryResult($SQL);
  $len = count($res);

  for($seq=0;$seq<$len;$seq++)
  {
	$SQL ="INSERT INTO tblPCActFlow SET ";
	$SQL.="LevelInd='IS',";
	$SQL.="ReferenceID=".$InvID.",";
	$SQL.="Sequence=".($seq+1).",";
	
	$SQL.="Role='".$res[$seq]['RoleName']."',";
	$SQL.="StatusName='".$res[$seq]['Status']."',";
	if($seq == 0)
	{
	  $SQL.="ActionUser='$uid'";
	}
	else
	{
	  $SQL.="ActionUser=''";
	}

	mysqli_query($insightDBConn, $SQL);
  }
}
*/

function getInvStatusFromInvLines($inv_id, $count)
{
	global $insightDBConn;
	if ($count == 0) {
		$sql = "
			SELECT DISTINCT Description 
			FROM tblGenericCode 
			WHERE (CodeCat = 'Status' OR CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Sequence = (
				SELECT MIN(CurrentStep) FROM tblISInvLine 
				WHERE InvoiceID = $inv_id AND (LineStatus IS NULL OR (LineStatus != 'Disputed' AND LineStatus != 'Cancelled'))
			)";
	} else {
		$sql = "
			SELECT DISTINCT Description 
			FROM tblGenericCode 
			WHERE (CodeCat = 'Status' OR CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Sequence = ( 
				SELECT MIN(CurrentStep) 
				FROM tblISInvLine 
				WHERE InvoiceID = $inv_id AND (CurrentStep = 11 OR CurrentStep = 12))
			";
	}
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$inv_status = mysqli_result($query, 0);
		return $inv_status;
	} else {
		return false;
	}
}

function getInvIdFromInvLineId($inv_line_id)
{
	global $insightDBConn;
	$sql = "SELECT InvoiceID FROM tblISInvLine WHERE ID = $inv_line_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$inv_id = mysqli_result($query, 0);
		return $inv_id;
	} else {
		return false;
	}
}

function getInvCurrentStepFromInvoice($inv_id)
{
	global $insightDBConn;
	$sql = "SELECT InvCurrentStep FROM tblISInvoice WHERE ID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$inv_current_step = mysqli_result($query, 0);
		return $inv_current_step;
	} else {
		return false;
	}
}

function updateInvoiceStatus($inv_line_id, $inv_status_org, $action, $inv_current_step_org)
{
	$inv_id = getInvIdFromInvLineId($inv_line_id);
	if (!$inv_id) return false;

	$inv_status = updateInvStatusByInvId($inv_id, $inv_status_org, $action, $inv_current_step_org);
	if ($inv_status) {
		return $inv_status;
	} else {
		return "Save";
	}
}


//Task 5128
//When updateInvStatusByInvId are amended in the future, need to copy the updated scripts to cron job server and make sure the cron job is working properly.
function updateInvStatusByInvId($inv_id, $inv_status_org, $action, $inv_current_step_org)
{
	global $insightDBConn;
	global $PHP_AUTH_USER;
	$inv_current_step = 0;

	//no of item's for currentstep = 11 or 12
	$sql = "
		SELECT COUNT(*) FROM tblISInvLine 
		WHERE InvoiceID = '" . $inv_id . "' AND (CurrentStep = 11 OR CurrentStep = 12)
	";
	$count = ___getOneCell($sql);

	if ($count == 0) {
		//min(CurrentStep) from tblISInv of the IS where Status is not “Cancelled” or “Disputed”
		$sql1 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '" . $inv_id . "' AND (LineStatus IS NULL OR (LineStatus != 'Disputed' AND LineStatus != 'Cancelled' AND LineStatus != 'Rejected'))";
	} else {
		$sql1 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '" . $inv_id . "' AND (CurrentStep = 11 OR CurrentStep = 12)";
	}

	$query1 = mysqli_query($insightDBConn, $sql1);
	if ($query1) {
		$inv_current_step = mysqli_result($query1, 0);
	}

	//max(Sequence) from tblPCActFlow of the IS
	$sql2 = "SELECT MAX(Sequence) FROM tblPCActFlow WHERE LevelInd ='IS' AND ReferenceID = '" . $inv_id . "' ";
	$query2 = mysqli_query($insightDBConn, $sql2);
	if ($query2) {
		$max_sequence = mysqli_result($query2, 0);
	}

	//If InvCurrentStep = 0 or = max(Sequence) from tblPCActFlow of the IS
	if ($inv_current_step == 0 || $inv_current_step == $max_sequence) {

		$sql3 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '" . $inv_id . "' AND (LineStatus IS NULL OR LineStatus != 'Cancelled' OR LineStatus != 'Rejected')";
		$query3 = mysqli_query($insightDBConn, $sql3);
		if ($query3) {
			$inv_current_step = mysqli_result($query3, 0);
		}

		if ($inv_current_step == 0) {
			$sql4 = "SELECT LineStatus FROM tblISInvLine WHERE InvoiceID = '" . $inv_id . "' AND (LineStatus = 'Rejected')";
			$query4 = mysqli_query($insightDBConn, $sql4);
			$resultfound = mysqli_num_rows($query4);
			if ($resultfound) {
				$inv_status = "Rejected";
			} else {
				$inv_status = "Cancelled";
			}
		} elseif ($inv_current_step == $max_sequence) {
			$inv_status = "Processed";
		} else {
			$inv_status = "Disputed";
		}
	} else {
		$inv_status = getInvStatusFromInvLines($inv_id, $count);
	}

	if (!$inv_status) return false;

	if ($inv_status == "Rejected" || $inv_status == "Cancelled") {
		$sql  = "UPDATE tblISInvoice SET InvoiceStatus='$inv_status', InvCurrentStep ='0' WHERE ID='$inv_id'";
	} else if ($inv_status == "Disputed") {
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='" . $inv_status . "', InvCurrentStep ='" . $inv_current_step . "' WHERE ID='" . $inv_id . "'";
	} else {
		$OnHoldMsg = "";
		$OnHoldFound = setInvoiceOnHoldStatus($inv_id);
		if ($OnHoldFound) {
			$OnHoldMsg = " (On-hold)";
		}
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='" . $inv_status . $OnHoldMsg . "', InvCurrentStep =(SELECT DISTINCT Sequence FROM tblGenericCode WHERE (CodeCat = 'Status' or CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Description ='" . $inv_status . "') WHERE ID='" . $inv_id . "'";
	}
	/*
	if($inv_status == "Rejected" || $inv_status == "Cancelled"){
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep ='0' WHERE ID='".$inv_id."'";
	} else {
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep =(SELECT Sequence FROM tblGenericCode WHERE CodeCat = 'Status' AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	}
	*/
	//$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep =(SELECT Sequence FROM tblGenericCode WHERE CodeCat = 'Status' AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		if ($inv_status == "Rejected" || $inv_status == "Cancelled") {
			$sql2 = "
				UPDATE tblISMatchCI 
				SET Quantity = '0', Amount ='0' 
				WHERE InvLineID IN (
					SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id'
				)
			";
			mysqli_query($insightDBConn, $sql2);
			$sql3 = "
				UPDATE tblISMatchReceipt 
				SET MatchQty = '0' 
				WHERE CIMatchID IN (
					SELECT ID 
					FROM tblISMatchCI 
					WHERE InvLineID IN (
						SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id')
					)
				";
			mysqli_query($insightDBConn, $sql3);
		}
		if ($inv_current_step_org != $inv_current_step) {
			createStatusChangeEventLog($inv_id, $inv_status_org, $inv_status, $action, $inv_current_step_org);
			//***send email to processor of the "current step"
			//sendEmailStatusChange($inv_id, "insight");
			sendEmailStatusChange($inv_id, $PHP_AUTH_USER);
		}
		return $inv_status;
	} else {
		return false;
	}
}
/*
function unuse_updateInvStatusByInvId($inv_id, $inv_status_org, $action, $inv_current_step_org) {
	global $PHP_AUTH_USER;
	$inv_current_step = 0;
	//min(CurrentStep) from tblISInv of the IS where Status is not “Cancelled” or “Disputed”
	$sql1 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus IS NULL OR (LineStatus != 'Disputed' AND LineStatus != 'Cancelled' AND LineStatus != 'Rejected'))";
	$query1 = mysqli_query($insightDBConn, $sql1);
	if ($query1) {
		$inv_current_step = mysqli_result($query1, 0);
	}
	
	//max(Sequence) from tblPCActFlow of the IS
	$sql2 = "SELECT MAX(Sequence) FROM tblPCActFlow WHERE LevelInd ='IS' AND ReferenceID = '".$inv_id."' ";
	$query2 = mysqli_query($insightDBConn, $sql2);
	if ($query2) {
		$max_sequence = mysqli_result($query2, 0);
	}
	
	//If InvCurrentStep = 0 or = max(Sequence) from tblPCActFlow of the IS
	if ($inv_current_step == 0 || $inv_current_step == $max_sequence){
		
		$sql3 = "SELECT MIN(CurrentStep) FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus IS NULL OR LineStatus != 'Cancelled' OR LineStatus != 'Rejected')";
		$query3 = mysqli_query($insightDBConn, $sql3);
		if ($query3) {
			$inv_current_step = mysqli_result($query3, 0);
		}
		
		if($inv_current_step == 0){
			$sql4 = "SELECT LineStatus FROM tblISInvLine WHERE InvoiceID = '".$inv_id."' AND (LineStatus = 'Rejected')";
			$query4 = mysqli_query($insightDBConn, $sql4);
			$resultfound = mysqli_num_rows($query4);
			if($resultfound){
				$inv_status = "Rejected";
			}else{
				$inv_status = "Cancelled";
			}
		}elseif($inv_current_step == $max_sequence){
			$inv_status = "Processed";
		}else{
			$inv_status = "Disputed";
		}		
		
	} else {
		$inv_status = getInvStatusFromInvLines($inv_id);	
	}
	
	if (!$inv_status) return false;
	
	if($inv_status == "Rejected" || $inv_status == "Cancelled"){
		$sql  = "UPDATE tblISInvoice SET InvoiceStatus='$inv_status', InvCurrentStep ='0' WHERE ID='$inv_id'";
	} else if($inv_status == "Disputed"){
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status."', InvCurrentStep ='".$inv_current_step."' WHERE ID='".$inv_id."'";
	} else {
		$OnHoldMsg = "";
		$OnHoldFound = setInvoiceOnHoldStatus($inv_id);
		if ($OnHoldFound){
			$OnHoldMsg = " (On-hold)";
		}
		$sql = "UPDATE tblISInvoice SET InvoiceStatus='".$inv_status.$OnHoldMsg."', InvCurrentStep =(SELECT DISTINCT Sequence FROM tblGenericCode WHERE (CodeCat = 'Status' or CodeCat = 'CNStatus') AND CodeType = 'ISStatus' AND Description ='".$inv_status."') WHERE ID='".$inv_id."'";
	}
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		if($inv_status == "Rejected" || $inv_status == "Cancelled"){
			$sql2 = "UPDATE tblISMatchCI SET Quantity = '0', Amount ='0' WHERE InvLineID IN (SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id')";
			mysqli_query($insightDBConn, $sql2);
			$sql3 = "UPDATE tblISMatchReceipt SET MatchQty = '0' WHERE CIMatchID IN (SELECT ID FROM tblISMatchCI WHERE InvLineID IN (SELECT ID FROM tblISInvLine WHERE InvoiceID = '$inv_id'))";
			mysqli_query($insightDBConn, $sql3);
		}
		if ($inv_current_step_org != $inv_current_step){
			createStatusChangeEventLog($inv_id, $inv_status_org, $inv_status, $action);
			//***send email to processor of the "current step"
			//sendEmailStatusChange($inv_id, "insight");
			sendEmailStatusChange($inv_id, $PHP_AUTH_USER);
		}		
		return $inv_status; 
	} else {
		return false;
	}

}
*/
function createStatusChangeEventLog($evl_ref_id, $inv_status_org, $inv_status, $action, $inv_current_step_org)
{
	global $insightDBConn;
	global $PHP_AUTH_USER;

	if ($PHP_AUTH_USER == "" || $PHP_AUTH_USER == "insight") {
		$role = getUserFullName("insight");
	} else {
		$RoleNameArr = [];
		$RoleAndStatusArr = getInvoiceStatus();

		foreach ($RoleAndStatusArr as $r) {
			$RoleNameArr[$r['Sequence']] = $r['RoleName'];
		}
		$role = $RoleNameArr[$inv_current_step_org];
	}

	/*$RoleData = getPaymentRole();
	$role = $RoleData[0]['Role'];
	
	if($role==""){
		if($PHP_AUTH_USER==""){
			$PHP_AUTH_USER = "insight";
		}
		$role = getUserFullName($PHP_AUTH_USER);
	}*/
	/*
	if($PHP_AUTH_USER==""){	
		$PHP_AUTH_USER = "insight";
		global $intranet_naming;
		$role = "$intranet_naming System";
	} else {
		$RoleData = getPaymentRole();
		$role = $RoleData[0]['Role'];
	}*/
	$Description = "status changed from " . $inv_status_org . " to " . $inv_status . " by " . $role;

	$eventSql = "INSERT INTO tblPCEventLog SET LevelInd='ISInv', ReferenceID='" . $evl_ref_id . "', " .
		"LogDate='" . date('Y-m-d H:i:s') . "', LogUser='" . $PHP_AUTH_USER . "', DocType='STATUS', " .
		"Action='" . $action . "', Description='" . $Description . "' ";
	mysqli_query($insightDBConn, $eventSql);
}

function checkInvoiceNo($vendcode, $inv_no)
{
	global $insightDBConn;
	$pure_inv_n = $inv_no;
	$sql1 = "SELECT * FROM tblVendor where EpicorCode = '" . $vendcode . "' OR GroupID = (Select GroupID FROM tblVendor where EpicorCode = '" . $vendcode . "')";
	$sql2 = "SELECT * FROM tblISOldInvoice where VendorCode ='" . $vendcode . "' AND (InvoiceNum='" . $inv_no . "' OR NormalizedInvoiceNum='" . $pure_inv_no . "')";
	$sql3 = "SELECT * FROM tblISInvoice where VendorCode ='" . $vendcode . "' AND (InvoiceNum='" . $inv_no . "' OR NormalizedInvoiceNum='" . $pure_inv_no . "')";
	if (mysqli_num_rows(mysqli_query($insightDBConn, $sql3))) {
		// Code inside
		echo "NO result for SQL3";
	}
}

function getTeamMembers($login_name, $group_id)
{
	global $insightDBConn;
	$sql = "
		SELECT LoginName FROM tblStaffGps WHERE GroupID = '$group_id' AND Region = (
			SELECT Region 
			FROM tblStaffGps 
			WHERE GroupID = '$group_id' AND LoginName = '$login_name'
		)
	";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$members[] = $value["LoginName"];
		}
		return $members;
	} else {
		return false;
	}
}

function findRoleByDesc($desc, $field, $status)
{
	global $insightDBConn;
	// $field = "CodeValue" for role code, 
	// $field = "Sequence" for current step
	// $status = "ISStatus" or "CNStatus"

	$sql = "SELECT $field FROM tblGenericCode WHERE CodeType = '$status' AND CodeCat = 'Role' AND Description = '$desc'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$vals[] = $value[$field];
		}
		return $vals;
	} else {
		return false;
	}
}


function ISID($value)
{
	return "IS" . sprintf("%08d", $value);
}


function calPaidOrPaymentAmount($id, $type, $lvl = "h")
{
	// total paid amount or total payment amount
	// $type = "Paid" or "Payment", $lvl = "h":header (default) or "d":detail
	if (($type != "Paid" && $type != "Payment" && $type != "Matched" && $type != "ISPrintPayment") || ($lvl != "h" && $lvl != "d")) return false;
	$str_lvl = ($lvl == "h") ? "InvoiceID" : "ID";

	//$sign = ($type=="Paid") ? "<" : "=";

	if ($lvl == "h") {
		$sql = "SELECT SUM(v.VoucherAmt-v.DMAmt) FROM tblISInvoice i, tblISVoucher v 
				WHERE i.ID = $id and i.ID = v.InvoiceID and v.PaymentSeq >= 1 AND
				v.PaymentSeq < i.NextPaymentSeq";
	} else {
		$sql = "SELECT SUM(m.Amount) FROM tblISInvoice i, tblISVoucher v 
				, tblISMatchCI m
				, tblISInvLine l
				WHERE l.ID = $id and l.InvoiceID = i.ID and m.InvLineID = l.ID and v.ID = m.VoucherID and v.PaymentSeq >= 1 AND
				v.PaymentSeq < i.NextPaymentSeq";
	}
	$ch_item_amt = ___getOneCell($sql);

	$ch_item_amt = $ch_item_amt ?: 0;

	if ($type == "Payment" || $type == "Matched" || $type == "ISPrintPayment") {
		//calculation for matched amount
		$sql = "SELECT SUM(m.Amount) 
			FROM tblISInvLine l INNER JOIN tblISMatchCI m ON l.ID = m.InvLineID ";
		if ($type == "Matched" || $type == "ISPrintPayment") {
			$sql .= "INNER JOIN tblISInvoice i ON l.InvoiceID = i.ID ";
		}
		$sql .= "WHERE l.$str_lvl = $id AND l.RecordType = 'Charge'";
		if ($type == "Matched" || $type == "ISPrintPayment") {
			$sql .= " AND i.InvCurrentStep <= l.CurrentStep";
		}
		$ch_item_amt = ___getOneCell($sql) - $ch_item_amt; // chargeable item payment amount


		// calculation for credit note
		$sql = "SELECT SUM(m.Amount) 
			FROM tblISInvLine l 
			INNER JOIN tblISMatchCI m ON l.ID = m.InvLineID
			INNER JOIN tblISInvoice i ON l.InvoiceID = i.ID 
			WHERE l.$str_lvl = $id AND l.RecordType = 'CN' AND m.CostItemID = 0 AND i.NextPaymentSeq=1";
		$cn_item_amt = ___getOneCell($sql); // credit note item paid amount
		if ($type == "Payment" || $type == "ISPrintPayment") {
			$sql = "SELECT SUM(InvAmount) FROM tblISInvLine l	
					INNER JOIN tblISInvoice i ON l.InvoiceID = i.ID 
					WHERE l.$str_lvl = $id AND RecordType = 'CN' AND i.NextPaymentSeq=1";
			$charge_amt = ___getOneCell($sql);
			$cn_item_amt = $charge_amt - $cn_item_amt;
		}

		$sum_amt = $ch_item_amt + $cn_item_amt;
	} else {

		$sum_amt = $ch_item_amt;
	}

	return $sum_amt;
}

function calCNOffsetAmount($inv_id)
{
	// total cn offset amount		
	//$sql = "SELECT SUM(Amount) FROM tblISMatchCI 
	//WHERE OriginalInvoiceID = $inv_id AND (CostItemID IS NULL OR CostItemID = 0)";
	$sql = "SELECT sum(Amount) FROM tblISMatchCI, tblISInvLine 
	WHERE tblISInvLine.ID = tblISMatchCI.InvLineID AND tblISInvLine.CurrentStep >10 AND OriginalInvoiceID = $inv_id AND (CostItemID IS NULL OR CostItemID = 0)";
	return ___getOneCell($sql);
}

function calChargeAmount($inv_id)
{
	// total cn Credit Back amount		
	$sql = "SELECT SUM(InvAmount) FROM tblISInvLine	WHERE InvoiceID = $inv_id AND RecordType = 'Charge'";
	return ___getOneCell($sql);
}

function calCNCreditBackAmount($inv_id)
{
	// total cn Credit Back amount		
	$sql = "SELECT SUM(InvAmount) FROM tblISInvLine	WHERE InvoiceID = $inv_id AND RecordType = 'CN'";
	return ___getOneCell($sql);
}


function calCNRefundAmount($inv_id)
{
	global $insightDBConn;
	$sql = "SELECT NextPaymentSeq, InvCurrentStep FROM tblISInvoice	WHERE ID = $inv_id ";
	$DBT1_spid = mysqli_query($insightDBConn, $sql);
	$DBTrow_spid = mysqli_fetch_row($DBT1_spid);
	$NextPaymentSeq = $DBTrow_spid[0];
	$InvCurrentStep = $DBTrow_spid[1];



	if ($NextPaymentSeq == 1 || $InvCurrentStep == 13) {
		/*$sql = "SELECT DMAmt FROM tblISVoucher	WHERE InvoiceID = $inv_id AND PaymentSeq = '0'";
	$DBT1_spid = mysqli_query($insightDBConn, $sql);
	$DBTrow_spid = mysqli_fetch_row($DBT1_spid);
	$DMAmt = $DBTrow_spid[0];
	
	
	if ($DMAmt == '') {

	return 0;
	
	} else {
	
	return $DMAmt;
	
	}*/

		$TotalCredit = calCNCreditBackAmount($inv_id);

		$sql = "SELECT sum(m.Amount) FROM tblISMatchCI m , tblISInvLine l
			WHERE l.ID = m.InvLineID AND l.InvoiceID = $inv_id AND l.RecordType = 'CN' AND(m.CostItemID IS NULL OR m.CostItemID = 0)";
		$TotalOffset = ___getOneCell($sql);

		return round(($TotalCredit - $TotalOffset), 2);
	} else {

		return 0;
	}
}


function calTotalInvAmount($inv_id)
{
	global $insightDBConn;
	// total invoice amount
	$sql = "SELECT SUM(InvAmount) FROM tblISInvLine WHERE InvoiceID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

function calWithholdAmount($inv_id, $PaymentType = "Payment")
{
	// total withhold amount
	$amt_invoice 	= calTotalInvAmount($inv_id);
	$amt_paid 		= calPaidOrPaymentAmount($inv_id, "Paid");
	$amt_payment 	= calPaidOrPaymentAmount($inv_id, $PaymentType);

	return $amt_invoice - $amt_paid - $amt_payment;
}

function calInvLineWithholdAmount($inv_id)
{
	// InvLine withhold amount
	$amt_invoice 	= calInvAmount($inv_id);
	$amt_paid 		= calPaidOrPaymentAmount($inv_id, "Paid", "d");
	$amt_payment 	= calPaidOrPaymentAmount($inv_id, "Payment", "d");

	return $amt_invoice - $amt_paid - $amt_payment;
}

function calInvAmount($inv_id)
{
	global $insightDBConn;
	// InvLine invoice amount
	$sql = "SELECT InvAmount FROM tblISInvLine WHERE ID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

function findSignedCoName($signed_co)
{
	global $insightDBConn;
	$sql = "SELECT CASE WHEN Branch IS NULL THEN CoName ELSE CONCAT(CoName, ' - ', Branch) END AS CoName  
		FROM tblRegisteredCo WHERE ID = $signed_co";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

function ___findEpicorCompanyCode($signed_co)
{
	global $insightDBConn;
	$sql = "SELECT LPAD(CoCode, 3, 0) FROM tblCo_Entities WHERE SignedCo = " . $signed_co;
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

function findISCurrentStepName($ref_id, $inv_current_step)
{
	global $insightDBConn;
	if (!$ref_id || !$inv_current_step) return false;

	$sql = "SELECT StatusName FROM tblPCActFlow
		WHERE LevelInd = 'IS' AND Sequence = $inv_current_step AND ReferenceID = $ref_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

// should call this function after the current step is updated 
function sendEmailStatusChange($inv_id, $user)
{
	global $server_path;

	// prepare data
	$inv_id_long = ISID($inv_id);
	$inv_header = getInvoiceHeader($inv_id);
	$inv_header["Role"] = getActFlow($inv_id, "is");
	if ($user == "") {
		$user = "insight";
	}

	// recipient
	$to_id = $inv_header["Role"][$inv_header["InvCurrentStep"]];
	/*if($to_id=="" && $user=="insight"){
		return;
	}*/
	$to_emails = getRecipientEmails($to_id);

	// subject
	$subject = "Invoice Settlement : $inv_id_long";

	// content message
	$message = "Invoice Settlement " . $inv_id_long . " has been updated by " . getUserFullName($user) . ".\r\n\n";
	$message .= "Status changed to " . findISCurrentStepName($inv_id, $inv_header["InvCurrentStep"]) . ".\r\n\n";
	if (is_array($inv_header["Role"])){
		if (isset($inv_header["Role"]["1"])) {
			$message .= "Creator :  " . getUserFullName($inv_header["Role"]["1"]) . "\r\n\n";
		} else {
			$message .= "Creator :  \r\n\n";
		}
		if (isset($inv_header["Role"]["2"])) {
			$message .= "Functional Verifier :  " . getUserFullName($inv_header["Role"]["2"]) . "\r\n\n";
		} else {
			$message .= "Functional Verifier :  \r\n\n";
		}
		if (isset($inv_header["Role"]["10"])) {
			$message .= "Payment Processor :  " . getUserFullName($inv_header["Role"]["10"]) . "\r\n\n";
		} else {
			$message .= "Payment Processor :  \r\n\n";
		}
		if (isset($inv_header["Role"]["11"])) {
			$message .= "Voucher Processor :  " . getUserFullName($inv_header["Role"]["11"]) . "\r\n\n";
		} else {
			$message .= "Voucher Processor :  \r\n\n";
		}
	}else{
		$message .= "Creator :  \r\n\n";
		$message .= "Functional Verifier :  \r\n\n";
		$message .= "Payment Processor :  \r\n\n";
		$message .= "Voucher Processor :  \r\n\n";
	}	
	/*	
	$message .= "Creator :  " . getUserFullName($inv_header["Role"]["1"]) . "\r\n\n";
	$message .= "Functional Verifier :  " . getUserFullName($inv_header["Role"]["2"]) . "\r\n\n";
	$message .= "Payment Processor :  " . getUserFullName($inv_header["Role"]["10"]) . "\r\n\n";
	$message .= "Voucher Processor :  " . getUserFullName($inv_header["Role"]["11"]) . "\r\n\n";
	*/
	$message .= "Record Creation Date :  " . date("d-M-Y", strtotime($inv_header["CreateDate"])) . "\r\n\n";
	$message .= "Signed Company :  " . findSignedCoName($inv_header["SignedCo"]) . "\r\n\n";
	$message .= "Vendor Name :  " . findVendorName($inv_header["VendorCode"]) . "\r\n\n";
	$message .= "Invoice Amount (Local Curr) :  " . $inv_header["Currency"] . " ";
	$message .= ($inv_header["Currency"] == "JPY" || $inv_header["Currency"] == "KRW") ? number_format($inv_header["InvoiceAmount"], 0) : number_format($inv_header["InvoiceAmount"], 2);
	$message .= "\r\n\n";
	$message .= "Your request has been routed to " . getUserFullName($to_id) . ".\r\n\n";
	$message .= "Please click below for request $inv_id_long details.\r\n\n";
	$message .= "************************************************************\r\n\n";
	$message .= "Please Note: If clicking on the URL does not work,\r\n\n";
	$message .= "please copy and paste the entire URL in your browser window\r\n\n";
	$message .= "************************************************************\r\n\n";
	$message .= "$server_path" . "/pct83/cot/invoice-settlement/eForm/inv_sttl/payment.php?id=" . $inv_id;
//	$message .= "$server_path" . preg_replace('/.*htdocs/', '', getcwd()) . "/payment.php?id=" . $inv_id;
	
	if ($user == "insight") {
		if ($to_emails) {
			$cc_emails = null;
			sendEmailFromInsight($to_emails, $subject, $message, $cc_emails);
		}
	} else {
		$cc_emails = getRecipientEmails($user);
		sendEmailFromInsight($to_emails, $subject, $message, $cc_emails);
	}
}

function getInvoiceHeader($inv_id)
{
	global $insightDBConn;
	if (!$inv_id) return false;

	$sql = "SELECT * FROM tblISInvoice WHERE ID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_fetch_array($query);
	} else {
		return false;
	}
}

function getInvoiceLine($invln_id)
{
	global $insightDBConn;
	if (!$invln_id) return false;

	$sql = "SELECT * FROM tblISInvLine WHERE ID = $invln_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_fetch_array($query);
	} else {
		return false;
	}
}

function getActFlow($id, $type)
{
	global $insightDBConn;
	if ($type == "pr") {
		$level_ind = "PRReq";
	} elseif ($type == "is") {
		$level_ind = "IS";
	} else
		return false;

	$sql = "SELECT Sequence, ActionUser FROM tblPCActFlow WHERE LevelInd = '$level_ind' AND ReferenceID = $id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		while ($value = mysqli_fetch_array($query)) {
			$act_flow[$value["Sequence"]] = $value["ActionUser"];
		}
		return $act_flow;
	} else {
		return false;
	}
}

function getRecipientEmails($recipient_ids)
{
	global $insightDBConn;
	$str_ids = is_array($recipient_ids) ? "'" . implode("','", $recipient_ids) . "'" : "'$recipient_ids'";

	$sql = "SELECT Email FROM tblStaffInfo WHERE LoginName IN ($str_ids)";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		$recipient = [];
		while ($value = mysqli_fetch_array($query)) {
			$recipient[] = $value["Email"];
		}
		return $recipient;
	} else {
		return false;
	}
}

function findVendorName($vendor_code)
{
	global $insightDBConn;
	$sql = "SELECT CoName FROM tblVendor WHERE EpicorCode <> '' AND EpicorCode = '$vendor_code'";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
        $full_name = '';
		while ($value = mysqli_fetch_array($query)) {
			$full_name = $value["CoName"];
		}
		return $full_name;
	} else {
		return false;
	}
}

function sendEmail($recipient, $subject, $message, $cc, $attachment = null)
{
	// require phpInc/config.inc.php
	//global $webhynet_email;
	global $PHP_AUTH_USER;
	$senderID = $PHP_AUTH_USER;
	if ($senderID != "") {
		$title_fr = str_replace(",", "", getUserFullName($senderID));
	} else {
		global $webhynet_email;
		global $intranet_naming;
		$senderID = $webhynet_email;
		$title_fr = "$intranet_naming System";
	}
	$sender = getRecipientEmails($senderID);
	//global $intranet_naming;
	global $ATTACH_SAVE_URL;

	//$title_fr = "$intranet_naming System";
	$title_to = $recipient;
	$title_to[count($title_to) - 1] = implode(", ", $title_to);

	if ($attachment) {
		// no cc when sending with attachment
		foreach ($recipient as $to) {
			// $sent = sendMIMEMail("wkyeung@hotmail.com", "wkyeung@pccwglobal.com", "subject", "message", "file/100604_1828.txt", "100604_1828.txt");		
			//$sent = sendMIMEMail($webhynet_email, $to, $subject, $message, $ATTACH_SAVE_URL."/".$attachment, $attachment);
			$sent = sendMIMEMail($sender[0], $to, $subject, $message, $ATTACH_SAVE_URL . "/" . $attachment, $attachment);
		}
	} else {
		//$sent = smtp_mailcc($recipient, $title_to, $subject, $message, $webhynet_email, $title_fr, $cc);
		$sent = smtp_mailcc($recipient, $title_to, $subject, $message, $sender[0], $title_fr, $cc);
	}
	if ($sent) return true;
}

function sendEmailFromInsight($recipient, $subject, $message, $cc, $attachment = null)
{
	//require phpInc/config.inc.php
	global $webhynet_email;
	global $intranet_naming;
	$senderID = $webhynet_email;
	$title_fr = "$intranet_naming System";

	//$sender = getRecipientEmails($senderID);
	global $ATTACH_SAVE_URL;

	$title_to = $recipient;
	$title_to[count($title_to) - 1] = implode(", ", $title_to);

    $is_Production = isProduction();
    $mailto = [];
    if ($is_Production == 1) {
        $mailto = $recipient;
    } else {
        $mailto = ["klaw@pccwglobal.com", "valenswong@pccwglobal.com"];
    }
    //$subject = $subject;
    $bdy_message = $message;
    $att_file = [];
    $emailCC = $cc;

    $send_mail_status = _sendEmail($mailto, $subject, $bdy_message, $emailCC, $att_file);
    if ($send_mail_status == 1) {
        echo "Mail success";
    } else {
        $out_str = "Mail failure";
        echo "<br>could not send email";
    }
    $sent = $send_mail_status;

	if ($sent) return true;
}

function copyISFileToPR($inv_id, $pr_id, $dir_pr)
{
	global $insightDBConn;
	$dir_is = "file/";

	//$dir_pr = "../../Fin/online_cost/PR/uploadDoc/".PRID($pr_id)."/";

	//if (MakeDirectory($dir_pr, 0777)) {
	$sql = "SELECT Attachment FROM tblPCEventLog WHERE LevelInd = 'ISInv' AND ReferenceID = $inv_id AND DocType = 'INVOICE'";
	$query = mysqli_query($insightDBConn, $sql);
	//6896
	//$target = substr($row["Attachment"], 8);
	//echo $target;

	//copy("file/2010/08/_01MA009_2.jpg", "../../Fin/online_cost/PR/uploadDoc/PR00002168/_01MA009_2.jpg");

	while ($row = mysqli_fetch_array($query)) {
		//copy($dir_is.$row["Attachment"], $dir_pr.$row["Attachment"]);
		$target = substr($row["Attachment"], 8);

		copy($dir_is . $row["Attachment"], $dir_pr . $target);
	}
	return true;
	//} else {
	//	return false;
	//}
}

function findISEventLogDocTypeDesc($doc_type)
{
	$sql = "SELECT Description FROM tblGenericCode 
		WHERE CodeType = 'DocType' AND CodeValue = '$doc_type' AND CodeCat = 'EventISHdr'";
	return ___getOneCell($sql);
}

function findAttachmentName($log_id)
{
	$sql = "SELECT Attachment FROM tblPCEventLog WHERE ID = $log_id";
	return ___getOneCell($sql);
}

function setInvoiceOnHoldStatus($inv_id)
{
	global $insightDBConn;
	$sql = "
		SELECT iv.ID 
		FROM tblISInvoice as iv, tblISInvLine as il 
		WHERE iv.ID = il.InvoiceID AND iv.InvCurrentStep = il.CurrentStep AND il.LineStatus='On-hold' AND iv.ID = $inv_id
	";
	$query = mysqli_query($insightDBConn, $sql);
	$resultfound = mysqli_num_rows($query);

	if ($resultfound) {
		return true;
	} else {
		return false;
	}
}

function findDefaultISV($vendor_code)
{
	global $insightDBConn;
	$sql = "SELECT Verifier FROM tblVendor WHERE EpicorCode ='" . $vendor_code . "'";
	if ($query = mysqli_query($insightDBConn, $sql)) {
		while ($value = mysqli_fetch_array($query)) {
			$arr = $value;
		}
		return $arr[0];
	} else {
		return false;
	}
}

function findDefaultISPP($signedco, $id)
{
	global $insightDBConn;
	$ISCLoginName = findISCLoginName($id);
	$sql = "select Description from tblGenericCode where CodeType='SysDefault' and CodeCat='ISPP' and CodeValue = concat('" . $signedco . "','-',(SELECT Region FROM tblStaffGps WHERE GroupID='ISC' AND LoginName = '$ISCLoginName'))";
	if ($query = mysqli_query($insightDBConn, $sql)) {
		while ($value = mysqli_fetch_array($query)) {
			$arr = $value;
		}
		return $arr[0];
	} else {
		return false;
	}
}

function findDefaultISVP($signedco)
{
	global $insightDBConn;
	$sql = "select Description from tblGenericCode where CodeType='SysDefault' and CodeCat='ISVP' and CodeValue='" . $signedco . "'";
	if ($query = mysqli_query($insightDBConn, $sql)) {
		while ($value = mysqli_fetch_array($query)) {
			$arr = $value;
		}
		return $arr[0];
	} else {
		return false;
	}
}

function findISCLoginName($id)
{
	global $insightDBConn;
	global $PHP_AUTH_USER;
	if ($id > 0) {
		$sql = "SELECT F.ActionUser FROM tblPCActFlow AS F LEFT JOIN tblStaffInfo AS U ON U.LoginName=F.ActionUser WHERE LevelInd='IS' AND F.Sequence = '1' AND ReferenceID='" . $id . "' LIMIT 1";
		if ($query = mysqli_query($insightDBConn, $sql)) {
			while ($value = mysqli_fetch_array($query)) {
				$arr = $value;
			}
			return $arr[0];
		} else {
			return false;
		}
	} else {
		return $PHP_AUTH_USER;
	}
}

function findDecimalsByCurrency($Currency)
{
	if ($Currency == "JPY" || $Currency == "KRW") {
		return 0;
	} else {
		return 2;
	}
}

function unformatAmount($value)
{
	return preg_replace("/[,]/", '', $value);
}

//do not show confirm receive date if DateFrom is valid (i.e. not null and >= 1900-01-01).
function returnConfirmDate($DateFrom, $ConfirmDate)
{
	if ($DateFrom && strtotime($DateFrom) > strtotime('1-1-1900')) {
		return "";
	} else {
		return date('d-M-Y H:i:s', strtotime($ConfirmDate));
	}
}

function getPaymentFlag($defaultVal = '')
{
	/*
	if ($defaultVal=="YES"){
		return "<input type='radio' name='NettingFlag' value='YES' checked /> Yes <input type='radio' name='NettingFlag' value='NO' /> No";
	} else if ($defaultVal=="NO"){
		return "<input type='radio' name='NettingFlag' value='YES' /> Yes <input type='radio' name='NettingFlag' value='NO' checked /> No";
	} else {
		return "<input type='radio' name='NettingFlag' value='YES' /> Yes <input type='radio' name='NettingFlag' value='NO' /> No";
	}
*/
	$sql = "SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'ISPayFlag' AND ActiveFlag = 1 ORDER BY Sequence ASC";

	$PaymentFlagData = getQueryResult($sql, 'N');

	$CodeList = [];
	foreach ($PaymentFlagData as $k => $row) {
		$CodeList[] = [$row[0], $row[1]];
	}

	foreach ($CodeList as $row) {
		$selected = ($defaultVal == $row[0]) ? 'checked' : '';
		if ($row[1] == '') {
			$row[1] = $row[0];
		}
		$html .= '<input type="radio" name="NettingFlag" value="' . $row[0] . '" ' . $selected . '>' . $row[1] . ' ';
	}
	return $html;
}

function getPaymentFlag_select($htmlOption = '', $defaultVal = '')
{
	global $insightDBConn;
	// [20140102:Ken:add] Add a function to show the value in a selection box

	$sql = "SELECT CodeValue, Description FROM tblGenericCode WHERE CodeType = 'ISPayFlag' AND ActiveFlag = 1 ORDER BY Sequence ASC";

	$result = mysqli_query($insightDBConn, $sql);
	while ($row = mysqli_fetch_row($result)) {
		$dataArr[] = $row;
	}

	if ($htmlOption == 'Y') {
		return createOptionHtml($dataArr, $defaultVal);
	}

	return $dataArr;
}

function findPaymentFlagDesc($PaymentFlag)
{
	$sql = "SELECT Description FROM tblGenericCode WHERE CodeType = 'ISPayFlag' AND CodeValue='$PaymentFlag'";
	return ___getOneCell($sql);
}

function checkVIPVendor($VendorCode)
{
	$sql = "SELECT a.AttributeValue FROM tblVendorAttr as a, tblVendor as v WHERE a.AttributeType = 'VIPVendor' AND a.VendorID = v.ID AND v.EpicorCode = '$VendorCode'";
	$AttributeValue = ___getOneCell($sql);
	if ($AttributeValue == "Y") {
		return true;
	} else {
		return false;
	}
}

function findRenewedCI($CIArray, $StartDate, $EndDate)
{

	//$StartDate = "2010-06-01";
	//$EndDate = "2010-06-30";

	$RenewedCIResult = [];

	foreach ($CIArray as $k => $row) {
		$RenewedCI = [];
		$PrevID = $CIArray[$k];
		$loop = true;

		//loop start
		while ($PrevID && $loop) {
			$sql = "SELECT ID, StartDate, EndDate, TermDate FROM tblPCCostItem WHERE ItemStatus !='Void' AND PrevID = '$PrevID' ORDER BY StartDate, EndDate LIMIT 1";
			//echo $sql."<br/>";
			$NextResult = ___getOneRow($sql);
			//var_dump($NextResult);
			if ($NextResult) {
				$NextCIID = $NextResult["ID"];
				$NextStartDate = $NextResult["StartDate"];
				$NextEndDate = $NextResult["EndDate"];
				$TermDate = $NextResult["TermDate"];

				//echo "<br/>".$NextCIID."<br/>";
				//echo $NextStartDate."<br/>";
				//echo $NextEndDate."<br/>";

				if (($TermDate != "" || $TermDate != "0000-00-00") && $TermDate >= $NextStartDate && $TermDate <= $NextEndDate) {
					$NextEndDate = $TermDate;
				}

				if ($NextStartDate <= $EndDate && $NextEndDate >= $StartDate) {
					if ($NextCIID) {
						$RenewedCI[] = $NextCIID;
					}
					$loop = false;
				} else {
					$PrevID = $NextCIID;
				}
			} else {
				$loop = false;
			}
			//echo var_dump($loop)."<br/><br/>";
		}

		if (count($RenewedCI) == 0 && $NextCIID > 0) {
			$RenewedCIResult[] = $NextCIID;
		} elseif (!$loop) {
			$RenewedCIResult[] = $NextCIID;
		}
	}

	return $RenewedCIResult;
}

function chkSAP($SignedCo)
{
	global $insightDBConn;
	if ($SignedCo == '') {
		return false;
	}

	// check SAP entities
	$SQL = "select CoCode from tblCo_Entities where SignedCo = " . $SignedCo;
	$sap_result = mysqli_query($insightDBConn, $SQL);

	$res = mysqli_fetch_row($sap_result);

	//echo "res : ". $res[0];
	//echo "<br><br>res [1]: ". substr("$res[0]", 0, 1);

	//check SAP
	if (str_starts_with("$res[0]", "05")) {

		return true;
	}

	return false;
}


//ITR47443 - Alan Ko
/*//Sql for tblGenericCode
  insert into tblGenericCode (CodeType, CodeCat, Sequence, codevalue,description, ActiveFlag)
  values ('ISCheck','ISHandShake',1,'NonEpicor','38',1);

*/
function checkHandshakeToEpicor($signed_co)
{
	global $insightDBConn;
	$sql = "SELECT Description FROM tblGenericCode WHERE CodeType = 'ISCheck' and CodeCat = 'ISHandShake' and CodeValue = 'NonEpicor'";
	$query = mysqli_query($insightDBConn, $sql);

	while ($value = mysqli_fetch_array($query)) {

		if ($value["Description"] != "") {
			$nonEpiSignCo = explode(',', $value["Description"]);
			if (in_array($signed_co, $nonEpiSignCo)) {
				return false;
			} else
				return true;
		} else
			return true;
	}
}

function calTotalInvTaxAmount($inv_id)
{
	global $insightDBConn;
	// total invoice amount
	$sql = "SELECT SUM(TaxAmount) FROM tblISInvLine WHERE InvoiceID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}


function calTotalInvChgTaxAmount($inv_id)
{
	global $insightDBConn;
	// total invoice amount
	$sql = "SELECT SUM(InvAmount) FROM tblISInvLine WHERE TaxFlag = 1 and InvoiceID = $inv_id";
	$query = mysqli_query($insightDBConn, $sql);
	if ($query) {
		return mysqli_result($query, 0);
	} else {
		return false;
	}
}

function getInvLineGLCode($inv_id, $SignedCo)
{

	// Get GLCode in IS Line Item 

	$invLine_GLCode = '';
	$invLine_TaxFlag = '';
	$invLine_TaxCode = '';
	$Result = '';


	$sql = "select GLCode, TaxFlag, TaxCode from tblISInvLine where ID = $inv_id";

	$lineResult = ___getOneRow($sql);

	if ($lineResult) {
		$invLine_GLCode = $lineResult["GLCode"];
		$invLine_TaxFlag = $lineResult["TaxFlag"];
		$invLine_TaxCode = $lineResult["TaxCode"];


		//if ($invLine_TaxFlag >= 10) {

		$sql = "select Description as ISTrxCode_GLCode from tblGenericCode where CodeType='SysDefault' and CodeCat='ISTrxCode' and CodeValue = '$invLine_TaxFlag' and Sequence = '$SignedCo' ";

		$Result = ___getOneRow($sql);

		if ($Result) {
			$invLine_GLCode = $Result["ISTrxCode_GLCode"];
		}



		if ($Result == '' || $Result == null) {

			// Get default
			$sql = "select Description as ISTrxCode_GLCode from tblGenericCode where CodeType='SysDefault' and CodeCat='ISTrxCode' and CodeValue = '$invLine_TaxFlag' and Sequence = '0' ";

			$dResult = ___getOneRow($sql);

			if ($dResult) {
				$invLine_GLCode = $dResult["ISTrxCode_GLCode"];
			}
		}



		if ($invLine_TaxFlag > 0 && $invLine_TaxFlag < 10 && $invLine_TaxCode != '') {

			$sql = "select TaxAccount from tblRefVATCode where Category in ('AP','ALL') and TaxCode='$invLine_TaxCode' and SignedCo = '$SignedCo' ";

			$Result = ___getOneRow($sql);

			if ($Result) {
				$invLine_GLCode = $Result["TaxAccount"];
			}
		}
	}
	//echo $sql . "<br><br>";
	//echo $invLine_GLCode . "<br><br>";

	//exit();

	return $invLine_GLCode;
}

function mysqli_result($result, $row, $field = 0)
{
	if ($result === false) return false;
	if ($row >= mysqli_num_rows($result)) return false;
	if (is_string($field) && !(!str_contains($field, "."))) {
		$t_field = explode(".", $field);
		$field = -1;
		$t_fields = mysqli_fetch_fields($result);
		for ($id = 0; $id < mysqli_num_fields($result); $id++) {
			if ($t_fields[$id]->table == $t_field[0] && $t_fields[$id]->name == $t_field[1]) {
				$field = $id;
				break;
			}
		}
		if ($field == -1) return false;
	}
	mysqli_data_seek($result, $row);
	$line = mysqli_fetch_array($result);
	return isset($line[$field]) ? $line[$field] : false;
}
