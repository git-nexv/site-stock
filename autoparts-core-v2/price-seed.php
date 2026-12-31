<?php
if (!defined('ABSPATH')) { exit; }

/**
 * قیمتِ بازار برای محصولاتِ بدونِ قیمت (آذر ۱۴۰۵، به خواستِ مالک):
 * فایل‌های seed/prices-*.json = {"اسلاگِ محصول": قیمت به تومان} که از قیمتِ روزِ فروشگاه‌های داخلی درآمده
 * (میانه‌ی چند فروشنده؛ محصولی که قیمتِ مطمئن براش پیدا نشده در فایل نیست و «تماس بگیرید» می‌مونه).
 * هر فایل یک‌بار و دسته‌دسته اعمال می‌شه و فقط روی محصولی که خودش قیمت نداره (قیمتِ پایه صفر و بدونِ قیمتِ متغیر)؛
 * قیمتی که مالک گذاشته هیچ‌وقت عوض نمی‌شه.
 * - «آخرین به‌روزرسانی قیمت» عمداً AP_PRICE_SEED_DATE (۶ ماه قبل) ثبت می‌شه: طبقِ «قوانین»، قیمتِ به‌روزنشده یعنی
 *   قیمتِ تأییدنشده و امکانِ لغوِ سفارش از طرفِ فروشگاه؛ مالک هر قیمتی رو که خودش ذخیره کنه تاریخِ همون روز می‌گیره.
 * - قطعه‌های دوطرفه (چراغ، آینه، گلگیر، طبق، کمک جلو …): قیمت برای یک عدده و گزینه‌ی «جفت» دو برابر حساب می‌شه.
 * - هر محصولی که از اینجا قیمت گرفته متای _ap_price_src (نامِ فایل) داره؛ برای برگردوندن: ap_price_seed_revert('prices-….json').
 */
define('AP_PRICE_SEED_DATE', '2026-06-02');

function ap_price_seed_files() { return (array) glob(get_template_directory() . '/seed/prices-*.json'); }

/* یک دسته از یک فایل؛ برمی‌گردونه [تعدادِ بررسی‌شده، تعدادِ قیمت‌خورده، تمام شد؟] */
function ap_price_seed_batch($file, $pos, $n = 250) {
    global $wpdb;
    $map = json_decode((string) file_get_contents($file), true);
    if (!is_array($map)) return [0, 0, true];
    $slugs = array_slice(array_keys($map), $pos, $n);
    $ts = strtotime(AP_PRICE_SEED_DATE . ' 12:00:00');
    $set = 0;
    foreach ($slugs as $slug) {
        $price = (int) $map[$slug];
        if ($price < 10000 || !preg_match('/^[a-z0-9\-]+$/', (string) $slug)) continue;
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ap_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", $slug));
        if (!$pid) continue;
        if ((int) get_post_meta($pid, '_ap_price', true) > 0) continue;                                   /* قیمتِ مالک */
        if (function_exists('ap_variant_prices') && ap_variant_prices($pid)) continue;                     /* قیمتِ متغیرهای مالک */
        update_post_meta($pid, '_ap_price', $price);
        update_post_meta($pid, '_ap_price_updated', $ts);
        update_post_meta($pid, '_ap_price_src', basename($file));
        /* گزینه‌ی «جفت» = دو عدد */
        $groups = json_decode((string) get_post_meta($pid, '_ap_variant_groups', true), true);
        foreach ((array) $groups as $g) {
            if (($g['label'] ?? '') !== 'سمت') continue;
            foreach ((array) ($g['options'] ?? []) as $opt) {
                if (mb_strpos((string) $opt, 'جفت') === 0) update_post_meta($pid, '_ap_variant_prices', wp_slash(wp_json_encode(['سمت||' . $opt => $price * 2], JSON_UNESCAPED_UNICODE)));
            }
        }
        $set++;
    }
    return [count($slugs), $set, $pos + count($slugs) >= count($map)];
}
function ap_price_seed_flush() {
    if (function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['products']);
    if (function_exists('ap_lp_ver')) update_option('ap_lp_ver', ap_lp_ver() + 1, false);
}
/* برگردوندنِ قیمت‌های یک فایل (فقط اونایی که بعدش دست نخوردن) */
function ap_price_seed_revert($basename) {
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ap_price_src' AND meta_value = %s", $basename));
    $ts = strtotime(AP_PRICE_SEED_DATE . ' 12:00:00');
    $n = 0;
    foreach ($ids as $pid) {
        if ((int) get_post_meta($pid, '_ap_price_updated', true) !== $ts) { delete_post_meta($pid, '_ap_price_src'); continue; }   /* مالک بعداً قیمت رو عوض کرده */
        update_post_meta($pid, '_ap_price', 0);
        delete_post_meta($pid, '_ap_price_updated'); delete_post_meta($pid, '_ap_price_src'); delete_post_meta($pid, '_ap_variant_prices');
        $n++;
    }
    ap_price_seed_flush();
    return $n;
}
/* اجرا: بعد از جواب‌دادنِ بازدیدها (یا در پیشخوان)، هر بار یک دسته */
add_action('shutdown', function () {
    $done = (array) get_option('ap_price_seed_done', []);
    $todo = array_values(array_filter(ap_price_seed_files(), function ($f) use ($done) { return !in_array(basename($f), $done, true); }));
    if (!$todo || get_transient('ap_price_seed_lock')) return;
    set_transient('ap_price_seed_lock', 1, 120);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) { delete_transient('ap_price_seed_lock'); return; }
    @ignore_user_abort(true); @set_time_limit(120);
    $file = $todo[0];
    $st = (array) get_option('ap_price_seed_pos', []);
    $pos = ($st['f'] ?? '') === basename($file) ? (int) $st['pos'] : 0;
    [$seen, $set, $end] = ap_price_seed_batch($file, $pos);
    $total = (int) ($st['set'] ?? 0) * (($st['f'] ?? '') === basename($file) ? 1 : 0) + $set;
    if ($end) {
        $done[] = basename($file);
        update_option('ap_price_seed_done', $done, false);
        update_option('ap_price_seed_last', ['f' => basename($file), 'set' => $total, 'at' => time()], false);
        delete_option('ap_price_seed_pos');
        ap_price_seed_flush();
    } else {
        update_option('ap_price_seed_pos', ['f' => basename($file), 'pos' => $pos + $seen, 'set' => $total], false);
    }
    delete_transient('ap_price_seed_lock');
}, 997);

