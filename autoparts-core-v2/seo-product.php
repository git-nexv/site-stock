<?php
if (!defined('ABSPATH')) { exit; }

/**
 * سئوی صفحه‌ی تک‌تکِ محصولات (آذر ۱۴۰۵) — همه در لحظه‌ی نمایش ساخته می‌شه، پس بدونِ هیچ تغییری در
 * پایگاه‌داده و بدونِ عوض شدنِ هیچ URL، روی همه‌ی محصولاتِ فعلی و آینده اعمال می‌شه:
 *  ۱) عنوان و توضیحِ سئوی یکتا با نامِ فارسیِ مدل («چری تیگو ۷ (Tiggo 7)» به‌جای «چری Tiggo 7»)، سال و گزینه‌ها.
 *     عنوان/توضیحی که مالک دستی در Rank Math نوشته دست نمی‌خوره.
 *  ۲) تگ‌های شبکه‌های اجتماعی درست (og:type=product، عکس، نامِ سایت) و یک <title> به‌جای دو تا.
 *  ۳) اسکیما: Product (+ خودروی سازگار، کد فنی، قیمت اگه باشه)، BreadcrumbList و FAQPage.
 *  ۴) محتوای یکتای هر محصول زیرِ توضیحات (هم برای مشتری، هم برای گوگل): جدولِ مشخصات و سازگاری
 *     (سال و تیپ‌ها از درختِ خودروها)، علائمِ خرابی، زمانِ تعویض، پرسش‌های پرتکرار و لینک به قطعه‌های دیگه‌ی
 *     همون خودرو، همین قطعه برای مدل‌های دیگه، مقاله‌های مرتبط و لیستِ قیمت.
 *  ۵) عنوان/توضیحِ بهتر برای صفحه‌های دسته و خودرو + درست شدنِ نامِ برند در اسکیمای Rank Math.
 */

function ap_sp_digits($s) { return function_exists('ap_fa_digits') ? ap_fa_digits($s) : (string) $s; }
function ap_sp_site() { return 'کار تهران'; }

