# gnu5-orz

코어 수정 없이 기능을 추가해 보려 했습니다.

안 됐습니다.

그래서 포크했습니다.

## 할 일

1. 코드 곳곳에 숨어 있는 하드코딩 문자열을 밖으로 꺼냅니다.
2. `common.lib.php` 등의 기본 함수를 필요에 따라 바꿀 수 있게 합니다.
3. 가능하면 원본 업데이트를 따라갑니다. 가능하면요.

## 원본 파일 수정 목록

원본 업데이트를 받을 때 충돌이 나면 이 목록을 보고 다시 적용합니다.

| 파일 | 위치 | 내용 | 이유 |
|---|---|---|---|
| `config.php` | `define('G5_URL', …)` 부분과 `G5_*_URL` 정의 | 환경변수 `KH_LANG`(없으면 `ko`)으로 `KH_LANG` 상수를 정함. 원래 `G5_URL`이던 기준 주소를 `G5_BASE_URL`(접두사 없음)로 두고, `G5_URL`은 `ko`가 아니면 끝에 `/<언어>`를 붙임. 자산·관리자 상수(`G5_ADMIN_URL`, `G5_CSS_URL`, `G5_DATA_URL`, `G5_IMG_URL`, `G5_JS_URL`, `G5_SKIN_URL`, `G5_EDITOR_URL`, `G5_MOBILE_URL`)는 `G5_BASE_URL`로 만듦 | 페이지 링크(`G5_URL`, `G5_BBS_URL`, `G5_PLUGIN_URL` …)는 같은 언어를 유지하고, 에디터 이미지처럼 DB에 저장되는 주소와 CSS·JS는 언어와 무관한 주소가 되게 하려고. `G5_DOMAIN`을 써도 접두사가 붙는다. 상수라 `extend/`에서 바꿀 수 없다 |
| `common.php` | `define('G5_THEME_URL', …)` | `G5_URL` → `G5_BASE_URL` | 테마 자산 주소는 언어와 무관하게 |
| `lib/common.lib.php`(`get_skin_url()`), `lib/`(`latest`·`outlogin`·`poll`·`popular`·`visit`·`connect`.lib.php), `bbs/poll_result.php`, `plugin/social/includes/functions.php`, `extend/social_login.extend.php`(`G5_SOCIAL_SKIN_URL`) | 스킨 경로→주소 변환 `str_replace(G5_PATH, G5_URL, …)` | `G5_URL` → `G5_BASE_URL` | 스킨 CSS·이미지 주소도 언어와 무관하게. **쇼핑몰은 아직 그대로**(`lib/shop.lib.php`, `lib/naverpay.lib.php`, `mobile/shop/item.php`의 같은 변환 — `.htaccess`가 접두사를 떼어 동작은 함) |
| `lib/common.lib.php` | `get_versioned_asset_url()` | 기준 주소를 `G5_URL` → `G5_BASE_URL` | 자산 주소에 언어 접두사가 없으므로, 이렇게 해야 외국어 화면에서도 CSS·JS에 `?ver=파일시간`이 붙는다 |
| `shop.config.php` | `G5_MSHOP_URL` | `G5_MOBILE_URL` 대신 `G5_URL.'/'.G5_MOBILE_DIR` 기준 | `G5_MOBILE_URL`이 접두사 없는 자산 주소가 되면서 모바일 쇼핑몰 링크가 한국어 주소로 나가던 것 |
| `lib/common.lib.php` | `https_url()` | `G5_HTTPS_DOMAIN`·`G5_DOMAIN`을 쓸 때도 언어 접두사를 붙임 | 원래는 이 두 설정을 쓰면 로그인·회원가입 주소에서 언어가 빠졌다 |
| `extend/social_login.extend.php`, `plugin/social/includes/functions.php` | `G5_SOCIAL_LOGIN_BASE_URL`, hybridauth `base_url` | `G5_BASE_URL`로 만듦 (접두사 없음) | 네이버·카카오 등에 등록하는 콜백 주소는 하나라서, 언어마다 달라지면 로그인이 실패한다 |
| `common.php` | `uri.lib.php` include 바로 다음 | `lib/i18n.lib.php`(새 파일: `__()`, 사전 읽기) include 한 줄 | 코어 문구도 `__()`로 번역하므로 `extend/`보다 먼저 읽어야 한다 |
| `bbs/`, `lib/`, `plugin/`(본인인증·캡차·sns·social), `common.php`, `head.php`, `head.sub.php` | 문자열 | 사용자에게 보이는 문자열을 `__('…')`로 감쌈. 알림(`alert`, `alert_close`, `confirm`)도 호출하는 곳에서 `alert(__('…'))`, 값이 들어가면 `__('…{1}…', 값)`. JS 안이면 `get_js_safe_string(__('…'))` | 다국어. 관리자(`adm/`)·쇼핑몰·DB 저장값·비교값은 그대로 |
| `lib/get_data.lib.php` | `get_board_db()` | 게시판 이름(`bo_subject`, `bo_mobile_subject`)을 `__()`로 번역 (2줄) | DB 문구 번역. 사이트 이름·그룹 이름은 코어 훅(`get_config`, `get_group`)으로 해서 코어 수정 없음 |
| `lib/latest.lib.php` | `latest()` 캐시 파일 이름 | 이름에 `KH_LANG`을 넣음 | 최신글 캐시에 번역된 게시판 이름이 들어가므로 언어별로 나눔 |
| `bbs/new.php`, `bbs/search.php`, `bbs/scrap.php`, `bbs/content.php` | SQL로 직접 읽은 게시판·그룹 이름, 내용 제목 | `__()`로 감쌈 | `get_board_db()`를 거치지 않는 곳 |
| `bbs/board.php` | 목록 제목 `$g5['title']` | `$page`가 없으면 게시판 이름만 | 원본은 `page`가 없을 때 `$page`가 빈 문자열이라(PHP 8에서 `'' == 0`은 거짓) "자유게시판  페이지"가 됐다. 한국어 제목도 "자유게시판"으로 바뀐다 |
| `head.sub.php`, `theme/basic/head.sub.php` | `<html lang>` | `KH_LANG`. 코어 `head.sub.php`만 아랍어면 `dir="rtl"` | 원래 `ko` 고정. basic 테마는 아랍어 오른쪽→왼쪽 배치를 지원하지 않는다(번역 문구만 왼쪽→오른쪽으로) |
| `plugin/recaptcha/recaptcha.user.lib.php`, `plugin/recaptcha_inv/recaptcha.user.lib.php` | `api.js?hl=` | `KH_LANG`(구글 코드로: `zh-CN`, `zh-TW`, `pt-BR`, `pt-PT`, `no`) | 원래 `hl=ko` 고정 |
| `js/wrest.js`, `js/common.js`, `js/autosave.js`, `js/certify.js`, `js/jquery.fancyalert.js` | 사용자에게 보이는 문구 | `__js('…')`, 값이 들어가면 `__js('…{1}…', 값)` | 코어 JS 번역. 사전은 `lang/<언어>.js`(`php lang/build.php`가 `lang/<언어>.php`에서 만듦) |
| `plugin/editor/smarteditor2/editor.lib.php`, `plugin/editor/cheditor5/editor.lib.php` | 그누보드가 만든 감싸기 코드의 문구 | `__()`로 감쌈 | "단축키 일람", "내용을 입력해 주십시오." 등 |
| `plugin/editor/smarteditor2/editor.lib.php`, `plugin/editor/smarteditor2/config.js` | 에디터 언어 | 현재 언어를 `g5_editor_locale`로 넘기고, `config.js`가 그 언어의 화면 파일(`SmartEditor2Skin_<로케일>.html`)과 `I18N_LOCALE`을 고름. 에디터가 제공하는 ko_KR·en_US·ja_JP·zh_CN·zh_TW만 쓰고 그 밖의 언어는 en_US | 외부 라이브러리는 직접 번역하지 않고 제공 언어만 쓴다 |
| `plugin/editor/smarteditor2/SmartEditor2Skin_en_US.html`, `_zh_CN.html`, `_zh_TW.html` | 화면 구조 | 그누보드가 기본 화면과 `_ja_JP.html`에 넣은 것(사진첨부 스크립트·사진 버튼, 목록·들여쓰기 '더보기' 묶음, 버전 숨김)을 똑같이 옮김 | 원본의 언어별 화면에는 사진 업로드가 없었다 |
| `adm/i18n.php`, `adm/i18n_update.php` | 새 파일 | 관리자 → 환경설정 → 다국어 문구 (메뉴는 `extend/`의 `admin_menu` 훅) | 번역 수정·DB 문구 번역. 저장은 `data/lang/<언어>.php` |
| `bbs/visit_insert.inc.php` | 방문자 INSERT 성공 뒤 합계 갱신 | visit_sum·`cf_visit` 갱신을 `data/cache/visit_sum.stamp`가 60초 지났을 때 `GET_LOCK`을 얻은 한 요청만 한다. 합계는 오늘·어제 g5_visit 행 수를 `GREATEST`로 넣는다 | 원본은 새 방문자마다 날짜 행 UPDATE·SELECT 4개·config UPDATE를 해서, 쿠키 없는 봇이 몰리면 모든 요청이 그 한 행의 잠금에 줄을 섰다(2026-11-22 kilho 게시판 정체). `common.php`가 바로 include 하고 훅이 없어 `extend/`로 못 바꾼다 |
| `plugin/social/Hybrid/Providers/Apple.php`(새 파일), `plugin/social/index.php` 맨 앞, `plugin/social/includes/functions.php`(`social_extends_get_keys()` Apple · `social_apple_config()` 새 함수 · `social_get_provider_service_name()` apple), `adm/config_form.php`·`config_form_update.php`(애플 칸 · 저장), `skin/social`·`mobile/skin/social`(로그인·가입·아웃로그인 단추, `style.css` 끝, `img/sns_apple_s.png`) | 애플 로그인 추가 | 애플 Sign in with Apple. 설정은 g5_config 열을 늘리지 않고 `data/social_apple.php`(Services ID · Team ID · Key ID · .p8 개인 키, 0640)에 관리자 환경설정이 쓴다. 콜백 주소 `/plugin/social/?hauth.done=apple`. 애플은 콜백을 교차 사이트 POST(form_post)로 보내 세션 쿠키가 오지 않으므로 `index.php`가 세션을 열기 전에 같은 주소 GET 으로 303 되돌린다. client_secret 은 .p8 로 ES256 JWT 를 그때그때 만들고, id_token 은 애플 토큰 주소에서 직접 받으므로 iss·aud·exp 만 본다. 이름은 처음 동의 때만 온다 | 원본 그누보드에 애플 로그인이 없고, DB 마이그레이션 없이 붙이려고 |
| `skin/social`·`mobile/skin/social`의 `social_register_member.skin.php`(약관 부분 · 「모두선택」 스크립트), `style.css` 끝 | 소셜 가입 약관 동의 | 흔한 동의 화면 모양: 맨 위 「전체 동의하기」, 줄마다 「항목 *」(빨간 *) + 오른쪽 `>` 로 전문 팝업(이미 있던 `consent_modal.inc.php`, 팝업의 「동의합니다」로 체크), 필수를 모두 체크해야 가입 단추가 켜진다. 마케팅 등 선택 동의 줄의 「자세히보기」도 같은 `>`. 모바일 스킨의 `jquery.register_form.js` 주소가 `<?php echo …?>` 글자 그대로 나가던 것도 고침 | 약관 전문 textarea 두 개가 화면을 길게 차지하고, 전체 동의가 아래에 있어 흔한 가입 화면과 달랐다 |

