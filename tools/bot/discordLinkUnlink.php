<?php
header('Content-Type: text/plain; charset=utf-8');
include "../../config/discord.php";
require "../../incl/lib/mainLib.php";
$gs = new mainLib();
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
include "../../incl/lib/connection.php";
$message = "You're not linked to an account.";
$query = $db->prepare("UPDATE accounts SET discordID=0 WHERE discordID=:discordID");	
$query->execute([':discordID' => $discordID]);
if($query->rowCount() > 0){
	$message = "Your GDPS account has been unlinked.";
}
$query = $db->prepare("UPDATE accounts SET discordLinkReq=0 WHERE discordLinkReq=:discordID");	
$query->execute([':discordID' => $discordID]);
if($query->rowCount() > 0){
	$message = "Your link request has been cancelled.";
}
echo $message;
?>