/* اطلاعاتِ پایه‌ی یک محصول (در هر درخواست یک‌بار حساب می‌شه) */
function ap_sp_info($pid) {
    static $cache = [];
    $pid = (int) $pid;
    if (isset($cache[$pid])) return $cache[$pid];
    $title = html_entity_decode((string) get_the_title($pid), ENT_QUOTES, 'UTF-8');
    $bits = array_map('trim', explode('|', $title, 2));
    $i = ['id' => $pid, 'title' => $title, 'fa' => $bits[0], 'en' => $bits[1] ?? '', 'url' => get_permalink($pid),
          'part' => null, 'model' => null, 'brand' => null, 'car' => '', 'carEn' => '', 'carTitle' => '', 'years' => '', 'trims' => [], 'cat' => null,
          'price' => function_exists('ap_lp_price') ? (int) ap_lp_price($pid) : (int) get_post_meta($pid, '_ap_price', true),
          'oem' => trim((string) get_post_meta($pid, '_ap_oem_code', true)),
          'short' => trim(wp_strip_all_tags((string) get_post_meta($pid, '_ap_short_desc', true)))];
    /* نوعِ قطعه از کلیدِ ساخت (…-front-brake-pads) */
    $key = (string) get_post_meta($pid, '_ap_seed_key', true);
    if ($key !== '' && function_exists('ap_parts_all_list')) {
        foreach (ap_parts_all_list() as $p) if (substr($key, -strlen('-' . $p[0])) === '-' . $p[0] && (!$i['part'] || strlen($p[0]) > strlen($i['part'][0]))) $i['part'] = $p;
    }
    $cats = get_the_terms($pid, 'ap_cat');
    if ($cats && !is_wp_error($cats)) $i['cat'] = $cats[0];
    $vts = get_the_terms($pid, 'ap_vehicle');
    if ($vts && !is_wp_error($vts)) {
        $vt = $vts[0];
        $anc = get_ancestors($vt->term_id, 'ap_vehicle');
        if ($anc) {
            $bt = get_term((int) end($anc), 'ap_vehicle');
            /* اگه محصول به تیپ/سال وصل باشه، مدل = فرزندِ مستقیمِ برند */
            $mt = count($anc) > 1 ? get_term((int) $anc[count($anc) - 2], 'ap_vehicle') : $vt;
            if ($bt && !is_wp_error($bt)) $i['brand'] = $bt;
            if ($mt && !is_wp_error($mt)) $i['model'] = $mt;
        } else {
            $i['brand'] = $vt;
        }
    }
    if ($i['brand'] && function_exists('ap_lp_split')) {
        [$ben, $bfa] = ap_lp_split($i['brand']->name);
        $benNice = $ben;
        if ($ben !== '' && $ben === strtoupper($ben) && strlen($ben) > 3) $benNice = ucwords(strtolower($ben));
        $benNice = strtr($benNice, ['Ssangyong' => 'SsangYong', 'Kg Mobility' => 'KG Mobility', 'Ikco' => 'IKCO']);
        $bfa = $bfa !== '' ? $bfa : $benNice;
        $i['brandFa'] = $bfa; $i['brandEn'] = $benNice;
        $bshort = function_exists('ap_lp_short') ? ap_lp_short($i['brand']) : $i['brand']->slug;
        $i['brandShort'] = $bshort;
        $domestic = function_exists('ap_vehicle_domestic_brands') && in_array($bshort, ap_vehicle_domestic_brands(), true);
        if ($i['model']) {
            [$men, $mfa] = ap_lp_split($i['model']->name);
            $i['modelEn'] = $men; $i['modelFa'] = $mfa;
            $i['modelShort'] = function_exists('ap_lp_short') ? ap_lp_short($i['model']) : $i['model']->slug;
            $mName = $mfa !== '' ? $mfa : $men;
            /* «چری تیگو ۷»؛ داخلی‌ها فقط نامِ مدل («پراید ۱۳۱»)؛ اگه نامِ مدل خودش برند رو داره تکرار نمی‌شه */
            $i['car'] = ($domestic || mb_strpos($mName, $bfa) !== false) ? $mName : trim($bfa . ' ' . $mName);
            $i['carEn'] = trim((stripos($men, $benNice) === 0 ? '' : $benNice . ' ') . $men);
            /* برای عنوان: «چری تیگو ۷ (Tiggo 7)»؛ اگه نامِ انگلیسی فقط عدد یا همون فارسیه، بدونِ پرانتز */
            $sameDigits = ap_sp_digits($men) === ap_sp_digits($mfa) || $mfa === '' || preg_match('/^[\d\s]+$/', $men);
            $i['carTitle'] = $i['car'] . (!$sameDigits && $men !== '' && mb_stripos($i['car'], $men) === false ? ' (' . $men . ')' : '');
            /* تیپ‌ها (فرزندانِ مدل در درختِ خودروها) */
            $kids = get_terms(['taxonomy' => 'ap_vehicle', 'parent' => (int) $i['model']->term_id, 'hide_empty' => false, 'number' => 14]);
            if (!is_wp_error($kids)) foreach ($kids as $k) {
                $n = function_exists('ap_lp_fa') ? ap_lp_fa($k->name) : $k->name;
                if ($n !== '' && !preg_match('/^[\d۰-۹]{4}$/u', $n)) $i['trims'][] = $n;
            }
        } else {
            $i['car'] = $bfa; $i['carEn'] = $benNice; $i['carTitle'] = $bfa;
        }
    }
    $spec = (string) get_post_meta($pid, '_ap_spec', true);
    if (preg_match('/\(([^)]*)\)\s*$/u', $spec, $m)) $i['years'] = trim($m[1]);
    $i['pname'] = $i['part'] ? $i['part'][1] : ($i['car'] !== '' ? trim(str_replace($i['car'], '', $i['fa'])) : $i['fa']);
    if ($i['pname'] === '') $i['pname'] = $i['fa'];
    /* نامِ کاملِ فارسی برای متن: «لنت ترمز جلو چری تیگو ۷» */
    $i['full'] = $i['part'] && $i['car'] !== '' ? $i['part'][1] . ' ' . $i['car'] : $i['fa'];
    $i['fullTitle'] = $i['part'] && $i['carTitle'] !== '' ? $i['part'][1] . ' ' . $i['carTitle'] : $i['fa'];
    $groups = json_decode((string) get_post_meta($pid, '_ap_variant_groups', true), true);
    $i['groups'] = is_array($groups) ? $groups : [];
    $i['consumable'] = $i['part'] && function_exists('ap_parts_consumables_list') && in_array($i['part'][0], array_column(ap_parts_consumables_list(), 0), true);
    return $cache[$pid] = $i;
}

function ap_sp_money($n) { return ap_sp_digits(number_format((int) $n, 0, '.', '٬')) . ' تومان'; }

/* گزینه‌های یک گروهِ متغیر («کیفیت» ← «اورجینال، درجه یک») */
function ap_sp_group($i, $label) {
    foreach ($i['groups'] as $g) if (($g['label'] ?? '') === $label && !empty($g['options'])) return array_map('strval', (array) $g['options']);
    return [];
}

