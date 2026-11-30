<?php
/**
* HybridAuth
* http://hybridauth.sourceforge.net | http://github.com/hybridauth/hybridauth
* (c) 2009-2015, HybridAuth authors | http://hybridauth.sourceforge.net/licenses.html
*/

// ------------------------------------------------------------------------
//	HybridAuth End Point
// ------------------------------------------------------------------------

// 애플(gnu5-orz): 콜백이 교차 사이트 POST(form_post)라 세션 쿠키가 오지 않는다 — 세션을 열기 전에(새 세션 쿠키가 기존 것을 덮지 않게)
// 같은 주소 GET 으로 되돌려 보내면 최상위 이동이라 쿠키가 따라온다
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && strtolower((string) ($_GET['hauth_done'] ?? '')) === 'apple') {
    $q = array('hauth.done' => 'apple');
    foreach (array('code', 'state', 'error', 'user') as $k) {
        if (isset($_POST[$k]) && is_string($_POST[$k])) $q[$k] = substr($_POST[$k], 0, 4000);
    }
    header('Location: '.strtok((string) $_SERVER['REQUEST_URI'], '?').'?'.http_build_query($q), true, 303);
    exit;
}

include_once('_common.php');

if( ! $config['cf_social_login_use']){
    die(__("소셜로그인을 사용하지 않습니다."));
}

require_once( "includes/g5_endpoint.php" );

error_reporting(0); // Turn off all error reporting

G5_Hybrid_Authentication::hybridauth_endpoint();