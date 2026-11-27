<?php
/*
Type:
S - Success
F - Failed
R - Result
 */
function getJobRecipientEmails($conn, $jobName, $type) {
  $sql =
      "select jr.email from tblJobsRecipients jr join tblScheduleJobs sj on jr.jobid = sj.id where sj.jobname = ? and jr.emailtype = ?";
  $stmt = mysqli_prepare($conn, $sql);
  if ($stmt) {
    $stmt->bind_param("ss", $jobName, $type);
    if ($stmt->execute()) {
      $result = $stmt->get_result();
      if ($result) {
        $arr = [];
        while ($row = $result->fetch_array()) {
          $arr []= $row["email"];
        }
        return $arr;
      }
    }
  }

  return [];
}