/* ---------- ۱) عنوان و توضیحِ سئو ---------- */
function ap_sp_seo_title($pid) {
    $stored = trim((string) get_post_meta($pid, 'rank_math_title', true));
    /* عنوانی که مالک دستی نوشته (نه فرمولِ قدیمیِ seed) دست نمی‌خوره */
    if ($stored !== '' && !preg_match('/\|\s*قیمت و مشخصات\s*%sep%\s*%sitename%\s*$/u', $stored)) return '';
    $i = ap_sp_info($pid);
    return 'خرید ' . $i['fullTitle'] . ' | قیمت روز و مشخصات | ' . ap_sp_site();
}
function ap_sp_seo_desc($pid) {
    $stored = trim((string) get_post_meta($pid, 'rank_math_description', true));
    if ($stored !== '' && mb_strpos($stored, 'با ضمانت اصالت و ارسال سریع') === false) return '';
    $i = ap_sp_info($pid);
    $d = 'خرید ' . $i['fullTitle'] . ($i['years'] !== '' ? ' مدل ' . $i['years'] : '');
    if (preg_match('/^سپر (جلو|عقب)/u', $i['full'])) {
        return $d . ' از کار تهران. برای استعلام قیمت، سال ساخت و تیپ خودرو را اعلام کنید و جای سنسور و متعلقات همراه سپر را بررسی کنید.';
    }
    $q = ap_sp_group($i, 'کیفیت'); $b = ap_sp_group($i, 'برند');
    if ($q) $d .= ' در کیفیتِ ' . implode(' و ', array_slice(array_map(function ($x) { return trim(preg_replace('/\s*\(.*\)/u', '', $x)); }, $q), 0, 2));
    elseif ($b) $d .= ' از برندهای ' . implode('، ', array_slice($b, 0, 3));
    $d .= $i['price'] > 0 ? '؛ قیمت از ' . ap_sp_money($i['price']) : '؛ استعلامِ قیمتِ روز';
    $d .= '، ضمانتِ اصالت و ارسالِ سریع از ' . ap_sp_site() . '.';
    return mb_strlen($d) > 160 ? mb_substr($d, 0, 157) . '…' : $d;
}
add_filter('rank_math/frontend/title', function ($t) {
    if (function_exists('is_singular') && is_singular('ap_product')) { $g = ap_sp_seo_title(get_queried_object_id()); return $g !== '' ? $g : $t; }
    if (function_exists('is_tax') && is_tax('ap_cat')) { $g = ap_sp_cat_title(get_queried_object()); return $g !== '' ? $g : $t; }
    if (function_exists('is_tax') && is_tax('ap_vehicle')) {
        $q = get_queried_object();
        if (!$q || is_wp_error($q)) return $t;
        $c = function_exists('ap_part_combo') ? ap_part_combo() : null;
        if ($c) return 'خرید ' . $c['cat']->name . ' ' . ap_sp_vehicle_nice($q) . ' | قیمت روز | ' . ap_sp_site();
        return 'قطعات و لوازم یدکی ' . ap_sp_vehicle_nice($q) . ' | قیمت روز | ' . ap_sp_site();
    }
    return $t;
}, 110);
add_filter('rank_math/frontend/description', function ($d) {
    if (function_exists('is_singular') && is_singular('ap_product')) { $g = ap_sp_seo_desc(get_queried_object_id()); return $g !== '' ? $g : $d; }
    if (function_exists('is_tax') && is_tax('ap_cat') && trim((string) $d) === '') return ap_sp_cat_desc(get_queried_object());
    if (function_exists('is_tax') && is_tax('ap_vehicle')) { $g = ap_sp_vehicle_desc(get_queried_object()); return $g !== '' ? $g : $d; }
    return $d;
}, 110);
/* توضیحِ متای صفحه‌ی خودرو و «خودرو + قطعه» (اگه مالک برای ترم توضیح ننوشته باشه) */
function ap_sp_vehicle_desc($q) {
    if (!$q || is_wp_error($q) || trim((string) $q->description) !== '') return '';
    $nice = ap_sp_vehicle_nice($q);
    $c = function_exists('ap_part_combo') ? ap_part_combo() : null;
    if ($c) return 'خرید ' . $c['cat']->name . ' ' . $nice . (count((array) $c['ids']) ? '؛ ' . ap_sp_digits(count((array) $c['ids'])) . ' محصول' : '') . ' اورجینال و درجه یک با قیمتِ روز، ضمانتِ اصالت و ارسالِ سریع از ' . ap_sp_site() . '.';
    return 'خرید قطعات و لوازم یدکی ' . $nice . ' از ' . ap_sp_site() . '؛ لنت، دیسک، چراغ، سپر، فیلتر، کمک فنر، روغن و لاستیک؛ اورجینال و درجه یک با قیمتِ روز و ارسالِ سریع.';
}

