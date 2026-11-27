<?php

$DB_INSIGHT_HOST = "sit-indb.bss.pccwglobal.com";
$DB_INSIGHT_USERNAME = "devphp7pctcron";
$DB_INSIGHT_PASSWORD = "L32c54ARRN868WZC_3";
$DB_INSIGHT_SCHEMA = "WebHynet";

$DB_EPICOR_HOST = "192.168.81.169";
$DB_EPICOR_USERNAME = "for_scripts";
$DB_EPICOR_PASSWORD = "5h45tr4";
$DB_EPICOR_DEFAULT_SCHEMDA = "BTNControl";

$webhynet_email="insight-noreply-sit@pccwglobal.com";
$intranet_naming="Insight SIT";
$server_path="https://insight-sit.pccwglobal.com";

$MAIL_HOST = "smtp.it.pccwglobal.com";

$insightDBConn = mysqli_connect($DB_INSIGHT_HOST, $DB_INSIGHT_USERNAME, $DB_INSIGHT_PASSWORD, $DB_INSIGHT_SCHEMA) or die("Cannot connect to MySQL server.");

# set mysqli session time_zone to php's default timezone
$php_default_timezone = date_default_timezone_get();
if($php_default_timezone == 'UTC') {
  $php_default_timezone_offset = "+08:00";
} else {
  $timezone = new DateTimeZone($php_default_timezone); // Get default system timezone to create a new DateTimeZone object
  $offset = $timezone->getOffset(new DateTime()); // Offset in seconds to UTC
  $offsetHours = round(abs($offset)/3600);
  $offsetMinutes = round((abs($offset) - $offsetHours * 3600) / 60);
  $php_default_timezone_offset = ($offset < 0 ? '-' : '+')
      . ($offsetHours < 10 ? '0' : '') . $offsetHours
      . ':'
      . ($offsetMinutes < 10 ? '0' : '') . $offsetMinutes;
}
mysqli_query($insightDBConn, "set session time_zone = '$php_default_timezone_offset'");
date_default_timezone_set("Asia/Hong_Kong");
