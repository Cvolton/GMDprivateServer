<?php
header('Content-Type: text/plain; charset=utf-8');
include "../../config/discord.php";
include "../../incl/lib/connection.php";
if(!$discordEnabled){
	exit("Discord integration is disabled.");
}
if(!isset($_GET["secret"]) || !is_string($_GET["secret"]) || !hash_equals((string)$secret, $_GET["secret"])){
	exit("-1");
}
$discordID = isset($_GET["discordID"]) ? (string)$_GET["discordID"] : "";
if(!ctype_digit($discordID) || $discordID === "0"){
	exit("-1");
}
$roles = $_GET["roles"];
$rolesarray = explode(",", $roles);
$query = $db->prepare("SELECT accountID FROM accounts WHERE discordID = :discordID");
$query->execute([':discordID' => $discordID]);
if($query->rowCount() == 0){
	exit("Your Discord account isn't linked to a GDPS account <@$discordID>");
}
$accountID = $query->fetchColumn();
$query = $db->prepare("DELETE FROM roleassign WHERE accountID = :accountID");
$query->execute([':accountID' => $accountID]);
foreach($rolesarray as &$role){
	$query = $db->prepare("INSERT INTO roleassign (roleID, accountID) VALUES (:roleID, :accountID)");	
	$query->execute([':roleID' => $role, ':accountID' => $accountID]);
}
echo "Roles transferred! <@$discordID>";
?>