/* «چری تیگو ۷ (Chery Tiggo 7)» از ترمِ خودرو — خواناتر از «CHERY (چری) Tiggo 7 (تیگو ۷)» */
function ap_sp_vehicle_nice($term) {
    if (!function_exists('ap_lp_split')) return $term->name;
    $fa = []; $en = [];
    $chain = array_reverse(get_ancestors($term->term_id, 'ap_vehicle'));
    $chain[] = (int) $term->term_id;
    foreach ($chain as $n => $tid) {
        $t = get_term($tid, 'ap_vehicle');
        if (!$t || is_wp_error($t)) continue;
        [$e, $f] = ap_lp_split($t->name);
        if ($n === 0 && $e !== '' && $e === strtoupper($e) && strlen($e) > 3) $e = ucwords(strtolower($e));
        $fa[] = $f !== '' ? $f : $e;
        if ($e !== '') $en[] = $e;
    }
    /* نامِ مدلی که خودش برند رو داره («اطلس سایپا») دوباره برند نمی‌گیره */
    if (count($fa) > 1 && mb_strpos($fa[1], $fa[0]) !== false) array_shift($fa);
    $f = implode(' ', $fa); $e = implode(' ', $en);
    return $f . ($e !== '' && $e !== $f && count($chain) <= 2 ? ' (' . $e . ')' : '');
}
function ap_sp_cat_title($term) {
    if (!$term || is_wp_error($term)) return '';
    if (trim((string) get_term_meta($term->term_id, 'ap_seo_title', true)) !== '') return '';
    return 'خرید ' . $term->name . ' خودرو | قیمت روز انواع ' . $term->name . ' | ' . ap_sp_site();
}
function ap_sp_cat_desc($term) {
    if (!$term || is_wp_error($term)) return '';
    $own = trim((string) get_term_meta($term->term_id, 'ap_seo_desc', true)) ?: trim(wp_strip_all_tags((string) $term->description));
    if ($own !== '') return $own;
    $n = (int) $term->count;
    return 'خرید ' . $term->name . ' برای خودروهای داخلی، چینی و خارجی' . ($n > 0 ? ' (' . ap_sp_digits($n) . ' محصول)' : '')
        . '؛ اورجینال و درجه یک با قیمتِ روز، ضمانتِ اصالت و ارسالِ سریع از ' . ap_sp_site() . '. خودروی خود را انتخاب کنید تا فقط قطعه‌های سازگار را ببینید.';
}

/* ---------- ۲) سرِ صفحه: یک title، og درست، عکس ---------- */
function ap_sp_head_fix($head, $pid = 0) {
    $site = get_bloginfo('name') ?: ap_sp_site();
    /* نامِ سایت در تنظیماتِ Rank Math اشتباه مونده بود */
    $head = preg_replace('#(<meta property="og:site_name" content=")[^"]*(")#u', '$1' . esc_attr($site) . '$2', $head);
    if (!$pid) {
        /* صفحه‌های دسته و خودرو «مقاله» نیستن */
        if (function_exists('is_tax') && (is_tax('ap_cat') || is_tax('ap_vehicle'))) $head = preg_replace('#(<meta property="og:type" content=")article(")#', '$1website$2', $head);
        return $head;
    }
    $i = ap_sp_info($pid);
    $head = preg_replace('#(<meta property="og:type" content=")[^"]*(")#', '$1product$2', $head);
    if (stripos($head, 'og:type') === false) $head .= '<meta property="og:type" content="product">';
    if (stripos($head, 'og:title') === false) $head .= '<meta property="og:title" content="' . esc_attr($i['fullTitle']) . '">';
    if (stripos($head, 'og:image') === false) {
        $imgs = function_exists('ap_gallery_urls') ? array_values(array_filter((array) ap_gallery_urls($pid))) : [];
        $img = $imgs ? $imgs[0] : (function_exists('ap_logo_url') ? ap_logo_url() : '');
        if ($img) {
            $head .= '<meta property="og:image" content="' . esc_url($img) . '"><meta name="twitter:image" content="' . esc_url($img) . '">';
            if (stripos($head, 'twitter:card') === false) $head .= '<meta name="twitter:card" content="' . ($imgs ? 'summary_large_image' : 'summary') . '">';
            elseif (!$imgs) $head = preg_replace('#(<meta name="twitter:card" content=")[^"]*(")#', '$1summary$2', $head);   /* لوگو مربعیه، نه عکسِ بزرگ */
        }
    }
    if ($i['price'] > 0) $head .= '<meta property="product:price:amount" content="' . (int) ($i['price'] * 10) . '"><meta property="product:price:currency" content="IRR">';
    return $head;
}