### 원본 업데이트를 받을 때

`git fetch upstream` → `master`에 merge → `orz`에 merge. 충돌은 주로 원본이 고친 줄에 이 포크가 `__()`로 감싼 문구가 있을 때 난다(2026-10-07 연습: 원본 5.6.38~5.6.41을 합치면 `bbs/write_update.php`, `bbs/qawrite_update.php` 2곳, 첨부파일 저장 부분).

1. 충돌난 곳은 **원본 코드를 받고**, 그 안의 사용자 문구만 다시 `__('…')`(값이 있으면 `__('…{1}…', 값)`, JS 안이면 `get_js_safe_string(__('…'))`)로 감싼다.
2. 위 표의 다른 수정(주소 상수, `get_board_db()` 등)이 원본 변경으로 사라지지 않았는지 확인한다.
3. `php lang/build.php <언어>`를 언어마다 실행 → "새로 추가"된 키를 번역하고, "알림 문구가 __() 밖에 있음" 경고를 고친다.
4. `php tests/i18n.php`가 `ok`인지 확인한다.
5. 3번 경고는 `alert('…')`처럼 문자열을 바로 넘긴 곳만 잡는다. 원본이 새로 만든 함수가 문구를 `return '…'` 하고 호출하는 곳이 `alert($msg)` 하는 경우(예: `lib/board_access.lib.php`), `exit('…')` 는 잡히지 않는다. `git diff -U0 master..upstream/master`에서 번역 대상 경로(`build.php`의 `$skip_re` 밖)에 더해진 줄 가운데 한글이 있고 `__(`가 없는 줄을 따로 훑어 감싼다. 관리자 DB 업그레이드 문구(`lib/migration.lib.php`)는 관리자 화면이라 그대로 둔다.
6. 원본에 `migrations/*.sql`이 늘었으면 이 포크를 쓰는 사이트 DB마다 적용한다(관리자 → 환경설정 → DB업그레이드, 또는 `common.php`를 읽고 `g5_migration_run('')`).

