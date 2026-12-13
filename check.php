<?php
ini_set('display_errors',1); error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_OFF);
echo "<h2>Check</h2>PHP: ".PHP_VERSION."<br>";
echo "mysqli: ".(extension_loaded('mysqli')?'OK':'FAIL - php.ini mein ;extension=mysqli se ; hatao')."<br>";
include __DIR__.'/config/db.php';
echo "User: ".DB_USER." | DB: ".DB_NAME."<br>";
$m=@new mysqli(DB_HOST,DB_USER,DB_PASS,'',(int)DB_PORT);
if($m->connect_errno){ die("<b style='color:red'>LOGIN FAIL: [".$m->connect_errno."] ".$m->connect_error."</b>"); }
echo "<b style='color:green'>Login OK</b><br>";
if(!$m->select_db(DB_NAME)){ die("<b style='color:red'>DB FAIL: ".$m->error."</b>"); }
echo "<b style='color:green'>Database OK</b><br>";
$r=$m->query('SHOW TABLES'); $n=$r?$r->num_rows:0;
echo "Tables: $n (7 chahiye)";