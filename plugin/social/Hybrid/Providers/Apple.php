<?php
/**
 * Sign in with Apple (gnu5-orz 추가)
 *
 * - 애플은 콜백을 form_post(교차 사이트 POST)로 보내 세션 쿠키(SameSite=Lax 기본)가 오지 않는다.
 *   plugin/social/index.php 가 세션을 열기 전에 GET 으로 한 번 되돌려 보낸 뒤 여기로 온다.
 * - client_secret 은 애플 개인 키(.p8, ES256)로 서명한 JWT 를 매번 만든다.
 * - 이름은 처음 동의할 때만 POST 'user'(JSON)로 온다. 이메일은 id_token 에 있다(가리기를 고르면 privaterelay 주소).
 * - 설정: keys.id = Services ID, team_id · key_id · private_key (social_extends_get_keys 의 Apple)
 */
class Hybrid_Providers_Apple extends Hybrid_Provider_Model_OAuth2
{
    public $scope = 'name email';

    function initialize()
    {
        if (empty($this->config['keys']['id']) || empty($this->config['team_id']) || empty($this->config['key_id']) || empty($this->config['private_key'])) {
            throw new Exception("Your application id and secret are required in order to connect to {$this->providerId}.", 4);
        }
        $this->config['keys']['secret'] = 'jwt'; // 부모 검사용 자리 — 실제 값은 authenticate 에서 만든다

        parent::initialize();

        $this->api->authorize_url = 'https://appleid.apple.com/auth/authorize';
        $this->api->token_url     = 'https://appleid.apple.com/auth/token';
        if (!empty($this->config['redirect_uri'])) {
            $this->api->redirect_uri = $this->config['redirect_uri'];
        }
    }

    function loginBegin()
    {
        $state = bin2hex(random_bytes(16));
        $this->token('state', $state);
        Hybrid_Auth::redirect($this->api->authorizeUrl([
            'scope'         => $this->scope,
            'response_mode' => 'form_post',
            'state'         => $state,
        ]));
    }

    function loginFinish()
    {
        $error = isset($_REQUEST['error']) ? $_REQUEST['error'] : '';
        if ($error) {
            throw new Exception("Authentication failed! {$this->providerId} returned an error: ".preg_replace('/[^a-z_]/i', '', $error), 5);
        }

        $state = (string) $this->token('state');
        $this->deleteToken('state');
        if ($state === '' || !isset($_REQUEST['state']) || !hash_equals($state, (string) $_REQUEST['state'])) {
            throw new Exception("Authentication failed! {$this->providerId} state mismatch.", 5);
        }

        $code = isset($_REQUEST['code']) ? (string) $_REQUEST['code'] : '';
        if ($code === '') {
            throw new Exception("Authentication failed! {$this->providerId} returned no code.", 5);
        }

        $response = $this->request_token([
            'client_id'     => $this->api->client_id,
            'client_secret' => $this->client_secret(),
            'grant_type'    => 'authorization_code',
            'redirect_uri'  => $this->api->redirect_uri,
            'code'          => $code,
        ]);
        if (empty($response['id_token'])) {
            throw new Exception("User profile request failed! {$this->providerId} returned an error: ".(isset($response['error']) ? preg_replace('/[^a-z_]/i', '', $response['error']) : 'no id_token'), 6);
        }

        // id_token 은 TLS 로 애플 토큰 주소에서 직접 받은 것이라 서명 대신 발급자 · 대상 · 만료만 본다
        $claims = $this->jwt_payload($response['id_token']);
        if (!$claims || ($claims['iss'] ?? '') !== 'https://appleid.apple.com' || ($claims['aud'] ?? '') !== $this->api->client_id
            || (int) ($claims['exp'] ?? 0) < time() || empty($claims['sub'])) {
            throw new Exception("Authentication failed! {$this->providerId} returned an invalid id_token.", 5);
        }

        $name = '';
        if (!empty($_REQUEST['user'])) { // 처음 동의할 때만 온다
            $u = json_decode((string) $_REQUEST['user'], true);
            if (is_array($u) && !empty($u['name'])) {
                $name = trim(($u['name']['lastName'] ?? '').($u['name']['firstName'] ?? ''));
                if (preg_match('/^[A-Za-z]/', $name)) $name = trim(($u['name']['firstName'] ?? '').' '.($u['name']['lastName'] ?? ''));
            }
        }

        $this->token('access_token', isset($response['access_token']) ? $response['access_token'] : '');
        $this->token('refresh_token', isset($response['refresh_token']) ? $response['refresh_token'] : '');
        $this->token('expires_in', isset($response['expires_in']) ? $response['expires_in'] : 0);
        $this->token('expires_at', time() + (int) (isset($response['expires_in']) ? $response['expires_in'] : 0));
        $this->token('apple_profile', json_encode([
            'sub'   => (string) $claims['sub'],
            'email' => (string) ($claims['email'] ?? ''),
            'name'  => mb_substr(strip_tags($name), 0, 30),
        ]));

        $this->api->access_token = isset($response['access_token']) ? $response['access_token'] : 'apple';
        $this->setUserConnected();
    }

    function getUserProfile()
    {
        $p = json_decode((string) $this->token('apple_profile'), true);
        if (!is_array($p) || empty($p['sub'])) {
            throw new Exception("User profile request failed! {$this->providerId} returned an invalid response.", 6);
        }
        $this->user->profile->identifier  = $p['sub'];
        $this->user->profile->displayName = $p['name'];
        if ($p['email'] !== '') {
            $this->user->profile->email = $p['email'];
            $this->user->profile->emailVerified = $p['email'];
        }
        $this->user->profile->sid = get_social_convert_id($this->user->profile->identifier, $this->providerId);

        return $this->user->profile;
    }

    private function request_token($params)
    {
        $ch = curl_init($this->api->token_url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params, '', '&'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        curl_close($ch);
        $data = json_decode((string) $body, true);

        return is_array($data) ? $data : [];
    }

    // ES256 으로 서명한 client_secret (5분)
    private function client_secret()
    {
        $now = time();
        $head = ['alg' => 'ES256', 'kid' => $this->config['key_id']];
        $body = ['iss' => $this->config['team_id'], 'iat' => $now, 'exp' => $now + 300, 'aud' => 'https://appleid.apple.com', 'sub' => $this->api->client_id];
        $input = $this->b64(json_encode($head)).'.'.$this->b64(json_encode($body));

        $key = openssl_pkey_get_private($this->config['private_key']);
        if (!$key || !openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new Exception("{$this->providerId} private key is invalid.", 4);
        }

        return $input.'.'.$this->b64($this->der_to_raw($der));
    }

    // openssl 서명(DER)을 JWT 가 쓰는 r||s(각 32바이트)로
    private function der_to_raw($der)
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) $pos += ord($der[1]) & 0x7f;
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $v = substr($der, $pos + 2, $len);
            $pos += 2 + $len;
            $parts[] = str_pad(ltrim($v, "\x00"), 32, "\x00", STR_PAD_LEFT);
        }

        return $parts[0].$parts[1];
    }

    private function jwt_payload($jwt)
    {
        $p = explode('.', (string) $jwt);
        if (count($p) !== 3) return null;
        $j = json_decode(base64_decode(strtr($p[1], '-_', '+/')), true);

        return is_array($j) ? $j : null;
    }

    private function b64($s)
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }
}
