<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/GJPCheck.php";
$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();



$toAccount = ExploitPatch::number($_POST["targetAccountID"] ?? 0);
$toUser = $gs->getUserID($toAccount);
$scope = ExploitPatch::number($_POST["scope"] ?? -1);
$reason = ExploitPatch::remove($_POST["reason"] ?? "");
$categories = ExploitPatch::numbercolon($_POST["categories"] ?? "");


if(!$gs->checkPermission($accountID, "actionDeleteComment")) exit("-1");

switch($scope) {
	case 0:
		// Level comments (includes soundpacks)
		$query = $db->prepare("DELETE FROM comments WHERE userID = :userID");
		$query->execute([':userID' => $toUser]);
		$type = 46;
		break;
	case 1:
		// Account comments
		$query = $db->prepare("DELETE FROM acccomments WHERE userID = :userID");
		$query->execute([':userID' => $toUser]);
		$type = 47;
		break;
	default:
		exit("-1");
		break;
}

$gs->logAction($accountID, $type);
exit((string)$query->rowCount());


// echo "-1";
?>