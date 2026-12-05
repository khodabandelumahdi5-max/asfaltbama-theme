<?php
/**
 * Plugin Name: MEFTACARD Lang & Studio
 * Description: Correct html lang/dir per post language, hreflang for translated posts, full-HTML Studio landing pages, and a Studio sitemap (/studio-sitemap.xml).
 * Version: 1.9.9
 * Author: MEFTACARD
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;
/**
 * MEFTACARD — language attributes, hreflang and Studio landing pages.
 * Paste into Code Snippets (scope: "Run snippet everywhere") or a must-use plugin.
 *
 * 1. Correct <html lang/dir> per post language (fixes lang="fa-IR" on English/Arabic posts).
 *    Language = post meta `mc_lang` if set, otherwise by category:
 *    Arabic categories 31, 42 → ar · Persian category 37 → fa · other posts → en.
 * 2. hreflang pairs for posts that have `mc_alt` (URL of the translation).
 * 3. Pages with `mc_raw` = 1 output their post content as a complete HTML document
 *    (used for /studio/ and /ar/studio/); pages with `mc_redirect` 301 to that URL.
 */

const MC_AR_CATS = [31, 42];
const MC_FA_CATS = [37];

add_action('init', function () {
    $auth = function () { return current_user_can('edit_posts'); };
    foreach (['post', 'page'] as $type) {
        register_post_meta($type, 'mc_lang', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
        register_post_meta($type, 'mc_alt', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
    }
    register_post_meta('page', 'mc_raw', ['type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
    register_post_meta('page', 'mc_redirect', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
});

function mc_post_lang($id) {
    $lang = get_post_meta($id, 'mc_lang', true);
    if ($lang) return $lang;
    if (get_post_type($id) === 'post') {
        if (has_category(MC_AR_CATS, $id)) return 'ar';
        if (has_category(MC_FA_CATS, $id)) return 'fa';
        return 'en';
    }
    return '';
}

add_filter('language_attributes', function ($output) {
    if (is_admin() || !is_singular()) return $output;
    $lang = mc_post_lang(get_queried_object_id());
    if (!$lang) return $output;
    $dir  = in_array($lang, ['ar', 'fa'], true) ? 'rtl' : 'ltr';
    $code = $lang === 'fa' ? 'fa-IR' : $lang;
    $output = preg_replace('/\s*(dir|lang)="[^"]*"/', '', $output);
    return trim('dir="' . $dir . '" lang="' . esc_attr($code) . '" ' . $output);
}, 99);

add_action('wp_head', function () {
    if (!is_singular()) return;
    $id   = get_queried_object_id();
    $lang = mc_post_lang($id);
    $alt  = get_post_meta($id, 'mc_alt', true);
    if (!$lang || !$alt) return;
    $self     = get_permalink($id);
    $alt_lang = $lang === 'ar' ? 'en' : 'ar';
    $default  = $lang === 'en' ? $self : $alt;
    printf("<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\">\n", esc_attr($lang), esc_url($self));
    printf("<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\">\n", esc_attr($alt_lang), esc_url($alt));
    printf("<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\">\n", esc_url($default));
}, 2);

add_action('template_redirect', function () {
    if (!is_page()) return;
    $id = get_queried_object_id();
    $redirect = get_post_meta($id, 'mc_redirect', true);
    if ($redirect) { wp_redirect(esc_url_raw($redirect), 301); exit; }
    if (!get_post_meta($id, 'mc_raw', true)) return;
    if (get_post_status($id) !== 'publish' && !current_user_can('edit_post', $id)) return;
    $canon = redirect_canonical(null, false);   // v1.4: keep www/slash/case/https redirects
    if ($canon) { wp_safe_redirect($canon, 301); exit; }
    header('Content-Type: text/html; charset=utf-8');
    echo get_post_field('post_content', $id, 'raw'); // full HTML document authored by an administrator
    exit;
}, 0);

/* ---------- Studio sitemap (v1.1) ----------
 * /studio-sitemap.xml lists every published Studio page (mc_raw) and the article
 * categories 41 (EN) and 42 (AR), with hreflang alternates. Served without rewrite
 * rules, added to the Rank Math sitemap index and to robots.txt. Redirect pages
 * (mc_redirect) are removed from Rank Math's own sitemaps.
 */
const MC_ARTICLE_CATS = [41, 42];

function mc_studio_sitemap_xml() {
    $pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 500,
        'meta_key' => 'mc_raw', 'meta_value' => '1']);
    $posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 500,
        'category__in' => MC_ARTICLE_CATS]);
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
         . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    $home = home_url('/');
    // v1.8: every raw Studio page lists the language versions that actually exist (en, ar, fa).
    $paths = [];
    foreach ($pages as $p) $paths[substr(get_permalink($p), strlen($home) - 1)] = true;
    foreach ($pages as $p) {
        $url  = get_permalink($p);
        $path = substr($url, strlen($home) - 1);                 // e.g. /ar/studio/iraq/ or /fa/studio/
        $base = preg_replace('~^/(ar|fa)(?=/)~', '', $path);     // /studio/iraq/
        $alts = [];
        foreach (['en' => $base, 'ar' => '/ar' . $base, 'fa' => '/fa' . $base] as $lg => $pp) {
            if (isset($paths[$pp])) $alts[$lg] = home_url($pp);
        }
        $out .= "<url><loc>" . esc_url($url) . "</loc><lastmod>" . get_post_modified_time('c', true, $p) . "</lastmod>";
        if (count($alts) > 1) {
            foreach ($alts as $lg => $u) $out .= '<xhtml:link rel="alternate" hreflang="' . $lg . '" href="' . esc_url($u) . '"/>';
            $out .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . esc_url($alts['en'] ?? $url) . '"/>';
        }
        $out .= "</url>\n";
    }
    foreach ($posts as $p) {
        $out .= "<url><loc>" . esc_url(get_permalink($p)) . "</loc><lastmod>" . get_post_modified_time('c', true, $p) . "</lastmod>";
        $alt = get_post_meta($p->ID, 'mc_alt', true);
        if ($alt) {
            $lang = mc_post_lang($p->ID);
            $out .= '<xhtml:link rel="alternate" hreflang="' . esc_attr($lang) . '" href="' . esc_url(get_permalink($p)) . '"/>'
                  . '<xhtml:link rel="alternate" hreflang="' . ($lang === 'ar' ? 'en' : 'ar') . '" href="' . esc_url($alt) . '"/>';
        }
        $out .= "</url>\n";
    }
    return $out . '</urlset>';
}

add_action('template_redirect', function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($path !== '/studio-sitemap.xml' && !isset($_GET['mc_sitemap'])) return;
    status_header(200);
    header('Content-Type: application/xml; charset=utf-8');
    header('X-Robots-Tag: noindex, follow');
    echo mc_studio_sitemap_xml();
    exit;
}, -1);

add_filter('rank_math/sitemap/index', function ($xml) {
    return $xml . '<sitemap><loc>' . esc_url(home_url('/studio-sitemap.xml')) . '</loc><lastmod>' . esc_html(gmdate('c')) . '</lastmod></sitemap>' . "\n";
});

add_filter('robots_txt', function ($output) {
    return rtrim($output) . "\nSitemap: " . home_url('/studio-sitemap.xml') . "\n";
}, 99);

add_filter('rank_math/sitemap/entry', function ($url, $type, $object) {
    if ($type === 'post' && is_object($object) && !empty($object->ID)) {
        if (get_post_meta($object->ID, 'mc_redirect', true)) return false;
        if (function_exists('wc_get_page_id')) {                       // v1.4: cart/checkout/account are noindex
            foreach (['cart', 'checkout', 'myaccount'] as $p) if ((int) wc_get_page_id($p) === (int) $object->ID) return false;
        }
    }
    return $url;
}, 10, 3);

/* ---------- v1.2: real <h1> on single posts ----------
 * The theme prints the post title as <h2><a>…</a></h2>, so articles have no H1.
 * On single posts we turn that first heading into a proper <h1>.
 */
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots()) return;
    $cat = is_category() ? get_queried_object() : null;
    $singular = is_singular();
    ob_start(function ($html) use ($cat, $singular) {
        if (stripos($html, '<html') === false) return $html;             // only touch HTML documents
        // header logo: give the image a real alt text (v1.4)
        $html = preg_replace('#(<a class="brand"[^>]*>\s*<img[^>]*?)alt=""#', '$1alt="MEFTACARD"', $html, 1);
        if ($singular) {
            $html = preg_replace('#<article>\s*<h2>\s*<a href="[^"]*">(.*?)</a>\s*</h2>#s',
                '<article><h1 class="entry-title">$1</h1>', $html, 1);
        } elseif ($cat) {
            $desc = trim(strip_tags(term_description($cat->term_id)));
            $head = '<header class="mc-archive"><h1 class="entry-title">' . esc_html($cat->name) . '</h1>'
                  . ($desc ? '<p class="mc-archive-desc">' . esc_html($desc) . '</p>' : '') . '</header>';
            $html = preg_replace('#<main>#', mc_rx('<main>' . $head), $html, 1);
        }
        return $html;
    });
}, 1);

add_action('wp_head', function () {
    if (!is_singular() && !is_category()) return;
    echo '<style>.mc-archive{margin:0 0 24px}.mc-archive-desc{opacity:.8;max-width:70ch}article>h1.entry-title,.mc-archive h1.entry-title{font-size:clamp(28px,4.2vw,44px);line-height:1.25;margin:0 0 18px;font-weight:700}</style>' . "\n";
}, 50);

/* ---------- v1.3: post to the Telegram channel ----------
 * Settings → MEFTACARD Telegram: the owner stores the bot token and channel here
 * (never in code or chat). Administrators can then post through
 * POST /wp-json/mc/v1/telegram  {text, photo?}   and check setup with
 * GET  /wp-json/mc/v1/telegram/status  (never returns the token).
 */
add_action('admin_menu', function () {
    add_options_page('MEFTACARD Telegram', 'MEFTACARD Telegram', 'manage_options', 'mc-telegram', function () {
        if (!current_user_can('manage_options')) return;
        if (isset($_POST['mc_tg_save']) && check_admin_referer('mc_tg_save')) {
            $token = trim(sanitize_text_field(wp_unslash($_POST['mc_tg_token'] ?? '')));
            if ($token !== '') update_option('mc_tg_token', $token, false);
            update_option('mc_tg_chat', trim(sanitize_text_field(wp_unslash($_POST['mc_tg_chat'] ?? '@meftacardchannel'))), false);
            update_option('mc_tg_auto', empty($_POST['mc_tg_auto']) ? '0' : '1', false);
            echo '<div class="updated"><p>Saved.</p></div>';
        }
        $has = get_option('mc_tg_token') ? 'saved (hidden)' : 'not set';
        $chat = esc_attr(get_option('mc_tg_chat', '@meftacardchannel'));
        echo '<div class="wrap"><h1>MEFTACARD Telegram</h1><form method="post">';
        wp_nonce_field('mc_tg_save');
        echo '<table class="form-table"><tr><th>Bot token</th><td><input type="password" name="mc_tg_token" class="regular-text" autocomplete="off" placeholder="' . esc_attr($has) . '"><p class="description">From @BotFather. Leave empty to keep the saved token.</p></td></tr>';
        echo '<tr><th>Channel</th><td><input name="mc_tg_chat" class="regular-text" value="' . $chat . '"><p class="description">e.g. @meftacardchannel. Add the bot to the channel as an administrator with permission to post.</p></td></tr>';
        echo '<tr><th>Auto-post</th><td><label><input type="checkbox" name="mc_tg_auto" value="1" ' . checked(get_option('mc_tg_auto', '1'), '1', false) . '> Post new articles to the channel when they are published</label><p class="description">Only posts in the Studio article categories, only once per article.</p></td></tr></table>';
        echo '<p><button class="button button-primary" name="mc_tg_save" value="1">Save</button></p></form></div>';
    });
});

