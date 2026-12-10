<?php
chdir(dirname(__FILE__));
require "../lib/connection.php";
require_once "../lib/XORCipher.php";
require_once "../lib/mainLib.php";
require_once "../lib/generateHash.php";
require_once "../lib/exploitPatch.php";
$gs = new mainLib();
$gh = new generateHash();

$extID = $gs->getIDFromPost() ?: 0;
$rewardKey = ExploitPatch::charclean($_POST["rewardKey"]);
$chk = XORCipher::cipher(ExploitPatch::url_base64_decode(substr(ExploitPatch::charclean($_POST["chk"]), 5)), 59182);

try {
    $db->beginTransaction();

    $vaultCode = $db->prepare("SELECT * FROM vaultcodes WHERE code = :code FOR UPDATE");
    $vaultCode->execute([":code" => base64_encode($rewardKey)]);
    $vaultCode = $vaultCode->fetch(PDO::FETCH_ASSOC);

    if (!$vaultCode || $vaultCode["uses"] == 0 || ($vaultCode["duration"] != 0 && $vaultCode["duration"] <= time())) {
        $db->rollBack();
        exit("-1");
    }

    $check = $db->prepare("SELECT 1 FROM actions WHERE type = 38 AND value = :vaultCode AND account = :extID LIMIT 1");
    $check->execute([":vaultCode" => $vaultCode["rewardID"], ":extID" => $extID]);
    if ($check->fetchColumn()) {
        $db->rollBack();
        exit("-1");
    }

    if ($vaultCode["uses"] > 0) {
        $reduceUses = $db->prepare("UPDATE vaultcodes SET uses = uses - 1 WHERE rewardID = :rewardID AND uses > 0");
        $reduceUses->execute([":rewardID" => $vaultCode["rewardID"]]);

        if ($reduceUses->rowCount() != 1) {
            $db->rollBack();
            exit("-1");
        }
    }

    $gs->logAction($extID, 38, $vaultCode["rewardID"], $vaultCode["rewards"], $rewardKey);
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    exit("-1");
}

$string = ExploitPatch::url_base64_encode(XORCipher::cipher('SaKuJ:'.$chk.':'.$vaultCode['rewardID'].':1:'.$vaultCode['rewards'], 59182));
$hash = $gh->genSolo4($string);
echo 'SaKuJ'.$string.'|'.$hash;
?>