<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/mainLib.php";
$gs = new mainLib();
$commentID = ExploitPatch::remove($_POST["commentID"]);
$accountID = $gs->getIDFromPost();
$cType = !empty($_POST["cType"]) ? ExploitPatch::number($_POST["cType"]) : 0;
if(!in_array($cType, [0, 6, 7, 8])) exit("-1");
if(in_array($cType, [7, 8])) {
	$accountID = GJPCheck::getAccountIDOrDie();
	if (!$gs->checkPermission($accountID, "actionModNotes"))
		exit("-1");
}

$userID = $gs->getUserID($accountID);
$getCommentData = $db->prepare('SELECT * FROM comments WHERE commentID = :commentID AND cType = :cType');
$getCommentData->execute([':commentID' => $commentID, ':cType' => $cType]);
$getCommentData = $getCommentData->fetch();
if(!$getCommentData) exit("-1");
$query = $db->prepare("DELETE FROM comments WHERE commentID = :commentID AND userID = :userID AND cType = :cType LIMIT 1");
$query->execute([':commentID' => $commentID, ':userID' => $userID, ':cType' => $cType]);
if($query->rowCount() == 0) {
	if($cType == 0) {
		$query = $db->prepare("SELECT users.extID FROM comments INNER JOIN levels ON levels.levelID = comments.levelID INNER JOIN users ON levels.userID = users.userID WHERE commentID = :commentID AND cType = :cType");
		$query->execute([':commentID' => $commentID, ':cType' => $cType]);
		$creatorAccID = $query->fetchColumn();
	} else $creatorAccID = 0;
	if($creatorAccID == $accountID || $gs->checkPermission($accountID, "actionDeleteComment") == 1) {
		$query = $db->prepare("DELETE FROM comments WHERE commentID = :commentID AND cType = :cType LIMIT 1");
		if($query->execute([':commentID' => $commentID, ':cType' => $cType])) $gs->logAction($accountID, 13, $getCommentData['userName'], $getCommentData['comment'], $accountID, $commentID, ($getCommentData['likes'] - $getCommentData['dislikes']), $getCommentData['levelID']);
	}
} else $gs->logAction($accountID, 13, $getCommentData['userName'], $getCommentData['comment'], $accountID, $commentID, ($getCommentData['likes'] - $getCommentData['dislikes']), $getCommentData['levelID']);
echo "1";