function mc_tg_call($method, $args) {
    $token = get_option('mc_tg_token');
    if (!$token) return new WP_Error('mc_tg_no_token', 'Telegram bot token is not set (Settings → MEFTACARD Telegram).', ['status' => 400]);
    $r = wp_remote_post('https://api.telegram.org/bot' . $token . '/' . $method, ['timeout' => 25, 'body' => $args]);
    if (is_wp_error($r)) return new WP_Error('mc_tg_http', $r->get_error_message(), ['status' => 502]);
    $body = json_decode(wp_remote_retrieve_body($r), true);
    if (empty($body['ok'])) return new WP_Error('mc_tg_api', $body['description'] ?? 'Telegram error', ['status' => 502]);
    return $body['result'];
}

add_action('rest_api_init', function () {
    $admin = function () { return current_user_can('manage_options'); };
    register_rest_route('mc/v1', '/telegram/status', ['methods' => 'GET', 'permission_callback' => $admin, 'callback' => function () {
        $chat = get_option('mc_tg_chat', '@meftacardchannel');
        if (!get_option('mc_tg_token')) return ['token' => false, 'chat' => $chat];
        $me = mc_tg_call('getMe', []);
        if (is_wp_error($me)) return $me;
        $c = mc_tg_call('getChat', ['chat_id' => $chat]);
        $member = is_wp_error($c) ? $c : mc_tg_call('getChatMember', ['chat_id' => $chat, 'user_id' => $me['id']]);
        return ['token' => true, 'bot' => '@' . $me['username'], 'chat' => $chat,
                'chat_ok' => !is_wp_error($c), 'bot_status' => is_wp_error($member) ? $member->get_error_message() : ($member['status'] ?? ''),
                'can_post' => !is_wp_error($member) && (($member['status'] ?? '') === 'creator' || !empty($member['can_post_messages'])),
                'auto_post' => get_option('mc_tg_auto', '1') === '1'];
    }]);
    register_rest_route('mc/v1', '/telegram', ['methods' => 'POST', 'permission_callback' => $admin, 'callback' => function (WP_REST_Request $req) {
        $text = (string) $req->get_param('text');
        if (trim($text) === '') return new WP_Error('mc_tg_empty', 'text is required', ['status' => 400]);
        $chat = get_option('mc_tg_chat', '@meftacardchannel');
        $photo = (string) $req->get_param('photo');
        $res = $photo
            ? mc_tg_call('sendPhoto', ['chat_id' => $chat, 'photo' => esc_url_raw($photo), 'caption' => mb_substr($text, 0, 1024)])
            : mc_tg_call('sendMessage', ['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => 'false']);
        if (is_wp_error($res)) return $res;
        if ($req->get_param('pin')) mc_tg_call('pinChatMessage', ['chat_id' => $chat, 'message_id' => $res['message_id'], 'disable_notification' => 'true']);
        return ['ok' => true, 'message_id' => $res['message_id'], 'link' => 'https://t.me/' . ltrim($chat, '@') . '/' . $res['message_id']];
    }]);
});

/* ---------- v1.4: language on category archives and regular pages ---------- */
add_filter('language_attributes', function ($output) {
    if (is_admin()) return $output;
    $lang = '';
    if (is_category()) {
        $id = get_queried_object_id();
        $lang = in_array($id, MC_AR_CATS, true) ? 'ar' : (in_array($id, MC_FA_CATS, true) ? 'fa' : 'en');
    } elseif (is_page() && !get_post_meta(get_queried_object_id(), 'mc_lang', true)
              && !(function_exists('is_woocommerce') && (is_cart() || is_checkout() || is_account_page()))) {
        $lang = 'en';
    }
    if (!$lang) return $output;
    $dir  = in_array($lang, ['ar', 'fa'], true) ? 'rtl' : 'ltr';
    $code = $lang === 'fa' ? 'fa-IR' : $lang;
    $output = preg_replace('/\s*(dir|lang)="[^"]*"/', '', $output);
    return trim('dir="' . $dir . '" lang="' . esc_attr($code) . '" ' . $output);
}, 100);

/* ---------- v1.5: auto-post new Studio articles to the Telegram channel ----------
 * Fires once, when a post in MC_ARTICLE_CATS becomes published for the first time.
 * Runs after the response is sent (no delay for the editor), retries twice on error,
 * and never posts the same article twice (meta mc_tg_posted).
 */
add_action('init', function () {
    $auth = function () { return current_user_can('edit_posts'); };
    register_post_meta('post', 'mc_tg_posted', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
    register_post_meta('post', 'mc_tg_error', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth]);
});

function mc_tg_article_text($id) {
    $ar    = has_category(MC_AR_CATS, $id);
    $title = trim(html_entity_decode(wp_strip_all_tags(get_the_title($id)), ENT_QUOTES, 'UTF-8'));
    $p     = get_post($id);
    $ex    = $p->post_excerpt !== '' ? $p->post_excerpt : wp_trim_words(wp_strip_all_tags(strip_shortcodes($p->post_content)), 40, '…');
    $ex    = trim(html_entity_decode(wp_strip_all_tags($ex), ENT_QUOTES, 'UTF-8'));
    if (mb_strlen($ex) > 320) $ex = rtrim(mb_substr($ex, 0, 317)) . '…';
    $link  = get_permalink($id);
    return $ar
        ? "🔹 {$title}\n\n{$ex}\n\n📖 اقرأ المقال:\n{$link}\n\n🇮🇶 العراق · 🇦🇪 دبي · 🇸🇦 السعودية · 🇴🇲 عُمان\n💬 للاستشارة: @meftacard"
        : "🔹 {$title}\n\n{$ex}\n\n📖 Read the article:\n{$link}\n\n🇮🇶 Iraq · 🇦🇪 Dubai · 🇸🇦 Saudi Arabia · 🇴🇲 Oman\n💬 @meftacard";
}

function mc_tg_autopost($id) {
    $id = (int) $id;
    if (get_option('mc_tg_auto', '1') !== '1' || !get_option('mc_tg_token')) return;
    $p = get_post($id);
    if (!$p || $p->post_type !== 'post' || $p->post_status !== 'publish') return;
    if (!has_category(MC_ARTICLE_CATS, $id) || get_post_meta($id, 'mc_tg_posted', true)) return;
    if (get_transient('mc_tg_lock_' . $id)) return;                 // another request is already posting it
    set_transient('mc_tg_lock_' . $id, 1, 120);
    $res = mc_tg_call('sendMessage', ['chat_id' => get_option('mc_tg_chat', '@meftacardchannel'),
                                       'text' => mc_tg_article_text($id), 'disable_web_page_preview' => 'false']);
    if (is_wp_error($res)) {
        $n = (int) get_post_meta($id, 'mc_tg_tries', true) + 1;
        update_post_meta($id, 'mc_tg_tries', $n);
        update_post_meta($id, 'mc_tg_error', $res->get_error_message());
        delete_transient('mc_tg_lock_' . $id);
        if ($n < 3) wp_schedule_single_event(time() + 600 * $n, 'mc_tg_autopost_retry', [$id]);
        return;
    }
    update_post_meta($id, 'mc_tg_posted', (string) $res['message_id']);
    delete_post_meta($id, 'mc_tg_error');
    delete_post_meta($id, 'mc_tg_tries');
}
add_action('mc_tg_autopost_retry', 'mc_tg_autopost');

add_action('wp_after_insert_post', function ($post_id, $post, $update, $post_before) {
    if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish') return;
    if ($post_before && $post_before->post_status === 'publish') return;   // edits of published posts never post
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    $GLOBALS['mc_tg_queue'][] = (int) $post_id;
}, 10, 4);

add_action('shutdown', function () {
    if (empty($GLOBALS['mc_tg_queue'])) return;
    $ids = array_unique($GLOBALS['mc_tg_queue']);
    $GLOBALS['mc_tg_queue'] = [];
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();   // editor gets its response first
    foreach ($ids as $id) mc_tg_autopost($id);
});

// Preview the text that would be posted, without sending anything.
add_action('rest_api_init', function () {
    register_rest_route('mc/v1', '/telegram/preview/(?P<id>\d+)', ['methods' => 'GET',
        'permission_callback' => function () { return current_user_can('manage_options'); },
        'callback' => function (WP_REST_Request $r) {
            $id = (int) $r['id'];
            if (!get_post($id)) return new WP_Error('mc_tg_nopost', 'No such post', ['status' => 404]);
            return ['id' => $id, 'eligible' => has_category(MC_ARTICLE_CATS, $id), 'already_posted' => get_post_meta($id, 'mc_tg_posted', true),
                    'error' => get_post_meta($id, 'mc_tg_error', true), 'text' => mc_tg_article_text($id)];
        }]);
});

/* ---------- v1.6: brand logo + site icon on the flagship homepage ----------
 * The homepage is rendered by another plugin without wp_head(), so it shows a plain "M"
 * and no browser icon. We swap the "M" for the MEFTACARD key mark and add the site icon.
 */
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots()) return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path !== '' && !is_front_page() && !is_home()) return;
    ob_start(function ($html) {
        if (stripos($html, 'brand-mark') === false) return $html;
        // v1.9.2: honest homepage copy (no unverified stats, no real-looking card number,
        // no "holographic/laser", AI products sold as prepaid cards for the customer's own account).
        $html = strtr($html, [
            '13 Global Corridors · Native USDT Settlement · 98.6% OTP Delivery' => '13 country versions · Pay in USDT (BEP20) · Support on Telegram',
            'AI Subscriptions, Holographic Virtual Cards &amp; Non-VoIP SIMs.' => 'Virtual Cards for AI Subscriptions &amp; Non-VoIP Numbers.',
            '<div class="c-number">4532  8910  4421  9088</div>' => '<div class="c-number">USDT · BEP20 WALLET</div>',
            'LASER ENGRAVED HOLDER' => 'CARD HOLDER',
            '<!-- TRUST STRIP -->' => '<section id="studio-section" class="section-block mc-studio"><style>.mc-studio .mc-st-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:20px}.mc-studio .mc-st-card{border:1px solid rgba(127,127,127,.25);border-radius:18px;padding:22px}.mc-studio .mc-st-card h3{margin:0 0 6px;font-size:1.15rem}.mc-studio .mc-st-card p{margin:0 0 14px;color:var(--text-secondary)}.mc-studio .mc-st-links{display:flex;flex-wrap:wrap;gap:10px}.mc-studio .mc-st-links a{font-weight:700;color:var(--primary);text-decoration:none}.mc-studio .mc-st-links a:hover{text-decoration:underline}.mc-studio .mc-st-ar{margin-top:18px;color:var(--text-secondary)}.mc-studio .mc-st-ar a{color:var(--primary);font-weight:700}@media(max-width:720px){.mc-studio .mc-st-grid{grid-template-columns:1fr}}</style><div class="eyebrow">MEFTACARD Studio</div><h2>Pay for your website and SEO in USDT</h2><p style="color:var(--text-secondary)">The same USDT you use here also pays for a business website, SEO and AI agents from MEFTACARD Studio, at a fixed price with the scope written before work starts.</p><div class="mc-st-grid"><div class="mc-st-card"><h3>Website design</h3><p>Fast Arabic and English business websites with WhatsApp and call buttons. From $1,250, paid in USDT.</p><div class="mc-st-links"><a href="/studio/website-design/">Website design</a><a href="/ar/studio/website-design/" lang="ar">تصميم مواقع</a></div></div><div class="mc-st-card"><h3>SEO services</h3><p>Arabic and English SEO, Google Business Profile and monthly reports, paid in USDT.</p><div class="mc-st-links"><a href="/studio/seo-services/">SEO services</a><a href="/ar/studio/seo-services/" lang="ar">خدمات سيو</a></div></div></div><p class="mc-st-ar" dir="rtl" lang="ar">ادفع ثمن <a href="/ar/studio/website-design/">تصميم مواقع</a> و<a href="/ar/studio/seo-services/">خدمات سيو</a> بعملة تيثر (USDT) من MEFTACARD Studio، بسعر ثابت ونطاق عمل مكتوب.</p></section>

    <!-- TRUST STRIP -->',
            'Buy ChatGPT Plus, Claude Pro, Gemini API keys, and crypto-funded Visa cards settled instantly in USDT across 13 localized corridors.' => 'Prepaid virtual Visa cards, funded with USDT, to pay ChatGPT Plus, Claude Pro, Gemini or OpenRouter on your own account. Plus real Non-VoIP numbers for SMS verification.',
            'data-i18n="heroCta1">Buy AI Access Now<' => 'data-i18n="heroCta1">Get a Card for AI<',
            'placeholder="Live laser engrave (e.g. MEFTA-01)"' => 'placeholder="Name on card (e.g. MEFTA-01)"',
            '<span class="badge-ok tabular" id="simRateBadge">98.6% Success</span>' => '<span class="badge-ok tabular" id="simRateBadge">Non-VoIP</span>',
            '<span class="tabular" id="simSpeedBadge">Avg 14s</span>' => '<span class="tabular" id="simSpeedBadge">Real SIM</span>',
            '<div class="about-stat-num tabular">98.6%</div>' => '<div class="about-stat-num tabular">SIM</div>',
            'data-i18n="stat2Lbl">OTP Delivery Rate<' => 'data-i18n="stat2Lbl">Real carrier numbers<',
            // AI products: prepaid virtual Visa cards the customer uses on their own account
            '<span class="ai-tag">● Instant Vault Delivery</span>' => '<span class="ai-tag">● Prepaid virtual Visa</span>',
            '<h3>ChatGPT Plus / Pro</h3>' => '<h3>Card for ChatGPT Plus</h3>',
            '<p>Full GPT-5 / o3 / voice &amp; file access funded via USDT with zero Western bank card required.</p>' => '<p>A virtual Visa loaded with $20 to pay ChatGPT Plus on your own account. No Western bank card needed.</p>',
            'data-product="ChatGPT Plus Subscription"' => 'data-product="Virtual card for ChatGPT Plus ($20 load)"',
            '<span class="ai-tag">● Priority Access</span>' => '<span class="ai-tag">● Prepaid virtual Visa</span>',
            '<h3>Claude Pro / Max</h3>' => '<h3>Card for Claude Pro</h3>',
            '<p>Anthropic Claude Sonnet &amp; Opus access with clean provisioning and IP hygiene guidelines.</p>' => '<p>A virtual Visa loaded with $20 to pay Claude Pro on your own account. Your login and chats stay yours.</p>',
            'data-product="Claude Pro Subscription"' => 'data-product="Virtual card for Claude Pro ($20 load)"',
            '<span class="ai-tag">● Hard-Capped API Key</span>' => '<span class="ai-tag">● Prepaid virtual Visa</span>',
            '<h3>Gemini &amp; OpenRouter API</h3>' => '<h3>Card for Gemini &amp; OpenRouter credits</h3>',
            '<p>One unified key for Gemini, Claude &amp; OpenAI models with strict dollar credit caps.</p>' => '<p>Top up your own Gemini or OpenRouter account with a virtual Visa of the amount you choose.</p>',
            'data-product="Gemini &amp; OpenRouter API ($25 Credit)"' => 'data-product="Virtual card for API credits ($25)"',
            '<h3>Cursor Pro AI IDE</h3>' => '<h3>Card for Cursor Pro</h3>',
            '<p>Fast agentic coding subscription settled monthly via USDT for global developers &amp; teams.</p>' => '<p>A virtual Visa loaded with $20 to pay Cursor Pro on your own account.</p>',
            'data-product="Cursor Pro Subscription"' => 'data-product="Virtual card for Cursor Pro ($20 load)"',
            'Instant USDT marketplace for ChatGPT Plus, Claude Pro, Gemini &amp; OpenRouter API keys, 3D Secure virtual cards, and Non-VoIP virtual phone numbers across 13 global corridors.' => 'Prepaid virtual Visa cards funded with USDT to pay ChatGPT Plus, Claude Pro, Gemini or OpenRouter on your own account, plus real Non-VoIP numbers for SMS codes.',
        ]);
        $svg = '<svg class="mc-key" viewBox="0 4 100 64" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M22 4a22 22 0 1 1 0 44a22 22 0 1 1 0-44zm0 9a13 13 0 1 0 0 26a13 13 0 1 0 0-26z"/><path fill-rule="evenodd" d="M42 21.5H100V68H91V45.5L79 61.5L67 45.5V68H58V30.5H42Z M67 30.5L79 46.5L91 30.5Z"/></svg>';
        $html = preg_replace('~<span class="brand-mark">\s*M\s*</span>~', '<span class="brand-mark mc-logo">' . $svg . '</span>', $html, 1);
        $head = '<style>.brand-mark.mc-logo{color:inherit!important;background:none!important;border:0!important;box-shadow:none!important;width:auto!important;height:auto!important;padding:0!important;display:inline-flex;align-items:center}.brand-mark.mc-logo .mc-key{width:34px;height:22px;fill:currentColor;display:block}</style>';
        if (stripos($html, 'rel="icon"') === false && function_exists('get_site_icon_url') && get_site_icon_url()) {
            $head .= '<link rel="icon" href="' . esc_url(get_site_icon_url(32)) . '" sizes="32x32" />'
                   . '<link rel="icon" href="' . esc_url(get_site_icon_url(192)) . '" sizes="192x192" />'
                   . '<link rel="apple-touch-icon" href="' . esc_url(get_site_icon_url(180)) . '" />';
        }
        // Homepage title was 78 characters (Google cuts at ~60) and there were no social preview tags.
        if (preg_match('~<title>([^<]*)</title>~i', $html, $tm) && mb_strlen(html_entity_decode($tm[1])) > 60) {
            $html = str_replace($tm[0], '<title>MEFTACARD — AI, Virtual Cards &amp; Non-VoIP SIMs (USDT)</title>', $html);
        }
        if (stripos($html, 'property="og:') === false) {
            $t = 'MEFTACARD — AI, Virtual Cards & Non-VoIP SIMs (USDT)';
            $d = preg_match('~<meta name="description" content="([^"]*)"~i', $html, $dm) ? html_entity_decode($dm[1]) : '';
            $img = function_exists('get_site_icon_url') ? get_site_icon_url(512) : '';
            $head .= '<meta property="og:type" content="website" /><meta property="og:site_name" content="MEFTACARD" />'
                   . '<meta property="og:url" content="' . esc_url(home_url('/')) . '" />'
                   . '<meta property="og:title" content="' . esc_attr($t) . '" />'
                   . '<meta property="og:description" content="' . esc_attr($d) . '" />'
                   . ($img ? '<meta property="og:image" content="' . esc_url($img) . '" />' : '')
                   . '<meta name="twitter:card" content="summary" />';
        }
        return preg_replace('~</head>~i', $head . '</head>', $html, 1);
    });
}, -100);

