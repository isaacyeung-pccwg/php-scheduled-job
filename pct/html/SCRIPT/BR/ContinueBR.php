<?php
echo __FILE__." start\n";
include_once(realpath(__DIR__ . "/../common/common.inc.php"));
include_once(realpath(__DIR__ . "/../common/dbhelper.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/config.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/email.inc.php"));
include_once(realpath(__PCT_PHP_INC_ROOT__ . "/lib_common.inc.php"));
include_once("ReceiveNRC.php");
include_once("ReceiveMRC.php");
include_once("CostRequestRecv.php");
include_once("CommonPRFunction.php");
include_once("QuantityChecking.php");
include_once("duplicateCIchecking.php");
include_once("functions_budget.php");
global $insightDBConn;
include_once("Epicor/Po/POHandler.php");

use Epicor\Po\POHandler;



include_once(realpath(__DIR__ . "/../vendor/autoload.php"));
$logger = Logger::getLogger("ContinueBR");

function GenerateCostItem($ID, $brid)
{
    global $insightDBConn, $logger;
    $logger->info("GenerateCostItem($ID, $brid) started");
    echo "Generate Cost Item " . $ID . "|". $brid . "\n";
    $query = mysqli_query($insightDBConn, "SELECT * FROM tblPCActFlow WHERE LevelInd = 'PRReq' AND Sequence=1 AND ReferenceID = '$ID'");
    $value = mysqli_fetch_array($query);
    $tempRequester = $value ['ActionUser'];

	$sql = "INSERT INTO tblPCCostItem (ReqDetailID, BudgetItemID, SignedCo,PrevID,VendorType,VendorCode,SRNum,UniversalServiceNumber,ProjectNum,CostType,CostCat,CostSubcat,Nomenclate,ReachCost,POFlag,PONum,POLineNum,LISPONum,PODate,VendorContact,ItemCode,Description,UOM,Currency,UnitCost,Quantity,USDAmount,EvergreenFlag,BillingPeriod,TermNoticeDay,StartDate,EndDate,PopID,AendAddr,BendAddr,GLCode,CCC,WONum,ItemStatus,OccupyFlag,RequestUser,CreateUser,CreateDate,LastUpdUser,LastUpdDate,Make,ModelNum,PartNum,BudgetType,PopID_Bend,Bandwidth,Bandwidth_byMI,HalfCircuit,Protected,MiuPointUnit,MiuPointAmt,CostNature) 
			select tblPCReqDetail.ID, BudgetItemID, SignedCo,PrevCostItemID,VendorType, VendorCode,SRNum,UniversalServiceNumber,ProjectNum,CostType, CostCat,CostSubcat,Nomenclate,ReachCost,POFlag,PONum,LineNum,LISPONum,PODate,VendorName,ItemCode,tblPCReqDetail.Description,UOM,Currency,UnitCost,Quantity,round(round(Quantity*UnitCost,2)*ExRate_USD,2),EvergreenFlag,BillingPeriod,TermNoticeDay,StartDate,EndDate,PopID,AendAddr,BendAddr, GLCode,CCC,WONum,'Ordered','0','" . $tempRequester . "',CreateUser,CreateDate,LastUpdUser,LastUpdDate,Make,ModelNum,PartNum,BudgetType,PopID_Bend,Bandwidth,Bandwidth_byMI,HalfCircuit,Protected,MiuPointUnit,MiuPointAmt,CostNature
			from tblPCReqDetail left join tblPCReqHeader on ReqID = tblPCReqHeader.ID where tblPCReqHeader.ID = '$ID'";

    mysqli_query($insightDBConn, $sql);

    // staggered rates - update PrevCostItemID in tblPCReqDetail
    $sql = "UPDATE tblPCReqDetail d LEFT JOIN tblPCReqDetail p ON d.PrevPRLineID = p.LineNum				
				LEFT JOIN tblPCCostItem c ON p.ID = c.ReqDetailID 
				SET d.PrevCostItemID = c.ID WHERE d.ReqID = $ID AND p.ReqID = $ID";
    mysqli_query($insightDBConn, $sql);
    // staggered rates - update OccupyFlag in tblPCCostItem
    $sql = "UPDATE tblPCCostItem SET OccupyFlag = 1 
				WHERE ID IN (SELECT PrevCostItemID FROM tblPCReqDetail WHERE ReqID = $ID AND PrevPRLineID > 0)";
    mysqli_query($insightDBConn, $sql);

    // new task

    $sql = "select ID, PrevCostItemID, OrderType from tblPCReqDetail where ReqID = '$ID' order by ID asc";
    $result_1 = mysqli_query($insightDBConn, $sql);
    $first_ordertype = null;
    for ($t = 1; $t <= mysqli_num_rows($result_1); $t++) {
        $DBTrow_1 = mysqli_fetch_row($result_1);
        $tblPCReqDetail_ID = $DBTrow_1 [0];
        $PrevCostItemID = $DBTrow_1 [1];
        $OrderType = $DBTrow_1 [2];

        if ($t == 1) {
            $first_ordertype = $OrderType;
        }

        if ($t > 1 && ($first_ordertype == 'NEW_SERVIC' || $first_ordertype == 'RENEW') && $OrderType == 'RENEW') {
            $query = "update tblPCCostItem set PrevID = '$PrevCostItemID' where ReqDetailID  = '$tblPCReqDetail_ID'  ";
            mysqli_query($insightDBConn, $query);
            // echo "<br>".$query;
        }

        // #19301 - copy previous cost item's the Vendor Order Ref. Number, Vendor Circuit ID and PCCWG Service ID to the new cost item
        $vendor_circuit_sql = "select VendorCircuitID, VendorDocNum, PCCWGServiceID from tblPCCostItem where ID = '$PrevCostItemID'";
        $logger->debug($vendor_circuit_sql);
        $vendor_circuit_result = mysqli_query($insightDBConn, $vendor_circuit_sql);
        while ($row = mysqli_fetch_object($vendor_circuit_result)) {
            $vcID = $row->VendorCircuitID;
            $vcDN = $row->VendorDocNum;
            $vcSI = $row->PCCWGServiceID;
            $update_vc_sql = "update tblPCCostItem SET VendorCircuitID = ?, VendorDocNum = ?, PCCWGServiceID = ? where ReqDetailID = ?";
            $stmt = mysqli_prepare($insightDBConn, $update_vc_sql);
            $logger->debug("vcID = $vcID, vcDN = $vcDN, vcSI = $vcSI, tblPCReqDetail_ID = $tblPCReqDetail_ID");
                mysqli_stmt_bind_param($stmt, "sssi", $vcID, $vcDN, $vcSI, $tblPCReqDetail_ID);
            mysqli_stmt_execute($stmt);
        }
        mysqli_free_result($vendor_circuit_result);
        // #19301
    }
    GeneratePO($ID, $brid);
}

