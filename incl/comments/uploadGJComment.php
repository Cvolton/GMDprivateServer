<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/mainLib.php";
$gs = new mainLib();
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/commands.php";
require_once "../../config/misc.php";
require_once "../lib/automod.php";
if(Automod::isLevelsDisabled(1)) exit(($_POST['gameVersion'] > 20 ? 'temp_0_Commenting is currently disabled!' : '-1'));
$userName = !empty($_POST['userName']) ? ExploitPatch::charclean($_POST['userName']) : "";
$comment = !empty($_POST['comment']) ? $_POST['comment'] : "";
$gameVersion = !empty($_POST['gameVersion']) ? ExploitPatch::number($_POST['gameVersion']) : 0;
$commentLength = ($gameVersion >= 20) ? mb_strlen(ExploitPatch::url_base64_decode($comment)) : mb_strlen($comment);
if($enableCommentLengthLimiter && $commentLength > $maxCommentLength) exit("temp_0_You cannot post comments above $maxCommentLength characters! (Your's ".$commentLength.")");
$comment = ($gameVersion < 20) ? ExploitPatch::url_base64_encode(ExploitPatch::rucharclean($comment)) : ExploitPatch::url_base64_encode(ExploitPatch::rucharclean(ExploitPatch::url_base64_decode($comment)));
$levelID = ExploitPatch::numbercolon($_POST["levelID"]);
$percent = !empty($_POST["percent"]) ? ExploitPatch::number($_POST["percent"]) : 0;
$cType = !empty($_POST["cType"]) ? ExploitPatch::number($_POST["cType"]) : 0;
if(!in_array($cType, [0, 6, 7, 8])) exit("-1");
if(in_array($cType, [6, 8])) $percent = 0;

$id = $gs->getIDFromPost();
$register = is_numeric($id);

if (in_array($cType, [7, 8]) && (!is_numeric($id) || !$gs->checkPermission($id, "actionModNotes"))) exit("-1");

switch($cType) {
	case 6:
		$checkLevelExist = $db->prepare("SELECT 1 FROM soundpacks WHERE soundID = :levelID");
		$checkLevelExist->execute([':levelID' => $levelID]);
		break;
	case 7:
		$checkLevelExist = $db->prepare("SELECT 1 FROM levels WHERE levelID = :levelID");
		$checkLevelExist->execute([':levelID' => $levelID]);
		break;
	case 8:
		$checkLevelExist = $db->prepare("SELECT 1 FROM accounts WHERE accountID = :levelID");
		$checkLevelExist->execute([':levelID' => $levelID]);
		break;
	default:
		if($levelID < 0) {
			$checkLevelExist = $db->prepare("SELECT * FROM lists WHERE listID = :levelID");
			$checkLevelExist->execute([':levelID' => ltrim($levelID, '-')]);
		} else {
			$checkLevelExist = $db->prepare("SELECT * FROM levels WHERE levelID = :levelID");
			$checkLevelExist->execute([':levelID' => $levelID]);
		}
}
if($checkLevelExist->rowCount() == 0) die("-1");

$userID = $gs->getUserID($id, $userName);
$uploadDate = time();
$decodecomment = ExploitPatch::url_base64_decode($comment);
$command = ($cType == 0) ? Commands::doCommands($id, $decodecomment, $levelID) : false;
if($command) ($_POST['gameVersion'] > 20 ? exit("temp_0_".$command) : exit('-1'));
if($percent < 0 || $percent > 100) exit("temp_0_Invalid percentage!");
$checkCommentBan = $gs->getPersonBan($id, $userID, 3);
if($checkCommentBan) {
	if($_POST['gameVersion'] < 21) exit('-10');
	
	$returnText = ExploitPatch::gd_escape(ExploitPatch::url_base64_decode($checkCommentBan['reason']));
	if($_POST['binaryVersion'] < 51) $returnText = ExploitPatch::translit($returnText);
	
	exit("temp_".($checkCommentBan['expires'] - time())."_".$returnText);
}
$commentTarget = $checkLevelExist->fetch();
if($cType == 0 && !empty($commentTarget['commentLocked'])) exit("temp_0_Comments on this ".(strpos($levelID, '-') === 0 ? 'list' : 'level')." are locked!");
if($id != "" AND $comment != "") {
	$query = $db->prepare("INSERT INTO comments (userName, comment, levelID, userID, timeStamp, percent, cType) VALUES (:userName, :comment, :levelID, :userID, :uploadDate, :percent, :cType)");
	$query->execute([':userName' => $userName, ':comment' => $comment, ':levelID' => $levelID, ':userID' => $userID, ':uploadDate' => $uploadDate, ':percent' => $percent, ':cType' => $cType]);
	$commentID = $db->lastInsertId();
	$gs->logAction($id, 15, $userName, $comment, $commentID, $levelID, $cType); 
	Automod::checkCommentsSpamming($userID);
	echo $gameVersion ? $commentID : 1; // dunno if it was the new comment id or 1 before so
	if($register) {
		if($percent != 0) {
			$query2 = $db->prepare("SELECT percent FROM levelscores WHERE accountID = :accountID AND levelID = :levelID");
			$query2->execute([':accountID' => $id, ':levelID' => $levelID]);
			$result = $query2->fetchColumn();
			if($query2->rowCount() == 0) {
				$query = $db->prepare("INSERT INTO levelscores (accountID, levelID, percent, uploadDate)
				VALUES (:accountID, :levelID, :percent, :uploadDate)");
				$gs->logAction($id, 34, $levelID, $percent);
			} else {
				if($result < $percent) {
					$gs->logAction($id, 35, $levelID, $percent);
					$query = $db->prepare("UPDATE levelscores SET percent=:percent, uploadDate=:uploadDate WHERE accountID=:accountID AND levelID=:levelID");
					$query->execute([':accountID' => $id, ':levelID' => $levelID, ':percent' => $percent, ':uploadDate' => $uploadDate]);
				}
			}
		}
	}
} else {
	echo -1;
}
?>