/* ---------- v1.7: safe HTTP -> HTTPS redirect ----------
 * The site answers on plain http:// too, so Google sees two copies of every page.
 * The redirect stays OFF until the scheme check below has been verified, then it is switched on
 * with POST /wp-json/mc/v1/https {"enable":true} (admins only). A request that already looks like
 * HTTPS from any signal (is_ssl, port 443, X-Forwarded-Proto/SSL, CF-Visitor) is never redirected,
 * so a proxy in front of the site cannot cause a redirect loop.
 */
function mc_request_is_https() {
    if (is_ssl()) return true;
    $s = $_SERVER;
    if (($s['SERVER_PORT'] ?? '') == '443') return true;
    if (strtolower($s['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') return true;
    if (strtolower($s['HTTP_X_FORWARDED_SSL'] ?? '') === 'on') return true;
    if (strpos($s['HTTP_CF_VISITOR'] ?? '', 'https') !== false) return true;
    if (strtolower($s['REQUEST_SCHEME'] ?? '') === 'https') return true;
    return false;
}
add_action('init', function () {
    if (!get_option('mc_force_https') || wp_doing_cron() || (defined('WP_CLI') && WP_CLI) || php_sapi_name() === 'cli') return;
    if (mc_request_is_https()) return;
    $host = strtolower(preg_replace('~:\d+$~', '', $_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== 'meftacard.com' && $host !== 'www.meftacard.com') return;
    wp_safe_redirect('https://meftacard.com' . ($_SERVER['REQUEST_URI'] ?? '/'), 301);
    exit;
}, 0);
add_action('rest_api_init', function () {
    register_rest_route('mc/v1', '/scheme', [
        'methods' => 'GET', 'permission_callback' => '__return_true',
        'callback' => function () {
            $s = $_SERVER;
            return ['looks_https' => mc_request_is_https(), 'is_ssl' => is_ssl(), 'port' => $s['SERVER_PORT'] ?? null,
                    'xfp' => $s['HTTP_X_FORWARDED_PROTO'] ?? null, 'xfssl' => $s['HTTP_X_FORWARDED_SSL'] ?? null,
                    'cf' => $s['HTTP_CF_VISITOR'] ?? null, 'scheme' => $s['REQUEST_SCHEME'] ?? null,
                    'force_https' => (bool) get_option('mc_force_https')];
        }]);
    register_rest_route('mc/v1', '/https', [
        'methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); },
        'callback' => function ($r) { update_option('mc_force_https', !empty($r['enable']) ? 1 : 0); return ['force_https' => (bool) get_option('mc_force_https')]; }]);
});

/* ---------- v1.9: article layout for Studio articles (categories 41/42) ----------
 * The theme prints single posts edge to edge with a bare header and footer.
 * For Studio articles we add: centred reading column, header with Studio links and a
 * free-review button, breadcrumb + updated date + reading time, a table of contents,
 * a fixed-price package box, a richer footer and a mobile contact bar.
 * The cover image (which only repeats the H1) is removed from the page; it stays the
 * featured/OG image. No phone number is printed anywhere.
 */
function mc_article_strings($lang) {
    if ($lang === 'ar') return [
        'home' => 'الرئيسية', 'studio' => 'MEFTACARD Studio', 'hub' => home_url('/ar/studio/'),
        'review' => home_url('/ar/studio/free-website-review/'), 'review_t' => 'مراجعة مجانية',
        'packages' => 'الأسعار', 'services' => 'الخدمات', 'articles' => 'المقالات',
        'updated' => 'آخر تحديث', 'read' => 'دقائق قراءة', 'by' => 'فريق MEFTACARD Studio',
        'toc' => 'في هذا المقال',
        'box_k' => 'باقات MEFTACARD Studio',
        'box_t' => 'سعر ثابت. موعد ثابت. والموقع ملكك.',
        'box_p' => 'نكتب النطاق والسعر وموعد الإطلاق قبل أن نبدأ. تدفع النصف عند البدء والنصف عند الإطلاق، بعملة USDT من أي دولة.',
        'p' => [
            ['المحلية', '1,250', 'للمحلات والعيادات ومراكز الخدمة.', ['موقع عربي وإنجليزي حتى 6 صفحات', 'ملف Google التجاري وسيو لـ 10 كلمات', 'أزرار واتساب واتصال', 'إطلاق خلال 14 يوماً ودعم 30 يوماً']],
            ['التجارة والتصدير', '2,250', 'للموزعين والمصنّعين والمصدّرين.', ['كتالوج منتجات ولغة إضافية', 'سيو لـ 25 كلمة للتصدير', 'نموذج طلب عرض سعر إلى واتساب والبريد', 'إطلاق خلال 30 يوماً ودعم 60 يوماً']],
            ['المؤسسات', '25,000+', 'لشركات النفط والصناعة والمجموعات.', ['منصة مؤسسية وتطبيق جوال', 'وكيل ذكاء اصطناعي على واتساب والموقع', 'دعم على مدار الساعة', 'من 12 إلى 16 أسبوعاً، الدفع حسب المراحل']],
        ],
        'cur' => 'دولار', 'pop' => 'الأكثر طلباً', 'ask' => 'اطلب عرضاً', 'see' => 'قارن الباقات كاملة',
        'end_k' => 'مجاناً ودون التزام',
        'end_t' => 'اعرف ما الذي يُبعد العملاء عن موقعك.',
        'end_p' => 'نراجع موقعك ونرسل لك خلال 48 ساعة أهم خمسة إصلاحات، مرتبة حسب أثرها على الاتصالات والطلبات.',
        'end_b' => 'اطلب مراجعتك المجانية',
        'tg' => 'تحدث معنا على تيليغرام', 'tg_msg' => 'السلام عليكم، قرأت مقالكم وأريد عرض سعر لموقعي',
        'bar_review' => 'مراجعة مجانية', 'bar_tg' => 'تيليغرام',
        'f_services' => [['تصميم المواقع', '/ar/studio/website-design/'], ['السيو', '/ar/studio/seo-services/'], ['دعم المواقع', '/ar/studio/website-support/'], ['وكلاء الذكاء الاصطناعي', '/ar/studio/ai-agents/'], ['تصميم التطبيقات', '/ar/studio/app-design/']],
        'f_countries' => [['العراق', '/ar/studio/iraq/'], ['عُمان', '/ar/studio/oman/'], ['الإمارات', '/ar/studio/uae/'], ['السعودية', '/ar/studio/saudi-arabia/'], ['قطر', '/ar/studio/qatar/'], ['الكويت', '/ar/studio/kuwait/']],
        'f_ctry' => 'الدول', 'f_contact' => 'تواصل', 'f_note' => 'مواقع وسيو ووكلاء ذكاء اصطناعي للشركات في العراق والخليج. أونلاين بالكامل، والدفع بعملة USDT.',
    ];
    return [
        'home' => 'Home', 'studio' => 'MEFTACARD Studio', 'hub' => home_url('/studio/'),
        'review' => home_url('/studio/free-website-review/'), 'review_t' => 'Free review',
        'packages' => 'Pricing', 'services' => 'Services', 'articles' => 'Articles',
        'updated' => 'Updated', 'read' => 'min read', 'by' => 'MEFTACARD Studio team',
        'toc' => 'In this article',
        'box_k' => 'MEFTACARD Studio packages',
        'box_t' => 'Fixed price. Fixed date. You own it.',
        'box_p' => 'Scope, price and launch date are written down before we start. Pay half at start and half at launch, in USDT from any country.',
        'p' => [
            ['Local', '1,250', 'For shops, clinics and service businesses.', ['Arabic/English site, up to 6 pages', 'Google Business Profile and 10-keyword SEO', 'WhatsApp and call buttons', 'Live in 14 days, 30 days of support']],
            ['Trade & Export', '2,250', 'For distributors, manufacturers and exporters.', ['Product catalog plus an extra language', 'SEO for 25 export keywords', 'Quote requests to WhatsApp and email', 'Live in 30 days, 60 days of support']],
            ['Enterprise', '25,000+', 'For oil & gas, industrial firms and groups.', ['Enterprise platform and mobile app', 'AI agent on WhatsApp and web', '24/7 support', '12–16 weeks, paid per milestone']],
        ],
        'cur' => 'USD', 'pop' => 'Most popular', 'ask' => 'Get a quote', 'see' => 'Compare all packages',
        'end_k' => 'Free, no commitment',
        'end_t' => 'Find out what is costing you customers.',
        'end_p' => 'We review your site and send the five fixes that matter most within 48 hours, ranked by their effect on calls and orders.',
        'end_b' => 'Get my free review',
        'tg' => 'Talk to us on Telegram', 'tg_msg' => 'Hello, I read your article and would like a quote for my website',
        'bar_review' => 'Free review', 'bar_tg' => 'Telegram',
        'f_services' => [['Website design', '/studio/website-design/'], ['SEO', '/studio/seo-services/'], ['Website support', '/studio/website-support/'], ['AI agents', '/studio/ai-agents/'], ['App design', '/studio/app-design/']],
        'f_countries' => [['Iraq', '/studio/iraq/'], ['Oman', '/studio/oman/'], ['UAE', '/studio/uae/'], ['Saudi Arabia', '/studio/saudi-arabia/'], ['Qatar', '/studio/qatar/'], ['Kuwait', '/studio/kuwait/']],
        'f_ctry' => 'Countries', 'f_contact' => 'Contact', 'f_note' => 'Websites, SEO and AI agents for businesses in Iraq and the Gulf. Fully online, paid in USDT.',
    ];
}

// Escape text used as a preg_replace replacement ($1, \\1 would be read as back-references).
function mc_rx($s) { return str_replace(['\\', '$'], ['\\\\', '\\$'], $s); }

function mc_is_studio_article() {
    return is_singular('post') && has_category(MC_ARTICLE_CATS, get_queried_object_id());
}

function mc_article_slug($text) {
    $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower(wp_strip_all_tags($text)));
    return trim(mb_substr($s, 0, 60), '-');
}

function mc_article_transform($html) {
    $id   = get_queried_object_id();
    $lang = mc_post_lang($id) === 'ar' ? 'ar' : 'en';
    $t    = mc_article_strings($lang);
    $e    = 'esc_html';
    $tg   = 'https://t.me/meftacard?text=' . rawurlencode($t['tg_msg']);

    // 1. drop the cover figure (it repeats the H1); it stays the featured / OG image
    $html = preg_replace('#(<p>)?\s*<!--mc-cover-->.*?<!--/mc-cover-->\s*(</p>)?#s', '', $html, 1);

    // 2. header: Studio links + free-review button
    $nav = '<nav class="mc-hnav" aria-label="Studio"><a href="' . esc_url($t['hub']) . '">' . $e($t['studio']) . '</a>'
         . '<a href="' . esc_url($t['hub'] . '#packages') . '">' . $e($t['packages']) . '</a>'
         . '<a class="mc-hcta" href="' . esc_url($t['review']) . '">' . $e($t['review_t']) . '</a></nav>';
    $html = preg_replace('#(<header class="top"><div class="wrap nav"><a class="brand".*?</a>)#s', '$1' . $nav, $html, 1);

    // 3. hero: breadcrumb, H1, updated date, reading time
    $content = get_post_field('post_content', $id);
    $words   = count(preg_split('/\s+/u', trim(wp_strip_all_tags($content)), -1, PREG_SPLIT_NO_EMPTY));
    $mins    = max(1, (int) round($words / 200));
    $date    = get_the_modified_date('Y-m-d', $id);
    $html = preg_replace_callback('#<article><h1 class="entry-title">(.*?)</h1>#s', function ($m) use ($t, $e, $mins, $date) {
        return '<article class="mc-art"><header class="mc-hero">'
            . '<nav class="mc-bc" aria-label="breadcrumb"><a href="' . esc_url(home_url('/')) . '">' . $e($t['home']) . '</a><span>/</span>'
            . '<a href="' . esc_url($t['hub']) . '">' . $e($t['studio']) . '</a><span>/</span><span>' . $e($t['articles']) . '</span></nav>'
            . '<h1 class="entry-title">' . $m[1] . '</h1>'
            . '<p class="mc-meta"><span>' . $e($t['by']) . '</span><span>' . $e($t['updated']) . ': <time datetime="' . esc_attr($date) . '" dir="ltr">' . $e($date) . '</time></span><span>' . $mins . ' ' . $e($t['read']) . '</span></p>'
            . '</header>';
    }, $html, 1);

    // 4. ids on H2s + table of contents before the first H2
    $toc = [];
    $seen = [];
    $html = preg_replace_callback('#<h2>(.*?)</h2>#s', function ($m) use (&$toc, &$seen) {
        $slug = mc_article_slug($m[1]) ?: 's';
        $base = $slug; $i = 2;
        while (isset($seen[$slug])) $slug = $base . '-' . $i++;
        $seen[$slug] = 1;
        $toc[] = [$slug, wp_strip_all_tags($m[1])];
        return '<h2 id="' . esc_attr($slug) . '">' . $m[1] . '</h2>';
    }, $html);
    // the last H2 is the country list; leave it out of the contents
    $items = array_slice($toc, 0, max(0, count($toc) - 1));
    if (count($items) >= 3) {
        $li = '';
        foreach ($items as $it) $li .= '<li><a href="#' . esc_attr($it[0]) . '">' . esc_html($it[1]) . '</a></li>';
        $box = '<details class="mc-toc"><summary>' . $e($t['toc']) . ' <span>(' . count($items) . ')</span></summary><ol>' . $li . '</ol></details>';
        $html = preg_replace('#<h2 id=#', mc_rx($box . '<h2 id='), $html, 1);
    }

    // 5. package box before the middle H2
    $cards = '';
    foreach ($t['p'] as $k => $p) {
        $li = '';
        foreach ($p[3] as $f) $li .= '<li>' . $e($f) . '</li>';
        $msg = $t['tg_msg'] . ' — ' . $p[0];
        $cards .= '<div class="mc-pk' . ($k === 1 ? ' mc-pk-pop' : '') . '">' . ($k === 1 ? '<span class="mc-pk-badge">' . $e($t['pop']) . '</span>' : '')
                . '<h3>' . $e($p[0]) . '</h3><p class="mc-pk-for">' . $e($p[2]) . '</p>'
                . '<p class="mc-pk-price"><bdi>$' . $e($p[1]) . '</bdi></p><ul>' . $li . '</ul>'
                . '<a href="' . esc_url('https://t.me/meftacard?text=' . rawurlencode($msg)) . '" target="_blank" rel="noopener">' . $e($t['ask']) . '</a></div>';
    }
    $offer = '<aside class="mc-offer"><p class="mc-kicker">' . $e($t['box_k']) . '</p><p class="mc-offer-t">' . $e($t['box_t']) . '</p><p class="mc-offer-p">' . $e($t['box_p']) . '</p><div class="mc-pks">' . $cards . '</div>'
           . '<p class="mc-offer-more"><a href="' . esc_url($t['hub'] . '#packages') . '">' . $e($t['see']) . '</a></p></aside>';
    if (count($toc) >= 4) {
        $target = $toc[(int) floor(count($toc) / 2)][0];
        $html = str_replace('<h2 id="' . $target . '">', $offer . '<h2 id="' . $target . '">', $html);
    }

    // 6. closing call to action before the country list
    $end = '<aside class="mc-end"><p class="mc-kicker">' . $e($t['end_k']) . '</p><p class="mc-end-t">' . $e($t['end_t']) . '</p><p class="mc-end-p">' . $e($t['end_p']) . '</p><p class="mc-end-btns">'
         . '<a class="mc-btn" href="' . esc_url($t['review']) . '">' . $e($t['end_b']) . '</a>'
         . '<a class="mc-btn mc-btn2" href="' . esc_url($tg) . '" target="_blank" rel="noopener">' . $e($t['tg']) . '</a></p></aside>';
    if ($toc) {
        $last = end($toc)[0];
        $html = preg_replace('#(<p>)?\s*<!--mc-countries-->\s*(</p>)?#', mc_rx($end), $html, 1, $n);
        if (!$n) $html = str_replace('<h2 id="' . $last . '">', $end . '<h2 id="' . $last . '">', $html);
    }

    // 7. footer + mobile contact bar
    $col = function ($title, $links) { $o = '<div><p class="mc-f-t">' . esc_html($title) . '</p><ul>';
        foreach ($links as $l) $o .= '<li><a href="' . esc_url(home_url($l[1])) . '">' . esc_html($l[0]) . '</a></li>';
        return $o . '</ul></div>'; };
    $footer = '<footer class="mc-foot"><div class="wrap"><div class="mc-f-grid"><div><p class="mc-f-t">' . $e($t['studio']) . '</p><p>' . $e($t['f_note']) . '</p></div>'
        . $col($t['services'], $t['f_services']) . $col($t['f_ctry'], $t['f_countries'])
        . '<div><p class="mc-f-t">' . $e($t['f_contact']) . '</p><ul><li><a href="https://t.me/meftacard" target="_blank" rel="noopener">Telegram @meftacard</a></li>'
        . '<li><a href="' . esc_url($t['review']) . '">' . $e($t['review_t']) . '</a></li><li><a href="https://t.me/meftacardchannel" target="_blank" rel="noopener">t.me/meftacardchannel</a></li></ul></div></div>'
        . '<p class="mc-f-copy"><bdi>MEFTACARD</bdi> © ' . gmdate('Y') . '</p></div></footer>'
        . '<div class="mc-bar"><a href="' . esc_url($t['review']) . '">' . $e($t['bar_review']) . '</a><a class="mc-bar-tg" href="' . esc_url($tg) . '" target="_blank" rel="noopener">' . $e($t['bar_tg']) . '</a></div>';
    $html = preg_replace('#<footer><div class="wrap"><bdi>MeftaCard</bdi>.*?</footer>#s', mc_rx($footer), $html, 1);

    // 8. v1.9.7: Studio brand in the header (key mark on a dark tile), linking to the Studio
    $key = '<svg viewBox="0 4 100 64" aria-hidden="true" focusable="false"><path fill-rule="evenodd" d="M22 4a22 22 0 1 1 0 44a22 22 0 1 1 0-44zm0 9a13 13 0 1 0 0 26a13 13 0 1 0 0-26z"/><path fill-rule="evenodd" d="M42 21.5H100V68H91V45.5L79 61.5L67 45.5V68H58V30.5H42Z M67 30.5L79 46.5L91 30.5Z"/></svg>';
    $html = preg_replace('#<a class="brand"[^>]*>.*?</a>#s', '<a class="brand mc-brand" dir="ltr" href="' . esc_url($t['hub']) . '"><span class="mc-key">' . $key . '</span>MEFTACARD <span class="mc-st">Studio</span></a>', $html, 1);

    // 9. v1.9.7: sticky sidebar (contents + package card) on wide screens
    $side_toc = '';
    if (count($items) >= 3) {
        $li = '';
        foreach ($items as $it) $li .= '<li><a href="#' . esc_attr($it[0]) . '">' . esc_html($it[1]) . '</a></li>';
        $side_toc = '<nav class="mc-side-toc" aria-label="' . esc_attr($t['toc']) . '"><p class="mc-side-h">' . $e($t['toc']) . '</p><ol>' . $li . '</ol></nav>';
    }
    $card = '<div class="mc-side-card"><p class="mc-side-k">MEFTACARD Studio</p><p class="mc-side-t">' . $e($t['box_t']) . '</p>'
          . '<p class="mc-side-p">' . $e($lang === 'ar' ? 'مواقع من 1,250 دولار، والدفع بعملة USDT.' : 'Websites from $1,250, paid in USDT.') . '</p>'
          . '<a class="mc-btn" href="' . esc_url($t['review']) . '">' . $e($t['end_b']) . '</a>'
          . '<a class="mc-side-link" href="' . esc_url($t['hub'] . '#packages') . '">' . $e($t['see']) . '</a></div>';
    $aside = '<aside class="mc-side"><div class="mc-side-in">' . $side_toc . $card . '</div></aside>';
    $html = preg_replace('#</article>\s*</main>#', mc_rx('</article>' . $aside . '</main>'), $html, 1);

    // 10. v1.9.7: related articles with images, before the footer
    $cats = wp_get_post_categories($id);
    $rel = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => [$id],
                      'category__in' => array_values(array_intersect($cats, MC_ARTICLE_CATS)) ?: MC_ARTICLE_CATS, 'orderby' => 'date', 'order' => 'DESC']);
    if ($rel) {
        $cards = '';
        foreach ($rel as $r) {
            $img = get_the_post_thumbnail_url($r, 'medium_large');
            $mins_r = max(1, (int) round(count(preg_split('/\s+/u', trim(wp_strip_all_tags($r->post_content)), -1, PREG_SPLIT_NO_EMPTY)) / 200));
            $cards .= '<a class="mc-rel-card" href="' . esc_url(get_permalink($r)) . '">'
                    . ($img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy" width="768" height="403">' : '<span class="mc-rel-ph"></span>')
                    . '<span class="mc-rel-b"><span class="mc-rel-t">' . esc_html(get_the_title($r)) . '</span><span class="mc-rel-m">' . $mins_r . ' ' . $e($t['read']) . '</span></span></a>';
        }
        $related = '<section class="mc-rel"><div class="mc-rel-in"><h2>' . $e($lang === 'ar' ? 'مقالات ذات صلة' : 'Related articles') . '</h2><div class="mc-rel-grid">' . $cards . '</div></div></section>';
        $html = str_replace('<footer class="mc-foot">', $related . '<footer class="mc-foot">', $html);
    }

    // 12. v1.9.7: dark hero card across both columns, short answer, tags, previous/next
    $desc = trim((string) get_post_meta($id, 'rank_math_description', true));
    if ($desc === '') $desc = wp_strip_all_tags(get_the_excerpt($id));
    $tgw = 'https://t.me/meftacard?text=' . rawurlencode($t['tg_msg']);
    if (preg_match('#<header class="mc-hero">(.*?)</header>#s', $html, $hm)) {
        $hero = $hm[1];
        // turn the meta line into chips and add a lead paragraph and two buttons
        $hero = preg_replace('#<p class="mc-meta">(.*?)</p>#s', mc_rx('<p class="mc-lead">' . esc_html($desc) . '</p>') . '<p class="mc-meta">$1</p>'
              . mc_rx('<p class="mc-hero-btns"><a class="mc-btn" href="' . esc_url($t['review']) . '">' . $e($t['end_b']) . '</a><a class="mc-btn mc-btn-ghost" href="' . esc_url($tgw) . '" target="_blank" rel="noopener">' . $e($t['tg']) . '</a></p>'), $hero, 1);
        $html = str_replace($hm[0], '', $html);
        $html = preg_replace('#<main>#', mc_rx('<main><header class="mc-hero">' . $hero . '</header>'), $html, 1);
    }
    if ($desc !== '') {
        $ans = '<div class="mc-answer"><p class="mc-answer-h">' . $e($lang === 'ar' ? 'الإجابة المختصرة' : 'Short answer') . '</p><p>' . esc_html($desc) . '</p></div>';
        $html = preg_replace('#<article class="mc-art">#', mc_rx('<article class="mc-art">' . $ans), $html, 1);
    }
    $kw = array_filter(array_map('trim', explode(',', (string) get_post_meta($id, 'rank_math_focus_keyword', true))));
    $tags = '';
    foreach (array_slice($kw, 0, 6) as $k) $tags .= '<span>#' . esc_html(str_replace(' ', '_', $k)) . '</span>';
    $nav = '';
    foreach ([[true, $lang === 'ar' ? 'المقال السابق' : 'Previous article'], [false, $lang === 'ar' ? 'المقال التالي' : 'Next article']] as $pn) {
        $adj = get_adjacent_post(true, '', $pn[0], 'category');
        if ($adj) $nav .= '<a class="mc-pn" href="' . esc_url(get_permalink($adj)) . '"><span>' . $e($pn[1]) . '</span><b>' . esc_html(get_the_title($adj)) . '</b></a>';
    }
    $tail = ($tags ? '<div class="mc-tags">' . $tags . '</div>' : '') . ($nav ? '<div class="mc-pns">' . $nav . '</div>' : '');
    if ($tail) $html = preg_replace('#</article>#', mc_rx($tail . '</article>'), $html, 1);

    // 13. v1.9.9: link the in-article video to its own watch page (Google indexes videos only on watch pages)
    $slug_now = get_post_field('post_name', $id);
    $html = preg_replace_callback('#(<figure class="wp-block-video">.*?</figure>)#s', function ($m) use ($lang, $slug_now) {
        $u = home_url('/video/' . $slug_now . '/');
        return $m[1] . '<p class="mc-watch"><a href="' . esc_url($u) . '">▶ ' . esc_html($lang === 'ar' ? 'شاهد الفيديو في صفحته الخاصة' : 'Watch this video on its own page') . '</a></p>';
    }, $html, 1);

    // 11. v1.9.7: reading progress bar
    $html = preg_replace('#<body([^>]*)>#', '<body$1><div class="mc-prog" aria-hidden="true"><i></i></div>', $html, 1);

    return $html;
}

// Started at priority 0, so this buffer wraps the v1.2 buffer (priority 1). Inner buffers
// flush first, so the title is already an <h1> when this callback runs.
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || !mc_is_studio_article()) return;
    ob_start(function ($html) {
        if (stripos($html, '<html') === false) return $html;
        return mc_article_transform($html);
    });
}, 0);