function GeneratePO($ID, $brid)
{
    global $logger;
    $logger->info("GeneratePO($ID, $brid) started");
    echo "Generate PO " . $ID . "|". $brid . "\n";
    $epicorCloudPoHandler = new POHandler($ID, $brid, 'insight');
    $epicorCloudPoHandler->run();
}

function getTasks() {
    global $insightDBConn;
    $sql = "select * from tblBRBudgetTask where Status = 'NEW'";
    $rs = mysqli_query($insightDBConn, $sql);
    $tasks = [];
    while ($row = mysqli_fetch_object($rs)) {
        $task = [];
        $task['ID'] = $row->ID;
        $task['BRID'] = $row->BRID;
        $task['Type'] = $row->Type;

        $tasks []= $task;
    }
    return $tasks;
}

function updateTask($ID, $status) {
    global $insightDBConn;
    $sql = "update tblBRBudgetTask set  Status = '$status', UpdateDate = NOW(), UpdateBy = 'batch' where ID = $ID";
    mysqli_query($insightDBConn, $sql);
}

function checkTask($ID, $status) {
    global $insightDBConn;
    $sql = "SELECT Status FROM tblBRBudgetTask where ID = $ID";
    $rs = mysqli_query($insightDBConn, $sql);
    $match = false;
    while ($row = mysqli_fetch_object($rs)) {
        if ( $row->Status == $status)
            $match = true;
    }
    return $match;
}
function receive($brId) {
    global $insightDBConn;
    $q1 = "SELECT distinct(h.id) AS PRID FROM tblPCReqHeader h, tblPCReqDetail d WHERE h.BudgetID='$brId' and h.id = d.ReqID and d.orderType = 'CONTINUE' ";
    $q1 = mysqli_query($insightDBConn, $q1);
    while ($pr_row = mysqli_fetch_array($q1)) {
        $prid = $pr_row["PRID"];
        if (!dupCIcheckByReqID($prid)) {
            GenerateCostItem($prid, $brId);
        }
        receiveATFCostItem($prid, 'insight');
        $Actsql = "UPDATE tblPCReceipts SET ConfirmFlag = '1' WHERE CostItemID IN ( select ci.id from tblPCCostItem ci,  tblPCReqDetail d WHERE d.ReqID = '$prid' and ci.reqdetailid = d.id)";
        mysqli_query($insightDBConn, $Actsql);
    }
}

//$logger->info("ContinueBR start");
$tasks = getTasks();
echo "No. of Tasks to run: " . count($tasks) . "\n";
foreach ($tasks as $task) {
    updateTask($task['ID'], 'RUNNING');
}
foreach ($tasks as $task) {
    $type = $task["Type"];
    if ($type == 'CONTINUE') {
        try {
            //updateTask($task['ID'], 'RUNNING');
            receive($task['BRID']);
            updateTask($task['ID'], 'DONE');
        } catch (Exception $e) {
            $logger->error("Task [{$task['ID']}] failed, {$e->getMessage()}");
            echo "{$e->getMessage()}\n";
            updateTask($task['ID'], 'ERROR');
        }
    } else if ($type == 'GEN_PR') {
        try {
            if ( checkTask($task['ID'], 'RUNNING') ) {
                //updateTask($task['ID'], 'RUNNING');
                GeneratePR($task['BRID']);
                receive($task['BRID']);
                updateTask($task['ID'], 'DONE');
            }
        } catch (Exception $e) {
            $logger->error("Task [{$task['ID']}] failed, {$e->getMessage()}");
            echo "{$e->getMessage()}\n";
            updateTask($task['ID'], 'ERROR');
        }
    }
}
//$logger->info("ContinueBR end");

echo __FILE__." end\n";

