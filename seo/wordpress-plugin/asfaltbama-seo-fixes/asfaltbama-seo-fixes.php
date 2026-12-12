<?php
/**
 * Plugin Name: Asfaltbama SEO Fixes
 * Description: رفع ایرادهای سئو و فنی سایت آسفالت با ما: صفحه‌ی تماس سیاه، لینک‌سازی داخلی شاخه‌ای، لینک‌های اشتباه، ریدایرکت ۴۰۴ها، عنوان و توضیحات صفحات خدمت، هدرهای امنیتی. با غیرفعال کردن افزونه همه‌چیز به حالت قبل برمی‌گردد.
 * Version: 2.4.1
 * Author: Asfaltbama
 * Update URI: https://github.com/khodabandelumahdi5-max/asfaltbama-theme
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: asfaltbama-seo-fixes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * ۱. صفحه‌ی تماس سیاه + هدر چسبان روی فهرست مطالب
 * فیلد مخفی ضداسپم با left:-9999px در سایت راست‌به‌چپ صفحه را ۱۰ هزار پیکسل پهن می‌کرد.
 * ---------------------------------------------------------------------- */
add_action( 'wp_head', function () {
	echo "<style id=\"abm-seo-fixes\">div[aria-hidden=\"true\"][style*=\"-9999px\"]{left:auto!important;right:0!important;clip:rect(0 0 0 0)!important;clip-path:inset(50%)!important}html{scroll-padding-top:120px}</style>\n";
}, 99 );

/* -------------------------------------------------------------------------
 * ۲. هدرهای امنیتی
 * ---------------------------------------------------------------------- */
add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
	}
} );

/* -------------------------------------------------------------------------
 * ۳. ریدایرکت ۳۰۱ صفحات ۴۰۴ و برگه‌ی رهاشده
 * ---------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$path = '/' . trim( (string) $path, '/' ) . '/';
	$map  = array(
		'/32643-2/'                       => '/articles/',
		'/bitumen-insulation-supply/'     => '/buy-drum-bitumen/',
		'/asphalt-cost-per-square-meter/' => '/asphalt-price-factors/',
		'/tag/gas/'                       => '/articles/',
	);
	// آدرس‌هایی که کاراکتر نامرئی (U+2060، U+200B، U+FEFF) دارند ← نسخه‌ی تمیز
	$raw   = rawurldecode( (string) $path );
	$clean = str_replace( array( "\u{2060}", "\u{200B}", "\u{FEFF}" ), '', $raw );
	if ( $clean !== $raw ) {
		wp_safe_redirect( home_url( implode( '/', array_map( 'rawurlencode', explode( '/', $clean ) ) ) ), 301 );
		exit;
	}
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}, 1 );

/* -------------------------------------------------------------------------
 * ۴. لینک‌سازی داخلی شاخه‌ای: یک پاراگراف لینک‌دار بعد از پاراگراف مشخص
 * ---------------------------------------------------------------------- */
function abm_seo_link_insertions() {
	$u = function ( $p ) {
		return esc_url( home_url( $p ) );
	};
	return array(
		'washed-sand-price'             => array(
			array( 'در کنار ماسه، شن‌های درشت‌تر هم در بتن و', 'اگر ماسه را برای کف‌سازی یا زیرسازی محوطه می‌خواهید، می‌توانید <a href="' . $u( '/asphalt-paving/' ) . '">زیرسازی و آسفالت محوطه</a> را با تأمین مصالح، یک‌جا به اکیپ آسفالت با ما بسپارید.' ),
			array( ' برای هر کسی که بتن، ملات، کف‌سازی یا گچ', 'برای پروژه‌هایی که پیش از بتن‌ریزی نیاز به <a href="' . $u( '/excavation-and-grading/' ) . '">خاکبرداری و گودبرداری</a> دارند، بازدید و برآورد رایگان انجام می‌دهیم.' ),
		),
		'cement-type2-price'            => array(
			array( 'به دلیل نوسانات قیمت، لطفاً پیش از خرید ', 'پیش از بتن‌ریزی پی، <a href="' . $u( '/excavation-and-grading/' ) . '">خاکبرداری و آماده‌سازی زمین</a> را با بیل مکانیکی و کمپرسی خودمان انجام می‌دهیم؛ برای زیرسازی و کف محوطه هم صفحه‌ی <a href="' . $u( '/asphalt-paving/' ) . '">زیرسازی و آسفالت</a> را ببینید.' ),
		),
		'demolition-cost-guide'         => array(
			array( 'در این صفحه قیمت روز انواع تخریب را با ت', 'برای بازدید و برآورد رایگان، صفحه‌ی <a href="' . $u( '/demolition-scrap/' ) . '">تخریب ساختمان و خرید ضایعات آهن</a> را ببینید؛ ارزش آهن‌آلات از هزینه‌ی تخریب کم می‌شود.' ),
		),
		'asphalt-isogam-warranty-guide' => array(
			array( 'در این راهنما ویژگی‌های ضمانت‌نامه‌ی معت', 'آسفالت با ما <a href="' . $u( '/isogam-waterproofing/' ) . '">نصب ایزوگام با ضمانت ۱۰ ساله</a> و تست آب بعد از اجرا انجام می‌دهد و برای <a href="' . $u( '/asphalt-paving/' ) . '">آسفالت کاری در تهران و کرج</a> هم ضمانت‌نامه‌ی کتبی ارائه می‌کند.' ),
		),
		'asphalt-contract-checklist'    => array(
			array( 'در این راهنما، پانزده بخش اصلی قرارداد آ', 'اگر به دنبال <a href="' . $u( '/asphalt-paving/' ) . '">پیمانکار آسفالت در تهران</a> با قرارداد کتبی و ضمانت هستید، بازدید رایگان می‌گیریم.' ),
		),
		'isogam-gas-torch'              => array(
			array( 'نصب ایزوگام با کپسول گاز مایع روش استاند', 'اگر نمی‌خواهید خودتان نصب کنید، اکیپ ما <a href="' . $u( '/isogam-waterproofing/' ) . '">نصب ایزوگام در تهران</a> را با تست آب و ضمانت ۱۰ ساله انجام می‌دهد.' ),
		),
		'roof-leak-after-isogam'        => array(
			array( 'در گودی‌های بزرگ، راه‌حل ماندگار جمع کرد', 'برای عیب‌یابی نشتی و <a href="' . $u( '/isogam-waterproofing/' ) . '">نصب ایزوگام با تست آب</a> و ضمانت ۱۰ ساله، بازدید رایگان می‌گیریم.' ),
		),
		'bathroom-bitumen-roofing'      => array(
			array( 'در این راهنما همه‌ی آنچه درباره‌ی قیرگون', 'اجرای <a href="' . $u( '/isogam-waterproofing/' ) . '">قیرگونی و ایزوگام در تهران</a> با تست آب و ضمانت ۱۰ ساله توسط اکیپ آسفالت با ما.' ),
		),
		'bitumen-price'                 => array(
			array( 'قیرگونی با قیر نامناسب یا مخلوط با مواد ', 'اگر قیر را برای پشت‌بام می‌خواهید، <a href="' . $u( '/isogam-waterproofing/' ) . '">قیرگونی پشت‌بام با ضمانت ۱۰ ساله</a> را با قیر مرغوب و تست آب برایتان اجرا می‌کنیم.' ),
		),
		'scrap-iron-selling-guide'      => array(
			array( ' (که در بازار به آن «قراضه‌ی آهن» یا «آه', 'آسفالت با ما <a href="' . $u( '/demolition-scrap/' ) . '">خرید ضایعات آهن درب محل</a> را با باسکول و بارگیری با بیل مکانیکی انجام می‌دهد.' ),
		),
		'construction-debris-removal'   => array(
			array( ' بخشی از تقریباً هر پروژه‌ی تخریب، بازسا', 'برای <a href="' . $u( '/demolition-scrap/' ) . '">تخریب و حمل نخاله</a> با بیل مکانیکی و کمپرسی خودمان تماس بگیرید.' ),
		),
		'curb-installation-guide'       => array(
			array( 'انجام جدول‌گذاری و آسفالت توسط یک پیمانک', 'آسفالت با ما به‌عنوان <a href="' . $u( '/asphalt-paving/' ) . '">پیمانکار جدول‌گذاری، زیرسازی و آسفالت</a> هر سه مرحله را با یک قرارداد انجام می‌دهد.' ),
		),
	);
}

/**
 * پاراگراف لینک‌دار را بعد از </p> پاراگرافی که شامل عبارت مشخص است اضافه می‌کند.
 * اگر عبارت پیدا نشد یا لینک قبلاً در محتوا هست، کاری نمی‌کند.
 */
function abm_seo_insert_after_paragraph( $content, $needle, $html ) {
	$pos = strpos( $content, $needle );
	if ( false === $pos ) {
		return $content;
	}
	if ( false !== strpos( $content, $html ) ) {
		return $content;
	}
	$end = strpos( $content, '</p>', $pos );
	if ( false === $end ) {
		return $content;
	}
	$end += 4;
	$para = "\n<p class=\"abm-silo-link\">" . $html . "</p>\n";
	return substr( $content, 0, $end ) . $para . substr( $content, $end );
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post ) {
		return $content;
	}
	$slug = $post->post_name;

	// ۴-الف) لینک‌های جدید
	$ins = abm_seo_link_insertions();
	if ( isset( $ins[ $slug ] ) ) {
		foreach ( $ins[ $slug ] as $row ) {
			$content = abm_seo_insert_after_paragraph( $content, $row[0], $row[1] );
		}
	}

	// ۴-ب) «لکه‌گیری» نباید به صفحه‌ی درزگیری لینک شود
	$fix = array(
		'crack-sealing-cost'          => '/asphalt-patching-guide/',
		'asphalt-crack-sealing-guide' => '/asphalt-patching-guide/',
		'asphalt-patching-guide'      => '/asphalt-paving/',
	);
	if ( isset( $fix[ $slug ] ) ) {
		$target  = esc_url( home_url( $fix[ $slug ] ) );
		$content = preg_replace_callback(
			'#<a\s([^>]*?)href="[^"]*asphalt-joint-sealing/?"([^>]*)>((?:(?!</a>).)*لکه(?:(?!</a>).)*)</a>#us',
			function ( $m ) use ( $target ) {
				return '<a ' . $m[1] . 'href="' . $target . '"' . $m[2] . '>' . $m[3] . '</a>';
			},
			$content
		);
	}
	return $content;
}, 20 );

/* -------------------------------------------------------------------------
 * ۵. عنوان و توضیحات سئوی صفحات خدمت (فقط صفحاتی که قیمت ندارند)
 * صفحات قیمت دستی در Rank Math تنظیم شوند، چون عدد قیمت باید واقعی باشد.
 * ---------------------------------------------------------------------- */