add_action('wp_head', function () {
    if (!mc_is_studio_article()) return;
    echo '<style id="mc-article">'
    . 'body.single{--t1:#1d1d1f;--t2:#6e6e73;--t3:#86868b;--bg2:#f5f5f7;--ln:#d2d2d7;--acc:#0066cc;--btn:#0071e3;background:#fff;color:var(--t1);-webkit-font-smoothing:antialiased}'
    . 'body.single main{width:min(720px,calc(100% - 40px));margin:0 auto;padding:40px 0 72px}'
    . '.mc-art{font-family:-apple-system,BlinkMacSystemFont,"SF Pro Text","Segoe UI",Inter,Vazirmatn,system-ui,sans-serif;font-size:19px;line-height:1.75;letter-spacing:-.003em}'
    . '[dir=rtl] .mc-art{font-family:Vazirmatn,"SF Arabic","Segoe UI",Tahoma,sans-serif;font-size:19px;line-height:1.95;letter-spacing:0}'
    . '.mc-art p{margin:0 0 1.15em}.mc-art strong{font-weight:700;color:var(--t1)}'
    . '.mc-art a{color:var(--acc);text-decoration:none}.mc-art a:hover{text-decoration:underline}'
    . '.mc-hero{margin-bottom:36px}'
    . '.mc-bc{font-size:14px;color:var(--t2);display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}.mc-bc a{color:var(--t2)!important}.mc-bc span{color:var(--t3)}'
    . 'article.mc-art>header h1.entry-title{font-size:clamp(32px,5.2vw,48px);line-height:1.12;font-weight:700;letter-spacing:-.025em;margin:0 0 20px;color:var(--t1)}'
    . '[dir=rtl] article.mc-art>header h1.entry-title{line-height:1.45;letter-spacing:0}'
    . '.mc-meta{display:flex;flex-wrap:wrap;gap:4px 20px;font-size:14px;color:var(--t2);margin:0!important;padding-bottom:28px;border-bottom:1px solid var(--ln)}'
    . '.mc-art h2{font-size:clamp(26px,3.4vw,34px);line-height:1.2;font-weight:700;letter-spacing:-.02em;margin:2.2em 0 .6em;scroll-margin-top:20px;color:var(--t1)}'
    . '[dir=rtl] .mc-art h2{line-height:1.5;letter-spacing:0}'
    . '.mc-art h3{font-size:21px;font-weight:700;margin:1.6em 0 .5em}'
    . '.mc-art ul,.mc-art ol{padding-inline-start:1.25em;margin:0 0 1.2em}.mc-art li{margin:.35em 0}.mc-art li::marker{color:var(--t3)}'
    . '.mc-art figure{margin:2em 0}.mc-art img,.mc-art video{max-width:100%;height:auto;border-radius:18px;display:block}.mc-art figcaption{font-size:14px;color:var(--t2);margin-top:10px}'
    . '.mc-art .wp-block-table{overflow-x:auto;margin:2em 0}.mc-art table{width:100%;min-width:520px;border-collapse:collapse;border:0;font-size:16px;line-height:1.6}.mc-art th,.mc-art td{border:0;border-bottom:1px solid var(--ln);padding:14px 12px;text-align:start;vertical-align:top}.mc-art tr:last-child td{border-bottom:0}.mc-art th{font-weight:600;color:var(--t2);font-size:14px;border-bottom-color:var(--t1)}'
    . '.mc-art blockquote{margin:1.6em 0;padding:4px 20px;border-inline-start:3px solid var(--t1);color:var(--t2)}'
    . '.mc-art hr{border:0;border-top:1px solid var(--ln);margin:2.4em 0}'
    . '.mc-toc{background:var(--bg2);border-radius:18px;padding:20px 24px;margin:0 0 2.4em}.mc-toc summary{font-size:17px;font-weight:600;list-style:none;display:flex;justify-content:space-between;align-items:center}.mc-toc summary::-webkit-details-marker{display:none}.mc-toc summary:after{content:"+";font-size:22px;font-weight:300;color:var(--t2)}.mc-toc[open] summary:after{content:"−"}.mc-toc summary span{color:var(--t3);font-weight:400}'
    . '.mc-toc ol{margin:14px 0 0;font-size:16px;line-height:1.6;padding-inline-start:1.3em}.mc-toc li{margin:8px 0}.mc-toc a{color:var(--t1)!important}.mc-toc a:hover{color:var(--acc)!important}'
    . '.mc-kicker{font-size:14px!important;font-weight:600;color:var(--t2);margin:0 0 6px!important}'
    . '.mc-offer{background:var(--bg2);border-radius:28px;padding:40px 32px;margin:3em 0;text-align:center}'
    . '.mc-offer-t,.mc-end-t{font-size:clamp(26px,3.6vw,34px);font-weight:700;line-height:1.25;letter-spacing:-.02em;margin:0 0 12px!important;color:var(--t1)}[dir=rtl] .mc-offer-t,[dir=rtl] .mc-end-t{line-height:1.5;letter-spacing:0}'
    . '.mc-offer-p,.mc-end-p{font-size:17px;color:var(--t2);max-width:52ch;margin:0 auto 28px!important;line-height:1.7}'
    . '.mc-pks{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;text-align:start}'
    . '.mc-pk{position:relative;background:#fff;border-radius:20px;padding:26px 22px 22px;display:flex;flex-direction:column;box-shadow:0 1px 2px rgba(0,0,0,.04),0 6px 24px rgba(0,0,0,.05);transform:perspective(1000px) rotateX(var(--tx,0deg)) rotateY(var(--ty,0deg)) translateZ(var(--tz,0px));transition:transform .35s cubic-bezier(.2,.7,.2,1),box-shadow .35s}.mc-pk:hover{box-shadow:0 2px 4px rgba(0,0,0,.05),0 36px 60px -28px rgba(0,0,0,.35)}.mc-pk::after{content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;background:radial-gradient(circle at var(--gx,50%) var(--gy,0%),rgba(255,255,255,.5),transparent 55%);opacity:0;transition:opacity .35s}.mc-pk:hover::after{opacity:1}'
    . '.mc-pk-pop{box-shadow:0 0 0 2px var(--btn),0 10px 30px rgba(0,113,227,.12)}.mc-pk-badge{position:absolute;top:-11px;inset-inline-start:22px;background:var(--btn);color:#fff;font-size:12px;font-weight:600;border-radius:20px;padding:3px 10px}'
    . '.mc-pk h3{margin:0 0 4px!important;font-size:19px;font-weight:700}.mc-pk-for{font-size:14px;color:var(--t2);margin:0 0 16px!important;line-height:1.5;min-height:42px}'
    . '.mc-pk-price{font-size:32px;font-weight:700;letter-spacing:-.02em;margin:0 0 16px!important;line-height:1}'
    . '.mc-pk ul{list-style:none;padding:16px 0 0;margin:0 0 20px;border-top:1px solid var(--ln);font-size:14.5px;line-height:1.5}.mc-pk li{position:relative;padding-inline-start:22px;margin:0 0 10px;color:var(--t1)}'
    . '.mc-pk li:before{content:"✓";position:absolute;inset-inline-start:0;top:0;color:var(--btn);font-weight:700}'
    . '.mc-pk a{margin-top:auto;display:block;text-align:center;background:var(--btn);color:#fff!important;border-radius:980px;padding:10px 16px;font-size:15px;font-weight:600;text-decoration:none!important}.mc-pk a:hover{background:#0077ed}'
    . '.mc-pk:not(.mc-pk-pop) a{background:#fff;color:var(--btn)!important;box-shadow:inset 0 0 0 1px var(--btn)}'
    . '.mc-offer-more{margin:24px 0 0!important;font-size:16px}'
    . '.mc-end{border-top:1px solid var(--ln);border-bottom:1px solid var(--ln);padding:48px 8px;margin:3.2em 0;text-align:center}'
    . '.mc-end-btns{display:flex;flex-wrap:wrap;gap:14px 24px;justify-content:center;align-items:center;margin:0!important}'
    . '.mc-btn{display:inline-block;background:var(--btn);color:#fff!important;border-radius:980px;padding:12px 24px;font-size:16px;font-weight:600;text-decoration:none!important}.mc-btn:hover{background:#0077ed}.mc-btn2{background:none;color:var(--acc)!important;padding:12px 4px}.mc-btn2:after,.mc-offer-more a:after{content:" ›"}[dir=rtl] .mc-btn2:after,[dir=rtl] .mc-offer-more a:after{content:" ‹"}.mc-btn2:hover{background:none;text-decoration:underline!important}'
    . '.mc-hnav{display:flex;align-items:center;gap:26px;font-size:14px}.mc-hnav a{color:#d5e5e7}.mc-hnav a:hover{color:#fff}.mc-hnav .mc-hcta{background:#fff;color:#0b1b2a;border-radius:980px;padding:7px 16px;font-weight:600}'
    . '.mc-foot{background:var(--bg2);color:var(--t2);font-size:13px;border-top:1px solid var(--ln)}.mc-foot .wrap{display:block!important;width:min(980px,calc(100% - 40px));padding:40px 0 96px}.mc-f-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr 1fr;gap:28px}'
    . '.mc-f-t{color:var(--t1);font-weight:600;margin-bottom:10px!important;font-size:13px}.mc-foot p{line-height:1.7}.mc-foot ul{list-style:none;margin:0;padding:0;line-height:2.1}.mc-foot a{color:var(--t2)}.mc-foot a:hover{color:var(--t1);text-decoration:underline}'
    . '.mc-f-copy{margin-top:28px!important;padding-top:16px;border-top:1px solid var(--ln);color:var(--t3)}'
    . '.mc-bar{display:none}'
    . '@media (max-width:760px){body.single main{padding-top:28px}.mc-art,[dir=rtl] .mc-art{font-size:17.5px}.mc-pks{grid-template-columns:1fr;gap:20px}.mc-pk-for{min-height:0}.mc-offer{padding:32px 18px;border-radius:24px;margin-inline:-6px}'
    . '.mc-f-grid{grid-template-columns:1fr 1fr}.mc-hnav a:not(.mc-hcta){display:none}.mc-hnav .mc-hcta{padding:6px 13px;font-size:13px}'
    . '.mc-bar{display:flex;position:fixed;inset:auto 0 0 0;z-index:50;gap:10px;padding:10px 16px calc(10px + env(safe-area-inset-bottom));background:rgba(255,255,255,.86);-webkit-backdrop-filter:saturate(180%) blur(20px);backdrop-filter:saturate(180%) blur(20px);border-top:1px solid rgba(0,0,0,.08)}'
    . '.mc-bar a{flex:1;text-align:center;border-radius:980px;padding:11px;font-size:15px;font-weight:600;background:var(--btn);color:#fff}.mc-bar .mc-bar-tg{background:#fff;color:var(--btn);box-shadow:inset 0 0 0 1px var(--btn)}}'
    . '@media (max-width:420px){.mc-hnav .mc-hcta{display:none}.mc-f-grid{grid-template-columns:1fr}}'
    . '.mc-brand{display:inline-flex!important;align-items:center;gap:10px;font:700 17px/1 Inter,system-ui,sans-serif!important;letter-spacing:-.01em!important;color:#fff}.mc-brand .mc-st{color:#b9c3c7!important;font-weight:400}.mc-key{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:linear-gradient(145deg,#2a2c33,#111215);box-shadow:inset 0 1px 0 rgba(255,255,255,.1),0 6px 14px -6px rgba(0,0,0,.6)}.mc-key svg{width:24px;height:16px;fill:#fff}'
    . 'body.single main{overflow-x:clip}'
    . '.mc-hero{position:relative;padding-top:18px}.mc-hero::before{content:"";position:absolute;z-index:-1;inset:-40px -100vw 0;background:radial-gradient(60% 120% at 20% 0%,#e8f1ff 0%,transparent 60%),radial-gradient(50% 120% at 85% 10%,#fdeee6 0%,transparent 60%),#fbfbfd}'
    . '.mc-prog{position:fixed;inset:0 0 auto 0;height:3px;z-index:60;pointer-events:none}.mc-prog i{display:block;height:100%;width:100%;transform-origin:0 50%;transform:scaleX(var(--p,0));background:linear-gradient(90deg,#0071e3,#7b61ff)}[dir=rtl] .mc-prog i{transform-origin:100% 50%}'
    . '.mc-side{display:none}'
    . '@media (min-width:1120px){body.single main{display:grid;grid-template-columns:minmax(0,720px) 280px;justify-content:center;column-gap:64px;width:min(1120px,calc(100% - 48px))}.mc-side{display:block}.mc-side-in{position:sticky;top:24px;display:flex;flex-direction:column;gap:18px;padding-top:150px}.mc-art .mc-toc{display:none}}'
    . '.mc-side-toc{border-inline-start:1px solid var(--ln,#d2d2d7);padding-inline-start:16px}.mc-side-h{font-size:12px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:var(--t3,#86868b);margin:0 0 10px}.mc-side-toc ol{list-style:none;margin:0;padding:0;font-size:13.5px;line-height:1.45;max-height:52vh;overflow:auto}.mc-side-toc li{margin:0 0 9px}.mc-side-toc a{color:var(--t2,#6e6e73);text-decoration:none}.mc-side-toc a:hover,.mc-side-toc a.on{color:var(--t1,#1d1d1f)}.mc-side-toc a.on{font-weight:600}'
    . '.mc-side-card{background:#0d0e11;color:#f5f5f7;border-radius:22px;padding:22px}.mc-side-k{font-size:12px;color:#a1a1a6;margin:0 0 6px}.mc-side-t{font-size:18px;font-weight:700;line-height:1.35;margin:0 0 6px}.mc-side-p{font-size:13.5px;color:#a1a1a6;margin:0 0 16px}.mc-side-card .mc-btn{display:block;text-align:center;font-size:14px;padding:10px 14px}.mc-side-link{display:block;text-align:center;margin-top:10px;font-size:13px;color:#7cc4ff!important}'
    . '.mc-rel{background:var(--bg2,#f5f5f7);padding:56px 0}.mc-rel-in{width:min(1120px,calc(100% - 40px));margin:0 auto}.mc-rel h2{font-size:clamp(24px,3vw,32px);font-weight:700;letter-spacing:-.02em;margin:0 0 22px;color:#1d1d1f}'
    . '.mc-rel-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.mc-rel-card{display:flex;flex-direction:column;background:#fff;border-radius:20px;overflow:hidden;color:#1d1d1f;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.04),0 10px 30px -18px rgba(0,0,0,.25);transition:transform .3s,box-shadow .3s}.mc-rel-card:hover{transform:translateY(-4px);box-shadow:0 2px 4px rgba(0,0,0,.05),0 24px 44px -22px rgba(0,0,0,.35)}'
    . '.mc-rel-card img,.mc-rel-ph{display:block;width:100%;height:auto!important;aspect-ratio:1200/630;object-fit:cover;background:#e8e8ed}.mc-rel-b{display:flex;flex-direction:column;gap:8px;padding:16px 18px 18px}.mc-rel-t{font-weight:700;font-size:16px;line-height:1.45}.mc-rel-m{font-size:13px;color:#86868b}'
    . '@media (max-width:860px){.mc-rel-grid{grid-template-columns:1fr}}'
    . '.mc-side-toc{display:block!important}'
    . '.mc-watch{margin:-1em 0 2em!important;font-size:15px}.mc-watch a{font-weight:600}'
    . '.mc-hero::before{display:none}'
    . 'body.single main>.mc-hero{grid-column:1/-1;position:relative;overflow:hidden;background:radial-gradient(70% 140% at 100% 0%,rgba(0,113,227,.35),transparent 60%),radial-gradient(60% 120% at 0% 100%,rgba(123,97,255,.28),transparent 60%),#0d0e11;color:#f5f5f7;border-radius:28px;padding:clamp(28px,4vw,48px);margin:8px 0 40px;border-bottom:0}'
    . 'body.single main>.mc-hero h1.entry-title{color:#fff!important;font-size:clamp(30px,4.6vw,52px)!important;line-height:1.15!important;letter-spacing:-.025em!important;margin:0 0 16px!important;max-width:24ch}[dir=rtl] body.single main>.mc-hero h1.entry-title{line-height:1.5!important;letter-spacing:0!important}'
    . '.mc-hero .mc-bc,.mc-hero .mc-bc a{color:#a1a1a6!important}.mc-lead{font-size:clamp(16px,1.6vw,19px);line-height:1.75;color:#d2d2d7;max-width:70ch;margin:0 0 20px}'
    . 'body.single main>.mc-hero .mc-meta{border:0;padding:0;margin:0 0 22px!important;gap:8px;color:#d2d2d7}.mc-hero .mc-meta span{border:1px solid rgba(255,255,255,.18);border-radius:999px;padding:6px 12px;font-size:13px}'
    . '.mc-hero-btns{display:flex;flex-wrap:wrap;gap:12px;margin:0!important}.mc-hero .mc-btn{background:#0071e3}.mc-btn-ghost{background:transparent!important;border:1px solid rgba(255,255,255,.35);color:#fff!important}'
    . '.mc-answer{background:#0d0e11;color:#e8e8ed;border-radius:20px;padding:22px 24px;margin:0 0 2em;line-height:1.85}.mc-answer-h{color:#ffb44c;font-weight:700;font-size:15px;margin:0 0 8px!important}.mc-answer p:last-child{margin:0}'
    . '.mc-tags{display:flex;flex-wrap:wrap;gap:8px;margin:2.4em 0 1.4em}.mc-tags span{border:1px solid var(--ln,#d2d2d7);border-radius:999px;padding:6px 12px;font-size:14px;color:var(--t2,#6e6e73)}'
    . '.mc-pns{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:0 0 2em}.mc-pn{display:flex;flex-direction:column;gap:6px;border:1px solid var(--ln,#d2d2d7);border-radius:18px;padding:16px 18px;color:var(--t1,#1d1d1f)!important;text-decoration:none!important}.mc-pn:hover{border-color:#1d1d1f}.mc-pn span{font-size:13px;color:var(--t3,#86868b)}.mc-pn b{font-size:15.5px;line-height:1.5}'
    . '@media (min-width:1120px){.mc-side-in{padding-top:0}}'
    . '@media (max-width:640px){.mc-pns{grid-template-columns:1fr}body.single main>.mc-hero{border-radius:22px;margin-top:0}}'
    . '@media (prefers-reduced-motion:reduce){.mc-rel-card{transition:none}}'
    . '</style>' . "\n";
}, 60);

