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

/* عکس‌ها از automoby.ir (به خواستِ مالک، ۱۴ آذر ۱۴۰۵)؛ فقط عکس‌هایی که با چشم بررسی شدن: بدونِ جعبه، نام یا واترمارک */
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
        if (!preg_match('/^[a-z0-9\-]+$/', (string) $slug) || !preg_match('#^https://static\.automoby\.ir/automoby-(products|staging)/[A-Za-z0-9_\-]+\.(jpe?g|png|webp)$#i', $url)) continue;
        $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ap_product' AND post_status = 'publish' AND post_name = %s LIMIT 1", $slug));
        if (!$pid || get_post_thumbnail_id($pid) || trim((string) get_post_meta($pid, '_ap_gallery', true)) !== '') continue;   /* عکسِ مالک */
        $att = media_sideload_image($url, $pid, trim(explode('|', get_the_title($pid))[0]), 'id');
        if (is_wp_error($att) || !$att) continue;
        set_post_thumbnail($pid, $att);
        update_post_meta((int) $att, '_wp_attachment_image_alt', trim(explode('|', get_the_title($pid))[0]));
        update_post_meta($pid, '_ap_img_src', basename($file));
        $set++;
    }
    return [count($slugs), $set, $pos + count($slugs) >= count($map)];
}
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
