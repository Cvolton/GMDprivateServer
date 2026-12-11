<?php
require_once __DIR__."/mainLib.php";
class GeneratePass {
	public static function GJP2fromPassword($pass) {
		return sha1($pass . "mI29fmAnxgTs");
	}

	public static function GJP2hash($pass) {
		return password_hash(self::GJP2fromPassword($pass), PASSWORD_DEFAULT);
	}

	public static function assignGJP2($accid, $pass) {
		require __DIR__."/connection.php";
		$query = $db->prepare("UPDATE accounts SET gjp2 = :gjp2 WHERE accountID = :id");
		$query->execute(["gjp2" => self::GJP2hash($pass), ":id" => $accid]);
	}

	public static function attemptsFromIP() {
		require __DIR__."/connection.php";
		$gs = new mainLib();
		$ip = $gs->getIP();
		$newtime = time() - (60*60);
		$query6 = $db->prepare("SELECT count(*) FROM actions WHERE type = '6' AND timestamp > :time AND IP = :ip");
		$query6->execute([':time' => $newtime, ':ip' => $ip]);
		return $query6->fetchColumn();
	}

	public static function tooManyAttemptsFromIP() {
		return self::attemptsFromIP() > 7;
	}

	public static function logInvalidAttemptFromIP($accountID) {
		require __DIR__."/connection.php";
		$gs = new mainLib();
		$gs->logAction($accountID, 6, $accountID);
	}

	public static function assignModIPs($accountID, $ip) {
		//this system is most likely going to be removed altogether soon
		require __DIR__."/connection.php";
		$gs = new mainLib();
		$modipCategory = $gs->getMaxValuePermission($accountID, "modipCategory");
		if($modipCategory > 0) { //modIPs
			$query4 = $db->prepare("SELECT count(*) FROM modips WHERE accountID = :id");
			$query4->execute([':id' => $accountID]);
			if($query4->fetchColumn() > 0) $query6 = $db->prepare("UPDATE modips SET IP = :hostname, modipCategory = :modipCategory WHERE accountID = :id");
			else $query6 = $db->prepare("INSERT INTO modips (IP, accountID, isMod, modipCategory) VALUES (:hostname, :id, '1', :modipCategory)");
			$query6->execute([':hostname' => $ip, ':id' => $accountID, ':modipCategory' => $modipCategory]);
		}
	}

	public static function isGJP2Valid($accid, $gjp2) {
		require __DIR__."/connection.php";
		$gs = new mainLib();
		if(self::tooManyAttemptsFromIP()) return '-1';
		$userInfo = $db->prepare("SELECT userName, gjp2, isActive FROM accounts WHERE accountID = :accid");
		$userInfo->execute([':accid' => $accid]);
		$userInfo = $userInfo->fetch();
		if(!$userInfo) {
			self::logInvalidAttemptFromIP(0);
			return 0;
		}
		if(!$userInfo['gjp2']) return '-2';
		if(password_verify($gjp2, $userInfo['gjp2'])) {
			$checkBan = $gs->getPersonBan($accid, $gs->getUserID($accid, $userInfo['userName']), 4);
			if($checkBan) return '-1';
			self::assignModIPs($accid, $gs->getIP());
			if($userInfo['isActive']) {
				self::updateLastPlayed($accid);
				return 1;
			}
			return '-2';
		} else {
			self::logInvalidAttemptFromIP($accid);
			return 0;
		}
	}

	public static function isGJP2ValidUsrname($userName, $gjp2) {
		require __DIR__."/connection.php";
		$query = $db->prepare("SELECT accountID FROM accounts WHERE userName = :userName");
		$query->execute([':userName' => $userName]);
		if($query->rowCount() == 0) return 0;
		$result = $query->fetch();
		$accID = $result["accountID"];
		return self::isGJP2Valid($accID, $gjp2);
	}

	public static function isValid($accid, $pass) {
		require __DIR__."/connection.php";
		$gs = new mainLib();
		if(self::tooManyAttemptsFromIP()) return '-1';
		$query = $db->prepare("SELECT userName, accountID, salt, password, isActive, gjp2 FROM accounts WHERE accountID = :accid");
		$query->execute([':accid' => $accid]);
		if($query->rowCount() == 0) {
			self::logInvalidAttemptFromIP(0);
			return 0;
		}
		$result = $query->fetch();
		if(password_verify($pass, $result["password"])) {
			if(!$result["gjp2"]) self::assignGJP2($accid, $pass);
			$checkBan = $gs->getPersonBan($accid, $gs->getUserID($accid, $result['userName']), 4);
			if($checkBan) {
				self::logInvalidAttemptFromIP($accid);
				return -1;
			}
			self::assignModIPs($accid, $gs->getIP());
			if($result['isActive']) {
				self::updateLastPlayed($accid);
				return 1;
			}
			return '-2';
		} else {
			// Code to validate password hashes created prior to March 2017 has been removed.
			self::logInvalidAttemptFromIP($accid);
			return 0;
		}
	}

	public static function isValidUsrname($userName, $pass){
		require __DIR__."/connection.php";
		$query = $db->prepare("SELECT accountID FROM accounts WHERE userName = :userName");
		$query->execute([':userName' => $userName]);
		if($query->rowCount() == 0) return 0;
		$accID = $query->fetchColumn();
		return self::isValid($accID, $pass);
	}

	public static function isValidToken($auth) {
		require __DIR__."/connection.php";
		$gs = new mainLib();
		if(self::tooManyAttemptsFromIP() || empty(trim($auth))) return '-3';
		$query = $db->prepare("SELECT userName, accountID, isActive FROM accounts WHERE auth = :id AND auth NOT IN ('', 'none')");
		$query->execute([':id' => $auth]);
		$fetch = $query->fetch();
		if(!$fetch) {
			self::logInvalidAttemptFromIP(0);
			return '-4';
		} else {
			$userID = $gs->getUserID($fetch['accountID'], $fetch['userName']);
			$checkBan = $gs->getPersonBan($fetch['accountID'], $userID, 4);
			if($checkBan) {
				self::logInvalidAttemptFromIP($fetch['accountID']);
				return '-1';
			}
			self::updateLastPlayed($fetch['accountID']);
			if(!$fetch['isActive']) return '-2';
			return ['accountID' => $fetch['accountID'], 'userID' => $userID, 'userName' => $fetch['userName'], 'color' => $gs->getAccountCommentColor($fetch["accountID"])];
		}
	}
	
	public static function updateLastPlayed($accountID) {
		require __DIR__."/connection.php";
		$update = $db->prepare("UPDATE users SET lastPlayed = :time WHERE extID = :accountID");
		$update->execute([':accountID' => $accountID, ':time' => time()]);
	}
}
?>