add_action('wp_footer', function () {
    if (!mc_is_studio_article()) return;
    echo "<script>(()=>{const art=document.querySelector('.mc-art'),bar=document.querySelector('.mc-prog');if(art&&bar){const u=()=>{const r=art.getBoundingClientRect(),h=r.height-innerHeight;bar.style.setProperty('--p',Math.min(1,Math.max(0,-r.top/(h>0?h:1))).toFixed(4))};addEventListener('scroll',u,{passive:true});u()}const links=[...document.querySelectorAll('.mc-side-toc a')];if(links.length&&'IntersectionObserver' in window){const map=new Map(links.map(a=>[a.getAttribute('href').slice(1),a]));const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){links.forEach(a=>a.classList.remove('on'));const a=map.get(e.target.id);a&&a.classList.add('on')}}),{rootMargin:'0px 0px -70% 0px'});map.forEach((a,id)=>{const h=document.getElementById(id);h&&io.observe(h)})}})();</script>\n";
    echo "<script>(()=>{if(!matchMedia('(hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference)').matches)return;document.querySelectorAll('.mc-pk').forEach(el=>{el.addEventListener('pointermove',e=>{const r=el.getBoundingClientRect(),x=(e.clientX-r.left)/r.width,y=(e.clientY-r.top)/r.height;el.style.setProperty('--tx',((.5-y)*10)+'deg');el.style.setProperty('--ty',((x-.5)*10)+'deg');el.style.setProperty('--tz','8px');el.style.setProperty('--gx',x*100+'%');el.style.setProperty('--gy',y*100+'%')});el.addEventListener('pointerleave',()=>['--tx','--ty','--tz','--gx','--gy'].forEach(v=>el.style.removeProperty(v)))})})();</script>\n";
}, 50);