function abm_seo_meta_map() {
	return array(
		'__front__'                  => array( 'آسفالت با ما | آسفالت، ایزوگام و خاکبرداری در تهران و کرج', 'پیمانکار آسفالت، ایزوگام و قیرگونی (تست آب + ضمانت ۱۰ ساله)، خاکبرداری، تخریب و اجاره ماشین‌آلات در تهران و کرج. بازدید رایگان. ۰۹۱۹۱۲۹۹۵۵۹' ),
		'isogam-waterproofing'       => array( 'نصب ایزوگام در تهران و کرج با تست آب | ضمانت ۱۰ ساله', 'اجرای ایزوگام و قیرگونی پشت‌بام، سرویس بهداشتی و استخر با اکیپ خودمان؛ بازدید رایگان، تست آب بعد از اجرا و ضمانت‌نامه‌ی کتبی ۱۰ ساله.' ),
		'asphalt-paving'             => array( 'آسفالت کاری در تهران و کرج | حیاط، کوچه و پارکینگ با ضمانت', 'اجرای آسفالت حیاط، کوچه، پارکینگ و محوطه با فینیشر و غلتک خودمان؛ زیرسازی، جدول‌گذاری و تراشه. بازدید رایگان و ضمانت کتبی. ۰۹۱۹۱۲۹۹۵۵۹' ),
		'asphalt-joint-sealing'      => array( 'درزگیری آسفالت با ماستیک گرم در تهران و کرج | ضمانت کتبی', 'درزگیری ترک‌های آسفالت خیابان، حیاط و پارکینگ با ماستیک گرم و قیر پلیمری توسط اکیپ خودمان. بازدید رایگان، ضمانت کتبی. تهران و کرج.' ),
		'excavation-and-grading'     => array( 'پیمانکار خاکبرداری و گودبرداری تهران و کرج | بازدید رایگان', 'خاکبرداری، گودبرداری و تسطیح با بیل مکانیکی، لودر و کمپرسی خودمان؛ حمل خاک به محل مجاز و قرارداد کتبی. برآورد رایگان. ۰۹۱۹۱۲۹۹۵۵۹' ),
		'demolition-scrap'           => array( 'تخریب ساختمان و خرید ضایعات آهن در تهران | بازدید رایگان', 'تخریب ساختمان کلنگی، حمل نخاله و خرید نقدی آهن‌آلات درب محل؛ ارزش ضایعات از هزینه‌ی تخریب کم می‌شود. بازدید و برآورد رایگان در تهران.' ),
		'machinery-rental'           => array( 'اجاره بیل مکانیکی، بابکت و غلتک با اپراتور در تهران و کرج', 'اجاره بیل مکانیکی، بابکت، لودر، گریدر، فینیشر و غلتک با اپراتور باتجربه؛ شیفتی و روزانه، همراه کمپرسی و پیکور. تهران و کرج. ۰۹۱۹۱۲۹۹۵۵۹' ),
		'curb-installation-guide'    => array( 'پیمانکار جدول‌گذاری، زیرسازی و آسفالت در تهران', 'اجرای جدول‌گذاری، زیرسازی و آسفالت محوطه و خیابان با ماشین‌آلات و اکیپ خودمان و ضمانت کتبی. مراحل، انواع جدول و قیمت. بازدید رایگان.' ),
		'isogam-installation-steps'  => array( 'مراحل اجرای ایزوگام پشت‌بام؛ ۱۱ گام اصولی + ضمانت ۱۰ ساله', '۱۱ مرحله‌ی اجرای اصولی ایزوگام پشت‌بام از شیب‌بندی تا تست: پرایمر، همپوشانی، فلاشینگ و اشتباهات رایج. اجرا با تست آب و ضمانت کتبی ۱۰ ساله در تهران.' ),
	);
}

function abm_seo_current_meta() {
	$map = abm_seo_meta_map();
	if ( is_front_page() ) {
		return $map['__front__'];
	}
	if ( is_singular() ) {
		$obj = get_queried_object();
		if ( $obj && isset( $obj->post_name ) && isset( $map[ $obj->post_name ] ) ) {
			return $map[ $obj->post_name ];
		}
	}
	return null;
}

$abm_title_cb = function ( $title ) {
	$m = abm_seo_current_meta();
	return $m ? $m[0] : $title;
};
$abm_desc_cb  = function ( $desc ) {
	$m = abm_seo_current_meta();
	return $m ? $m[1] : $desc;
};
add_filter( 'rank_math/frontend/title', $abm_title_cb, 99 );
add_filter( 'rank_math/frontend/description', $abm_desc_cb, 99 );
add_filter( 'rank_math/opengraph/facebook/og_title', $abm_title_cb, 99 );
add_filter( 'rank_math/opengraph/facebook/og_description', $abm_desc_cb, 99 );
add_filter( 'rank_math/opengraph/twitter/twitter_title', $abm_title_cb, 99 );
add_filter( 'rank_math/opengraph/twitter/twitter_description', $abm_desc_cb, 99 );

/* -------------------------------------------------------------------------
 * ۶. یک‌بار هنگام فعال‌سازی: مقاله‌ی «قیمت تخریب» به دسته‌ی «تخریب ساختمان»
 * ---------------------------------------------------------------------- */
register_activation_hook( __FILE__, function () {
	$post = get_page_by_path( 'demolition-cost-guide', OBJECT, 'post' );
	if ( ! $post ) {
		return;
	}
	$cat = get_term_by( 'name', 'تخریب ساختمان', 'category' );
	if ( $cat && ! is_wp_error( $cat ) ) {
		update_option( 'abm_seo_prev_cats_demolition_cost_guide', wp_get_post_categories( $post->ID ), false );
		wp_set_post_categories( $post->ID, array( (int) $cat->term_id ), false );
	}
} );

register_deactivation_hook( __FILE__, function () {
	$prev = get_option( 'abm_seo_prev_cats_demolition_cost_guide' );
	$post = get_page_by_path( 'demolition-cost-guide', OBJECT, 'post' );
	if ( $post && is_array( $prev ) && $prev ) {
		wp_set_post_categories( $post->ID, array_map( 'intval', $prev ), false );
	}
	delete_option( 'abm_seo_prev_cats_demolition_cost_guide' );
} );


/* -------------------------------------------------------------------------
 * ۷. پنج پست نمونه‌کار — صفحه‌ی «ابزارها ← Asfaltbama SEO»
 * با دکمه ساخته می‌شوند (پیش‌نویس)، و اگر خطایی باشد متن دقیق آن نمایش داده می‌شود.
 * ---------------------------------------------------------------------- */
function abm_seo_posts_data() {
	$file = plugin_dir_path( __FILE__ ) . 'assets/posts.json';
	if ( ! file_exists( $file ) ) {
		return array();
	}
	$items = json_decode( file_get_contents( $file ), true );
	return is_array( $items ) ? $items : array();
}

function abm_seo_find_post( $slug ) {
	$q = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	return $q ? $q[0] : null;
}

function abm_seo_find_attachment( $filename ) {
	global $wpdb;
	$id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC LIMIT 1",
			'%' . $wpdb->esc_like( $filename )
		)
	);
	return $id ? (int) $id : 0;
}

function abm_seo_create_posts() {
	$log = array();
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	foreach ( abm_seo_posts_data() as $it ) {
		$existing = abm_seo_find_post( $it['slug'] );
		if ( $existing ) {
			$log[] = array( 'ok', $it['h1'], 'از قبل وجود دارد (' . $existing->post_status . ')', $existing->ID );
			continue;
		}

		// تصویر: اول همان که قبلاً آپلود شده، وگرنه آپلود جدید
		$att_id = abm_seo_find_attachment( $it['image'] );
		if ( ! $att_id ) {
			$src = plugin_dir_path( __FILE__ ) . 'assets/' . $it['image'];
			$tmp = wp_tempnam( $it['image'] );
			if ( $tmp && @copy( $src, $tmp ) ) {
				$r = media_handle_sideload( array( 'name' => $it['image'], 'tmp_name' => $tmp ), 0, $it['alt'] );
				if ( is_wp_error( $r ) ) {
					@unlink( $tmp );
					$log[] = array( 'warn', $it['h1'], 'آپلود تصویر ناموفق: ' . $r->get_error_message(), 0 );
				} else {
					$att_id = (int) $r;
				}
			}
		}
		if ( $att_id ) {
			update_post_meta( $att_id, '_wp_attachment_image_alt', $it['alt'] );
		}
		$img_url = $att_id ? wp_get_attachment_url( $att_id ) : '';
		$html    = str_replace( '%%IMG_URL%%', esc_url( $img_url ), $it['html'] );
		if ( ! $img_url ) {
			$html = preg_replace( '#<figure.*?</figure>#s', '', $html, 1 );
		}

		$cat  = get_term_by( 'name', $it['category'], 'category' );
		$cats = ( $cat && ! is_wp_error( $cat ) ) ? array( (int) $cat->term_id ) : array();

		kses_remove_filters();
		$post_id = wp_insert_post(
			array(
				'post_title'    => $it['h1'],
				'post_name'     => $it['slug'],
				'post_content'  => "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->",
				'post_excerpt'  => $it['desc'],
				'post_status'   => 'draft',
				'post_type'     => 'post',
				'post_author'   => get_current_user_id(),
				'post_category' => $cats,
			),
			true
		);
		kses_init_filters();

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			$msg = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'شناسه‌ی صفر برگشت';
			global $wpdb;
			if ( $wpdb->last_error ) {
				$msg .= ' | DB: ' . $wpdb->last_error;
			}
			// تلاش دوم با محتوای ساده (بدون اسکریپت) — اگر مشکل از کد اسکیما باشد
			$plain   = preg_replace( '#<script.*?</script>#s', '', $html );
			$post_id = wp_insert_post(
				array(
					'post_title'   => $it['h1'],
					'post_name'    => $it['slug'],
					'post_content' => $plain,
					'post_status'  => 'draft',
					'post_type'    => 'post',
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				$log[] = array( 'err', $it['h1'], 'ساخت ناموفق: ' . $msg, 0 );
				continue;
			}
			$log[] = array( 'warn', $it['h1'], 'با محتوای ساده ساخته شد (خطای اول: ' . $msg . ')', $post_id );
		} else {
			$log[] = array( 'ok', $it['h1'], 'ساخته شد (پیش‌نویس)', $post_id );
		}

		if ( $att_id ) {
			set_post_thumbnail( $post_id, $att_id );
		}
		if ( $cats ) {
			wp_set_post_categories( $post_id, $cats, false );
		}
		update_post_meta( $post_id, 'rank_math_title', $it['seo_title'] );
		update_post_meta( $post_id, 'rank_math_description', $it['desc'] );
		update_post_meta( $post_id, 'rank_math_focus_keyword', $it['focus'] );
	}
	update_option( 'abm_seo_last_log', $log, false );
	return $log;
}

add_action( 'admin_menu', function () {
	add_management_page( 'Asfaltbama SEO', 'Asfaltbama SEO', 'manage_options', 'asfaltbama-seo', 'abm_seo_admin_page' );
} );