2026-11-22 연습: 원본 5.6.41 → 5.6.54(KVE-2026-2513, 3196~3203, 3257, 3258). 충돌 20개 파일 — 대부분 원본이 보안 수정으로 권한 검사를 `lib/board_access.lib.php`(`g5_require_board_access()` 등)로 옮긴 자리와 토큰 검사(`get_token_error()`가 알림 대신 문구를 돌려줌). 원본이 현재접속자 기능을 없애 `current_connect.skin.php` 2개는 삭제, `head.php`의 접속자 링크도 원본대로 링크 없이. 원본이 `tests/`를 추가해 `lang/build.php`가 시험용 문구를 사전에 넣지 않도록 `$skip_dirs`에 `tests`를 더했다.

### 저장소 밖 설정 (서버 `.htaccess`)

`.htaccess`는 git 관리 대상이 아니므로 서버마다 직접 넣습니다. 그누보드 rewrite 블록의 `RewriteBase /` 바로 아래 (첫 두 줄은 `/en/폴더`처럼 끝 `/`가 없는 폴더 주소를 `/en/폴더/`로 보낸다 — 없으면 Apache가 접두사를 뗀 내부 주소로 `/폴더/`에 보내 언어가 빠진다. 셋째 줄은 관리자 화면 `/en/adm/…`을 `/adm/…`으로 이동):