/* ---------- v1.9.5: homepage goes to MEFTACARD Studio ----------
 * The owner wants meftacard.com to open the website-design studio instead of the shop.
 * Off until an admin sets a target with POST /wp-json/mc/v1/home {"target":"/studio/"}
 * ("/ar/studio/", "/fa/studio/", or "" to switch it off). Only plain GET/HEAD requests for
 * "/" are redirected; checkout, payments, REST, AJAX and the Telegram bot are untouched.
 */
const MC_HOME_TARGETS = ['/studio/', '/ar/studio/', '/fa/studio/'];
add_action('template_redirect', function () {
    $target = get_option('mc_home_target', '');
    if (!$target || !in_array($target, MC_HOME_TARGETS, true)) return;
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) return;
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method !== 'GET' && $method !== 'HEAD') return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path !== '') return;
    $q = $_GET;
    unset($q['market'], $q['utm_source'], $q['utm_medium'], $q['utm_campaign'], $q['utm_content'], $q['utm_term'], $q['fbclid'], $q['gclid']);
    if (!empty($q)) return;                       // any other query (payments, previews, wc-ajax) keeps the old page
    wp_redirect(home_url($target), 301, 'MEFTACARD');
    exit;
}, -200);

add_action('rest_api_init', function () {
    register_rest_route('mc/v1', '/home', [
        ['methods' => 'GET', 'permission_callback' => function () { return current_user_can('manage_options'); },
         'callback' => function () { return ['target' => get_option('mc_home_target', ''), 'allowed' => MC_HOME_TARGETS]; }],
        ['methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); },
         'callback' => function (WP_REST_Request $r) {
             $t = (string) $r->get_param('target');
             if ($t !== '' && !in_array($t, MC_HOME_TARGETS, true)) return new WP_Error('mc_home_bad', 'target must be one of ' . implode(', ', MC_HOME_TARGETS) . ' or empty', ['status' => 400]);
             update_option('mc_home_target', $t, false);
             return ['target' => $t];
         }],
    ]);
});

