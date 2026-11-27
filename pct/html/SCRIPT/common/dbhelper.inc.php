<?php

include_once("common.inc.php");
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));

function getEpicorDbNameBySignedCo($signed_co)
{
  if (!$signed_co)
    return false;

  $companyCode = findEpicorCompanyCode($signed_co);
  if ($companyCode) {
    $db_name = "BTN" . $companyCode[0];
    return $db_name;
  } else {
    return false;
  }
}

function findEpicorCompanyCode($signed_co){
  // Get Epicor Database Name by Signed_co
  global $insightDBConn;

  $sql = "SELECT lpad(CoCode, 3, '0') 
			FROM tblRegisteredCo 
			LEFT OUTER JOIN tblCo_Entities 
			ON SignedCo = tblRegisteredCo.ID 
			WHERE ID = ".$signed_co;
  $query = mysqli_query($insightDBConn,$sql);
  if ($query) {
    $epi_co_code = mysqli_fetch_row($query);
    mysqli_free_result($query);
    return $epi_co_code;
  } else {
    return false;
  }
}

function getEpicorDbConnectionInfo($db_name)
{
  // Get Connection String for Epicor Database Connection
  global $DB_EPICOR_USERNAME;
  global $DB_EPICOR_PASSWORD;

  $connectionInfo = ["Database"=>$db_name, "UID"=>$DB_EPICOR_USERNAME, "PWD"=>$DB_EPICOR_PASSWORD];

  return $connectionInfo;
}


function connectEpicor($signed_co) {

  //Since mssql_select_db function is removed on sqlsrv command,
  //So the common function will return the database name
  //To switch different database, developers can use sqlsrv_query by execute 'USE DATABASE xxxxxx'
  //=========================================================
  //e.g. create queries to switch database
  //$tsql-db1 = "USE DATABASE DB_with_Table1"
  //$tsql-db2 = "USE DATABASE DB_with_Table2"

  // switch to database ONE
  //$stmt = sqlsrv_query( $conn, $tsql-db1 );
  // get some data
  //$stmt = sqlsrv_query( $conn, "SELECT * FROM Table1" );

  // do something with the data from database ONE

  // switch to database TWO
  // $stmt = sqlsrv_query( $conn, $tsql-db2 );
  //=========================================================

  global $DB_EPICOR_HOST;

  $epi_db_name = getEpicorDbNameBySignedCo($signed_co);

  if ($epi_db_name) {
    $connInfo = getEpicorDbConnectionInfo($epi_db_name);
    $conn = sqlsrv_connect($DB_EPICOR_HOST, $connInfo);
    if ($conn) {
      return $conn;
    } else {
      return false;
    }
  } else {
    return false;
  }
}

function connectEpicorDefaultDb() {
  global $DB_EPICOR_HOST;
  global $DB_EPICOR_DEFAULT_SCHEMDA;

  $connInfo = getEpicorDbConnectionInfo($DB_EPICOR_DEFAULT_SCHEMDA);
  $conn = sqlsrv_connect($DB_EPICOR_HOST, $connInfo);
  if ($conn) {
    return $conn;
  } else {
    return false;
  }

}

function getOneRow($sql, $assoc='Y') {
  global $insightDBConn;
  $resultArr = [];
  $result = mysqli_query($insightDBConn, $sql);
  if($result) {
    if($assoc=='Y') {
      $resultArr = mysqli_fetch_assoc($result);
    } elseif($assoc=='N') {
      $resultArr = mysqli_fetch_row($result);
    }
  }
  return $resultArr;
}

function getOneCell($sql) {
  $result = getOneRow($sql, $assoc='N');
  return $result[0] ?? '';
}

function db_mysqli_result($result, $number, $field=0) {
  mysqli_data_seek($result, $number);
  $row = mysqli_fetch_array($result);
  return $row[$field];
}

function dbResult($link, $sql, $number, $field=0) {
  if(!$sql || !is_string($sql)) {
    return NULL;
  }
  $result = mysqli_query($link, $sql);
  if ($result) {
    mysqli_data_seek($result, $number);
    $row = mysqli_fetch_array($result);
    return $row[$field];
  }

  return $result;
}

function dbResultFromQuery($query, $number, $field=0) {

  if ($query) {
    mysqli_data_seek($query, $number);
    $row = mysqli_fetch_array($query);
    return $row[$field];
  }

  return $query;
}

function dbSelectRows($link, $sql, $default = []) {
  $arr = [];
  $result = mysqli_query($link, $sql);

  while ($row = mysqli_fetch_row($result)) {
    $arr[] = $row;
  }

  return $arr ?: $default;
}

function dbSelectOneRow($link, $sql, $default = []) {
  $result = mysqli_query($link, $sql);

  $row = mysqli_fetch_row($result);

  return $row ?: $default;
}

function dbSqlSrvResult($link, $sql, $number, $field=0) {
  $arr = [];
  $result = sqlsrv_query($link, $sql);

  while ($row = sqlsrv_fetch_array($result)) {
    $arr[] = $row;
  }

  return $arr[$number][$field];
}

function db_sqlsrv_result($result, $number, $field=0) {
  $arr = [];

  while ($row = sqlsrv_fetch_array($result)) {
    $arr[] = $row;
  }

  return $arr[$number][$field];
}
// end - added by Qualicom 2019-09-29


// start 2020

function dbSqlSrvConnect($serverName, $database, $uid, $password){
  $connectionInfo = ["Database"=>$database, "UID"=>$uid, "PWD"=>$password];
  $conn = sqlsrv_connect( $serverName, $connectionInfo);
  return $conn;
}

function db_sqlsrv_result_single_row($result, $number) {
  $arr = [];

  while ($row = sqlsrv_fetch_array($result)) {
    $arr[] = $row;
  }

  return $arr[$number];
}

function getQueryResult($sql, $assoc='Y') {
  global $insightDBConn;
  $resultArr = [];
  $result = mysqli_query($insightDBConn, $sql);

  if($result) {
    if($assoc=='Y') {
      while ($row = mysqli_fetch_assoc($result)) {
        $resultArr[]=$row;
      }
    } elseif($assoc=='N') {
      while ($row = mysqli_fetch_row($result)) {
        $resultArr[]=$row;
      }
    }
  }
  return $resultArr;
}

function dbSelectColumnFromQuery($query, $number, $field=0) {
  if ($query) {
    mysqli_data_seek($query, $number);
    $row = mysqli_fetch_array($query);
    return $row[$field] ?? "";
  }
  return $query;
}

function dbSelectColumn($link, $sql, $number, $field=0) {
    if(!$sql || !is_string($sql)) {
        return NULL;
    }
    $result = mysqli_query($link, $sql);
    if ($result) {
        mysqli_data_seek($result, $number);
        $row = mysqli_fetch_array($result);
        return $row[$field] ?? '';
    }

    return $result;
}