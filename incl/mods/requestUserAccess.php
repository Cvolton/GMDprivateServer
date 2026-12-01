<?php
chdir(dirname(__FILE__));
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

if($gs->getMaxValuePermission($accountID, "actionRequestMod")) {
	$badge = (int)$gs->getMaxValuePermission($accountID, "modBadgeLevel");
	if ($badge > 0) {
		if ($badge === 3)
			exit("99");

		exit((string)$badge);
	}
}

exit("-1");
?>
