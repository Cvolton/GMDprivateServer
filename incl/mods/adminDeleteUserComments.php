<?php
chdir(dirname(__FILE__));
require_once "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();
if(!$gs->checkPermission($accountID, "actionDeleteComment")) exit("-1");

$targetAccountID = ExploitPatch::number($_POST["targetAccountID"] ?? 0);
$targetUserID = $gs->getUserID($targetAccountID);
if (!$targetUserID) exit("-1");

$scope = ExploitPatch::number($_POST["scope"] ?? "");
$reason = ExploitPatch::remove($_POST["reason"] ?? "");
$categories = ExploitPatch::numbercolon($_POST["categories"] ?? "");

if (!in_array($scope, [0, 1]) || (!empty($reason) && !preg_match('/^[A-Za-z0-9_\-]*={0,2}$/D', $reason)) || (!empty($categories) && array_diff(explode(",", $categories), [0, 1, 2, 3, 5])))
	exit("-1");

switch($scope) {
	case 0:
		// Level comments (includes soundpacks)
		$query = $db->prepare("DELETE FROM comments WHERE userID = :userID AND cType NOT IN (7, 8)");
		$query->execute([":userID" => $targetUserID]);
		$deleted = $query->rowCount();
		break;
	case 1:
		// Account comments
		$query = $db->prepare("DELETE FROM acccomments WHERE userID = :userID");
		$query->execute([":userID" => $targetUserID]);
		$deleted = $query->rowCount();
		break;
	default:
		$deleted = 0;
}

if ($deleted > 0)
	$gs->logAction($accountID, 45, $scope, -1, $reason, $categories, $deleted, $targetAccountID);
echo $deleted;
?>