function abm_seo_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$log = null;
	if ( isset( $_POST['abm_create'] ) && check_admin_referer( 'abm_create_posts' ) ) {
		$log = abm_seo_create_posts();
	}
	$icons = array( 'ok' => '✅', 'warn' => '⚠️', 'err' => '❌' );
	echo '<div class="wrap" dir="rtl"><h1>Asfaltbama SEO</h1>';

	if ( $log ) {
		echo '<h2>نتیجه</h2><table class="widefat striped"><tbody>';
		foreach ( $log as $row ) {
			$link = $row[3] ? ' — <a href="' . esc_url( get_edit_post_link( $row[3] ) ) . '">ویرایش</a>' : '';
			echo '<tr><td>' . $icons[ $row[0] ] . '</td><td>' . esc_html( $row[1] ) . '</td><td>' . esc_html( $row[2] ) . $link . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	echo '<h2>وضعیت ۵ پست نمونه‌کار</h2><table class="widefat striped"><thead><tr><th>پست</th><th>وضعیت</th></tr></thead><tbody>';
	foreach ( abm_seo_posts_data() as $it ) {
		$p = abm_seo_find_post( $it['slug'] );
		echo '<tr><td>' . esc_html( $it['h1'] ) . '</td><td>' . ( $p ? '✅ ' . esc_html( $p->post_status ) . ' — <a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">ویرایش</a>' : '❌ وجود ندارد' ) . '</td></tr>';
	}
	echo '</tbody></table>';

	echo '<form method="post" style="margin-top:16px">';
	wp_nonce_field( 'abm_create_posts' );
	echo '<button class="button button-primary button-hero" name="abm_create" value="1">ساخت پست‌های ناموجود (پیش‌نویس)</button></form>';
	echo '<p>پست‌ها منتشر نمی‌شوند. قبل از انتشار جاهای [ ... ] را پر یا پاک کنید. اگر خطایی نمایش داده شد، از همین صفحه اسکرین‌شات بفرستید.</p></div>';
}

add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! current_user_can( 'manage_options' ) || ( $screen && 'tools_page_asfaltbama-seo' === $screen->id ) ) {
		return;
	}
	foreach ( abm_seo_posts_data() as $it ) {
		if ( ! abm_seo_find_post( $it['slug'] ) ) {
			echo '<div class="notice notice-warning"><p><strong>Asfaltbama SEO:</strong> پست‌های نمونه‌کار هنوز ساخته نشده‌اند. <a href="' . esc_url( admin_url( 'tools.php?page=asfaltbama-seo' ) ) . '">ابزارها ← Asfaltbama SEO</a></p></div>';
			return;
		}
	}
} );

/* -------------------------------------------------------------------------
 * ۸. llms.txt برای موتورهای پاسخ هوش مصنوعی (GEO / AEO)
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	if ( '/llms.txt' !== $path ) {
		return;
	}
	$h = home_url();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo "# آسفالت با ما (شرکت افق آپادانا پاسارگاد)\n\n";
	echo "> پیمانکار آسفالت، ایزوگام و قیرگونی، خاکبرداری و گودبرداری، تخریب ساختمان و خرید ضایعات آهن، و اجاره ماشین‌آلات راه‌سازی با اپراتور در تهران و کرج. ایزوگام و قیرگونی با تست آب و ضمانت‌نامه‌ی کتبی ۱۰ ساله. بازدید و برآورد رایگان. تلفن: 09191299559 و 021-77344068.\n\n";
	echo "## خدمات\n";
	echo "- [نصب ایزوگام و قیرگونی در تهران]($h/isogam-waterproofing/): تست آب و ضمانت ۱۰ ساله\n";
	echo "- [آسفالت کاری در تهران و کرج]($h/asphalt-paving/): حیاط، کوچه، پارکینگ، محوطه، زیرسازی و جدول‌گذاری\n";
	echo "- [خاکبرداری و گودبرداری]($h/excavation-and-grading/)\n";
	echo "- [درزگیری آسفالت با ماستیک گرم]($h/asphalt-joint-sealing/)\n";
	echo "- [تخریب ساختمان و خرید ضایعات آهن]($h/demolition-scrap/)\n";
	echo "- [اجاره بیل مکانیکی، بابکت، لودر و غلتک با اپراتور]($h/machinery-rental/)\n\n";
	echo "## قیمت‌ها (به‌روز ماهانه)\n";
	echo "- [قیمت ایزوگام با نصب]($h/isogam-price-guide/)\n- [قیمت قیرگونی]($h/bitumen-roofing-price/)\n- [قیمت هر تن آسفالت]($h/asphalt-price-per-ton/)\n- [قیمت خاکبرداری]($h/excavation-cost-guide/)\n- [قیمت تخریب ساختمان]($h/demolition-cost-guide/)\n- [قیمت ضایعات آهن]($h/scrap-iron-selling-guide/)\n- [قیمت قیر]($h/bitumen-price/)\n\n";
	echo "## تماس\n- [تماس و استعلام]($h/contact-us/)\n- [درباره ما]($h/about-us/)\n- [مناطق تحت پوشش]($h/service-areas/)\n";
	exit;
}, 0 );

/* -------------------------------------------------------------------------
 * ۹. کارت‌های مقاله
 *   الف) «ادامه مطلب» داخل تگ H2 بود ← به <p> تبدیل می‌شود (۶ تیتر اضافه در صفحه‌ی اصلی)
 *   ب) اسکرول افقی اسلایدر ← overflow-x: clip
 * ---------------------------------------------------------------------- */
add_action( 'wp_head', function () {
	echo "<style id=\"abm-seo-fixes-overflow\">html,body{overflow-x:clip}</style>\n";
}, 99 );

function abm_seo_price_pages() {
	return array( 'isogam-price-guide', 'isogam-roll-price', 'isogam-brands-price', 'bitumen-roofing-price', 'bitumen-price', 'buy-drum-bitumen', 'asphalt-price-per-ton', 'asphalt-price-per-cm', 'excavation-cost-guide', 'deep-excavation-price', 'manual-excavation', 'demolition-cost-guide', 'construction-debris-removal', 'scrap-iron-selling-guide', 'washed-sand-price', 'cement-type2-price', 'shoring-price', 'cold-asphalt-bag', 'crack-sealing-cost' );
}

/* تاریخ قیمت‌ها (افزایشی، چیزی حذف نمی‌شود):
 * «… ۲۶ مهر ۱۴۰۵» ← «… ۲۶ مهر ۱۴۰۵ · بازبینی ۱۳ آذر ۱۴۰۵» */
function abm_seo_review_label() {
	return 'بازبینی ۱۳ آذر ۱۴۰۵';
}

function abm_seo_is_price_page() {
	$obj = get_queried_object();
	return is_singular() && $obj && ! empty( $obj->post_name ) && in_array( $obj->post_name, abm_seo_price_pages(), true );
}

function abm_seo_update_price_dates( $html ) {
	if ( ! abm_seo_is_price_page() || false !== strpos( $html, abm_seo_review_label() . '</span>' ) ) {
		return $html;
	}
	$lead = '((?:به[\x{200C} ]?روز(?:[\x{200C} ]?رسانی)?|اعلام[\x{200C} ]?شده\s+در)[^۰-۹0-9<]{0,8}[۰-۹0-9]{1,2}\s+(?:شهریور|مهر|آبان)(?:\s+۱۴۰۵)?)';
	$pos = stripos( $html, '<body' );
	if ( false === $pos ) {
		return $html;
	}
	$head = substr( $html, 0, $pos );
	$body = substr( $html, $pos );
	$out  = preg_replace( '/' . $lead . '(?!\s*·\s*بازبینی)/u', '$1 · <span class="abm-review-date">' . abm_seo_review_label() . '</span>', $body );
	return ( null === $out ) ? $html : $head . $out;
}

/* عنوان و توضیحات صفحات قیمت: متن فعلی Rank Math حفظ می‌شود و «آذر» اضافه می‌شود */
add_filter( 'rank_math/frontend/title', function ( $t ) {
	if ( ! abm_seo_is_price_page() || false !== strpos( $t, 'آذر' ) ) {
		return $t;
	}
	// فقط تاریخ قدیمی انتهای عنوان («| به‌روز ۱۶ مهر») برداشته می‌شود؛ بقیه‌ی متن عنوان دست نمی‌خورد
	$n = preg_replace( '/\s*\|\s*به[\x{200C} ]?روز\s+[۰-۹]{1,2}\s+(?:شهریور|مهر|آبان)\s*$/u', '', $t );
	$n = ( null === $n ) ? $t : $n;
	$n = ( false !== strpos( $n, '۱۴۰۵' ) ) ? preg_replace( '/۱۴۰۵/u', 'آذر ۱۴۰۵', $n, 1 ) : $n . ' | آذر ۱۴۰۵';
	return $n ? $n : $t;
}, 100 );

$abm_price_desc = function ( $d ) {
	if ( ! abm_seo_is_price_page() || false !== strpos( $d, 'بازبینی' ) ) {
		return $d;
	}
	$n = preg_replace( '/\(به[\x{200C} ]?روز\s+([۰-۹]{1,2}\s+(?:مهر|آبان))\)/u', '(به‌روز $1، ' . abm_seo_review_label() . ')', $d, 1, $c );
	if ( ! $c ) {
		$n = $d . ' (' . abm_seo_review_label() . ')';
	}
	return $n ? $n : $d;
};
add_filter( 'rank_math/frontend/description', $abm_price_desc, 100 );
add_filter( 'rank_math/opengraph/facebook/og_description', $abm_price_desc, 100 );

function abm_seo_fix_html( $html ) {
	$html = abm_seo_update_price_dates( $html );
	if ( function_exists( 'abm_seo_insert_main_photos' ) ) {
		$html = abm_seo_insert_main_photos( $html );
	}
	if ( false === strpos( $html, 'مطلب' ) ) {
		return $html;
	}
	$new = preg_replace(
		'#<h([1-6])(\s[^>]*)?>(\s*<a\s[^>]*>\s*ادامه[\s\x{200C}ی]*مطلب.*?</a>\s*)</h\1>#us',
		'<p$2>$3</p>',
		$html
	);
	return ( null === $new ) ? $html : $new;
}

add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['preview'] ) ) {
		return;
	}
	ob_start( 'abm_seo_fix_html' );
}, 99 );

/* -------------------------------------------------------------------------
 * ۱۰. تگ اسکیمای صفحه‌ی اصلی (در head؛ قالب صفحه‌ی اصلی wp_footer را اجرا نمی‌کند): آدرس، ساعت کاری و فهرست خدمات
 * به همان هویت Rank Math (#organization) اضافه می‌شود، نه هویت جدید.
 * ---------------------------------------------------------------------- */