/* ---------- پرسش‌های پرتکرارِ هر محصول ---------- */
function ap_sp_faq($pid) {
    $i = ap_sp_info($pid);
    $n = $i['full'];
    $ps = $i['part'] ? $i['part'][0] : '';
    $K = ($ps !== '' && function_exists('ap_art_part_knowledge')) ? (ap_art_part_knowledge()[$ps] ?? null) : null;
    $X = ($ps !== '' && function_exists('ap_kx')) ? (ap_kx()[$ps] ?? null) : null;
    $faq = [];
    if ($K && $K[0]) $faq[] = ['علائم خرابی ' . $n . ' چیست؟', 'نشانه‌های رایج: ' . implode('؛ ', $K[0]) . '. با دیدنِ هرکدوم، قطعه رو بازدید کنید.'];
    if ($K && $K[1] !== '') $faq[] = [$n . ' هر چند وقت یک‌بار باید عوض شود؟', $K[1] . '. ' . $K[2]];
    if ($i['car'] !== '') {
        $fit = 'این قطعه برای ' . $i['car'] . ($i['years'] !== '' ? ' مدلِ ' . $i['years'] : '') . ' عرضه می‌شه'
            . ($i['trims'] ? ' (تیپ‌ها: ' . implode('، ', array_slice($i['trims'], 0, 6)) . ')' : '') . '. ';
        $faq[] = ['از کجا مطمئن شوم این ' . $i['pname'] . ' به ' . $i['car'] . ' من می‌خورد؟',
            $fit . ($i['consumable'] ? 'مشخصه‌ی دقیق (سایز، آمپر یا گرانروی) رو از روی کالای فعلی یا دفترچه‌ی خودرو بخونید؛ اگه مطمئن نیستید، مدل و سالِ خودرو رو برامون بفرستید.'
                : 'برای اطمینانِ کامل، کدِ فنیِ (OEM) قطعه‌ی فعلی یا شماره‌ی شاسی رو قبل از سفارش برامون بفرستید تا تطبیق بدیم.')];
    }
    $q = ap_sp_group($i, 'کیفیت'); $b = ap_sp_group($i, 'برند');
    if ($q) $faq[] = [$n . ' اورجینال بخرم یا درجه یک؟', 'این قطعه در ' . ap_sp_digits(count($q)) . ' کیفیت (' . implode('، ', $q) . ') موجوده. اورجینال دقیقاً مطابقِ قطعه‌ی کارخانه‌ست و بیشترین دوام رو داره؛ درجه یک (آفترمارکت) قیمتِ مناسب‌تری داره و برای استفاده‌ی روزمره انتخابِ اقتصادیه.'];
    elseif ($b) $faq[] = ['کدام برندِ ' . $i['pname'] . ' برای ' . ($i['car'] ?: 'خودروی من') . ' بهتر است؟', 'برندهای موجود: ' . implode('، ', array_slice($b, 0, 8)) . '. انتخاب به بودجه و نوعِ استفاده بستگی داره؛ برای مشاوره با ما تماس بگیرید.'];
    $faq[] = ['قیمت ' . $n . ' چقدر است؟', $i['price'] > 0
        ? 'قیمتِ ' . $n . ' در ' . ap_sp_site() . ' از ' . ap_sp_money($i['price']) . ' شروع می‌شه و بسته به گزینه‌ی انتخابی فرق می‌کنه.'
        : 'قیمتِ قطعات به‌خاطرِ نوسانِ بازار روزانه تغییر می‌کنه؛ برای قیمتِ دقیقِ امروزِ ' . $n . ' از طریقِ تماس یا واتساپ استعلام بگیرید.'];
    if ($X && $X[2] !== '') $faq[] = ['تعویض ' . $n . ' چقدر زمان می‌برد؟', $X[2] . '.'];
    return $faq;
}