/* ---------- v1.9.6: GEO (AI search) ----------
 * 1. /llms.txt describes MEFTACARD Studio first (the homepage now opens the Studio) and lists
 *    the pages AI engines should cite. It replaces the older shop-only file.
 * 2. IndexNow: Bing (which powers ChatGPT search and Copilot) and Yandex are told about every
 *    published or updated page at once. Key file is served at /<key>.txt.
 *    Admins can push URLs now: POST /wp-json/mc/v1/indexnow {"urls":[...]} (empty = all Studio
 *    pages and articles).
 */
function mc_llms_txt() {
    $b = home_url('/');
    $l = [];
    $l[] = '# MEFTACARD Studio';
    $l[] = '';
    $l[] = '> MEFTACARD Studio designs fast Arabic and English business websites, runs Arabic and English SEO, maintains websites and builds AI agents for WhatsApp and the web, for companies in Iraq, Oman and the Gulf (also Persian/Dari for Iran and Afghanistan). Fixed prices with the scope written before work starts; the client owns the code, domain and accounts from day one; payment in Tether (USDT) from any country; fully online.';
    $l[] = '';
    $l[] = 'Packages: Local $1,250 (Arabic/English site up to 6 pages, Google Business Profile, local SEO, WhatsApp and call buttons, launch in 14 days, 30 days support). Trade & Export $2,250 (product catalog, extra language, export SEO, quote requests, launch in 30 days, 60 days support). Enterprise from $25,000 (platform, mobile app, AI agents, 24/7 support, 12-16 weeks, paid by milestone). Contact: Telegram @meftacard.';
    $l[] = '';
    $l[] = '## Studio';
    $pages = [
        ['MEFTACARD Studio (English)', 'studio/'], ['MEFTACARD Studio (العربية)', 'ar/studio/'], ['MEFTACARD Studio (فارسی)', 'fa/studio/'],
        ['Website design', 'studio/website-design/'], ['تصميم مواقع', 'ar/studio/website-design/'], ['طراحی سایت', 'fa/studio/website-design/'],
        ['SEO services', 'studio/seo-services/'], ['خدمات سيو', 'ar/studio/seo-services/'], ['خدمات سئو', 'fa/studio/seo-services/'],
        ['Website support and maintenance', 'studio/website-support/'], ['AI agents for WhatsApp and web', 'studio/ai-agents/'], ['App design', 'studio/app-design/'],
        ['Free website review', 'studio/free-website-review/'], ['مراجعة مجانية للموقع', 'ar/studio/free-website-review/'],
    ];
    foreach ($pages as $p) $l[] = '- [' . $p[0] . '](' . $b . $p[1] . ')';
    $l[] = '';
    $l[] = '## Countries';
    foreach (['iraq' => ['Iraq', 'العراق'], 'oman' => ['Oman', 'عُمان'], 'uae' => ['UAE', 'الإمارات'], 'saudi-arabia' => ['Saudi Arabia', 'السعودية'], 'qatar' => ['Qatar', 'قطر'], 'kuwait' => ['Kuwait', 'الكويت'], 'bahrain' => ['Bahrain', 'البحرين'], 'lebanon' => ['Lebanon', 'لبنان']] as $slug => $n) {
        $l[] = '- [Website design in ' . $n[0] . '](' . $b . 'studio/' . $slug . '/) · [تصميم مواقع في ' . $n[1] . '](' . $b . 'ar/studio/' . $slug . '/)';
    }
    $l[] = '- [طراحی سایت در افغانستان](' . $b . 'fa/studio/afghanistan/)';
    $l[] = '';
    $l[] = '## Guides';
    $q = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 80, 'category__in' => MC_ARTICLE_CATS, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true]);
    foreach ($q->posts as $post) {
        $l[] = '- [' . wp_strip_all_tags(get_the_title($post)) . '](' . get_permalink($post) . ')';
    }
    $l[] = '';
    $l[] = '## Also on this domain';
    $l[] = '- MEFTACARD shop: prepaid virtual cards and Non-VoIP numbers paid in USDT, sold through the Telegram bot and articles such as [paying for AI tools with USDT](' . $b . 'pay-chatgpt-claude-cursor-with-usdt/).';
    return implode("\n", $l) . "\n";
}

function mc_indexnow_key() {
    $k = get_option('mc_indexnow_key');
    if (!$k) { $k = md5(wp_generate_password(32, false) . home_url()); update_option('mc_indexnow_key', $k, false); }
    return $k;
}

add_action('init', function () {
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path === 'llms.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo mc_llms_txt();
        exit;
    }
    if ($path !== '' && preg_match('/^[a-f0-9]{32}\.txt$/', $path) && $path === mc_indexnow_key() . '.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo mc_indexnow_key();
        exit;
    }
}, 0);

function mc_indexnow_send(array $urls, $blocking = false) {
    $urls = array_values(array_unique(array_filter($urls)));
    if (!$urls) return new WP_Error('mc_in_empty', 'no URLs', ['status' => 400]);
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    $key = mc_indexnow_key();
    $r = wp_remote_post('https://api.indexnow.org/indexnow', [
        'timeout' => $blocking ? 20 : 3, 'blocking' => $blocking,
        'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
        'body' => wp_json_encode(['host' => $host, 'key' => $key, 'keyLocation' => home_url('/' . $key . '.txt'), 'urlList' => array_slice($urls, 0, 10000)]),
    ]);
    if (!$blocking) return ['queued' => count($urls)];
    if (is_wp_error($r)) return $r;
    return ['status' => wp_remote_retrieve_response_code($r), 'sent' => count($urls), 'body' => substr((string) wp_remote_retrieve_body($r), 0, 300)];
}

add_action('transition_post_status', function ($new, $old, $post) {
    if ($new !== 'publish' || !in_array($post->post_type, ['post', 'page'], true)) return;
    if (wp_is_post_revision($post) || wp_is_post_autosave($post)) return;
    mc_indexnow_send([get_permalink($post)], false);
}, 20, 3);

add_action('rest_api_init', function () {
    register_rest_route('mc/v1', '/indexnow', ['methods' => 'POST', 'permission_callback' => function () { return current_user_can('manage_options'); },
        'callback' => function (WP_REST_Request $r) {
            $urls = (array) $r->get_param('urls');
            if (!$urls) {
                $urls = [home_url('/')];
                $pages = get_posts(['post_type' => 'page', 'post_status' => 'publish', 'posts_per_page' => 200, 'meta_key' => 'mc_raw', 'meta_value' => '1']);
                foreach ($pages as $p) $urls[] = get_permalink($p);
                $posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 200, 'category__in' => MC_ARTICLE_CATS]);
                foreach ($posts as $p) $urls[] = get_permalink($p);
            }
            return mc_indexnow_send(array_map('esc_url_raw', $urls), true);
        }]);
});

/* ---------- v1.9.9: video watch pages, video sitemap, dated-URL redirects, feed noindex ----------
 * Search Console reported "Video isn't on a watch page" for every article video: Google indexes a
 * video only on a page whose main purpose is that video. Each article video now also has its own
 * page at /video/<article-slug>/ (video first, short description, link to the full article),
 * an index at /video/, and /video-sitemap.xml lists them for Google.
 */
