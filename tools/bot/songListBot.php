<?php
header('Content-Type: text/plain; charset=utf-8');
//error_reporting(0);
if(isset($_GET["page"]) && is_numeric($_GET["page"]) && (int)$_GET["page"] > 0){
	$page = (int)$_GET["page"] - 1;
}else{
	$page = 0;
}
$humanpage = $page +1;
$page = $page*20;
echo "***SHOWING PAGE $humanpage***\r\n";
include "../../incl/lib/connection.php";
$query = $db->prepare("SELECT ID,name FROM songs WHERE ID >= 5000000 ORDER BY ID DESC LIMIT $page , 20");
$query->execute();
$result = $query->fetchAll();
foreach($result as &$song){
	$name = str_replace("*", "", $song["name"]);
	$name = str_replace("_", " ", $name);
	echo "**".$song["ID"]." : **".$name."\r\n";
}
?>
***USE !songlist <page> TO SEE MORE SONGS***