/* مقاله‌های خودکارِ همین «مدل + قطعه» */
function ap_sp_articles($i, $limit = 6) {
    if (!$i['model'] || !$i['part']) return [];
    global $wpdb;
    $like = $wpdb->esc_like((int) $i['model']->term_id . ':' . $i['part'][0] . ':') . '%';
    $ids = $wpdb->get_col($wpdb->prepare("SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
        WHERE m.meta_key = '_ap_gen_key' AND m.meta_value LIKE %s AND p.post_status = 'publish' LIMIT %d", $like, $limit));
    $out = [];
    foreach ($ids as $id) $out[] = [get_permalink((int) $id), function_exists('ap_art_display_title') ? ap_art_display_title(get_the_title((int) $id)) : get_the_title((int) $id)];
    return $out;
}

/* ---------- ۴) محتوای یکتای زیرِ توضیحات ---------- */
function ap_sp_extra_html($pid) {
    static $cache = [];
    $pid = (int) $pid;
    if (isset($cache[$pid])) return $cache[$pid];
    $i = ap_sp_info($pid);
    $ps = $i['part'] ? $i['part'][0] : '';
    $K = ($ps !== '' && function_exists('ap_art_part_knowledge')) ? (ap_art_part_knowledge()[$ps] ?? null) : null;
    $X = ($ps !== '' && function_exists('ap_kx')) ? (ap_kx()[$ps] ?? null) : null;
    $e = 'esc_html';
    $rows = [];
    $rows[] = [$i['part'] ? 'نام قطعه' : 'نام محصول', $e($i['pname'])];
    if ($i['en'] !== '') $rows[] = ['نام انگلیسی', '<span dir="ltr">' . $e($i['en']) . '</span>'];
    if ($i['car'] !== '') $rows[] = ['خودروی سازگار', $e($i['car']) . ($i['carEn'] !== '' ? ' <span dir="ltr">(' . $e($i['carEn']) . ')</span>' : '')];
    if ($i['years'] !== '') $rows[] = ['سال ساخت', $e($i['years'])];
    if ($i['trims']) $rows[] = ['تیپ‌ها', $e(implode('، ', array_slice($i['trims'], 0, 10)))];
    if ($i['oem'] !== '') $rows[] = ['کد فنی (OEM)', '<span dir="ltr">' . $e($i['oem']) . '</span>'];
    foreach ($i['groups'] as $g) if (!empty($g['options']) && !empty($g['label'])) $rows[] = [$e($g['label']), $e(implode('، ', array_slice((array) $g['options'], 0, 12)))];
    if ($i['cat']) { $cl = get_term_link($i['cat']); $rows[] = ['دسته', is_wp_error($cl) ? $e($i['cat']->name) : '<a href="' . esc_url($cl) . '">' . $e($i['cat']->name) . '</a>']; }
    $rows[] = ['قیمت', $i['price'] > 0 ? 'از ' . $e(ap_sp_money($i['price'])) : 'استعلامِ روزانه (تماس یا واتساپ)'];
    $rows[] = ['کد کالا', '<span dir="ltr">CT-' . (int) $pid . '</span>'];

    $h = '<section class="sp-x"><h3>مشخصات و سازگاری ' . $e($i['full']) . '</h3><table class="sp-t"><tbody>';
    foreach ($rows as $r) $h .= '<tr><th scope="row">' . $r[0] . '</th><td>' . $r[1] . '</td></tr>';
    $h .= '</tbody></table>';
    $li = function ($a) use ($e) { return '<ul><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ul>'; };
    if ($K && $K[0]) $h .= '<h3>علائم خرابی ' . $e($i['full']) . '</h3>' . $li($K[0]);
    if ($K && $K[1] !== '') $h .= '<h3>زمان تعویض</h3><p>' . $e($K[1]) . '. ' . $e($K[2]) . '</p>';
    if ($X && $X[0]) $h .= '<h3>چه چیزهایی عمرِ ' . $e($i['pname']) . ' را کم می‌کند؟</h3>' . $li($X[0]);
    if ($X && $X[3]) $h .= '<h3>نکات نگهداری</h3>' . $li($X[3]);

    $faq = ap_sp_faq($pid);
    if ($faq) {
        $h .= '<h3>پرسش‌های پرتکرار درباره‌ی ' . $e($i['full']) . '</h3><div class="sp-faq">';
        foreach ($faq as $q) $h .= '<details><summary>' . $e($q[0]) . '</summary><p>' . $e($q[1]) . '</p></details>';
        $h .= '</div>';
    }

    /* لینک‌های داخلی */
    $links = function ($title, $items) use ($e) {
        if (!$items) return '';
        $o = '<h3>' . $e($title) . '</h3><ul class="sp-links">';
        foreach ($items as $it) $o .= '<li><a href="' . esc_url($it[0]) . '">' . $e($it[1]) . '</a></li>';
        return $o . '</ul>';
    };
    if ($i['model']) {
        $sib = get_posts(['post_type' => 'ap_product', 'post_status' => 'publish', 'numberposts' => 40, 'post__not_in' => [$pid], 'orderby' => 'ID', 'order' => 'ASC',
            'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false,
            'tax_query' => [['taxonomy' => 'ap_vehicle', 'terms' => (int) $i['model']->term_id, 'include_children' => true]]]);
        $items = [];
        foreach ($sib as $s) $items[] = [get_permalink($s), trim(explode('|', $s->post_title)[0])];
        $h .= $links('سایر قطعات ' . $i['car'], $items);
    }
    if ($i['model'] && $i['brand'] && $ps !== '' && function_exists('ap_parts_seed_slug')) {
        $kids = get_terms(['taxonomy' => 'ap_vehicle', 'parent' => (int) $i['brand']->term_id, 'hide_empty' => false, 'number' => 60]);
        $names = [];
        if (!is_wp_error($kids)) foreach ($kids as $k) {
            if ((int) $k->term_id === (int) $i['model']->term_id) continue;
            $names[] = ap_parts_seed_slug($i['brandShort'], function_exists('ap_lp_short') ? ap_lp_short($k) : $k->slug, $ps);
        }
        if ($names) {
            $oth = get_posts(['post_type' => 'ap_product', 'post_status' => 'publish', 'post_name__in' => $names, 'numberposts' => 12, 'orderby' => 'ID', 'order' => 'ASC',
                'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false]);
            $items = [];
            foreach ($oth as $s) $items[] = [get_permalink($s), trim(explode('|', $s->post_title)[0])];
            $h .= $links($i['pname'] . ' برای سایر مدل‌های ' . $i['brandFa'], $items);
        }
    }
    $h .= $links('مقاله‌های مرتبط', ap_sp_articles($i));
    $more = [];
    if ($i['model']) {
        $ml = get_term_link($i['model']);
        if (!is_wp_error($ml)) {
            if ($i['cat']) $more[] = [trailingslashit($ml) . 'part/' . $i['cat']->slug . '/', 'همه‌ی ' . $i['cat']->name . ' ' . $i['car']];
            $more[] = [$ml, 'همه‌ی قطعات ' . $i['car']];
        }
        if (!empty($i['brandShort']) && !empty($i['modelShort'])) $more[] = [home_url('/parts-price/' . $i['brandShort'] . '/' . $i['modelShort'] . '/'), 'لیست قیمت قطعات ' . $i['car']];
    }
    if ($i['brand']) { $bl = get_term_link($i['brand']); if (!is_wp_error($bl)) $more[] = [$bl, 'لوازم یدکی ' . $i['brandFa']]; }
    $h .= $links('بیشتر ببینید', $more);
    return $cache[$pid] = $h . '</section>';
}
function ap_sp_css() {
    return '<style>.sp-x h3{font-size:16px;font-weight:800;margin:22px 0 10px;color:var(--text,#201f2b)}.sp-x ul{padding-right:20px;margin:0 0 10px}.sp-x li{margin-bottom:4px}'
        . '.sp-t{width:100%;border-collapse:collapse;font-size:14px;margin-bottom:6px}.sp-t th,.sp-t td{padding:9px 10px;border-bottom:1px solid var(--border,#e6e4ee);text-align:right;vertical-align:top;line-height:1.9}'
        . '.sp-t th{width:34%;font-weight:700;color:var(--text,#201f2b);white-space:nowrap}.sp-t a,.sp-links a{color:var(--accent,#B3122E);text-decoration:none}'
        . '.sp-faq details{border:1px solid var(--border,#e6e4ee);border-radius:12px;padding:10px 14px;margin-bottom:8px}.sp-faq summary{cursor:pointer;font-weight:700;color:var(--text,#201f2b);line-height:1.9}.sp-faq p{margin:8px 0 2px}'
        . '.sp-links{list-style:none;padding:0!important;display:flex;flex-wrap:wrap;gap:8px}.sp-links li{margin:0}.sp-links a{display:block;border:1px solid var(--border,#e6e4ee);border-radius:999px;padding:5px 12px;font-size:13px;line-height:1.8}'
        . '@media (max-width:560px){.sp-t th{width:40%;white-space:normal}}</style>';
}

/* ---------- ۳) اسکیما ---------- */
function ap_sp_crumbs($pid) {
    $i = ap_sp_info($pid);
    $c = [['صفحه اصلی', home_url('/')]];
    if ($i['brand']) { $l = get_term_link($i['brand']); if (!is_wp_error($l)) $c[] = ['لوازم یدکی ' . $i['brandFa'], $l]; }
    if ($i['model']) {
        $l = get_term_link($i['model']);
        if (!is_wp_error($l)) {
            $c[] = ['قطعات ' . $i['car'], $l];
            if ($i['cat']) $c[] = [$i['cat']->name . ' ' . $i['car'], trailingslashit($l) . 'part/' . $i['cat']->slug . '/'];
        }
    } elseif ($i['cat']) { $l = get_term_link($i['cat']); if (!is_wp_error($l)) $c[] = [$i['cat']->name, $l]; }
    $c[] = [$i['full'], $i['url']];
    return $c;
}
function ap_sp_schema($pid, $reviews = 0) {
    $i = ap_sp_info($pid);
    $imgs = function_exists('ap_gallery_urls') ? array_values(array_filter((array) ap_gallery_urls($pid))) : [];
    $desc = $i['short'] !== '' ? $i['short'] : wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $pid)), 40, '...');
    $p = ['@type' => 'Product', '@id' => $i['url'] . '#product', 'name' => $i['full'], 'url' => $i['url'], 'description' => $desc, 'sku' => 'CT-' . (int) $pid, 'inLanguage' => 'fa-IR'];
    if ($i['en'] !== '') $p['alternateName'] = $i['en'];
    if ($i['oem'] !== '') $p['mpn'] = $i['oem'];
    if ($i['cat']) $p['category'] = $i['cat']->name;
    if ($imgs) $p['image'] = $imgs;
    if ($i['model']) {
        $car = ['@type' => 'Car', 'name' => $i['carEn'] !== '' ? $i['carEn'] : $i['car'], 'alternateName' => $i['car'], 'brand' => ['@type' => 'Brand', 'name' => $i['brandEn']]];
        if (!empty($i['modelEn'])) $car['model'] = $i['modelEn'];
        $p['isAccessoryOrSparePartFor'] = $car;
    }
    $vp = function_exists('ap_variant_prices') ? array_values((array) ap_variant_prices($pid)) : [];
    $base = (int) get_post_meta($pid, '_ap_price', true);
    // A listed price alone does not establish stock or condition.
    $all = array_values(array_filter(array_merge($vp, [$base]), static function ($value) {
        return is_numeric($value) && $value > 0;
    }));
    if ($all) {
        $offer = ['priceCurrency' => 'IRR', 'url' => $i['url']];
        if (min($all) == max($all)) {
            $offer += ['@type' => 'Offer', 'price' => min($all) * 10];
        } else {
            $offer += ['@type' => 'AggregateOffer', 'lowPrice' => min($all) * 10, 'highPrice' => max($all) * 10];
        }
        $p['offers'] = $offer;
    }
    $graph = [$p];
    $items = [];
    foreach (ap_sp_crumbs($pid) as $n => $c) $items[] = ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $c[0], 'item' => $c[1]];
    $graph[] = ['@type' => 'BreadcrumbList', '@id' => $i['url'] . '#breadcrumb', 'itemListElement' => $items];
    $faq = ap_sp_faq($pid);
    if ($faq) {
        $qa = [];
        foreach ($faq as $q) $qa[] = ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]];
        $graph[] = ['@type' => 'FAQPage', '@id' => $i['url'] . '#faq', 'mainEntity' => $qa];
    }
    return '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
}