function abm_seo_org_schema() {
	$h   = home_url();
	$svc = array(
		array( 'نصب ایزوگام و قیرگونی', '/isogam-waterproofing/', 'نصب ایزوگام و قیرگونی پشت‌بام، سرویس بهداشتی و استخر با تست آب بعد از اجرا و ضمانت‌نامه‌ی کتبی ۱۰ ساله.' ),
		array( 'آسفالت کاری', '/asphalt-paving/', 'اجرای آسفالت حیاط، کوچه، پارکینگ و محوطه با فینیشر و غلتک، همراه زیرسازی، جدول‌گذاری و تراشه.' ),
		array( 'خاکبرداری و گودبرداری', '/excavation-and-grading/', 'خاکبرداری، گودبرداری و تسطیح با بیل مکانیکی، لودر و کمپرسی و حمل خاک به محل مجاز.' ),
		array( 'درزگیری آسفالت با ماستیک گرم', '/asphalt-joint-sealing/', 'درزگیری ترک‌های آسفالت با ماستیک گرم و قیر پلیمری.' ),
		array( 'تخریب ساختمان و خرید ضایعات آهن', '/demolition-scrap/', 'تخریب ساختمان کلنگی، حمل نخاله و خرید آهن‌آلات تخریب درب محل.' ),
		array( 'اجاره ماشین‌آلات راه‌سازی با اپراتور', '/machinery-rental/', 'اجاره بیل مکانیکی، بابکت، لودر، گریدر، فینیشر و غلتک با اپراتور، شیفتی و روزانه.' ),
	);
	$items = array();
	foreach ( $svc as $s ) {
		$items[] = array(
			'@type'       => 'Offer',
			'itemOffered' => array(
				'@type'       => 'Service',
				'name'        => $s[0],
				'url'         => $h . $s[1],
				'description' => $s[2],
				'areaServed'  => array( array( '@type' => 'City', 'name' => 'تهران' ), array( '@type' => 'City', 'name' => 'کرج' ) ),
				'provider'    => array( '@id' => $h . '/#organization' ),
			),
		);
	}
	return array(
		'@context'                  => 'https://schema.org',
		'@type'                     => array( 'GeneralContractor', 'Organization' ),
		'@id'                       => $h . '/#organization',
		'name'                      => 'آسفالت با ما',
		'alternateName'             => array( 'شرکت افق آپادانا پاسارگاد', 'Asfaltbama' ),
		'url'                       => $h . '/',
		'telephone'                 => array( '+982177344068', '+989191299559' ),
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'تهرانپارس، وفادار شرقی',
			'addressLocality' => 'تهران',
			'addressRegion'   => 'استان تهران',
			'addressCountry'  => 'IR',
		),
		'geo'                       => array( '@type' => 'GeoCoordinates', 'latitude' => 35.7325, 'longitude' => 51.5361 ),
		'openingHoursSpecification' => array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
			'opens'     => '07:00',
			'closes'    => '21:00',
		),
		'hasOfferCatalog'           => array(
			'@type'           => 'OfferCatalog',
			'name'            => 'خدمات آسفالت با ما',
			'itemListElement' => $items,
		),
	);
}

add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	echo "\n<script type=\"application/ld+json\" id=\"abm-org-schema\">" . wp_json_encode( abm_seo_org_schema(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}, 99 );

/* -------------------------------------------------------------------------
 * ۱۱. یک بار: حذف کاراکتر نامرئی از نامک برچسب‌ها (مثل «⁠زیرسازی-صنعتی⁠»)
 * ---------------------------------------------------------------------- */
add_action( 'admin_init', function () {
	if ( get_option( 'abm_seo_tag_slugs_fixed' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => array( 'post_tag', 'category' ), 'hide_empty' => false ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$dec   = rawurldecode( $t->slug );
			$clean = str_replace( array( "\u{2060}", "\u{200B}", "\u{FEFF}" ), '', $dec );
			if ( $clean !== $dec && '' !== $clean ) {
				wp_update_term( $t->term_id, $t->taxonomy, array( 'slug' => sanitize_title( $clean ) ) );
			}
		}
	}
	update_option( 'abm_seo_tag_slugs_fixed', 1, false );
} );

/* -------------------------------------------------------------------------
 * ۱۲. مرحله‌ی ۱ مسیر سطر یک — «پاسخ کوتاه» برای جایگاه صفر (Featured Snippet)
 * فقط برای صفحاتی که پاسخ کوتاه نداشتند. اعداد از جدول قیمت خود صفحه.
 * ---------------------------------------------------------------------- */
function abm_seo_short_answers() {
	return array(
		'demolition-cost-guide'   => 'قیمت تخریب ساختمان آجری (کلنگی) در آسفالت با ما هر متر مربع زیربنا ۶۰۰ هزار تا ۱٫۰۵ میلیون تومان، اسکلت بتنی ۹۰۰ هزار تا ۱٫۵ میلیون و اسکلت فلزی ۷۸۰ هزار تا ۱٫۳ میلیون تومان است؛ تخریب بتن با پیکور هر متر مکعب ۵۰۰ تا ۷۵۰ هزار تومان (به‌روز ۹ مهر ۱۴۰۵). ارزش آهن‌آلات حاصل از تخریب از این هزینه کم می‌شود و برآورد دقیق پس از بازدید رایگان مشخص می‌شود.',
		'curb-installation-guide' => 'آسفالت با ما پیمانکار جدول‌گذاری، زیرسازی و آسفالت در تهران و کرج است و هر سه مرحله را با یک قرارداد و با اکیپ و ماشین‌آلات خودش انجام می‌دهد: ۱) نصب جدول روی بتن مگر با بتن پشت‌بند و تراز با شیب آسفالت، ۲) زیرسازی و کوبیدن بستر، ۳) پخش آسفالت با فینیشر و کوبش با غلتک. بازدید و برآورد رایگان: ۰۹۱۹۱۲۹۹۵۵۹.',
	);
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$post = get_post();
	$map  = abm_seo_short_answers();
	if ( ! $post || ! isset( $map[ $post->post_name ] ) || false !== strpos( $content, 'abm-short-answer' ) || false !== strpos( $content, 'پاسخ کوتاه' ) ) {
		return $content;
	}
	$box = '<div class="abm-short-answer" style="background:#0f172a;color:#e2e8f0;border-radius:16px;padding:18px 22px;margin:0 0 24px;line-height:2">'
		. '<p style="margin:0;color:#f7941d;font-weight:800;font-size:18px">پاسخ کوتاه</p>'
		. '<p style="margin:6px 0 0">' . esc_html( $map[ $post->post_name ] ) . '</p></div>';
	return $box . "\n" . $content;
}, 5 );

/* -------------------------------------------------------------------------
 * ۱۳. ویدیوهای پروژه + اسکیمای VideoObject
 * وقتی فایل ویدیو (و کاورش) با همین نام در کتابخانه‌ی رسانه آپلود شود،
 * خودکار در صفحات مربوط، قبل از اولین تیتر H2، نمایش داده می‌شود.
 * ---------------------------------------------------------------------- */
function abm_seo_videos() {
	return array(
		'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4' => array( 'جداسازی میلگرد و ضایعات آهن در تخریب محوطه‌ی برج میلاد', 'اکیپ آسفالت با ما در پروژه‌ی تخریب محوطه‌ی برج میلاد تهران، میلگردها و آهن‌آلات را از نخاله‌ی بتنی جدا می‌کند تا ضایعات آهن تفکیک‌شده با باسکول توزین و خریداری شود؛ بیل مکانیکی هیوندای 220LC-9S.', 'PT27S' ),
		'takhrib-bargiri-nakhale-bil-mechaniki-asfaltbama.mp4' => array( 'بارگیری ضایعات آهن و نخاله با بیل مکانیکی در محوطه‌ی برج میلاد', 'بارگیری میلگرد و آهن‌آلات تخریب با بیل مکانیکی هیوندای در کامیون کمپرسی برای توزین و خرید ضایعات و حمل نخاله به محل تخلیه‌ی مجاز؛ پروژه‌ی تخریب محوطه‌ی برج میلاد تهران توسط آسفالت با ما.', 'PT1M20S' ),
		'nakhale-takhrib-mohavate-tehran-asfaltbama.mp4' => array( 'تخریب کف‌سازی محوطه‌ی برج میلاد تهران', 'نخاله‌ی بتنی حاصل از تخریب کف‌سازی محوطه‌ی برج میلاد تهران توسط اکیپ آسفالت با ما، پیش از جداسازی آهن‌آلات و حمل نخاله.', 'PT17S' ),
		'izogam-va-rang-saghf-shirvani-sherkat-asfaltbama.mp4' => array( 'ایزوگام و رنگ‌آمیزی سقف شیروانی شرکت', 'اکیپ آسفالت با ما سقف شیروانی ساختمان یک شرکت را ایزوگام کرده و سپس با رنگ زرد مخصوص روی ایزوگام رنگ‌آمیزی می‌کند تا ایزوگام در برابر آفتاب و آب محافظت شود و عمر عایق بیشتر شود؛ درزها با قیر بسته شده‌اند.', 'PT1M54S' ),
		'darzgiri-asfalt-mastic-garm-asfaltbama.mp4' => array( 'درزگیری ترک آسفالت بزرگراه با ماستیک گرم', 'اجرای درزگیری ترک‌های آسفالت بزرگراه با دستگاه ماستیک گرم (قیر پلیمری) توسط اکیپ آسفالت با ما: تمیزکاری ترک با دمنده و تزریق ماستیک گرم.', 'PT26S' ),
	);
}

function abm_seo_video_map() {
	return array(
		'kharid-zayeat-ahan-tehran'    => array( 'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4', 'takhrib-bargiri-nakhale-bil-mechaniki-asfaltbama.mp4' ),
		'scrap-iron-selling-guide'     => array( 'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4' ),
		'iron-types-scrap'             => array( 'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4' ),
		'construction-debris-removal'  => array( 'takhrib-bargiri-nakhale-bil-mechaniki-asfaltbama.mp4' ),
		'haml-nakhale-sakhtemani-tehran' => array( 'takhrib-bargiri-nakhale-bil-mechaniki-asfaltbama.mp4' ),
		'demolition-cost-guide'        => array( 'nakhale-takhrib-mohavate-tehran-asfaltbama.mp4' ),
		'demolition-and-excavation'    => array( 'nakhale-takhrib-mohavate-tehran-asfaltbama.mp4', 'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4' ),
		'takhrib-mohavate-bil-mechaniki' => array( 'nakhale-takhrib-mohavate-tehran-asfaltbama.mp4', 'jodasazi-milgerd-zayeat-ahan-takhrib-asfaltbama.mp4' ),
		'crack-sealing-cost'           => array( 'darzgiri-asfalt-mastic-garm-asfaltbama.mp4' ),
		'asphalt-crack-sealing-guide'  => array( 'darzgiri-asfalt-mastic-garm-asfaltbama.mp4' ),
		'darzgiri-asphalt-bozorgrah-mastic-garm' => array( 'darzgiri-asfalt-mastic-garm-asfaltbama.mp4' ),
		'isogam-installation-steps'    => array( 'izogam-va-rang-saghf-shirvani-sherkat-asfaltbama.mp4' ),
		'isogam-price-guide'           => array( 'izogam-va-rang-saghf-shirvani-sherkat-asfaltbama.mp4' ),
	);
}

