<?php
include "../../incl/lib/connection.php";
require "../incl/dashboardLib.php";
$dl = new dashboardLib();
require "../../incl/lib/generatePass.php";
require_once "../../incl/lib/mainLib.php";
$gs = new mainLib();
if(isset($_SESSION["accountID"]) AND $_SESSION["accountID"] != 0){
	$dl->printLoginBox("<p>You are already logged in. <a href='..'>Click here to continue</a></p>");
	exit();
}
if(isset($_POST["userName"]) AND isset($_POST["password"])){
	if(!$dl->validateCSRF()){
		$dl->printLoginBoxError("Invalid session token. Please try again.");
		exit();
	}
	$userName = $_POST["userName"];
	$password = $_POST["password"];
	$valid = GeneratePass::isValidUsrname($userName, $password);
	if($valid != 1){
		$dl->printLoginBoxInvalid();
		exit();
	}
	$accountID = $gs->getAccountIDFromName($userName);
	if($accountID == 0){
		$dl->printLoginBoxError("Invalid accountID");
		exit();
	}
	session_regenerate_id(true);
	$_SESSION["accountID"] = $accountID;
	$redirect = "";
	$candidate = (!empty($_POST["ref"]) && is_string($_POST["ref"])) ? $_POST["ref"] : (isset($_SERVER["HTTP_REFERER"]) ? $_SERVER["HTTP_REFERER"] : "");
	if($candidate !== "" && strpos($candidate, "\r") === false && strpos($candidate, "\n") === false){
		if(substr($candidate, 0, 1) === "/" && substr($candidate, 0, 2) !== "//" && substr($candidate, 0, 2) !== "/\\"){
			$redirect = $candidate;
		}else{
			$parsed = parse_url($candidate);
			$candidateHost = strtolower($parsed["host"] ?? "");
			if(isset($parsed["port"])) $candidateHost .= ":" . $parsed["port"];
			$currentHost = isset($_SERVER["HTTP_HOST"]) ? strtolower($_SERVER["HTTP_HOST"]) : "";
			if($candidateHost !== "" && $candidateHost === $currentHost && in_array(strtolower($parsed["scheme"] ?? ""), ["http", "https"], true)){
				$path = ($parsed["path"] ?? "/") . (isset($parsed["query"]) ? "?" . $parsed["query"] : "");
				if(substr($path, 0, 1) === "/" && substr($path, 0, 2) !== "//" && substr($path, 0, 2) !== "/\\"){
					$redirect = $path;
				}
			}
		}
	}
	if($redirect !== ""){
		header('Location: ' . $redirect);
	}
	$dl->printLoginBox("<p>You are now logged in. <a href='..'>Please click here to continue.</a></p>");
}else{
	$loginbox = '<form action="" method="post">
							'.$dl->csrfField().'
							<div class="form-group">
								<label for="usernameField">Username</label>
								<input type="text" class="form-control" id="usernameField" name="userName" placeholder="Enter username">
							</div>
							<div class="form-group">
								<label for="passwordField">Password</label>
								<input type="password" class="form-control" id="passwordField" name="password" placeholder="Password">
							</div>';
	if(isset($_SERVER["HTTP_REFERER"])){
		$loginbox .= '<input type="hidden" name="ref" value="'.htmlspecialchars($_SERVER["HTTP_REFERER"], ENT_QUOTES).'">';
	}
	$loginbox .= '<button type="submit" class="btn btn-primary">Log In</button>
						</form>';
	$dl->printLoginBox($loginbox);
}
?>
