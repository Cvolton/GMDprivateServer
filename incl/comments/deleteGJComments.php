<?php
chdir(dirname(__FILE__));
require_once "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
if (!$gs->checkPermission($accountID, "actionDeleteComment")) exit("-1");

$cType = ExploitPatch::number($_POST["cType"]);
$items = ExploitPatch::remove($_POST["items"]);
$reason = ExploitPatch::remove($_POST["reason"] ?? "");
$categories = ExploitPatch::numbercolon($_POST["categories"] ?? "");

if (!in_array($cType, [0, 1, 6, 7]) || empty($items) || (!empty($reason) && !preg_match('/^[A-Za-z0-9_\-]*={0,2}$/D', $reason)) || (!empty($categories) && array_diff(explode(',', $categories), [0, 1, 2, 3, 7])))
	exit("-1");

$commentIDs = [];
foreach(explode(';', $items) as $item) {
	$item = ExploitPatch::numbercolon($item);
	if(empty($item)) continue;

	[$commentID, $parentID] = explode(',', $item);
	$commentIDs[] = $commentID;
}

if (empty($commentIDs)) exit("-1");
$placeholders = implode(',', array_fill(0, count($commentIDs), '?'));

switch($cType) {
	case 0: // Level/list comments
		$query = $db->prepare("DELETE FROM comments WHERE commentID IN ($placeholders) AND cType = 0");
		$query->execute($commentIDs);
		$deleted = $query->rowCount();
		break;
	case 1: // Account comments
		$query = $db->prepare("DELETE FROM acccomments WHERE commentID IN ($placeholders)");
		$query->execute($commentIDs);
		$deleted = $query->rowCount();
		break;
	case 6: // Sound pack comments
		$query = $db->prepare("DELETE FROM comments WHERE commentID IN ($placeholders) AND cType = 6");
		$query->execute($commentIDs);
		$deleted = $query->rowCount();
		break;
	case 7: // Advisors' level comments
		$query = $db->prepare("DELETE FROM comments WHERE commentID IN ($placeholders) AND cType = 7");
		$query->execute($commentIDs);
		$deleted = $query->rowCount();
		break;
	default:
		$deleted = 0;
}

if ($deleted > 0)
	$gs->logAction($accountID, 45, $cType, $items, $reason, $categories, $deleted);
echo $deleted;
?>