function abm_seo_video_html( $slug ) {
	$map = abm_seo_video_map();
	if ( empty( $map[ $slug ] ) ) {
		return '';
	}
	$all   = abm_seo_videos();
	$items = '';
	foreach ( $map[ $slug ] as $file ) {
		$vid = abm_seo_find_attachment( $file );
		if ( ! $vid || ! isset( $all[ $file ] ) ) {
			continue;
		}
		list( $name, $desc, $dur ) = $all[ $file ];
		$src    = wp_get_attachment_url( $vid );
		$pid    = abm_seo_find_attachment( str_replace( '.mp4', '-poster.webp', $file ) );
		$poster = $pid ? wp_get_attachment_url( $pid ) : '';
		$date   = get_post_time( 'c', true, $vid );
		$ld     = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'VideoObject',
			'name'         => $name,
			'description'  => $desc,
			'contentUrl'   => $src,
			'uploadDate'   => $date,
			'duration'     => $dur,
			'inLanguage'   => 'fa-IR',
			'publisher'    => array( '@id' => home_url( '/#organization' ) ),
		);
		if ( $poster ) {
			$ld['thumbnailUrl'] = $poster;
		}
		$items .= '<figure class="abm-video" style="margin:0 0 18px;text-align:center">'
			. '<video controls preload="metadata" playsinline width="720" height="1280"' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . ' style="width:100%;max-width:400px;height:auto;border-radius:14px;background:#0f172a">'
			. '<source src="' . esc_url( $src ) . '" type="video/mp4"></video>'
			. '<figcaption style="font-size:14px;color:#64748b;margin-top:6px">' . esc_html( $name ) . '</figcaption></figure>'
			. '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
	}
	if ( ! $items ) {
		return '';
	}
	return '<section class="abm-video-section" style="margin:24px 0"><h2>ویدیوی پروژه</h2>' . $items . '</section>';
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || false !== strpos( $content, 'abm-video-section' ) ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post ) {
		return $content;
	}
	$html = abm_seo_video_html( $post->post_name );
	if ( ! $html ) {
		return $content;
	}
	$pos = strpos( $content, '<h2' );
	return ( false === $pos ) ? $content . $html : substr( $content, 0, $pos ) . $html . substr( $content, $pos );
}, 25 );

/* -------------------------------------------------------------------------
 * ۱۴. نام پروژه در پیش‌نویس «تخریب محوطه» (فقط اگر هنوز پیش‌نویس است، یک بار)
 * ---------------------------------------------------------------------- */
add_action( 'admin_init', function () {
	if ( get_option( 'abm_seo_milad_applied' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$p = abm_seo_find_post( 'takhrib-mohavate-bil-mechaniki' );
	if ( ! $p ) {
		return;
	}
	if ( 'draft' === $p->post_status ) {
		$content = str_replace(
			array( '[محل پروژه]', 'در این پروژه، اکیپ آسفالت با ما کف‌سازی یک محوطه را' ),
			array( 'محوطه‌ی برج میلاد، تهران', 'در پروژه‌ی محوطه‌ی برج میلاد تهران، اکیپ آسفالت با ما کف‌سازی محوطه را' ),
			$p->post_content
		);
		kses_remove_filters();
		wp_update_post(
			array(
				'ID'           => $p->ID,
				'post_title'   => 'تخریب محوطه‌ی برج میلاد با بیل مکانیکی؛ گزارش پروژه',
				'post_content' => $content,
			)
		);
		kses_init_filters();
		update_post_meta( $p->ID, 'rank_math_title', 'تخریب محوطه‌ی برج میلاد با بیل مکانیکی | آسفالت با ما' );
		update_post_meta( $p->ID, 'rank_math_description', 'گزارش تصویری تخریب کف‌سازی بتنی محوطه‌ی برج میلاد تهران با بیل مکانیکی هیوندای: حفظ المان‌ها، جداسازی و خرید آهن‌آلات و حمل نخاله. تخریب و خاکبرداری در تهران.' );
		update_post_meta( $p->ID, 'rank_math_focus_keyword', 'تخریب محوطه' );
		$thumb = get_post_thumbnail_id( $p->ID );
		if ( $thumb ) {
			update_post_meta( $thumb, '_wp_attachment_image_alt', 'تخریب کف‌سازی بتنی محوطه‌ی برج میلاد تهران با بیل مکانیکی هیوندای' );
		}
	}
	update_option( 'abm_seo_milad_applied', 1, false );
} );

/* -------------------------------------------------------------------------
 * ۱۵. عیب‌یابی اتصال API (رمز برنامه): دلیل دقیق رد شدن ورود را ثبت می‌کند.
 * فقط نام کاربری و کد خطا ثبت می‌شود؛ رمز هرگز ذخیره یا نمایش داده نمی‌شود.
 * ---------------------------------------------------------------------- */
function abm_seo_auth_snapshot() {
	$hdr = isset( $_SERVER['HTTP_AUTHORIZATION'] ) || isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] );
	return array(
		'time'          => current_time( 'mysql' ),
		'header'        => $hdr ? 'yes' : 'no',
		'php_auth_user' => isset( $_SERVER['PHP_AUTH_USER'] ) ? sanitize_user( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) ) : '',
		'scheme'        => $hdr ? strtok( (string) ( $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ), ' ' ) : '',
		'is_ssl'        => is_ssl() ? 'yes' : 'no',
		'ap_available'  => ( function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available() ) ? 'yes' : 'no',
	);
}
add_action( 'application_password_failed', function ( $error ) {
	$s           = abm_seo_auth_snapshot();
	$s['result'] = 'failed: ' . ( is_wp_error( $error ) ? $error->get_error_code() . ' — ' . wp_strip_all_tags( $error->get_error_message() ) : 'unknown' );
	update_option( 'abm_seo_auth_last', $s, false );
} );
add_action( 'application_password_did_authenticate', function ( $user ) {
	$s           = abm_seo_auth_snapshot();
	$s['result'] = 'success: user #' . ( $user ? $user->ID : '?' );
	update_option( 'abm_seo_auth_last', $s, false );
} );
add_filter( 'rest_authentication_errors', function ( $result ) {
	if ( ! get_current_user_id() && ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) || isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) || isset( $_SERVER['PHP_AUTH_USER'] ) ) ) {
		$last = get_option( 'abm_seo_auth_last' );
		if ( ! is_array( $last ) || strtotime( $last['time'] ) < time() - 5 ) {
			$s           = abm_seo_auth_snapshot();
			$s['result'] = 'not attempted: header reached WordPress but no application-password check ran';
			update_option( 'abm_seo_auth_last', $s, false );
		}
	}
	return $result;
}, 1 );
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_asfaltbama-seo' !== $screen->id ) {
		return;
	}
	$s = get_option( 'abm_seo_auth_last' );
	echo '<div class="notice notice-info"><p><strong>عیب‌یابی اتصال API:</strong> ';
	if ( ! is_array( $s ) ) {
		echo 'هنوز درخواستی ثبت نشده.';
	} else {
		echo esc_html( sprintf( 'زمان: %s | هدر ورود رسید: %s | نوع: %s | نام کاربری دریافت‌شده: %s | HTTPS: %s | رمز برنامه فعال: %s | نتیجه: %s', $s['time'], $s['header'], $s['scheme'], $s['php_auth_user'], $s['is_ssl'], $s['ap_available'], $s['result'] ) );
	}
	echo '</p></div>';
} );

/* -------------------------------------------------------------------------
 * ۱۶. عکس‌های پروژه برای Google Images (با لوگوی آسفالت با ما)
 * فایل‌های WebP را با همین نام در «رسانه» آپلود کنید. افزونه خودکار:
 *  - متن جایگزین، عنوان، توضیح و کپشن هر عکس را یک بار تنظیم می‌کند؛
 *  - عکس‌ها را در مقاله‌ی مرتبط (قبل از دومین تیتر H2) با اسکیمای ImageObject نشان می‌دهد؛
 *  - شورت‌کد [abm_gallery] را برای صفحه‌ی «گالری پروژه‌ها» فراهم می‌کند.
 * ---------------------------------------------------------------------- */