/* عکس‌ها از automoby.ir (به خواستِ مالک، ۱۴ آذر ۱۴۰۵) و etemadyadak.com (۱۰ دی ۱۴۰۵)؛ فقط عکس‌هایی که با چشم بررسی شدن: بدونِ جعبه، نام یا واترمارک */
/* ---------- عکسِ محصولاتِ بی‌عکس از seed/images-*.json ---------- */
function ap_img_seed_files() { return (array) glob(get_template_directory() . '/seed/images-*.json'); }
function ap_img_seed_batch($file, $pos, $n = 8) {
    global $wpdb;
    $map = json_decode((string) file_get_contents($file), true);
    if (!is_array($map)) return [0, 0, true];
    $slugs = array_slice(array_keys($map), $pos, $n);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $set = 0;
    foreach ($slugs as $slug) {
        $url = (string) $map[$slug];
        if (!preg_match('/^[a-z0-9\-]+$/', (string) $slug) || (!preg_match('#^https://static\.automoby\.ir/automoby-(products|staging)/[A-Za-z0-9_\-]+\.(jpe?g|png|webp)$#i', $url) && !preg_match('#^https://etemadyadak\.com/wp-content/uploads/\d{4}/\d{2}/[A-Za-z0-9_\-%]+\.(jpe?g|png|webp)$#i', $url))) continue;
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ap_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", $slug));
        if (!$pid || get_post_thumbnail_id($pid) || trim((string) get_post_meta($pid, '_ap_gallery', true)) !== '') continue;   /* عکسِ مالک */
        $att = media_sideload_image($url, $pid, trim(explode('|', get_the_title($pid))[0]), 'id');
        if (is_wp_error($att) || !$att) continue;
        try { ap_img_trim($att); } catch (\Throwable $e) { update_post_meta((int) $att, '_ap_trim', 'err'); }
        set_post_thumbnail($pid, $att);
        update_post_meta((int) $att, '_wp_attachment_image_alt', trim(explode('|', get_the_title($pid))[0]));
        update_post_meta($pid, '_ap_img_src', basename($file));
        $set++;
    }
    return [count($slugs), $set, $pos + count($slugs) >= count($map)];
}
/* ---------- حذفِ حاشیه‌ی سفیدِ پهنِ عکس‌های seed (به خواستِ مالک، ۱۵ آذر ۱۴۰۵) ----------
   عکس‌های automoby قطعه رو کوچک وسطِ یه مربعِ سفیدِ بزرگ دارن؛ دورِ قطعه بُریده می‌شه (با حاشیه‌ی کمِ یکسان)،
   مربع می‌مونه و با نامِ تازه (`-t.jpg`) ذخیره می‌شه تا کشِ مرورگر عکسِ قبلی رو نشون نده. نشانه: متای `_ap_trim` روی پیوست. */