```apache
RewriteCond %{DOCUMENT_ROOT}/$2 -d
RewriteRule ^(en|de|ja|fr|zh-hans|zh-hant|nl|sv|da|nb|es|it|pt-br|pt-pt|ar|pl|tr|id|vi|hi|ru)/(.*[^/])$ /$1/$2/ [R=301,L]
RewriteRule ^(en|de|ja|fr|zh-hans|zh-hant|nl|sv|da|nb|es|it|pt-br|pt-pt|ar|pl|tr|id|vi|hi|ru)/(adm(/.*)?)$ $2 [R=302,L]
RewriteRule ^(en|de|ja|fr|zh-hans|zh-hant|nl|sv|da|nb|es|it|pt-br|pt-pt|ar|pl|tr|id|vi|hi|ru)/?$ index.php [E=KH_LANG:$1,L]
RewriteRule ^(en|de|ja|fr|zh-hans|zh-hant|nl|sv|da|nb|es|it|pt-br|pt-pt|ar|pl|tr|id|vi|hi|ru)/(.+)$ $2 [E=KH_LANG:$1,L]
```

### 다국어 기능 (`extend/kh_i18n.extend.php`, 코어 수정 없음)

- `kh_lang_url('en')`: 지금 화면의 다른 언어 주소. 언어 선택 버튼은 `kh_langs()`(언어 목록)와 이 함수로 그린다.
- basic 테마의 언어 선택: `theme/basic/lang_select.php`(선택 상자)를 PC는 오른쪽 사이드의 outlogin 아래(`tail.php`), 모바일은 메뉴 패널의 outlogin 아래(`mobile/head.php`)에서 include.
- `<head>`에 canonical, hreflang(전 언어 + `x-default`), `og:locale`을 넣는다. 관리자 화면은 제외. 테마가 직접 넣는다면 `theme.config.php`에 `define('KH_NO_I18N_HEAD', true);`
- 첫 접속 때 브라우저 언어로 보내는 302는 넣지 않았다(검색엔진·공유 링크가 엉뚱한 언어로 열릴 수 있음).
- 메일 발송 오류 문구(PHPMailer)는 `mail_options` 훅으로 PHPMailer가 제공하는 언어 파일을 고른다.
- 외부 오픈소스 플러그인(에디터, PHPMailer, hybridauth 등)은 직접 번역하지 않는다. 그 라이브러리가 제공하는 언어만 연결한다. CHEditor5는 한국어만 있어 그대로다.
- 메일은 보내는 순간의 화면 언어로 나간다(회원별 언어를 저장하지 않음). 관리자에게 가는 메일은 한국어 그대로.

### 다른 사이트(테마)에 적용할 때 주의

- 원본 그누보드가 `G5_JS_VER` 상수를 없앴다. 이 상수를 쓰는 옛 테마는 500 오류가 난다 → 상수를 정의하는 `extend/version.extend.php` 같은 파일이 필요할 수 있다.
- `get_paging()`이 "처음·이전·다음·맨끝" 같은 글자를 번역한다. 이 글자로 페이징 HTML을 가공하는 테마(예: daisyui의 `chg_paging()`)는 외국어 화면에서 깨진다.
- 아랍어 오른쪽→왼쪽 배치는 테마 몫이다. 코어 `head.sub.php`는 `dir="rtl"`을 넣지만 basic 테마는 넣지 않는다.

## 수명

자체 보드를 완성하는 날 폐기합니다.

그날이 언제 올지는 아직 모릅니다. orz