function abm_seo_images() {
	return array(
		'ejraye-izogam-foildar-posht-bam-sakhteman-nosaz-asfaltbama.webp' => array( 'post' => 'isogam-price-guide', 'title' => 'اجرای ایزوگام فویل‌دار روی پشت‌بام ساختمان نوساز', 'alt' => 'اجرای ایزوگام فویل‌دار روی پشت‌بام ساختمان نوساز با هم‌پوشانی و درزگیری قیری – آسفالت با ما', 'caption' => 'ایزوگام فویل‌دار پشت‌بام ساختمان نوساز؛ هم‌پوشانی‌ها و درزها با مشعل حرارت داده شده‌اند. اجرا: آسفالت با ما، ضمانت ۱۰ ساله.' ),
		'izogam-posht-bam-va-jan-panah-apartman-tehran-asfaltbama.webp' => array( 'post' => 'isogam-installation-steps', 'title' => 'ایزوگام پشت‌بام و جان‌پناه آپارتمان در تهران', 'alt' => 'ایزوگام کف پشت‌بام و دیوار جان‌پناه آپارتمان در تهران با برگشت ایزوگام روی دیوار – آسفالت با ما', 'caption' => 'برگشت ایزوگام روی دیوار جان‌پناه تا ارتفاع کامل؛ مهم‌ترین جزئیات برای جلوگیری از نشت آب در گوشه‌ها.' ),
		'izogam-kaf-va-divar-posht-bam-tehran-asfaltbama.webp' => array( 'post' => 'isogam-price-guide', 'title' => 'ایزوگام کف و دیوار پشت‌بام در تهران', 'alt' => 'عایق‌کاری کامل کف و دیوارهای پشت‌بام با ایزوگام فویل‌دار و درزگیری قیر – آسفالت با ما', 'caption' => 'پشت‌بام آپارتمان در تهران پس از اجرای ایزوگام؛ کف، جان‌پناه و پایه‌ی کولرها عایق شده‌اند.' ),
		'izogam-posht-bam-villa-asfaltbama.webp' => array( 'post' => 'roof-leak-after-isogam', 'title' => 'ایزوگام پشت‌بام ویلا', 'alt' => 'ایزوگام پشت‌بام ویلا با درزهای قیرمالی‌شده و عایق‌کاری دور دودکش – آسفالت با ما', 'caption' => 'عایق‌کاری دور دودکش و لوله‌ها نقطه‌ی اصلی نشتی بعد از ایزوگام است؛ در این پروژه با برش و برگشت ایزوگام بسته شده است.' ),
		'izogam-posht-bam-mojtama-maskouni-zemanat-10-sale-asfaltbama.webp' => array( 'post' => 'asphalt-isogam-warranty-guide', 'title' => 'ایزوگام پشت‌بام مجتمع مسکونی با ضمانت ۱۰ ساله', 'alt' => 'پشت‌بام مجتمع مسکونی پس از اجرای ایزوگام با ضمانت ۱۰ ساله و تست آب – آسفالت با ما', 'caption' => 'پس از اجرا، پشت‌بام تست آب می‌شود و ضمانت‌نامه‌ی ۱۰ ساله‌ی کتبی تحویل می‌گیرد.' ),
		'ghirgooni-sagf-shibdar-asfaltbama.webp' => array( 'post' => 'bitumen-roofing-price', 'title' => 'قیرگونی سقف شیب‌دار', 'alt' => 'اجرای قیرگونی سقف شیب‌دار با قیر داغ و گونی کنفی – آسفالت با ما', 'caption' => 'قیرگونی سقف شیب‌دار؛ لایه‌ی قیر داغ، گونی و قیر رویه به‌صورت یکپارچه اجرا شده است.' ),
		'ghir-satli-ghirgooni-va-izogam-asfaltbama.webp' => array( 'post' => 'buy-drum-bitumen', 'title' => 'قیر سطلی برای قیرگونی و ایزوگام', 'alt' => 'سطل‌های قیر آماده برای قیرگونی و زیرسازی ایزوگام در انبار – آسفالت با ما', 'caption' => 'قیر سطلی مصرفی در پروژه‌های قیرگونی و پرایمر زیر ایزوگام.' ),
		'rol-izogam-pashm-shishe-iran-la4-asfaltbama.webp' => array( 'post' => 'isogam-brands-price', 'title' => 'رول ایزوگام پشم شیشه ایران LA4', 'alt' => 'رول ایزوگام پشم شیشه ایران مدل LA4 مناطق معتدل نوع H – آسفالت با ما', 'caption' => 'ایزوگام پشم شیشه ایران LA4 (ویژه مناطق معتدل، نوع H) با برچسب استاندارد؛ برند و مدل را قبل از اجرا روی رول ببینید.' ),
		'ghirgooni-posht-bam-sakhteman-asfaltbama.webp' => array( 'post' => 'bitumen-roofing-price', 'title' => 'قیرگونی پشت‌بام ساختمان', 'alt' => 'قیرگونی پشت‌بام ساختمان و عایق‌کاری پایه‌ی لوله‌ها – آسفالت با ما', 'caption' => 'قیرگونی پشت‌بام بزرگ؛ پایه‌ی لوله‌ها و تأسیسات جداگانه عایق شده‌اند.' ),
		'anbar-rol-izogam-omid-gostar-delijan-asfaltbama.webp' => array( 'post' => 'isogam-roll-price', 'title' => 'انبار رول ایزوگام امیدگستر دلیجان', 'alt' => 'انبار رول‌های ایزوگام امیدگستر دلیجان آماده‌ی ارسال به پروژه – آسفالت با ما', 'caption' => 'موجودی رول ایزوگام امیدگستر دلیجان در انبار؛ رول‌ها ایستاده و دور از آفتاب نگهداری می‌شوند.' ),
		'rol-izogam-foildar-pashm-shishe-iran-asfaltbama.webp' => array( 'post' => 'isogam-roll-price', 'title' => 'رول ایزوگام فویل‌دار پشم شیشه ایران', 'alt' => 'برچسب رول ایزوگام فویل‌دار پشم شیشه ایران با مشخصات ضخامت و وزن – آسفالت با ما', 'caption' => 'روی برچسب رول، ضخامت، وزن و شماره‌ی استاندارد درج شده است؛ قبل از خرید بررسی کنید.' ),
		'rol-izogam-pashm-shishe-dar-anbar-asfaltbama.webp' => array( 'post' => 'isogam-brands-price', 'title' => 'رول‌های ایزوگام پشم شیشه در انبار', 'alt' => 'ردیف رول‌های ایزوگام پشم شیشه ایران در انبار آسفالت با ما', 'caption' => 'رول‌های ایزوگام پشم شیشه ایران آماده‌ی اجرا.' ),
		'gooni-kanafi-ghirgooni-asfaltbama.webp' => array( 'post' => 'bitumen-roofing-price', 'title' => 'گونی کنفی مخصوص قیرگونی', 'alt' => 'گونی کنفی (چتایی) مخصوص قیرگونی پشت‌بام و سرویس بهداشتی – آسفالت با ما', 'caption' => 'گونی کنفی سالم و بدون پارگی؛ مصالح اصلی قیرگونی در کنار قیر.' ),
		'asfalt-garm-jadid-mohavate-maghaze-asfaltbama.webp' => array( 'post' => 'asphalt-price-per-cm', 'title' => 'آسفالت گرم جدید محوطه‌ی جلوی مغازه', 'alt' => 'آسفالت گرم تازه‌اجراشده در محوطه‌ی جلوی مغازه با درز اتصال صاف به آسفالت قدیم – آسفالت با ما', 'caption' => 'اتصال آسفالت جدید به قدیم با برش لبه و قیرپاشی؛ درز صاف و بدون پله.' ),
		'asfalt-koocheh-va-vorodi-parking-tehran-asfaltbama.webp' => array( 'post' => 'asphalt-price-per-cm', 'title' => 'آسفالت کوچه و ورودی پارکینگ در تهران', 'alt' => 'آسفالت کردن کوچه و ورودی پارکینگ ساختمان در تهران – آسفالت با ما', 'caption' => 'آسفالت کوچه و ورودی پارکینگ؛ دور دریچه و درخت با دست پرداخت شده است.' ),
		'izogam-sagf-anbar-va-kargah-asfaltbama.webp' => array( 'post' => 'isogam-installation-steps', 'title' => 'ایزوگام سقف انبار و کارگاه', 'alt' => 'ایزوگام فویل‌دار سقف انبار و کارگاه با برگشت روی دیوار – آسفالت با ما', 'caption' => 'ایزوگام سقف انبار؛ ردیف‌ها عمود بر شیب و برگشت کامل روی دیوار کناری.' ),
		'takhlie-asfalt-garm-kamion-komperesi-asfaltbama.webp' => array( 'post' => 'asphalt-price-per-ton', 'title' => 'تخلیه‌ی آسفالت گرم از کامیون کمپرسی', 'alt' => 'تخلیه‌ی آسفالت گرم از کامیون کمپرسی در محل پروژه برای پخش و غلتک‌زنی – آسفالت با ما', 'caption' => 'آسفالت گرم با کامیون کمپرسی به محل پروژه می‌رسد و بلافاصله پخش و غلتک‌زنی می‌شود؛ قیمت آسفالت تُنی شامل حمل تا محل است یا جدا حساب می‌شود، قبل از قرارداد بپرسید.' ),
		'ghaltak-zani-asfalt-garm-asfaltbama.webp' => array( 'post' => 'asphalt-price-per-ton', 'title' => 'غلتک‌زنی آسفالت گرم', 'alt' => 'غلتک‌زنی آسفالت گرم تازه برای تراکم کامل لایه – آسفالت با ما', 'caption' => 'غلتک‌زنی بلافاصله بعد از پخش، تراکم و عمر آسفالت را تعیین می‌کند.' ),
	);
}

function abm_seo_image_ld( $id, $m ) {
	return array(
		'@context'        => 'https://schema.org',
		'@type'           => 'ImageObject',
		'contentUrl'      => wp_get_attachment_url( $id ),
		'name'            => $m['title'],
		'caption'         => $m['caption'],
		'description'     => $m['alt'],
		'inLanguage'      => 'fa-IR',
		'creator'         => array( '@type' => 'Organization', 'name' => 'آسفالت با ما', '@id' => home_url( '/#organization' ) ),
		'creditText'      => 'آسفالت با ما – asfaltbama.com',
		'copyrightNotice' => '© آسفالت با ما – asfaltbama.com',
		'copyrightHolder' => array( '@id' => home_url( '/#organization' ) ),
		'acquireLicensePage' => home_url( '/contact/' ),
	);
}

function abm_seo_image_figure( $file, $m, $with_link = false ) {
	$id = abm_seo_find_attachment( $file );
	if ( ! $id ) {
		return '';
	}
	$img = wp_get_attachment_image( $id, 'large', false, array( 'alt' => $m['alt'], 'title' => $m['title'], 'loading' => 'lazy', 'decoding' => 'async', 'style' => 'width:100%;height:auto;border-radius:12px' ) );
	if ( ! $img ) {
		return '';
	}
	$cap = esc_html( $m['caption'] );
	if ( $with_link ) {
		$p = abm_seo_find_post( $m['post'] );
		if ( $p && 'publish' === $p->post_status ) {
			$cap .= ' <a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>';
		}
	}
	return '<figure class="abm-photo" style="margin:0">' . $img
		. '<figcaption style="font-size:13px;line-height:1.8;color:#64748b;margin-top:6px">' . $cap . '</figcaption></figure>'
		. '<script type="application/ld+json">' . wp_json_encode( abm_seo_image_ld( $id, $m ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
}

function abm_seo_image_grid( $figs ) {
	return '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px">' . $figs . '</div>';
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || false !== strpos( $content, 'abm-photo-section' ) ) {
		return $content;
	}
	$post = get_post();
	if ( ! $post ) {
		return $content;
	}
	$figs = '';
	foreach ( abm_seo_images() as $file => $m ) {
		if ( $m['post'] === $post->post_name ) {
			$figs .= abm_seo_image_figure( $file, $m );
		}
	}
	if ( ! $figs ) {
		return $content;
	}
	$html = '<section class="abm-photo-section" style="margin:24px 0"><h2>تصاویر پروژه‌های آسفالت با ما</h2>' . abm_seo_image_grid( $figs ) . '</section>';
	$first = strpos( $content, '<h2' );
	$pos   = ( false === $first ) ? false : strpos( $content, '<h2', $first + 3 );
	return ( false === $pos ) ? $content . $html : substr( $content, 0, $pos ) . $html . substr( $content, $pos );
}, 26 );

function abm_seo_link( $slug, $text ) {
	$p = abm_seo_find_post( $slug );
	if ( ! $p ) {
		$pg = get_page_by_path( $slug );
		$p  = $pg ? $pg : null;
	}
	if ( ! $p || 'publish' !== $p->post_status ) {
		return esc_html( $text );
	}
	return '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $text ) . '</a>';
}

function abm_seo_gallery_groups() {
	return array(
		array(
			'label' => 'ایزوگام پشت‌بام با ضمانت ۱۰ ساله و تست آب',
			'posts' => array( 'isogam-price-guide', 'isogam-installation-steps', 'asphalt-isogam-warranty-guide', 'roof-leak-after-isogam' ),
			'intro' => 'اکیپ آسفالت با ما ایزوگام فویل‌دار و ایزوگام پودری (ساده) را روی پشت‌بام آپارتمان، ویلا، انبار و کارگاه اجرا می‌کند؛ بعد از اجرا تست آب انجام می‌شود و ضمانت‌نامه‌ی کتبی ۱۰ ساله تحویل می‌گیرید. برای ' . abm_seo_link( 'isogam-price-guide', 'قیمت هر متر مربع ایزوگام' ) . '، ' . abm_seo_link( 'isogam-roll-price', 'قیمت ایزوگام فویل‌دار' ) . '، ' . abm_seo_link( 'plain-powder-isogam', 'قیمت ایزوگام پودری' ) . ' و ' . abm_seo_link( 'isogam-installation-steps', 'مراحل اجرای ایزوگام' ) . ' راهنماهای کامل ما را ببینید.',
		),
		array(
			'label' => 'نصب و اجرای قیرگونی',
			'posts' => array( 'bitumen-roofing-price', 'buy-drum-bitumen' ),
			'intro' => 'نصب قیرگونی پشت‌بام، سرویس بهداشتی و سقف شیب‌دار با قیر دمیده و گونی کنفی دو بنگال. ' . abm_seo_link( 'bitumen-roofing-price', 'قیمت قیرگونی' ) . '، ' . abm_seo_link( 'bitumen-roofing-steps', 'اجرای قیرگونی' ) . '، ' . abm_seo_link( 'jute-burlap-price', 'قیمت گونی و گونی دو بنگال' ) . ' و ' . abm_seo_link( 'buy-drum-bitumen', 'قیمت قیر بشکه‌ای' ) . ' را در این راهنماها بخوانید.',
		),
		array(
			'label' => 'فروش رول ایزوگام؛ بام گستر، پشم شیشه و امیدگستر',
			'posts' => array( 'isogam-roll-price', 'isogam-brands-price' ),
			'intro' => 'فروش رول ایزوگام برندهای رایج دلیجان و پشم شیشه ایران با ارسال به محل پروژه. ' . abm_seo_link( 'bam-gostar-isogam-117', 'فروش ایزوگام بام گستر' ) . '، ' . abm_seo_link( 'isogam-brands-price', 'قیمت برندهای ایزوگام' ) . '، ' . abm_seo_link( 'glass-wool-isogam', 'ایزوگام پشم شیشه' ) . ' و ' . abm_seo_link( 'isogam-delijan', 'ایزوگام دلیجان' ) . '.',
		),
		array(
			'label' => 'آسفالتکاری در تهران و کرج',
			'posts' => array( 'asphalt-price-per-cm', 'asphalt-price-per-ton' ),
			'intro' => abm_seo_link( 'asphalt-paving', 'آسفالتکاری' ) . ' حیاط، کوچه، پارکینگ و محوطه با فینیشر و غلتک؛ زیرسازی، قیرپاشی و اتصال صاف به آسفالت قدیم. ' . abm_seo_link( 'asphalt-price-per-ton', 'قیمت هر تن آسفالت' ) . ' و ' . abm_seo_link( 'asphalt-price-per-cm', 'قیمت هر متر مربع آسفالت' ) . ' را با جدول و مثال ببینید.',
		),
	);
}