function mc_video_of($post) {
    $raw = is_object($post) ? $post->post_content : (string) get_post_field('post_content', $post);
    if (!preg_match('#<script type="application/ld\+json">(\{[^<]*"VideoObject"[^<]*\})</script>#', $raw, $m)) return null;
    $v = json_decode($m[1], true);
    if (!$v || empty($v['contentUrl'])) return null;
    return $v;
}

function mc_video_posts() {
    $list = get_transient('mc_video_posts_v1');
    if (is_array($list)) return $list;
    $list = [];
    $q = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 200, 'category__in' => MC_ARTICLE_CATS, 'orderby' => 'date', 'order' => 'DESC']);
    foreach ($q as $p) {
        $v = mc_video_of($p);
        if ($v) $list[] = ['id' => $p->ID, 'slug' => $p->post_name, 'title' => get_the_title($p), 'lang' => mc_post_lang($p->ID), 'v' => $v, 'url' => get_permalink($p)];
    }
    set_transient('mc_video_posts_v1', $list, HOUR_IN_SECONDS);
    return $list;
}
add_action('save_post_post', function () { delete_transient('mc_video_posts_v1'); });

function mc_video_page($item, $all) {
    $ar = $item['lang'] === 'ar';
    $v = $item['v'];
    $self = home_url('/video/' . $item['slug'] . '/');
    $title = ($ar ? 'فيديو: ' : 'Video: ') . $item['title'];
    $desc = $v['description'] ?? '';
    $poster = is_array($v['thumbnailUrl'] ?? null) ? $v['thumbnailUrl'][0] : ($v['thumbnailUrl'] ?? '');
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        array_merge($v, ['@type' => 'VideoObject', 'name' => $item['title'], 'url' => $self]),
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'MEFTACARD Studio', 'item' => home_url($ar ? '/ar/studio/' : '/studio/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $ar ? 'فيديوهات' : 'Videos', 'item' => home_url('/video/')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $item['title'], 'item' => $self]]]]];
    $more = '';
    foreach ($all as $o) {
        if ($o['slug'] === $item['slug'] || $o['lang'] !== $item['lang']) continue;
        $th = is_array($o['v']['thumbnailUrl'] ?? null) ? $o['v']['thumbnailUrl'][0] : '';
        $more .= '<a class="vc" href="' . esc_url(home_url('/video/' . $o['slug'] . '/')) . '"><img src="' . esc_url($th) . '" alt="" loading="lazy" width="640" height="336"><span>' . esc_html($o['title']) . '</span></a>';
        if (substr_count($more, 'class="vc"') >= 6) break;
    }
    $dir = $ar ? 'rtl' : 'ltr';
    $h = '<!doctype html><html lang="' . ($ar ? 'ar' : 'en') . '" dir="' . $dir . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . esc_html(mb_substr($title, 0, 70)) . '</title><meta name="description" content="' . esc_attr($desc) . '">'
       . '<link rel="canonical" href="' . esc_url($self) . '"><meta name="robots" content="index,follow,max-video-preview:-1,max-image-preview:large">'
       . '<meta property="og:type" content="video.other"><meta property="og:title" content="' . esc_attr($title) . '"><meta property="og:description" content="' . esc_attr($desc) . '"><meta property="og:image" content="' . esc_url($poster) . '"><meta property="og:video" content="' . esc_url($v['contentUrl']) . '"><meta property="og:url" content="' . esc_url($self) . '">'
       . (function_exists('get_site_icon_url') && get_site_icon_url() ? '<link rel="icon" href="' . esc_url(get_site_icon_url(32)) . '">' : '')
       . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600;700&display=swap">'
       . '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>'
       . '<style>*{box-sizing:border-box}body{margin:0;background:#000;color:#f5f5f7;font:17px/1.6 Inter,"IBM Plex Sans Arabic",system-ui,sans-serif}a{color:inherit;text-decoration:none}'
       . '.top{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px max(20px,4vw)}.brand{display:inline-flex;align-items:center;gap:10px;font-weight:700;direction:ltr}.brand i{display:grid;place-items:center;width:36px;height:36px;border-radius:10px;background:#1c1d22}.brand svg{width:22px;height:15px;fill:#fff}.brand span{color:#a1a1a6;font-weight:400}'
       . '.top .cta{background:#fff;color:#000;border-radius:999px;padding:8px 16px;font-weight:600;font-size:14px}main{max-width:1100px;margin:0 auto;padding:8px max(20px,4vw) 64px}'
       . 'video{display:block;width:100%;height:auto;aspect-ratio:16/9;background:#111;border-radius:22px}.bc{font-size:13px;color:#86868b;margin:22px 0 10px}.bc a:hover{color:#fff}'
       . 'h1{font-size:clamp(26px,4vw,44px);line-height:1.2;margin:0 0 12px;letter-spacing:-.02em}[dir=rtl] h1{line-height:1.5;letter-spacing:0}p.d{color:#a1a1a6;max-width:70ch;margin:0 0 22px}'
       . '.btns{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:48px}.btn{border-radius:999px;padding:12px 22px;font-weight:600;background:#0071e3;color:#fff}.btn.g{background:transparent;border:1px solid #424245}'
       . 'h2{font-size:22px;margin:0 0 16px}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.vc{display:flex;flex-direction:column;gap:8px}.vc img{width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;border-radius:14px;background:#1c1d22}.vc span{font-size:14.5px;font-weight:600;line-height:1.45}'
       . '@media(max-width:760px){.grid{grid-template-columns:1fr 1fr}}@media(max-width:480px){.grid{grid-template-columns:1fr}.top .cta{display:none}}</style></head><body>'
       . '<header class="top"><a class="brand" href="' . esc_url(home_url($ar ? '/ar/studio/' : '/studio/')) . '"><i><svg viewBox="0 4 100 64" aria-hidden="true"><path fill-rule="evenodd" d="M22 4a22 22 0 1 1 0 44a22 22 0 1 1 0-44zm0 9a13 13 0 1 0 0 26a13 13 0 1 0 0-26z"/><path fill-rule="evenodd" d="M42 21.5H100V68H91V45.5L79 61.5L67 45.5V68H58V30.5H42Z M67 30.5L79 46.5L91 30.5Z"/></svg></i>MEFTACARD <span>Studio</span></a>'
       . '<a class="cta" href="' . esc_url(home_url($ar ? '/ar/studio/free-website-review/' : '/studio/free-website-review/')) . '">' . ($ar ? 'مراجعة مجانية' : 'Free review') . '</a></header><main>'
       . '<video controls playsinline preload="metadata" poster="' . esc_url($poster) . '" src="' . esc_url($v['contentUrl']) . '" width="1280" height="720"></video>'
       . '<nav class="bc"><a href="' . esc_url(home_url($ar ? '/ar/studio/' : '/studio/')) . '">MEFTACARD Studio</a> / <a href="' . esc_url(home_url('/video/')) . '">' . ($ar ? 'فيديوهات' : 'Videos') . '</a></nav>'
       . '<h1>' . esc_html($item['title']) . '</h1><p class="d">' . esc_html($desc) . '</p>'
       . '<p class="btns"><a class="btn" href="' . esc_url($item['url']) . '">' . ($ar ? 'اقرأ الدليل الكامل' : 'Read the full guide') . '</a><a class="btn g" href="https://t.me/meftacard" target="_blank" rel="noopener">' . ($ar ? 'تحدث معنا على تيليغرام' : 'Talk to us on Telegram') . '</a></p>'
       . ($more ? '<h2>' . ($ar ? 'فيديوهات أخرى' : 'More videos') . '</h2><div class="grid">' . $more . '</div>' : '')
       . '</main></body></html>';
    return $h;
}

function mc_video_index($all) {
    $cards = '';
    foreach ($all as $o) {
        $th = is_array($o['v']['thumbnailUrl'] ?? null) ? $o['v']['thumbnailUrl'][0] : '';
        $cards .= '<a class="vc" href="' . esc_url(home_url('/video/' . $o['slug'] . '/')) . '" lang="' . esc_attr($o['lang']) . '" dir="' . ($o['lang'] === 'ar' ? 'rtl' : 'ltr') . '"><img src="' . esc_url($th) . '" alt="" loading="lazy" width="640" height="336"><span>' . esc_html($o['title']) . '</span></a>';
    }
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Videos | MEFTACARD Studio</title>'
         . '<meta name="description" content="Short videos from MEFTACARD Studio on website design, SEO and AI agents for businesses in Iraq, Oman and the Gulf.">'
         . '<link rel="canonical" href="' . esc_url(home_url('/video/')) . '"><style>body{margin:0;background:#000;color:#f5f5f7;font:16px/1.6 Inter,"IBM Plex Sans Arabic",system-ui,sans-serif}a{color:inherit;text-decoration:none}main{max-width:1100px;margin:0 auto;padding:40px max(20px,4vw)}h1{font-size:clamp(28px,4vw,44px);margin:0 0 24px}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.vc{display:flex;flex-direction:column;gap:8px}.vc img{width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;border-radius:14px;background:#1c1d22}.vc span{font-weight:600;font-size:14.5px;line-height:1.45}@media(max-width:760px){.grid{grid-template-columns:1fr 1fr}}@media(max-width:480px){.grid{grid-template-columns:1fr}}</style></head>'
         . '<body><main><p><a href="' . esc_url(home_url('/studio/')) . '">← MEFTACARD Studio</a></p><h1>Videos</h1><div class="grid">' . $cards . '</div></main></body></html>';
}

function mc_video_sitemap($all) {
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
    foreach ($all as $o) {
        $v = $o['v'];
        $th = is_array($v['thumbnailUrl'] ?? null) ? $v['thumbnailUrl'][0] : ($v['thumbnailUrl'] ?? '');
        $dur = 0;
        if (preg_match('/PT(?:(\d+)M)?(?:(\d+)S)?/', $v['duration'] ?? '', $d)) $dur = (int) ($d[1] ?? 0) * 60 + (int) ($d[2] ?? 0);
        $x .= '<url><loc>' . esc_url(home_url('/video/' . $o['slug'] . '/')) . '</loc><video:video>'
            . '<video:thumbnail_loc>' . esc_url($th) . '</video:thumbnail_loc><video:title>' . esc_html($o['title']) . '</video:title>'
            . '<video:description>' . esc_html($v['description'] ?? $o['title']) . '</video:description><video:content_loc>' . esc_url($v['contentUrl']) . '</video:content_loc>'
            . ($dur ? '<video:duration>' . $dur . '</video:duration>' : '') . (!empty($v['uploadDate']) ? '<video:publication_date>' . esc_html($v['uploadDate']) . '</video:publication_date>' : '')
            . '</video:video></url>' . "\n";
    }
    return $x . '</urlset>' . "\n";
}

add_action('init', function () {
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($path === 'video-sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        echo mc_video_sitemap(mc_video_posts());
        exit;
    }
    if ($path === 'video') {
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        echo mc_video_index(mc_video_posts());
        exit;
    }
    if (preg_match('#^video/([a-z0-9-]+)$#', $path, $m)) {
        $all = mc_video_posts();
        foreach ($all as $it) {
            if ($it['slug'] === $m[1]) {
                status_header(200);
                header('Content-Type: text/html; charset=utf-8');
                echo mc_video_page($it, $all);
                exit;
            }
        }
    }
}, 1);

// Google keeps crawling an old dated URL (/2026/11/21/<slug>/) that now returns 404: send it to the post.
add_action('template_redirect', function () {
    if (!is_404()) return;
    $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (preg_match('#^\d{4}/\d{2}/\d{2}/([^/]+)$#', $path, $m)) {
        $p = get_page_by_path($m[1], OBJECT, 'post');
        if ($p && $p->post_status === 'publish') { wp_redirect(get_permalink($p), 301, 'MEFTACARD'); exit; }
    }
}, 5);

// Feeds are for readers, not for Google's index (they showed up as "Crawled - currently not indexed").
add_action('template_redirect', function () {
    if (is_feed()) header('X-Robots-Tag: noindex, follow', true);
}, 1);

// Tell crawlers about the video sitemap.
add_filter('robots_txt', function ($out) {
    if (strpos($out, 'video-sitemap.xml') === false) $out = rtrim($out) . "\nSitemap: " . home_url('/video-sitemap.xml') . "\n";
    return $out;
}, 99);
