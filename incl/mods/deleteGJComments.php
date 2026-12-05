<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
$cType = (int)ExploitPatch::number($_POST["cType"] ?? 0);
$items = (string)($_POST["items"] ?? "");
$reason = (string)($_POST["reason"] ?? "");
$categories = (string)($_POST["categories"] ?? "");

if(!$gs->checkPermission($accountID, "actionDeleteComment")) exit("-1");

foreach(explode(';', $items) as $item1) {
	if($item1 === '') continue;
	$parts = explode(',', $item1);
	$commentID = (int)$parts[0];
	if($commentID > 0) $commentIDs[] = $commentID;
	switch($cType) {
		case 0:
			// Level comments
			$query = $db->prepare("DELETE FROM comments WHERE commentID = :commentID");
			$query->execute([':commentID' => $commentID]);
			$deleted += $query->rowCount();
			break;
		case 1:
			// Account comments (Unknown if possible to delete in vanilla)
			$query = $db->prepare("DELETE FROM acccomments WHERE commentID = :commentID");
			$query->execute([':commentID' => $commentID]);
			$deleted += $query->rowCount();
			break;
		default:
			$deleted = 0;
			break;
	}
}

$reasonDecoded = ExploitPatch::url_base64_decode($reason);

// I have no idea how to call this variable

$allIDs = implode(',', $commentIDs);

$query = $db->prepare("INSERT INTO modactions (type, value, timestamp, value2, value4, account) VALUES (45, :reason, :now, :categories, :IDs, :accountID)");
$query->execute([':reason' => $reasonDecoded, ':now' => time(), ':categories' => $categories, ':IDs' => $allIDs, ':accountID' => $accountID]);


exit($deleted > 0 ? (string)$deleted : "-1");


?>