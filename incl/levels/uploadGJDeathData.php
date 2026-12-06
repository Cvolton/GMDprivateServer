<?php
chdir(dirname(__FILE__));
require_once "../lib/mainLib.php";
require_once "../lib/GJPCheck.php";
require_once "../lib/exploitPatch.php";
require_once "../lib/connection.php";

$gs = new mainLib();

$accountID = GJPCheck::getAccountIDOrDie();

$data = $_POST["data"] ?? "";
if (empty($data)) exit("-1");

$saved = false;

foreach (explode(";", $data) as $entry) {
    [$levelID, $levelVersion, $encodedDeathData] = array_pad(explode(",", $entry), 3, "");

    $levelID = ExploitPatch::number($levelID);
    $levelVersion = ExploitPatch::number($levelVersion);
    if (empty($levelID) || $levelVersion === "") continue;

    $query = $db->prepare("SELECT unlisted, extID FROM levels WHERE levelID = :levelID");
    $query->execute([":levelID" => $levelID]);
    $level = $query->fetch();
    if (empty($level) || $level["unlisted"] == 1 && (!$gs->isFriends($accountID, $level["extID"]) && $accountID != $level["extID"])) continue;

    $deathData = @gzdecode(ExploitPatch::url_base64_decode($encodedDeathData), 20_000_000); // 20mb limit just in case
    if (empty($deathData)) continue;

    [$deathMarkers, $percentages, $completions] = array_pad(explode(";", $deathData), 3, "");
    $deathMarkers = ExploitPatch::numbercolon($deathMarkers);
    $percentages = ExploitPatch::numbercolon($percentages);
    $completions = ExploitPatch::number($completions);
    if (empty($deathMarkers) || empty($percentages) || $completions === "") continue;

    $query = $db->prepare("SELECT 1 FROM deathdata WHERE levelID = :levelID AND levelVersion = :levelVersion AND accountID = :accountID");
    $query->execute([":levelID" => $levelID, ":levelVersion" => $levelVersion, ":accountID" => $accountID]);

    if ($query->fetchColumn()) {
        $query = $db->prepare("UPDATE deathdata SET deathMarkers = :deathMarkers, percentages = :percentages, completions = :completions, updateDate = :updateDate WHERE levelID = :levelID AND levelVersion = :levelVersion AND accountID = :accountID");
        $query->execute([":deathMarkers" => $deathMarkers, ":percentages" => $percentages, ":completions" => $completions, ":updateDate" => time(), ":levelID" => $levelID, ":levelVersion" => $levelVersion, ":accountID" => $accountID]);
    } else {
        $query = $db->prepare("INSERT INTO deathdata (levelID, levelVersion, deathMarkers, percentages, completions, accountID, uploadDate, updateDate) VALUES (:levelID, :levelVersion, :deathMarkers, :percentages, :completions, :accountID, :uploadDate, :updateDate)");
        $query->execute([":levelID" => $levelID, ":levelVersion" => $levelVersion, ":deathMarkers" => $deathMarkers, ":percentages" => $percentages, ":completions" => $completions, ":accountID" => $accountID, ":uploadDate" => time(), ":updateDate" => time()]);
    }

    $saved = true;
}

echo $saved ? "1" : "-1";
?>