function ap_img_trim($att) {
    $att = (int) $att;
    if (!$att || get_post_meta($att, '_ap_trim', true) || !function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) return false;
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $file = get_attached_file($att);
    if (!$file || !is_file($file)) { update_post_meta($att, '_ap_trim', 'nofile'); return false; }
    $im = @imagecreatefromstring((string) file_get_contents($file));
    if (!$im && function_exists('wp_get_image_editor')) {   /* GD بدونِ webp: اول با ویرایشگرِ وردپرس (Imagick) به jpg */
        $ed = wp_get_image_editor($file);
        $tmp = wp_tempnam('ap-trim') . '.png';
        if (!is_wp_error($ed) && !is_wp_error($ed->save($tmp, 'image/png'))) $im = @imagecreatefromstring((string) file_get_contents($tmp));
        @unlink($tmp);
    }
    if (!$im) { update_post_meta($att, '_ap_trim', 'bad'); return false; }
    $W = imagesx($im); $H = imagesy($im);
    $l = $W; $t = $H; $r = -1; $b = -1;
    $step = max(1, (int) floor(max($W, $H) / 600));
    for ($y = 0; $y < $H; $y += $step) {
        for ($x = 0; $x < $W; $x += $step) {
            $c = imagecolorat($im, $x, $y);
            $a = ($c >> 24) & 0x7F; $R = ($c >> 16) & 0xFF; $G = ($c >> 8) & 0xFF; $B = $c & 0xFF;
            if ($a < 100 && ($R < 238 || $G < 238 || $B < 238)) {
                if ($x < $l) $l = $x; if ($x > $r) $r = $x; if ($y < $t) $t = $y; if ($y > $b) $b = $y;
            }
        }
    }
    $bw = $r - $l + 1; $bh = $b - $t + 1;
    /* عکسِ خالی، یا قطعه‌ای که همین حالا تقریباً تا لبه‌ست: دست نمی‌خوره */
    if ($r < 0 || max($bw / $W, $bh / $H) > 0.9) { imagedestroy($im); update_post_meta($att, '_ap_trim', 'skip'); return false; }
    $side = (int) ceil(max($bw, $bh) * 1.1);
    $out = imagecreatetruecolor($side, $side);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopy($out, $im, (int) (($side - $bw) / 2), (int) (($side - $bh) / 2), $l, $t, $bw, $bh);
    imagedestroy($im);
    if ($side < 600) {   /* عکسِ کوچک بعد از بُرش: تا ۶۰۰ پیکسل بزرگ می‌شه که در صفحه‌ی محصول تار نباشه */
        $big = imagecreatetruecolor(600, 600);
        imagecopyresampled($big, $out, 0, 0, 0, 0, 600, 600, $side, $side);
        imagedestroy($out); $out = $big;
    }
    $base = preg_replace('/\.[a-z0-9]+$/i', '', $file);
    if (function_exists('imagejpeg')) { $new = $base . '-t.jpg'; $mime = 'image/jpeg'; $ok = imagejpeg($out, $new, 88); }
    elseif (function_exists('imagepng')) { $new = $base . '-t.png'; $mime = 'image/png'; $ok = imagepng($out, $new, 8); }
    else $ok = false;
    imagedestroy($out);
    if (!$ok) { update_post_meta($att, '_ap_trim', 'fail'); return false; }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    update_attached_file($att, $new);
    wp_update_post(['ID' => $att, 'post_mime_type' => $mime]);
    wp_update_attachment_metadata($att, wp_generate_attachment_metadata($att, $new));
    update_post_meta($att, '_ap_trim', 1);
    return true;
}
/* کارِ یک‌باره برای عکس‌هایی که قبلاً گذاشته شدن: ۲۰ تا در هر بار، در shutdown */
add_action('shutdown', function () {
    if (get_option('ap_img_trim_v1') || get_transient('ap_img_trim_lock') || get_transient('ap_img_seed_lock')) return;
    if (!function_exists('fastcgi_finish_request') && !function_exists('litespeed_finish_request') && !is_admin()) return;
    global $wpdb;
    $ids = $wpdb->get_col("SELECT pm.meta_value FROM {$wpdb->postmeta} s JOIN {$wpdb->postmeta} pm ON pm.post_id = s.post_id AND pm.meta_key = '_thumbnail_id'
        LEFT JOIN {$wpdb->postmeta} tr ON tr.post_id = pm.meta_value AND tr.meta_key = '_ap_trim'
        WHERE s.meta_key = '_ap_img_src' AND tr.meta_id IS NULL LIMIT 20");
    if (!$ids) { update_option('ap_img_trim_v1', time(), false); return; }
    set_transient('ap_img_trim_lock', 1, 180);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    @ignore_user_abort(true); @set_time_limit(180);
    $n = 0;
    foreach ($ids as $att) { try { if (ap_img_trim($att)) $n++; } catch (\Throwable $e) { update_post_meta((int) $att, '_ap_trim', 'err'); } }
    if ($n && function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['products']);
    delete_transient('ap_img_trim_lock');
}, 999);
add_action('shutdown', function () {
    $done = (array) get_option('ap_img_seed_done', []);
    $todo = array_values(array_filter(ap_img_seed_files(), function ($f) use ($done) { return !in_array(basename($f), $done, true); }));
    if (!$todo || get_transient('ap_img_seed_lock') || get_transient('ap_price_seed_lock')) return;
    set_transient('ap_img_seed_lock', 1, 180);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) { delete_transient('ap_img_seed_lock'); return; }
    @ignore_user_abort(true); @set_time_limit(180);
    $file = $todo[0];
    $st = (array) get_option('ap_img_seed_pos', []);
    $pos = ($st['f'] ?? '') === basename($file) ? (int) $st['pos'] : 0;
    [$seen, $set, $end] = ap_img_seed_batch($file, $pos);
    $total = (($st['f'] ?? '') === basename($file) ? (int) ($st['set'] ?? 0) : 0) + $set;
    if ($end) {
        $done[] = basename($file);
        update_option('ap_img_seed_done', $done, false);
        update_option('ap_img_seed_last', ['f' => basename($file), 'set' => $total, 'at' => time()], false);
        delete_option('ap_img_seed_pos');
    } else {
        update_option('ap_img_seed_pos', ['f' => basename($file), 'pos' => $pos + $seen, 'set' => $total], false);
    }
    if ($set && function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['products']);
    delete_transient('ap_img_seed_lock');
}, 998);