add_shortcode( 'abm_gallery', function () {
	$out = '';
	foreach ( abm_seo_gallery_groups() as $g ) {
		$figs = '';
		foreach ( abm_seo_images() as $file => $m ) {
			if ( in_array( $m['post'], $g['posts'], true ) ) {
				$figs .= abm_seo_image_figure( $file, $m, true );
			}
		}
		$out .= '<h2>' . esc_html( $g['label'] ) . '</h2><p>' . $g['intro'] . '</p>' . ( $figs ? abm_seo_image_grid( $figs ) : '' );
	}
	$out .= '<h2>خاکبرداری و تخریب</h2><p>' . abm_seo_link( 'excavation-and-grading', 'خاکبرداری و گودبرداری' ) . ' با بیل مکانیکی و لودر خودمان؛ برای ' . abm_seo_link( 'excavation-cost-guide', 'قیمت خاکبرداری' ) . ' و ' . abm_seo_link( 'demolition-cost-guide', 'قیمت تخریب ساختمان' ) . ' راهنماها را ببینید.</p>';
	$v = abm_seo_video_html( 'isogam-installation-steps' );
	return '<div class="abm-gallery">' . $out . $v . '</div>';
} );

/* عکس‌ها در صفحات اصلی (صفحه‌ی اول، ایزوگام، آسفالت) — قبل از فوتر */
function abm_seo_main_page_photos() {
	return array(
		'__front__'            => array( 'ejraye-izogam-foildar-posht-bam-sakhteman-nosaz-asfaltbama.webp', 'izogam-posht-bam-mojtama-maskouni-zemanat-10-sale-asfaltbama.webp', 'ghirgooni-sagf-shibdar-asfaltbama.webp', 'asfalt-garm-jadid-mohavate-maghaze-asfaltbama.webp', 'ghaltak-zani-asfalt-garm-asfaltbama.webp', 'anbar-rol-izogam-omid-gostar-delijan-asfaltbama.webp' ),
		'isogam-waterproofing' => array( 'ejraye-izogam-foildar-posht-bam-sakhteman-nosaz-asfaltbama.webp', 'izogam-kaf-va-divar-posht-bam-tehran-asfaltbama.webp', 'izogam-posht-bam-va-jan-panah-apartman-tehran-asfaltbama.webp', 'izogam-posht-bam-villa-asfaltbama.webp', 'izogam-sagf-anbar-va-kargah-asfaltbama.webp', 'ghirgooni-sagf-shibdar-asfaltbama.webp', 'ghirgooni-posht-bam-sakhteman-asfaltbama.webp', 'gooni-kanafi-ghirgooni-asfaltbama.webp' ),
		'asphalt-paving'       => array( 'asfalt-garm-jadid-mohavate-maghaze-asfaltbama.webp', 'asfalt-koocheh-va-vorodi-parking-tehran-asfaltbama.webp', 'ghaltak-zani-asfalt-garm-asfaltbama.webp', 'takhlie-asfalt-garm-kamion-komperesi-asfaltbama.webp' ),
	);
}
function abm_seo_insert_main_photos( $html ) {
	if ( false !== strpos( $html, 'abm-main-photos' ) ) {
		return $html;
	}
	$key = null;
	if ( is_front_page() ) {
		$key = '__front__';
	} elseif ( is_page() ) {
		$o   = get_queried_object();
		$key = ( $o && isset( $o->post_name ) ) ? $o->post_name : null;
	}
	$map = abm_seo_main_page_photos();
	if ( ! $key || empty( $map[ $key ] ) ) {
		return $html;
	}
	$all  = abm_seo_images();
	$figs = '';
	foreach ( $map[ $key ] as $file ) {
		if ( isset( $all[ $file ] ) ) {
			$figs .= abm_seo_image_figure( $file, $all[ $file ], true );
		}
	}
	if ( ! $figs ) {
		return $html;
	}
	$sec = '<section class="abm-main-photos" dir="rtl" style="max-width:1140px;margin:32px auto;padding:0 16px"><h2 style="margin-bottom:16px">تصاویر پروژه‌های آسفالت با ما</h2>' . abm_seo_image_grid( $figs ) . '</section>';
	$pos = strpos( $html, '<footer' );
	if ( false === $pos ) {
		$pos = strrpos( $html, '</body>' );
	}
	return ( false === $pos ) ? $html : substr( $html, 0, $pos ) . $sec . substr( $html, $pos );
}

/* عنوان‌های سئو برای کلمات کلیدی که هنوز در عنوان نبودند (فقط عنوان؛ توضیحات دست نمی‌خورد) */
function abm_seo_title_map() {
	return array(
		'isogam-price-guide'    => 'قیمت ایزوگام هر متر مربع آذر ۱۴۰۵ با نصب؛ پشت‌بام متری چند؟',
		'asphalt-price-per-cm'  => 'قیمت هر متر مربع آسفالت و قیمت سانتی آذر ۱۴۰۵؛ ۴، ۵ و ۶ سانت',
		'plain-powder-isogam'   => 'قیمت ایزوگام پودری و ساده آذر ۱۴۰۵؛ تفاوت با فویل‌دار',
		'jute-burlap-price'     => 'قیمت گونی قیرگونی آذر ۱۴۰۵؛ گونی دو بنگال، چتایی و کنفی',
		'bam-gostar-isogam-117' => 'فروش ایزوگام بام گستر دلیجان ۱۱۷؛ قیمت آذر ۱۴۰۵ و تشخیص اصل',
		'bitumen-roofing-steps' => 'نصب و اجرای قیرگونی پشت‌بام؛ مراحل دو لایه | آسفالت با ما',
		'buy-drum-bitumen'      => 'قیمت و خرید قیر بشکه‌ای آذر ۱۴۰۵؛ حلبی، وزن بشکه و فروش قیر',
	);
}
$abm_title_only = function ( $t ) {
	if ( ! is_singular() ) {
		return $t;
	}
	$o   = get_queried_object();
	$map = abm_seo_title_map();
	return ( $o && isset( $o->post_name ) && isset( $map[ $o->post_name ] ) ) ? $map[ $o->post_name ] : $t;
};
add_filter( 'rank_math/frontend/title', $abm_title_only, 98 );
add_filter( 'rank_math/opengraph/facebook/og_title', $abm_title_only, 98 );
add_filter( 'rank_math/opengraph/twitter/twitter_title', $abm_title_only, 98 );

/* متن جایگزین / عنوان / کپشن فایل‌های آپلودشده — یک بار برای هر فایل */
add_action( 'admin_init', function () {
	$done = get_option( 'abm_seo_images_meta_done', array() );
	if ( ! is_array( $done ) ) {
		$done = array();
	}
	$changed = false;
	foreach ( abm_seo_images() as $file => $m ) {
		if ( isset( $done[ $file ] ) ) {
			continue;
		}
		$id = abm_seo_find_attachment( $file );
		if ( ! $id ) {
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $m['alt'] );
		wp_update_post( array( 'ID' => $id, 'post_title' => $m['title'], 'post_excerpt' => $m['caption'], 'post_content' => $m['alt'] ) );
		$done[ $file ] = $id;
		$changed       = true;
	}
	if ( $changed ) {
		update_option( 'abm_seo_images_meta_done', $done, false );
	}
} );

/* دکمه‌ی ساخت صفحه‌ی «گالری پروژه‌ها» (پیش‌نویس) در ابزارها ← Asfaltbama SEO */
function abm_seo_create_gallery_page() {
	$exists = get_page_by_path( 'project-gallery', OBJECT, 'page' );
	if ( ! $exists ) {
		$found  = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'pending', 'private', 'trash', 'publish' ), 'name' => 'project-gallery', 'numberposts' => 1 ) );
		$exists = $found ? $found[0] : null;
	}
	if ( ! $exists ) {
		$found  = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'draft', 'pending', 'private', 'trash' ), 'title' => 'نمونه‌کار و قیمت آسفالت، ایزوگام و قیرگونی در تهران', 'numberposts' => 1 ) );
		$exists = $found ? $found[0] : null;
	}
	if ( $exists ) {
		if ( 'trash' === $exists->post_status ) {
			wp_untrash_post( $exists->ID );
		}
		if ( 'publish' !== get_post_status( $exists->ID ) || 'project-gallery' !== $exists->post_name ) {
			wp_update_post( array( 'ID' => $exists->ID, 'post_status' => 'publish', 'post_name' => 'project-gallery' ) );
		}
		return 'صفحه‌ی گالری منتشر است: ' . get_permalink( $exists->ID );
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'نمونه‌کار و قیمت آسفالت، ایزوگام و قیرگونی در تهران',
			'post_name'    => 'project-gallery',
			'post_content' => "<p><strong>پاسخ کوتاه:</strong> آسفالت با ما پیمانکار آسفالتکاری، اجرای ایزوگام و قیرگونی و خاکبرداری در تهران و کرج است. همه‌ی عکس‌ها و ویدیوهای این صفحه از پروژه‌های واقعی اکیپ خودمان است؛ ایزوگام با تست آب و ضمانت ۱۰ ساله اجرا می‌شود و بازدید و برآورد رایگان است. تماس: ۰۹۱۹۱۲۹۹۵۵۹.</p>\n[abm_gallery]",
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return 'خطا: ' . $id->get_error_message();
	}
	update_post_meta( $id, 'rank_math_title', 'نمونه‌کار و قیمت آسفالت، ایزوگام و قیرگونی | آسفالت با ما' );
	update_post_meta( $id, 'rank_math_description', 'عکس و ویدیوی پروژه‌های واقعی آسفالت با ما: آسفالتکاری در تهران، اجرای ایزوگام فویل‌دار با ضمانت ۱۰ ساله و تست آب، نصب قیرگونی و فروش ایزوگام بام گستر. لینک قیمت‌ها.' );
	update_post_meta( $id, 'rank_math_focus_keyword', 'نمونه کار ایزوگام' );
	return 'صفحه‌ی گالری ساخته و منتشر شد: ' . get_permalink( $id );
}
add_action( 'admin_post_abm_seo_gallery', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'abm_seo_gallery' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	set_transient( 'abm_seo_gallery_msg', abm_seo_create_gallery_page(), 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=asfaltbama-seo' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_asfaltbama-seo' !== $screen->id ) {
		return;
	}
	$msg = get_transient( 'abm_seo_gallery_msg' );
	if ( $msg ) {
		delete_transient( 'abm_seo_gallery_msg' );
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	$n = 0;
	foreach ( abm_seo_images() as $file => $m ) {
		$n += abm_seo_find_attachment( $file ) ? 1 : 0;
	}
	echo '<div class="notice notice-info"><p><strong>عکس‌های پروژه:</strong> ' . esc_html( $n . ' از ' . count( abm_seo_images() ) ) . ' عکس در رسانه پیدا شد. ';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
	wp_nonce_field( 'abm_seo_gallery' );
	echo '<input type="hidden" name="action" value="abm_seo_gallery"><button class="button">ساخت و انتشار صفحه‌ی گالری پروژه‌ها</button></form></p></div>';
} );