/* نسخه‌ی HTMLِ صفحه‌ی محصول برای خزنده‌ها (همون محتوایی که مشتری بعد از اجرای جاوااسکریپت می‌بینه) */
function ap_sp_ssr($pid) {
    $i = ap_sp_info($pid);
    $imgs = function_exists('ap_gallery_urls') ? array_values(array_filter((array) ap_gallery_urls($pid))) : [];
    $nav = [];
    $crumbs = ap_sp_crumbs($pid);
    foreach ($crumbs as $n => $c) $nav[] = $n === count($crumbs) - 1 ? '<span>' . esc_html($c[0]) . '</span>' : '<a href="' . esc_url($c[1]) . '">' . esc_html($c[0]) . '</a>';
    return '<main id="apSsr"><nav aria-label="مسیر">' . implode(' › ', $nav) . '</nav><h1>' . esc_html($i['fa']) . '</h1>'
        . ($i['en'] !== '' ? '<p lang="en" dir="ltr">' . esc_html($i['en']) . '</p>' : '')
        . ($imgs ? '<img src="' . esc_url($imgs[0]) . '" alt="' . esc_attr($i['full']) . '" width="600" height="600">' : '')
        . ($i['short'] !== '' ? '<p>' . esc_html($i['short']) . '</p>' : '')
        . '<p>' . ($i['price'] > 0 ? 'قیمت: از ' . esc_html(ap_sp_money($i['price'])) : 'برای قیمتِ روز تماس بگیرید') . '</p>'
        . '<div>' . apply_filters('the_content', get_post_field('post_content', $pid)) . ap_sp_extra_html($pid) . '</div></main>';
}

