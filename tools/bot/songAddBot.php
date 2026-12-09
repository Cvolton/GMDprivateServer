<?php
header('Content-Type: text/plain; charset=utf-8');
//error_reporting(0);
include "../../incl/lib/connection.php";
require_once "../../incl/lib/exploitPatch.php";
$link = isset($_GET["link"]) ? trim((string)$_GET["link"]) : "";
$name = isset($_GET["name"]) ? ExploitPatch::remove($_GET["name"]) : "";
$author = isset($_GET["author"]) ? ExploitPatch::remove($_GET["author"]) : "";
$resolved = ExploitPatch::resolveSafePublicUrl($link);
if(!filter_var($link, FILTER_VALIDATE_URL) || $resolved === false){
	exit("Invalid song URL.");
}
$ch = curl_init($link);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
curl_setopt($ch, CURLOPT_HEADER, TRUE);
curl_setopt($ch, CURLOPT_NOBODY, TRUE);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, FALSE);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
if(!empty($resolved['resolve'])){
	curl_setopt($ch, CURLOPT_RESOLVE, [$resolved['resolve']]);
}
$data = curl_exec($ch);
$size = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
curl_close($ch);
$size = round($size / 1024 / 1024, 2);
$hash = "";
$query = $db->prepare("SELECT count(*) FROM songs WHERE download = :download");
$query->execute([':download' => $link]);
$count = $query->fetchColumn();
if($count != 0){
	echo "This song already exists in our database.";
}else{
	$query = $db->prepare("INSERT INTO songs (name, authorID, authorName, size, download, hash) 
										VALUES (:name, '9', :author, :size, :download, :hash)");
	$query->execute([':name' => $name, ':download' => $link, ':author' => $author, ':size' => $size, ':hash' => $hash]);
	echo $db->lastInsertId();
}
?>