/* ---------- عکسِ عمومیِ کالاهای مصرفی (به خواستِ مالک، ۱۰ دی ۱۴۰۵) ----------
   لاستیک، روغن موتور، ضدیخ، روغن ترمز و باتری عکسِ مخصوصِ هر خودرو ندارن؛ یک عکسِ ساده‌ی بدونِ برند/نوشته
   (assets/generic/*.jpg) برای هر نوع یک‌بار پیوست می‌شه و روی همه‌ی محصولاتِ بی‌عکسِ همون نوع می‌شینه.
   محصولِ دارای عکس دست نمی‌خوره؛ نشانه: متای `_ap_img_src` = `generic`. پایان: option `ap_img_generic_v1`. */
function ap_img_generic_types() {
    return ['tires' => 'tire', 'engine-oil' => 'engine-oil', 'coolant' => 'coolant', 'brake-fluid' => 'brake-fluid', 'battery' => 'battery'];
}
function ap_img_generic_att($key) {
    $atts = (array) get_option('ap_img_generic_atts', []);
    if (!empty($atts[$key]) && get_post((int) $atts[$key])) return (int) $atts[$key];
    $src = get_template_directory() . '/assets/generic/' . $key . '.jpg';
    if (!is_file($src)) return 0;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $up = wp_upload_bits('ap-generic-' . $key . '.jpg', null, (string) file_get_contents($src));
    if (!empty($up['error'])) return 0;
    $att = wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => $key, 'post_status' => 'inherit'], $up['file']);
    if (!$att || is_wp_error($att)) return 0;
    wp_update_attachment_metadata($att, wp_generate_attachment_metadata($att, $up['file']));
    update_post_meta($att, '_ap_trim', 'generic');
    $atts[$key] = (int) $att;
    update_option('ap_img_generic_atts', $atts, false);
    return (int) $att;
}
add_action('shutdown', function () {
    if (get_option('ap_img_generic_v1') || wp_doing_cron() || get_transient('ap_img_generic_lock')) return;
    set_transient('ap_img_generic_lock', 1, 120);
    global $wpdb;
    $set = 0; $left = false;
    foreach (ap_img_generic_types() as $suffix => $key) {
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} t ON t.post_id = p.ID AND t.meta_key = '_thumbnail_id'
             WHERE p.post_type = 'ap_product' AND p.post_status = 'publish' AND p.post_name LIKE %s AND (t.meta_value IS NULL OR t.meta_value = '' OR t.meta_value = '0') LIMIT 200",
            '%-' . $wpdb->esc_like($suffix)));
        if (!$ids) continue;
        $att = ap_img_generic_att($key);
        if (!$att) continue;
        foreach ($ids as $pid) {
            $pid = (int) $pid;
            if (trim((string) get_post_meta($pid, '_ap_gallery', true)) !== '') continue;   /* عکسِ مالک */
            set_post_thumbnail($pid, $att);
            update_post_meta($pid, '_ap_img_src', 'generic');
            $set++;
        }
        if (count($ids) >= 200) $left = true;
    }
    if (!$left) update_option('ap_img_generic_v1', time(), false);
    if ($set && function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['products']);
    delete_transient('ap_img_generic_lock');
}, 999);
