<?php
include_once(realpath(__DIR__ . "/common/common.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__."/config.inc.php"));

global $insightDBConn;

$ID = 354948;
$sql = 'select ID, PrevCostItemID, OrderType from tblPCReqDetail where ReqID = ? order by ID asc';

$result_1 = mysqli_prepared_query_auto_param($sql, $ID);
$count = mysqli_num_rows($result_1);
echo "count = $count\n";

$first_ordertype = '';

for ($t = 1; $t <= $count; $t++) {
    $DBTrow_1 = mysqli_fetch_row($result_1);
    $tblPCReqDetail_ID = $DBTrow_1[0];
    $PrevCostItemID = $DBTrow_1[1];
    $OrderType = $DBTrow_1[2];

    echo "tblPCReqDetail_ID = $tblPCReqDetail_ID, PrevCostItemID = $PrevCostItemID, OrderType = $OrderType, first_ordertype = $first_ordertype, t = $t\n";

    if ($t == 1) {
        $first_ordertype = $OrderType;
    }

    if ($t > 1 && ($first_ordertype == 'NEW_SERVIC' || $first_ordertype == 'RENEW') && $OrderType == 'RENEW') {
        echo "update previd \n";
        //echo  "<br>".$query;
    }
}


function mysqli_prepared_query_auto_param($sql, ...$params)
{
    global $insightDBConn;
    global $logger;
    $result = false;
    try {
        if ($stmt = mysqli_prepare($insightDBConn, $sql)) {
            if ($params && sizeof($params)) {
                $flatten_params = array_flatten($params);
                if ($flatten_params && sizeof($flatten_params)) {
                    $bindParamsMethod = new ReflectionMethod('mysqli_stmt', 'bind_param');
                    $bindParamsReferences = [];

                    $typeDefinitionString = str_repeat("s", count($flatten_params));
                    foreach ($flatten_params as $key => $value) {
                        $bindParamsReferences[$key] = &$flatten_params[$key];
                    }
                    array_unshift($bindParamsReferences, $typeDefinitionString);
                    $bindParamsMethod->invokeArgs($stmt, $bindParamsReferences);
                }
            }
            if (mysqli_stmt_execute($stmt)) {
                $result = mysqli_stmt_get_result($stmt);
            }
            mysqli_stmt_close($stmt);
        }
    } catch (Exception $e) {
        $logger->debug("failed to query, sql=$sql");
        $logger->info($e->getMessage());
    }
    return $result;
}

function array_flatten_iterator (array $array) {
    foreach ($array as $value) {
        if (is_array($value)) {
            yield from array_flatten_iterator($value);
        } else {
            yield $value;
        }
    }
}

function array_flatten (array $array) {
    return iterator_to_array(array_flatten_iterator($array), false);
}


