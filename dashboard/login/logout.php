<?php
require "../incl/dashboardLib.php";
$dl = new dashboardLib();
if($_SERVER["REQUEST_METHOD"] === "POST"){
	if(!$dl->validateCSRF()){
		$dl->printLoginBoxError("Invalid session token. Please try again.");
		exit();
	}
	$_SESSION["accountID"] = 0;
	session_regenerate_id(true);
	if(isset($_SERVER["HTTP_REFERER"])){
		$dl->safeRedirect($_SERVER["HTTP_REFERER"]);
	}
	$dl->printLoginBox("<p>You are now logged out. <a href='..'>Click here to continue</a></p>");
}else{
	$dl->printLoginBox('<form action="" method="post">'.$dl->csrfField().'<p>Are you sure you want to log out?</p><button type="submit" class="btn btn-primary">Log Out</button></form>');
}
?>