/* ---------- ۵) نامِ برند در اسکیمای Rank Math (در تنظیمات «Person» با نامِ سایتِ دیگه‌ای مونده بود) ---------- */
add_filter('rank_math/json_ld', function ($data) {
    if (!is_array($data) || !function_exists('ap_lp_org_schema')) return $data;
    $org = ap_lp_org_schema()[1];
    foreach ($data as $k => $e) {
        if (!is_array($e) || empty($e['@type'])) continue;
        $types = (array) $e['@type'];
        $isOwner = isset($e['@id']) && preg_match('~#(person|organization)$~', (string) $e['@id']);
        $wrongName = in_array('Person', $types, true) && preg_match('/NEXV|نکس/iu', (string) ($e['name'] ?? ''));
        if (!$isOwner && !$wrongName) continue;
        $data[$k]['@type'] = $org['@type'];
        $data[$k]['name'] = $org['name'];
        foreach (['alternateName', 'url', 'telephone', 'description', 'address', 'areaServed', 'sameAs'] as $f) if (empty($data[$k][$f])) $data[$k][$f] = $org[$f];
        if (empty($data[$k]['logo']) && !empty($e['image'])) $data[$k]['logo'] = $e['image'];
    }
    return $data;
}, 120);
/* یک‌بار: نامِ سایت در تنظیماتِ Rank Math هم درست می‌شه (فقط اگه هنوز نامِ سایتِ دیگه رو داشته باشه) */
add_action('init', function () {
    if (get_option('ap_rm_name_fix_v1')) return;
    update_option('ap_rm_name_fix_v1', time(), false);
    $o = get_option('rank-math-options-titles');
    if (!is_array($o)) return;
    $site = get_bloginfo('name') ?: ap_sp_site();
    $ch = false;
    foreach (['knowledgegraph_name', 'website_name', 'website_alternate_name'] as $f) {
        if (!empty($o[$f]) && preg_match('/NEXV|نکس/iu', (string) $o[$f])) { $o[$f] = $f === 'website_alternate_name' ? 'CarTehran' : ($f === 'website_name' ? ap_sp_site() : $site); $ch = true; }
    }
    if ($ch) update_option('rank-math-options-titles', $o);
}, 60);
