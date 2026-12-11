<?php
// Blocks cross-site requests that ride on the dashboard's cookies. Requests without our cookies have nothing to forge, and clients that send neither header are let through.
function checkSameOrigin() {
	if(empty($_COOKIE[session_name()]) && empty($_COOKIE['auth'])) return;
	if(isset($_SERVER['HTTP_SEC_FETCH_SITE'])) $sameOrigin = in_array($_SERVER['HTTP_SEC_FETCH_SITE'], ['same-origin', 'none']);
	elseif(isset($_SERVER['HTTP_ORIGIN'])) $sameOrigin = preg_replace('#^https?://#', '', $_SERVER['HTTP_ORIGIN']) === ($_SERVER['HTTP_HOST'] ?? '');
	else $sameOrigin = true;
	if($sameOrigin) return;
	http_response_code(403);
	exit;
}
session_start([
	'cookie_httponly' => true,
	'cookie_samesite' => 'Lax',
	'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
	'use_strict_mode' => true
]);
if($_SERVER['REQUEST_METHOD'] === 'POST') checkSameOrigin();
?>