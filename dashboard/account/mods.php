<?php
require_once __DIR__."/../incl/session.php";
require '../incl/dashboardLib.php';
require '../'.$dbPath.'incl/lib/connection.php';
require '../'.$dbPath.'incl/lib/exploitPatch.php';
require '../'.$dbPath.'incl/lib/mainLib.php';
$id = ExploitPatch::number($_GET["id"]);
$gs = new mainLib();
if(!empty($id)) {
	if(!empty($_GET["role"]) AND !empty($_GET["acc"]) AND $gs->checkPermission($_SESSION["accountID"], 'dashboardAddMod')) {
		checkSameOrigin();
		$priority = $gs->getPriority($_SESSION["accountID"]);
		$role = ExploitPatch::numbercolon($_GET["role"]);
		$check = $db->prepare('SELECT priority FROM roles WHERE roleID = :role');
		$check->execute([':role' => $role]);
		$check = $check->fetchColumn();
		$query = $db->prepare("SELECT roleassign.*, roles.priority FROM roleassign LEFT JOIN roles ON roles.roleID = roleassign.roleID WHERE assignID = :id");
		$query->execute([':id' => $id]);
		$res = $query->fetch();
		if(!$res || $res['priority'] >= $priority) die('-1');
		$mod = $res['accountID'];
		$mod2 = $gs->getAccountName($mod);
		if($_SESSION['accountID'] == $mod) die('-1');
		if($role != "-1") {
			if($check >= $priority) die("-1");
			$change = $db->prepare("UPDATE roleassign SET roleID = :r WHERE assignID = :i");
			$change = $change->execute([':r' => $role, ':i' => $id]);
		} else {
			$change = $db->prepare("DELETE FROM roleassign WHERE assignID = :i");
			$change = $change->execute([':i' => $id]);
		}
		if($change) echo "1"; else die("-1");
		$query = $db->prepare("INSERT INTO modactions  (type, value, timestamp, account, value2, value3) VALUES ('24', :value, :timestamp, :account, :value2, :value3)");
		$query->execute([':value' => $mod2, ':timestamp' => time(), ':account' => $_SESSION["accountID"], ':value2' => $mod, ':value3' => $role]);
		$gs->sendLogsModChangeWebhook($res['accountID'], $_SESSION['accountID'], $res['assignID'], $res); 
	} elseif($gs->checkPermission($_SESSION["accountID"], 'dashboardAddMod')) {
		$pck = $db->prepare("SELECT * FROM roleassign WHERE assignID = :id");
		$pck->execute([':id' => $id]);
		$map = $pck->fetch();
		echo $map["assignID"].' | '.$map["roleID"].' | '.$map["accountID"]." | ".$gs->getAccountName($map["accountID"]);
	}
}
?>