/* -------------------------------------------------------------------------
 * ۱۷. IndexNow — معرفی فوری صفحات به Bing، Yandex و Seznam (موتور جست‌وجوی ChatGPT و Copilot همان Bing است)
 * فایل کلید در /bbc605f90535dae94e1db44fe8e0818b.txt سرو می‌شود؛ هر بار که نوشته یا برگه‌ای منتشر یا به‌روز شود، آدرسش ارسال می‌شود.
 * ---------------------------------------------------------------------- */
function abm_seo_indexnow_key() {
	return 'bbc605f90535dae94e1db44fe8e0818b';
}
add_action( 'init', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '';
	if ( '/' . abm_seo_indexnow_key() . '.txt' === $path ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo abm_seo_indexnow_key();
		exit;
	}
} );
function abm_seo_indexnow_send( $urls ) {
	$urls = array_values( array_unique( array_filter( $urls ) ) );
	if ( ! $urls ) {
		return 'هیچ آدرسی برای ارسال نبود.';
	}
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$res  = wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout'  => 15,
			'blocking' => true,
			'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'     => wp_json_encode(
				array(
					'host'        => $host,
					'key'         => abm_seo_indexnow_key(),
					'keyLocation' => home_url( '/' . abm_seo_indexnow_key() . '.txt' ),
					'urlList'     => array_slice( $urls, 0, 10000 ),
				)
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return 'خطا در ارسال: ' . $res->get_error_message();
	}
	return 'IndexNow: ' . count( $urls ) . ' آدرس ارسال شد (کد پاسخ ' . wp_remote_retrieve_response_code( $res ) . '؛ ۲۰۰ یا ۲۰۲ یعنی پذیرفته شد).';
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || ! in_array( $post->post_type, array( 'post', 'page' ), true ) || wp_is_post_revision( $post ) ) {
		return;
	}
	$url = get_permalink( $post );
	if ( $url && ! get_transient( 'abm_inx_' . md5( $url ) ) ) {
		set_transient( 'abm_inx_' . md5( $url ), 1, 10 * MINUTE_IN_SECONDS );
		abm_seo_indexnow_send( array( $url ) );
	}
}, 10, 3 );
add_action( 'admin_post_abm_seo_indexnow_all', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'abm_seo_indexnow_all' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	$ids  = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
	$urls = array( home_url( '/' ) );
	foreach ( $ids as $id ) {
		$urls[] = get_permalink( $id );
	}
	set_transient( 'abm_seo_gallery_msg', abm_seo_indexnow_send( $urls ), 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=asfaltbama-seo' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_asfaltbama-seo' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>Bing / ChatGPT (IndexNow):</strong> ';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
	wp_nonce_field( 'abm_seo_indexnow_all' );
	echo '<input type="hidden" name="action" value="abm_seo_indexnow_all"><button class="button button-primary">ارسال همه‌ی صفحات منتشرشده به Bing</button></form></p></div>';
} );

/* -------------------------------------------------------------------------
 * ۱۸. وارد کردن خودکار عکس‌ها به «رسانه» — عکس‌ها داخل خود افزونه‌اند (assets/photos)
 * با یک دکمه در «ابزارها ← Asfaltbama SEO» همه به کتابخانه‌ی رسانه اضافه می‌شوند
 * (فایل‌هایی که قبلاً هست دوباره اضافه نمی‌شوند).
 * ---------------------------------------------------------------------- */
function abm_seo_import_photos() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$dir   = plugin_dir_path( __FILE__ ) . 'assets/photos/';
	$files = glob( $dir . '*.webp' );
	$all   = abm_seo_images();
	$added = 0;
	$skip  = 0;
	$errs  = array();
	@set_time_limit( 300 );
	foreach ( (array) $files as $path ) {
		$name = basename( $path );
		if ( abm_seo_find_attachment( $name ) ) {
			$skip++;
			continue;
		}
		$up = wp_upload_bits( $name, null, file_get_contents( $path ) );
		if ( ! empty( $up['error'] ) ) {
			$errs[] = $name . ': ' . $up['error'];
			continue;
		}
		$m     = isset( $all[ $name ] ) ? $all[ $name ] : null;
		$title = $m ? $m['title'] : str_replace( array( '-asfaltbama', '-' ), array( '', ' ' ), pathinfo( $name, PATHINFO_FILENAME ) );
		$id    = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => $title,
				'post_excerpt'   => $m ? $m['caption'] : '',
				'post_content'   => $m ? $m['alt'] : '',
				'post_status'    => 'inherit',
			),
			$up['file']
		);
		if ( is_wp_error( $id ) || ! $id ) {
			$errs[] = $name . ': ثبت در رسانه انجام نشد';
			continue;
		}
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
		if ( $m ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $m['alt'] );
		}
		$added++;
	}
	$msg = 'عکس‌ها: ' . $added . ' عکس به رسانه اضافه شد، ' . $skip . ' عکس از قبل بود.';
	if ( $errs ) {
		$msg .= ' خطا: ' . implode( ' | ', $errs );
	}
	return $msg;
}
add_action( 'admin_post_abm_seo_import_photos', function () {
	if ( ! current_user_can( 'upload_files' ) || ! check_admin_referer( 'abm_seo_import_photos' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	set_transient( 'abm_seo_gallery_msg', abm_seo_import_photos(), 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=asfaltbama-seo' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_asfaltbama-seo' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>قدم ۱ — عکس‌های پروژه:</strong> ';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
	wp_nonce_field( 'abm_seo_import_photos' );
	echo '<input type="hidden" name="action" value="abm_seo_import_photos"><button class="button button-primary">افزودن ۱۸ عکس پروژه به رسانه</button></form>';
	echo ' (ویدیو را جداگانه از «رسانه ← افزودن» آپلود کنید.)</p></div>';
} );

/* بعد از وارد شدن عکس‌ها، متن جایگزین و کپشن را همان لحظه هم تنظیم کن */

/* -------------------------------------------------------------------------
 * ۱۹. به‌روزرسانی خودکار از گیت‌هاب
 * نسخه‌های جدید این افزونه در مخزن گیت‌هاب سایت منتشر می‌شوند و مثل هر افزونه‌ی دیگری
 * در «افزونه‌ها» دکمه‌ی «به‌روزرسانی» می‌گیرند (با روشن کردن «به‌روزرسانی خودکار»، بدون دخالت شما).
 * ---------------------------------------------------------------------- */
function abm_seo_update_info( $force = false ) {
	$info = $force ? false : get_site_transient( 'abm_seo_update_info' );
	if ( false === $info ) {
		$res  = wp_remote_get( 'https://raw.githubusercontent.com/khodabandelumahdi5-max/asfaltbama-theme/claude/asfaltbama-seo-fixes-plugin/seo/wordpress-plugin/update.json', array( 'timeout' => 10 ) );
		$info = ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) ? json_decode( wp_remote_retrieve_body( $res ), true ) : array();
		set_site_transient( 'abm_seo_update_info', $info, 3 * HOUR_IN_SECONDS );
	}
	return ( is_array( $info ) && ! empty( $info['version'] ) && ! empty( $info['package'] ) && 0 === strpos( $info['package'], 'https://raw.githubusercontent.com/khodabandelumahdi5-max/' ) ) ? $info : null;
}
function abm_seo_current_version() {
	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$d = get_plugin_data( __FILE__, false, false );
	return isset( $d['Version'] ) ? $d['Version'] : '0';
}
add_filter( 'site_transient_update_plugins', function ( $t ) {
	if ( ! is_object( $t ) ) {
		return $t;
	}
	$info = abm_seo_update_info();
	$base = plugin_basename( __FILE__ );
	if ( $info && version_compare( $info['version'], abm_seo_current_version(), '>' ) ) {
		$t->response[ $base ] = (object) array(
			'slug'        => 'asfaltbama-seo-fixes',
			'plugin'      => $base,
			'new_version' => $info['version'],
			'package'     => $info['package'],
			'url'         => 'https://github.com/khodabandelumahdi5-max/asfaltbama-theme',
		);
	} elseif ( isset( $t->response[ $base ] ) ) {
		unset( $t->response[ $base ] );
	}
	return $t;
} );
add_filter( 'plugins_api', function ( $res, $action, $args ) {
	if ( 'plugin_information' !== $action || empty( $args->slug ) || 'asfaltbama-seo-fixes' !== $args->slug ) {
		return $res;
	}
	$info = abm_seo_update_info();
	if ( ! $info ) {
		return $res;
	}
	return (object) array(
		'name'          => 'Asfaltbama SEO Fixes',
		'slug'          => 'asfaltbama-seo-fixes',
		'version'       => $info['version'],
		'download_link' => $info['package'],
		'sections'      => array( 'changelog' => isset( $info['changelog'] ) ? wp_kses_post( $info['changelog'] ) : '' ),
	);
}, 10, 3 );
/* در صفحه‌ی ابزار: «بررسی نسخه‌ی جدید» فوری */
add_action( 'admin_post_abm_seo_check_update', function () {
	if ( ! current_user_can( 'update_plugins' ) || ! check_admin_referer( 'abm_seo_check_update' ) ) {
		wp_die( 'دسترسی ندارید.' );
	}
	$info = abm_seo_update_info( true );
	delete_site_transient( 'update_plugins' );
	$msg = $info ? ( version_compare( $info['version'], abm_seo_current_version(), '>' ) ? 'نسخه‌ی جدید ' . $info['version'] . ' آماده است؛ در «افزونه‌ها» روی «به‌روزرسانی» بزنید.' : 'افزونه به‌روز است (نسخه ' . abm_seo_current_version() . ').' ) : 'ارتباط با گیت‌هاب برقرار نشد.';
	set_transient( 'abm_seo_gallery_msg', $msg, 60 );
	wp_safe_redirect( admin_url( 'tools.php?page=asfaltbama-seo' ) );
	exit;
} );
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'tools_page_asfaltbama-seo' !== $screen->id ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>گیت‌هاب:</strong> نسخه‌ی فعلی ' . esc_html( abm_seo_current_version() ) . ' ';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
	wp_nonce_field( 'abm_seo_check_update' );
	echo '<input type="hidden" name="action" value="abm_seo_check_update"><button class="button">بررسی نسخه‌ی جدید</button></form></p></div>';
} );
