<?php
if (!defined('ABSPATH')) { exit; }

/**
 * مقاله‌ها (آذر ۱۴۰۵):
 * ۱) ایمپورتِ یک‌باره‌ی مقاله‌های دست‌نویس از seed/articles-*.json (فیلدِ rel = محصولاتِ مرتبط).
 * ۲) «محصولاتِ مرتبط» زیرِ هر مقاله: از متای _ap_rel ({"veh":"mvm","cats":["brake-pads"]})، وگرنه
 *    از روی کلمه‌های عنوان (برند + نوعِ قطعه) حدس زده می‌شه.
 * ۳) تولیدِ خودکار: برای هر «مدل + قطعه» که محصول داره چهار مقاله («راهنمای خرید و قیمت»، «علائم خرابی»،
 *    «آموزش تعویض»، «عمر مفید و نگهداری») با داده‌ی واقعیِ همون محصول؛ اول تا AP_ART_TARGET مقاله پشتِ سرِ هم،
 *    بعد روزی AP_ART_DAILY تا (ساعتِ ۱۶ تهران)؛ تکراری ساخته نمی‌شه (_ap_gen_key). جزئیات: بخشِ ۳ همین فایل.
 */

define('AP_ART_DAILY', 30);

/* دانشِ هر نوعِ قطعه: [علائمِ خرابی، زمان/دوره‌ی تعویض، نکته‌ی خرید] */
function ap_art_part_knowledge() {
    return [
        'front-brake-pads' => [['صدای جیرجیر یا سوت هنگام ترمز', 'طولانی‌تر شدنِ مسافتِ توقف', 'لرزش پدال یا فرمان هنگام ترمز', 'روشن شدنِ چراغِ هشدارِ لنت (در خودروهای مجهز)'], 'معمولاً هر ۲۰ تا ۴۰ هزار کیلومتر؛ بسته به سبکِ رانندگی و ترافیکِ شهری', 'لنتِ هر دو چرخِ یک محور رو با هم عوض کنید و ضخامتِ دیسک رو هم بررسی کنید.'],
        'rear-brake-pads'  => [['صدای سایش از چرخ‌های عقب', 'ضعیف شدنِ ترمز دستی', 'کشیدنِ خودرو به یک سمت هنگام ترمز', 'گردِ ترمزِ زیاد روی رینگ‌های عقب'], 'معمولاً هر ۴۰ تا ۶۰ هزار کیلومتر', 'بعد از تعویض، چند ترمزِ نرم برای آب‌بندیِ لنت بگیرید.'],
        'front-bumper'     => [['ترک یا شکستگی بعد از تصادف', 'شل شدن یا افتادنِ گیره‌ها', 'تغییرِ فاصله‌ی درز با گلگیر و چراغ'], 'بعد از برخورد یا وقتی ترمیم دیگه به‌صرفه نیست', 'سپر به‌صورتِ خام عرضه می‌شه؛ هزینه‌ی رنگ رو هم در نظر بگیرید و محلِ سنسورها رو چک کنید.'],
        'rear-bumper'      => [['ترک یا فرورفتگی بعد از پارک', 'خراب شدنِ محلِ سنسورِ پارک', 'لق شدنِ سپر'], 'بعد از برخورد یا آسیبِ جدی', 'اگه خودرو سنسور پارک داره، سپرِ سوراخ‌دار رو انتخاب کنید.'],
        'headlight'        => [['زرد و کدر شدنِ طلق', 'بخار یا آب گرفتنِ داخلِ چراغ', 'شکستگیِ پایه‌ها یا طلق', 'کاهشِ نورِ مفید در شب'], 'وقتی طلق ترک خورده، پایه شکسته یا آب‌بندی از بین رفته', 'سمتِ چراغ (راست یا چپ) و نوعِ لامپ (هالوژن، زنون یا LED) رو قبل از سفارش مشخص کنید.'],
        'taillight'        => [['ترک خوردنِ طلق', 'آب گرفتنِ چراغ', 'خاموش شدنِ بخشی از چراغ (به‌خصوص مدل‌های LED)'], 'بعد از ضربه یا خرابیِ مدارِ LED', 'سمتِ چراغ رو مشخص کنید؛ در مدل‌های LED معمولاً کلِ چراغ تعویض می‌شه.'],
        'side-mirror'      => [['شکستنِ شیشه یا قاب', 'کار نکردنِ موتورِ تنظیم یا تاشو', 'لرزشِ آینه در سرعت'], 'بعد از ضربه یا خرابیِ موتورِ برقی', 'سمت و نوعِ آینه (دستی، برقی یا برقیِ تاشو) رو مشخص کنید.'],
        'front-fender'     => [['فرورفتگی یا پارگی بعد از تصادف', 'زنگ‌زدگیِ لبه‌ها', 'به‌هم‌ریختنِ فاصله‌ی درزها'], 'وقتی صافکاری به‌صرفه نیست', 'گلگیر آسترخورده و آماده‌ی رنگه؛ سمتِ گلگیر رو مشخص کنید.'],
        'hood'             => [['فرورفتگی یا تاب برداشتن', 'بسته نشدنِ درست یا لرزش در سرعت', 'زنگ‌زدگی'], 'بعد از تصادفِ جلو', 'محلِ لولا و قفل رو با قطعه‌ی قبلی مقایسه کنید.'],
        'grille'           => [['شکستگیِ پره‌ها', 'افتادنِ آرم یا گیره‌ها', 'رنگ‌پریدگی'], 'بعد از ضربه یا شکستگی', 'مدلِ جلوپنجره (قبل یا بعد از فیس‌لیفت) رو با عکسِ خودرو تطبیق بدید.'],
        'radiator'         => [['بالا رفتنِ آمپرِ دما', 'نشتیِ آب یا ضدیخ زیرِ خودرو', 'کم شدنِ مداومِ آبِ رادیاتور', 'گرفتگی یا خوردگیِ پره‌ها'], 'هنگامِ نشتی یا گرفتگیِ شدید؛ معمولاً بعد از ۸ تا ۱۰ سال', 'بعد از نصب، سیستم رو با ضدیخِ مناسب پر و هواگیری کنید.'],
        'oil-filter'       => [['کثیف شدنِ سریعِ روغن', 'روشن شدنِ چراغِ فشارِ روغن', 'صدای بیشترِ موتور در استارتِ سرد'], 'در هر بار تعویضِ روغن (معمولاً هر ۵ تا ۱۰ هزار کیلومتر)', 'واشرِ فیلتر رو قبل از بستن با کمی روغن چرب کنید.'],
        'air-filter'       => [['افزایشِ مصرفِ سوخت', 'افت قدرت و شتاب', 'کثیفی و گردوغبارِ زیاد روی فیلتر'], 'هر ۱۰ تا ۱۵ هزار کیلومتر؛ در مناطقِ پرگردوغبار زودتر', 'فیلتر رو با فوت کردن تمیز نکنید؛ تعویضش ارزون‌تر و مطمئن‌تره.'],
        'spark-plugs'      => [['سخت روشن شدن', 'لرزشِ موتور در درجا', 'افزایشِ مصرفِ سوخت', 'ریپ زدن هنگامِ شتاب'], 'شمعِ معمولی ۲۰ تا ۳۰ هزار، پلاتینیوم/ایریدیوم ۶۰ تا ۱۰۰ هزار کیلومتر', 'همه‌ی شمع‌ها رو با هم و با گشتاورِ استاندارد عوض کنید.'],
        'front-brake-discs'=> [['لرزشِ فرمان هنگامِ ترمز', 'شیار یا لبه‌ی عمیق روی دیسک', 'کمتر شدنِ ضخامت از حدِ مجاز'], 'معمولاً هر دو بار تعویضِ لنت یکبار', 'دیسک‌های هر محور رو با هم و همراهِ لنتِ نو عوض کنید.'],
        'front-shock-absorbers' => [['تکان خوردنِ زیاد در دست‌انداز', 'روغن‌ریزی از بدنه‌ی کمک', 'شیرجه رفتنِ جلو هنگامِ ترمز', 'سایشِ نامنظمِ لاستیک'], 'معمولاً هر ۶۰ تا ۸۰ هزار کیلومتر', 'کمک‌فنرهای هر محور رو با هم عوض کنید و بعدش تنظیمِ فرمان انجام بدید.'],
        'rear-shock-absorbers'  => [['نشستنِ عقبِ خودرو زیرِ بار', 'تکان‌های ادامه‌دار بعد از دست‌انداز', 'روغن‌ریزی'], 'معمولاً هر ۶۰ تا ۸۰ هزار کیلومتر', 'کمک‌فنرهای عقب رو جفتی عوض کنید.'],
        'front-control-arm'=> [['صدای تق‌تق در دست‌انداز', 'کشیدنِ فرمان به یک سمت', 'لقیِ فرمان', 'سایشِ لبه‌ی لاستیک'], 'وقتی سیبک یا بوش‌ها لق شدن', 'بعد از تعویضِ طبق حتماً تنظیمِ فرمان (تنظیم باد) انجام بدید.'],
        'fog-light'        => [['شکستنِ طلق', 'آب گرفتنِ چراغ', 'کار نکردنِ لامپ با وجودِ سالم بودن'], 'بعد از ضربه از جلو', 'سمتِ چراغ رو مشخص کنید.'],
        'ac-condenser'     => [['خنک نکردنِ کولر', 'نشتیِ گاز (لکه‌ی روغنی روی کندانسور)', 'سوراخ شدن با سنگ‌ریزه'], 'هنگامِ نشتی یا آسیب', 'بعد از نصب، سیستم باید وکیوم و شارژِ گاز بشه.'],
        'cabin-filter'     => [['بوی نامطبوع از دریچه‌ها', 'ضعیف شدنِ بادِ کولر و بخاری', 'بخار گرفتنِ شیشه‌ها'], 'هر ۱۰ تا ۱۵ هزار کیلومتر یا سالی یک بار', 'جهتِ جریانِ هوا (فلشِ روی فیلتر) رو موقعِ نصب رعایت کنید.'],
        'car-battery'      => [['کند استارت خوردن', 'خاموش شدنِ چراغ‌ها هنگامِ استارت', 'سفیدک زدنِ قطب‌ها', 'تمام شدنِ شارژ بعد از چند روز پارک'], 'معمولاً هر ۲ تا ۴ سال', 'آمپر و جهتِ قطب‌ها باید با باتریِ قبلی یکی باشه.'],
        'wiper-blades'     => [['خط انداختن روی شیشه', 'صدای جیرجیر', 'پاک نکردنِ کاملِ آب'], 'سالی یک بار یا با دیدنِ خط روی شیشه', 'طولِ تیغه‌ی راننده و شاگرد معمولاً فرق داره.'],
        'fuel-filter'      => [['افت قدرت در سربالایی', 'ریپ زدن در سرعتِ بالا', 'سخت روشن شدن'], 'معمولاً هر ۲۰ تا ۴۰ هزار کیلومتر', 'جهتِ جریانِ سوخت روی فیلتر رو رعایت کنید.'],
        'timing-belt-kit'  => [['صدای سوت یا تق‌تق از جلوی موتور', 'ترک‌خوردگیِ تسمه', 'رسیدن به کیلومترِ تعویض'], 'طبقِ دفترچه؛ معمولاً هر ۶۰ تا ۹۰ هزار کیلومتر', 'تسمه، هرزگرد و تسمه‌سفت‌کن رو با هم عوض کنید؛ پاره شدنِ تسمه به موتور آسیبِ جدی می‌زنه.'],
        'water-pump'       => [['نشتیِ آب از جلوی موتور', 'بالا رفتنِ دمای موتور', 'صدای زوزه از واترپمپ'], 'معمولاً همراهِ تعویضِ تسمه تایم', 'واشرِ نو و ضدیخِ مناسب استفاده کنید.'],
        'alternator'       => [['روشن شدنِ چراغِ باتری روی آمپر', 'ضعیف شدنِ نورِ چراغ‌ها', 'خالی شدنِ باتری در حینِ رانندگی'], 'هنگامِ خرابیِ ذغال، دیود یا بلبرینگ', 'قبل از تعویض، ولتاژِ شارژ (حدود ۱۴ ولت) رو اندازه بگیرید.'],
        'starter-motor'    => [['صدای تق بدونِ چرخیدنِ موتور', 'کند چرخیدن با باتریِ سالم', 'صدای سایش هنگامِ استارت'], 'هنگامِ خرابی؛ معمولاً بعد از ۱۵۰ هزار کیلومتر', 'اول باتری و اتصالاتِ برق رو چک کنید.'],
        'ignition-coil'    => [['لرزش و ریپِ موتور', 'روشن شدنِ چراغِ چک', 'افت قدرت و افزایشِ مصرف'], 'هنگامِ خرابی', 'معمولاً با دیاگ مشخص می‌شه کدوم کویل خرابه.'],
        'tires'            => [['آج کمتر از ۱.۶ میلی‌متر یا رسیدن به شاخصِ سایش', 'ترک‌خوردگیِ دیواره یا باد کردگی (قلمبه شدن)', 'لرزشِ فرمان در سرعت', 'سایشِ نامنظم یا یک‌طرفه', 'گذشتنِ بیش از ۵ سال از تاریخِ تولید (DOT)'], 'معمولاً هر ۴۰ تا ۶۰ هزار کیلومتر یا هر ۵ سال، هر کدوم زودتر رسید', 'سایز رو از دیواره‌ی لاستیکِ فعلی بخونید؛ لاستیک‌های هر محور رو با هم عوض کنید و بعد از نصب بالانس و تنظیم باد انجام بدید.'],
        'engine-oil'       => [['تیره و غلیظ شدنِ روغن', 'کم شدنِ سطحِ روغن بینِ دو سرویس', 'صدای بیشترِ موتور', 'روشن شدنِ چراغِ فشارِ روغن'], 'روغنِ معمولی هر ۵ هزار و تمام‌سنتتیک هر ۸ تا ۱۰ هزار کیلومتر', 'گرانروی و استانداردِ API رو دقیقاً طبقِ دفترچه انتخاب کنید و فیلترِ روغن رو هم همزمان عوض کنید.'],
        'coolant'          => [['بالا رفتنِ آمپرِ دما', 'تغییرِ رنگ یا کدر شدنِ ضدیخ', 'رسوب در مخزن', 'کم شدنِ مداومِ سطحِ مخزن'], 'هر دو سال یک بار', 'ضدیخ‌های با رنگ و پایه‌ی متفاوت رو مخلوط نکنید؛ نوعِ غلیظ رو با آبِ مقطر رقیق کنید.'],
        'brake-fluid'      => [['اسفنجی یا عمیق شدنِ پدال', 'تیره شدنِ روغن در مخزن', 'کم شدنِ سطحِ مخزن (نشانه‌ی نشتی یا تمام شدنِ لنت)'], 'معمولاً هر دو سال یک بار همراهِ هواگیری', 'استاندارد (DOT 4 یا DOT 3) رو از روی درِ مخزن ببینید و از ظرفِ پلمب استفاده کنید.'],
        'clutch-kit'       => [['بالا رفتنِ دور بدونِ افزایشِ سرعت', 'سفت شدنِ پدال', 'سخت جا رفتنِ دنده', 'بوی سوختگی'], 'معمولاً هر ۸۰ تا ۱۲۰ هزار کیلومتر', 'دیسک، صفحه و بلبرینگ رو با هم عوض کنید.'],
    ];
}

/* ---------- ۱) مقاله‌های دست‌نویس از seed ---------- */
/* با اولین بازدید (نه فقط باز کردنِ پیشخوان) ایمپورت می‌شن */
add_action('init', function () {
    if (get_transient('ap_article_seed_lock')) return;
    $done = (array) get_option('ap_article_seed_done', []);
    $files = (array) glob(get_template_directory() . '/seed/articles-*.json');
    $todo = array_filter($files, function ($f) use ($done) { return !in_array(basename($f), $done, true); });
    if (!$todo) return;
    set_transient('ap_article_seed_lock', 1, 120);
    foreach ($todo as $file) {
        foreach ((array) json_decode((string) file_get_contents($file), true) as $a) {
            $slug = sanitize_title($a['slug'] ?? '');
            if ($slug === '' || empty($a['title']) || get_page_by_path($slug, OBJECT, 'ap_article')) continue;
            $id = wp_insert_post(['post_type' => 'ap_article', 'post_status' => 'publish', 'post_name' => $slug,
                'post_title' => sanitize_text_field($a['title']), 'post_excerpt' => sanitize_textarea_field($a['excerpt'] ?? ''),
                'post_content' => wp_kses_post($a['content'] ?? '')]);
            if (!$id || is_wp_error($id)) continue;
            if (!empty($a['rel'])) update_post_meta($id, '_ap_rel', wp_json_encode($a['rel'], JSON_UNESCAPED_UNICODE));
            ap_art_seo_meta($id, $a['title'], $a['excerpt'] ?? '', $a['kw'] ?? '');
        }
        $done[] = basename($file);
    }
    update_option('ap_article_seed_done', $done, false);
    delete_transient('ap_article_seed_lock');
    if (function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['articles']);
}, 30);

function ap_art_seo_meta($id, $title, $excerpt, $kw = '') {
    $fa = trim(explode('|', $title)[0]);
    update_post_meta($id, 'rank_math_title', $fa . ' %sep% %sitename%');
    update_post_meta($id, 'rank_math_description', mb_substr(wp_strip_all_tags($excerpt), 0, 158));
    if ($kw !== '') update_post_meta($id, 'rank_math_focus_keyword', $kw);
}

/* عنوانِ نمایشی (فقط بخشِ فارسیِ «فارسی | English») */
function ap_art_display_title($t) { return trim(explode('|', (string) $t)[0]); }

/* ---------- ۲) محصولاتِ مرتبط ---------- */
function ap_art_guess_rel($title) {
    $t = mb_strtolower(str_replace("\u{200C}", ' ', (string) $title));
    $rel = ['cats' => []];
    $map = ['لنت' => 'brake-pads', 'brake pad' => 'brake-pads', 'دیسک' => 'brake-discs', 'سپر جلو' => 'front-bumper', 'سپر عقب' => 'rear-bumper',
            'چراغ جلو' => 'headlight', 'headlight' => 'headlight', 'چراغ عقب' => 'taillight', 'چراغ خطر' => 'taillight', 'آینه' => 'side-mirror',
            'گلگیر' => 'fender', 'کاپوت' => 'hood', 'درب موتور' => 'hood', 'جلو پنجره' => 'grille', 'رادیاتور' => 'radiator', 'مه شکن' => 'fog-light', 'مه‌شکن' => 'fog-light',
            'کمک فنر' => 'suspension', 'کمک‌فنر' => 'suspension', 'طبق' => 'suspension', 'جلوبندی' => 'suspension',
            'فیلتر' => 'engine-parts', 'تسمه' => 'engine-parts', 'واتر پمپ' => 'engine-parts', 'کلاچ' => 'engine-parts', 'روغن' => 'engine-parts',
            'لاستیک' => 'tires', 'روغن موتور' => 'oils-fluids', 'ضدیخ' => 'oils-fluids', 'روغن ترمز' => 'oils-fluids', 'شمع' => 'electric-parts', 'باتری' => 'electric-parts', 'دینام' => 'electric-parts', 'استارت' => 'electric-parts', 'کویل' => 'electric-parts', 'برف پاک کن' => 'body-parts'];
    foreach ($map as $k => $c) if (mb_strpos($t, $k) !== false && !in_array($c, $rel['cats'], true)) $rel['cats'][] = $c;
    if (function_exists('ap_lp_brands')) foreach (ap_lp_brands() as $b) {
        $names = array_filter([mb_strtolower($b['fa']), mb_strtolower(trim(preg_replace('/\s*\(.*$/u', '', $b['label']))), $b['short']]);
        $names[] = mb_strtolower(str_replace(' ', '', $b['fa']));
        foreach ($names as $n) if ($n !== '' && mb_strlen($n) > 1 && mb_strpos($t, $n) !== false) { $rel['veh'] = $b['short']; break 2; }
    }
    return $rel;
}
function ap_art_rel($aid) {
    $r = json_decode((string) get_post_meta($aid, '_ap_rel', true), true);
    return is_array($r) && $r ? $r : ap_art_guess_rel(get_the_title($aid));
}
function ap_art_veh_term($short) {
    if (is_numeric($short)) return (int) $short;
    foreach ((array) get_terms(['taxonomy' => 'ap_vehicle', 'parent' => 0, 'hide_empty' => false]) as $t) {
        if (!is_wp_error($t) && (ap_lp_short($t) === $short || $t->slug === $short)) return (int) $t->term_id;
    }
    return 0;
}
function ap_art_related_ids($aid, $limit = 8) {
    $key = 'ap_art_rel_' . (int) $aid . '_' . (function_exists('ap_lp_ver') ? ap_lp_ver() : 1);
    $c = get_transient($key);
    if (is_array($c)) return $c;
    $rel = ap_art_rel($aid);
    $tax = ['relation' => 'AND'];
    if (!empty($rel['veh'])) { $v = ap_art_veh_term($rel['veh']); if ($v) $tax[] = ['taxonomy' => 'ap_vehicle', 'terms' => $v, 'include_children' => true]; }
    if (!empty($rel['cats'])) $tax[] = ['taxonomy' => 'ap_cat', 'field' => 'slug', 'terms' => (array) $rel['cats'], 'include_children' => true];
    $args = ['post_type' => 'ap_product', 'post_status' => 'publish', 'numberposts' => $limit, 'fields' => 'ids', 'orderby' => 'rand'];
    if (count($tax) > 1) $args['tax_query'] = $tax;
    if (!empty($rel['ids'])) { $args['post__in'] = array_map('intval', (array) $rel['ids']); $args['orderby'] = 'post__in'; unset($args['tax_query']); }
    $ids = get_posts($args);
    /* اگه ترکیبِ برند + قطعه چیزی نداشت، فقط با نوعِ قطعه */
    if (!$ids && !empty($rel['cats']) && !empty($rel['veh'])) {
        $args['tax_query'] = ['relation' => 'AND', ['taxonomy' => 'ap_cat', 'field' => 'slug', 'terms' => (array) $rel['cats'], 'include_children' => true]];
        $ids = get_posts($args);
    }
    set_transient($key, $ids, 12 * HOUR_IN_SECONDS);
    return $ids;
}
function ap_art_related_html($aid) {
    $ids = ap_art_related_ids($aid);
    if (!$ids) return '';
    if (function_exists('ap_art_related_cards_html')) return ap_art_related_cards_html($ids);   /* همون کارتِ صفحه‌ی اصلی */
    $h = '<section class="art-rel"><h2>محصولاتِ مرتبط با این مقاله</h2><div class="art-rel-grid">';
    foreach ($ids as $pid) {
        $img = function_exists('ap_gallery_urls') ? (array) ap_gallery_urls($pid) : [];
        $img = $img ? $img[0] : get_the_post_thumbnail_url($pid, 'medium');
        $pr = function_exists('ap_lp_price') ? ap_lp_price($pid) : (int) get_post_meta($pid, '_ap_price', true);
        $h .= '<a class="art-rel-card" href="' . esc_url(get_permalink($pid)) . '">'
            . ($img ? '<img src="' . esc_url($img) . '" alt="" loading="lazy">' : '<span class="ph">🔧</span>')
            . '<b>' . esc_html(ap_art_display_title(get_the_title($pid))) . '</b>'
            . '<small>' . esc_html($pr > 0 ? ap_fa_digits(number_format($pr, 0, '.', '٬')) . ' تومان' : 'برای قیمت تماس بگیرید') . '</small>'
            . '<i>مشاهده و خرید ←</i></a>';
    }
    return $h . '</div></section>';
}
/* مقاله‌های مرتبط (همون برند یا همون نوعِ قطعه) */
function ap_art_more_html($aid) {
    $rel = ap_art_rel($aid);
    $args = ['post_type' => 'ap_article', 'post_status' => 'publish', 'numberposts' => 6, 'post__not_in' => [(int) $aid], 'orderby' => 'rand', 'fields' => 'ids'];
    $mq = [];
    if (!empty($rel['veh'])) $mq[] = ['key' => '_ap_rel', 'value' => '"veh":"' . $rel['veh'] . '"', 'compare' => 'LIKE'];
    if ($mq) $args['meta_query'] = $mq;
    $ids = get_posts($args);
    if (count($ids) < 3) $ids = get_posts(['post_type' => 'ap_article', 'post_status' => 'publish', 'numberposts' => 6, 'post__not_in' => [(int) $aid], 'fields' => 'ids']);
    if (!$ids) return '';
    $h = '<section class="art-more"><h2>مقاله‌های مرتبط</h2><ul>';
    foreach ($ids as $id) $h .= '<li><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(ap_art_display_title(get_the_title($id)))
        . (time() - (int) get_post_time('U', true, $id) < 48 * HOUR_IN_SECONDS ? ' <span style="display:inline-block;vertical-align:middle;background:#B3122E;color:#fff;font:800 9.5px/1 system-ui,sans-serif;letter-spacing:.5px;padding:4px 7px;border-radius:999px;margin-inline-start:4px">NEW</span>' : '') . '</a></li>';
    return $h . '</ul></section>';
}
function ap_art_css() {
    return '.art-rel,.art-more{max-width:720px;margin:22px auto 0}.art-rel h2,.art-more h2{font-size:17px;margin:0 0 12px}'
        . '.art-rel-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}'
        . '.art-rel-card{display:flex;flex-direction:column;gap:4px;background:#fff;border-radius:16px;padding:10px;text-decoration:none;color:#201f2b;box-shadow:0 8px 22px rgba(0,0,0,.06)}'
        . '.art-rel-card img,.art-rel-card .ph{width:100%;aspect-ratio:1;object-fit:contain;border-radius:12px;background:#f3f2f7;display:grid;place-items:center;font-size:30px}'
        . '.art-rel-card b{font-size:12.5px;line-height:1.7}.art-rel-card small{font-size:12px;color:#B3122E;font-weight:700}.art-rel-card i{font-style:normal;font-size:11.5px;color:#7a7788}'
        . '.art-more ul{list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:8px}.art-more a{display:block;background:#fff;border-radius:12px;padding:10px 14px;text-decoration:none;color:#201f2b;font-size:13.5px}'
        . 'html[data-theme="dark"] .art-rel-card,html[data-theme="dark"] .art-more a{background:#15141c;color:#ececf4}html[data-theme="dark"] .art-rel-card img,html[data-theme="dark"] .art-rel-card .ph{background:#1f1d28}';
}

/* ---------- ۳) تولیدِ خودکار (نسخه‌ی ۲، آذر ۱۴۰۵) ----------
 * برای هر «مدل + قطعه» که محصول داره چهار نوع مقاله ساخته می‌شه: راهنمای خرید و قیمت (guide)، علائمِ خرابی
 * (symptoms)، آموزشِ تعویض (replace) و عمرِ مفید و نگهداری (care). متن از دانشِ همون قطعه (seo-knowledge.php)
 * و داده‌ی واقعیِ همون خودرو (سال، تیپ‌ها، قیمت، گزینه‌ها) ساخته می‌شه و پرسش‌های پرتکرار + اسکیمای FAQ داره.
 * ترتیب: مدل‌ها و قطعه‌های پرجستجو اول (ap_model_rank / ap_part_rank) و به‌صورتِ «قطری» تا مقاله‌ها بینِ مدل‌های
 * مختلف پخش بشن. نشانگر نداریم: هر بار کلیدهای ساخته‌شده (_ap_gen_key) خونده می‌شه و اولین‌های ساخته‌نشده ساخته می‌شن.
 * تا رسیدن به AP_ART_TARGET مقاله، دسته‌های ۴۰تایی پشتِ سرِ هم (بعد از جواب‌دادنِ بازدیدها) ساخته می‌شن؛ بعدش روزی AP_ART_DAILY تا.
 * مقاله‌های کوتاهِ نسخه‌ی ۱ هم با همون نشانی، با متنِ جدید به‌روز می‌شن (_ap_gen_v).
 */
define('AP_ART_TARGET', 1050);
define('AP_ART_VER', 2);
function ap_art_topics() { return ['guide', 'symptoms', 'replace', 'care']; }

/* فهرستِ «مدل + قطعه»هایی که محصولِ seed دارن: [modelTermId, partSlug, productId, رتبه‌ی مدل] */
function ap_art_combos() {
    $c = get_transient('ap_art_combos_v2');
    if (is_array($c)) return $c;
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, m.meta_value AS k, tt.term_id AS veh
        FROM {$wpdb->posts} p
        JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ap_seed_key'
        JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
        JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'ap_vehicle'
        WHERE p.post_type = 'ap_product' AND p.post_status = 'publish' ORDER BY p.ID ASC");
    $parts = array_column(function_exists('ap_parts_all_list') ? ap_parts_all_list() : ap_parts_seed_list(), 0);
    usort($parts, function ($a, $b) { return strlen($b) <=> strlen($a); });
    $brandRank = [];
    if (function_exists('ap_lp_brands')) foreach (ap_lp_brands() as $i => $b) $brandRank[$b['id']] = $i;
    $pop = function_exists('ap_model_rank') ? ap_model_rank() : [];
    $modelKey = [];   /* termId => کلیدِ مرتب‌سازیِ مدل */
    $out = [];
    foreach ((array) $rows as $r) {
        $ps = '';
        foreach ($parts as $p) if (substr($r->k, -strlen('-' . $p)) === '-' . $p) { $ps = $p; break; }
        if ($ps === '') continue;
        $veh = (int) $r->veh;
        if (!isset($modelKey[$veh])) {
            $anc = get_ancestors($veh, 'ap_vehicle');
            $brand = $anc ? (int) end($anc) : $veh;
            $vt = get_term($veh, 'ap_vehicle'); $bt = get_term($brand, 'ap_vehicle');
            $short = ($bt && !is_wp_error($bt) && $vt && !is_wp_error($vt)) ? ap_lp_short($bt) . '/' . ap_lp_short($vt) : '';
            $modelKey[$veh] = isset($pop[$short]) ? [0, $pop[$short], $veh] : [1, $brandRank[$brand] ?? 999, $veh];
        }
        $out[$veh . ':' . $ps] = [$veh, $ps, (int) $r->ID, 0];
    }
    /* رتبه‌ی پیوسته‌ی مدل‌ها (۰ = پرجستجوترین) */
    uasort($modelKey, function ($a, $b) { return $a <=> $b; });
    $seq = array_flip(array_keys($modelKey));
    foreach ($out as $k => $row) $out[$k][3] = $seq[$row[0]];
    $out = array_values($out);
    set_transient('ap_art_combos_v2', $out, DAY_IN_SECONDS);
    return $out;
}
/* صفِ ساخت: [veh, ps, pid, topic] به ترتیبِ اولویت */
function ap_art_queue() {
    $pr = function_exists('ap_part_rank') ? ap_part_rank() : [];
    $q = [];
    foreach (ap_art_combos() as $c) {
        $p = $pr[$c[1]] ?? 40;
        foreach (ap_art_topics() as $ti => $topic) $q[] = [$c[3] + $p + $ti * 4, $c[3], $p, $ti, $c[0], $c[1], $c[2], $topic];
    }
    usort($q, function ($a, $b) { return [$a[0], $a[1], $a[2], $a[3]] <=> [$b[0], $b[1], $b[2], $b[3]]; });
    return $q;
}

/* متن و مشخصاتِ یک مقاله؛ null اگه داده کافی نیست */
function ap_art_build($veh, $ps, $pid, $topic) {
    if (!function_exists('ap_sp_info') || !get_post($pid)) return null;
    $i = ap_sp_info($pid);
    if (!$i['part'] || !$i['model'] || $i['part'][0] !== $ps) return null;
    [, $pname, $cslug, $cname, , $short, $para] = $i['part'];
    $K = ap_art_part_knowledge()[$ps] ?? [[], '', ''];
    $X = function_exists('ap_kx') ? (ap_kx()[$ps] ?? [[], [], '', []]) : [[], [], '', []];
    $risk = function_exists('ap_part_risk') ? (ap_part_risk()[$ps] ?? '') : '';
    $pen = ap_parts_seed_en()[$ps] ?? '';
    $car = $i['car']; $carT = $i['carTitle']; $carEn = $i['carEn'];
    $full = $pname . ' ' . $car;          /* «لنت ترمز جلو چری تیگو ۷» */
    $fullT = $pname . ' ' . $carT;        /* «لنت ترمز جلو چری تیگو ۷ (Tiggo 7)» */
    $years = $i['years']; $price = $i['price'];
    $e = 'esc_html';
    $genKey = $veh . ':' . $ps . ':' . $topic;
    $v = abs(crc32($genKey)) % 3;
    $base = get_post_field('post_name', $pid);
    $mlink = get_term_link($i['model']); $mlink = is_wp_error($mlink) ? home_url('/') : $mlink;
    $combo = trailingslashit($mlink) . 'part/' . $cslug . '/';
    $priceUrl = home_url('/parts-price/' . $i['brandShort'] . '/' . $i['modelShort'] . '/');
    $priceTxt = $price > 0 ? 'قیمتِ روزِ ' . $e($full) . ' در کار تهران از حدودِ <b>' . $e(ap_sp_money($price)) . '</b> شروع می‌شه' : 'قیمتِ ' . $e($full) . ' به‌خاطرِ نوسانِ بازار روزانه عوض می‌شه و تلفنی یا در واتساپ اعلام می‌شه';
    $ul = function ($a) use ($e) { return $a ? '<ul><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ul>' : ''; };
    $ol = function ($a) use ($e) { return $a ? '<ol><li>' . implode('</li><li>', array_map($e, $a)) . '</li></ol>' : ''; };
    $q = ap_sp_group($i, 'کیفیت'); $brands = ap_sp_group($i, 'برند'); $side = ap_sp_group($i, 'سمت'); $type = ap_sp_group($i, 'نوع');
    /* معرفیِ خودرو با داده‌ی واقعیِ درختِ خودروها (برای هر مدل فرق می‌کنه) */
    $carLine = $e($car) . ($carEn !== '' ? ' (' . $e($carEn) . ')' : '') . ($years !== '' ? ' در سال‌های ' . $e($years) . ' عرضه شده' : '')
        . ($i['trims'] ? ($years !== '' ? ' و' : '') . ' تیپ‌های ' . $e(implode('، ', array_slice($i['trims'], 0, 6))) . ' رو داره' : '') . '.';
    $fitTxt = $i['consumable']
        ? 'مشخصه‌ی دقیق (سایز، آمپر، گرانروی یا استاندارد) رو از روی کالای فعلی یا دفترچه‌ی ' . $e($car) . ' بخونید؛ بسته به سال و تیپ ممکنه فرق کنه.'
        : 'برای اطمینان از سازگاری، کدِ فنیِ (OEM) قطعه‌ی فعلی یا شماره‌ی شاسی رو قبل از خرید برامون بفرستید.';
    /* چند قطعه‌ی دیگه‌ی همین خودرو (لینکِ داخلی) */
    static $sibCache = [];
    if (!isset($sibCache[$veh])) {
        $sibCache = [];   /* فقط آخرین مدل نگه داشته می‌شه */
        $sibCache[$veh] = get_posts(['post_type' => 'ap_product', 'post_status' => 'publish', 'numberposts' => 40, 'orderby' => 'ID', 'order' => 'ASC',
            'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false,
            'tax_query' => [['taxonomy' => 'ap_vehicle', 'terms' => (int) $veh, 'include_children' => true]]]);
    }
    $sib = array_values(array_filter($sibCache[$veh], function ($s) use ($pid) { return (int) $s->ID !== (int) $pid; }));
    $sibHtml = '';
    if ($sib) {
        $off = abs(crc32($genKey . 's')) % count($sib);
        $pick = array_slice(array_merge(array_slice($sib, $off), array_slice($sib, 0, $off)), 0, 5);
        $sibHtml = '<h2>قطعه‌های دیگرِ ' . $e($car) . '</h2><ul>';
        foreach ($pick as $s) $sibHtml .= '<li><a href="' . esc_url(get_permalink($s)) . '">' . $e(trim(explode('|', $s->post_title)[0])) . '</a></li>';
        $sibHtml .= '</ul>';
    }
    $links = '<p>📌 <a href="' . esc_url($i['url']) . '">خرید ' . $e($full) . '</a> — <a href="' . esc_url($combo) . '">همه‌ی ' . $e($cname . ' ' . $car) . '</a> — <a href="' . esc_url($priceUrl) . '">لیست قیمت قطعات ' . $e($car) . '</a></p>';
    $qualTitle = $q ? 'اورجینال یا درجه یک؟' : ($brands ? 'کدام برند را انتخاب کنیم؟' : 'کیفیتِ قطعه');
    $qualTxt = $q ? $e($pname) . ' برای ' . $e($car) . ' در ' . $e(ap_sp_digits(count($q))) . ' کیفیت (' . $e(implode('، ', $q)) . ') عرضه می‌شه. اورجینال دقیقاً مطابقِ قطعه‌ی کارخانه‌ست و بیشترین دوام رو داره؛ درجه یک (آفترمارکت) انتخابِ اقتصادی‌تریه و برای استفاده‌ی روزمره جواب می‌ده.'
        : ($brands ? 'برندهای موجود برای ' . $e($car) . ': ' . $e(implode('، ', array_slice($brands, 0, 8))) . '. برندهای شناخته‌شده قیمتِ بالاتری دارن ولی عمر و کیفیتِ یکنواخت‌تری می‌دن؛ برندهای ایرانی انتخابِ اقتصادی‌ترن.'
        : 'قطعه رو از فروشنده‌ای بخرید که اصالتش رو ضمانت می‌کنه.');
    $faq = [];

    if ($topic === 'guide') {
        $title = 'راهنمای خرید و قیمت ' . $fullT . ' | ' . trim($carEn . ' ' . $pen) . ' Buying Guide';
        $slug = $base . '-buying-guide';
        $intro = [
            "اگه دنبالِ خریدِ <b>{$e($pname)}</b> برای <b>{$e($car)}</b> هستید، این راهنما کمک می‌کنه قطعه‌ی درست رو با قیمتِ مناسب انتخاب کنید.",
            "خریدِ <b>{$e($full)}</b> وقتی ساده می‌شه که بدونید چه نوعی به ماشینتون می‌خوره و به چه نکاتی باید دقت کنید.",
            "در این مطلب همه‌ی نکاتِ مهمِ خریدِ <b>{$e($pname)}</b> مخصوصِ <b>{$e($car)}</b> رو کنارِ هم گذاشتیم.",
        ][$v];
        $tips = [];
        if ($side) $tips[] = 'سمتِ قطعه رو درست انتخاب کنید: ' . implode('، ', $side) . ' (سمتِ راست و چپ از دیدِ راننده‌ی نشسته پشتِ فرمان حساب می‌شه).';
        if ($type) $tips[] = 'نوعِ قطعه رو مشخص کنید: ' . implode('، ', $type) . '.';
        if ($K[2] !== '') $tips[] = $K[2];
        if (!empty($X[0])) $tips[] = 'اگه قطعه‌ی قبلی زودتر از موعد خراب شده، اول علتش رو برطرف کنید (مثلاً: ' . $X[0][0] . ').';
        $tips[] = 'فاکتور و ضمانتِ اصالت رو از فروشنده بگیرید.';
        $body = '<p>' . $intro . '</p><p>' . $e($para) . '</p>'
            . '<h2>سازگاری با ' . $e($car) . '</h2><p>' . $carLine . ' ' . $fitTxt . '</p>'
            . '<h2>' . $e($qualTitle) . '</h2><p>' . $qualTxt . '</p>'
            . '<h2>قبل از خرید به چه نکاتی دقت کنیم؟</h2>' . $ul($tips)
            . '<h2>قیمت ' . $e($full) . '</h2><p>' . $priceTxt . '؛ قیمتِ نهایی به گزینه‌ی انتخابی (کیفیت، برند یا سمت) بستگی داره.</p>'
            . ($K[1] !== '' ? '<h2>کی وقتِ تعویضه؟</h2><p>' . $e($K[1]) . '.' . ($K[0] ? ' نشانه‌هایی مثلِ «' . $e($K[0][0]) . '» یعنی وقتِ بازدیده.' : '') . '</p>' : '');
        $excerpt = 'راهنمای خرید ' . $full . ': سازگاری با سال و تیپ‌ها، ' . ($q ? 'تفاوت اورجینال و درجه یک' : 'انتخاب برند') . '، نکات قبل از خرید و قیمت روز.';
        $kw = 'قیمت ' . $full;
        $faq[] = ['قیمت ' . $full . ' چقدر است؟', wp_strip_all_tags($priceTxt) . '.'];
        $faq[] = [$q ? $full . ' اورجینال بهتر است یا درجه یک؟' : 'کدام برندِ ' . $pname . ' برای ' . $car . ' مناسب است؟', wp_strip_all_tags($qualTxt)];
        $faq[] = ['از کجا مطمئن شوم این قطعه به ' . $car . ' می‌خورد؟', wp_strip_all_tags($carLine . ' ' . $fitTxt)];
    } elseif ($topic === 'symptoms') {
        $title = 'علائم خرابی ' . $fullT . ' و زمان تعویض | ' . trim($carEn . ' ' . $pen) . ' Symptoms';
        $slug = $base . '-symptoms';
        $intro = [
            "<b>{$e($pname)}</b> در <b>{$e($car)}</b> هم مثلِ هر قطعه‌ی دیگه عمرِ مشخصی داره. با شناختنِ نشانه‌های خرابی، قبل از اینکه مشکل بزرگ‌تر و پرهزینه‌تر بشه اقدام کنید.",
            "چطور بفهمیم <b>{$e($full)}</b> خراب شده؟ در این مطلب علائمِ رایج، علت‌ها و زمانِ مناسبِ تعویض رو می‌خونید.",
            "اگه به خرابیِ <b>{$e($pname)}</b> ماشینِ <b>{$e($car)}</b> شک دارید، این نشانه‌ها رو یکی‌یکی بررسی کنید.",
        ][$v];
        $body = '<p>' . $intro . '</p><p>' . $carLine . '</p>'
            . '<h2>علائم خرابی ' . $e($full) . '</h2>' . $ul($K[0])
            . ($X[0] ? '<h2>چرا ' . $e($pname) . ' زودتر از موعد خراب می‌شود؟</h2>' . $ul($X[0]) : '')
            . '<h2>زمان تعویض</h2><p>' . $e($K[1]) . '. اگه یکی از نشانه‌های بالا رو دیدید، تعویض رو عقب نندازید.</p>'
            . ($risk !== '' ? '<h2>اگه تعویض رو عقب بندازیم چه می‌شه؟</h2><p>' . $e($risk) . '</p>' : '')
            . '<h2>نکته‌ی تعویض</h2><p>' . $e($K[2]) . ($X[2] !== '' ? ' زمانِ کار: ' . $e($X[2]) . '.' : '') . '</p>'
            . '<h2>قیمت قطعه‌ی جایگزین</h2><p>' . $priceTxt . '. ' . $e($short) . '</p>';
        $excerpt = 'علائم خرابی ' . $full . '، علت‌های خرابیِ زودرس، زمان مناسب تعویض و قیمت قطعه‌ی جایگزین.';
        $kw = 'علائم خرابی ' . $full;
        $faq[] = ['علائم خرابی ' . $full . ' چیست؟', implode('؛ ', $K[0]) . '.'];
        $faq[] = [$full . ' هر چند وقت یک‌بار باید عوض شود؟', $K[1] . '.'];
        if ($risk !== '') $faq[] = ['با ' . $pname . 'ِ خراب می‌شود رانندگی کرد؟', $risk];
    } elseif ($topic === 'replace') {
        if (empty($X[1])) return null;
        $title = 'آموزش تعویض ' . $fullT . '؛ مراحل، زمان و هزینه | ' . trim($carEn . ' ' . $pen) . ' Replacement';
        $slug = $base . '-replacement';
        $intro = [
            "تعویضِ <b>{$e($full)}</b> چطور انجام می‌شه و چقدر زمان می‌بره؟ در این مطلب مراحلِ کار رو قدم‌به‌قدم مرور می‌کنیم.",
            "اگه می‌خواید بدونید تعمیرکار برای تعویضِ <b>{$e($pname)}</b> روی <b>{$e($car)}</b> چه کارهایی انجام می‌ده (یا خودتون دست به آچار هستید)، این راهنما برای شماست.",
            "قبل از بردنِ <b>{$e($car)}</b> به تعمیرگاه برای تعویضِ <b>{$e($pname)}</b>، بهتره با مراحل و زمانِ کار آشنا باشید.",
        ][$v];
        $body = '<p>' . $intro . '</p><p>' . $carLine . '</p>'
            . '<h2>قبل از شروع</h2><p>خودرو رو روی سطحِ صاف پارک و موتور رو خاموش کنید. زمانِ کار: ' . $e($X[2]) . '. اگه ابزار یا تجربه‌ی کافی ندارید، کار رو به تعمیرکارِ مطمئن بسپارید؛ ' . $e($fitTxt) . '</p>'
            . '<h2>مراحل تعویض ' . $e($full) . '</h2>' . $ol($X[1])
            . '<p>جزئیاتِ باز و بست (محلِ پیچ‌ها و خارها) در هر خودرو کمی فرق داره؛ مراحلِ بالا روندِ کلیِ کار رو نشون می‌ده.</p>'
            . '<h2>بعد از تعویض</h2><p>' . $e($K[2]) . '</p>'
            . '<h2>هزینه‌ی تعویض</h2><p>' . $priceTxt . '. اجرتِ نصب بسته به شهر و تعمیرگاه فرق می‌کنه و جدا از قیمتِ قطعه حساب می‌شه.</p>'
            . '<h2>چه زمانی باید عوض بشه؟</h2><p>' . $e($K[1]) . '.</p>';
        $excerpt = 'آموزش تعویض ' . $full . ': مراحل قدم‌به‌قدم، زمان و سختی کار، نکات بعد از تعویض و هزینه.';
        $kw = 'تعویض ' . $full;
        $faq[] = ['تعویض ' . $full . ' چقدر زمان می‌برد؟', $X[2] . '.'];
        $faq[] = ['می‌توانم ' . $full . ' را خودم عوض کنم؟', 'مراحلِ کلی: ' . implode('؛ ', array_slice($X[1], 0, 3)) . ' و ... . اگه ابزار و تجربه‌ی کافی ندارید، کار رو به تعمیرکار بسپارید.'];
        $faq[] = ['بعد از تعویضِ ' . $pname . ' چه کاری لازم است؟', $K[2]];
    } else {
        if (empty($X[3])) return null;
        $title = 'عمر مفید ' . $fullT . ' و نکات نگهداری | ' . trim($carEn . ' ' . $pen) . ' Lifespan & Care';
        $slug = $base . '-lifespan-care';
        $intro = [
            "<b>{$e($full)}</b> چقدر عمر می‌کنه و چطور می‌شه دیرتر عوضش کرد؟ چند عادتِ ساده هزینه‌ی نگهداریِ ماشین رو کم می‌کنه.",
            "عمرِ <b>{$e($pname)}</b> در <b>{$e($car)}</b> فقط به کیفیتِ قطعه بستگی نداره؛ نحوه‌ی استفاده و نگهداری هم به همون اندازه مهمه.",
            "اگه می‌خواید <b>{$e($pname)}</b> ماشینتون (<b>{$e($car)}</b>) بیشتر عمر کنه، این نکات رو رعایت کنید.",
        ][$v];
        $body = '<p>' . $intro . '</p><p>' . $carLine . '</p>'
            . '<h2>عمر مفید ' . $e($full) . '</h2><p>' . $e($K[1]) . '. این عدد میانگینه و با شرایطِ رانندگی کم و زیاد می‌شه.</p>'
            . '<h2>چه چیزهایی عمرش رو کم می‌کنه؟</h2>' . $ul($X[0])
            . '<h2>نکات نگهداری</h2>' . $ul($X[3])
            . '<h2>نشانه‌های پایانِ عمر</h2>' . $ul(array_slice($K[0], 0, 3))
            . ($risk !== '' ? '<p>' . $e($risk) . '</p>' : '')
            . '<h2>قیمت ' . $e($full) . '</h2><p>' . $priceTxt . '.</p>';
        $excerpt = 'عمر مفید ' . $full . '، عواملی که عمرش را کم می‌کند، نکات نگهداری و نشانه‌های پایان عمر.';
        $kw = 'عمر ' . $full;
        $faq[] = ['عمر مفید ' . $full . ' چقدر است؟', $K[1] . '.'];
        $faq[] = ['چطور عمرِ ' . $pname . ' را بیشتر کنیم؟', implode('؛ ', $X[3]) . '.'];
        $faq[] = ['چه چیزی باعثِ خرابیِ زودرسِ ' . $pname . ' می‌شود؟', implode('؛ ', $X[0]) . '.'];
    }
    $body .= '<h2>پرسش‌های پرتکرار</h2>';
    foreach ($faq as $f) $body .= '<h3>' . $e($f[0]) . '</h3><p>' . $e($f[1]) . '</p>';
    $body .= $sibHtml . $links;
    return ['key' => $genKey, 'title' => $title, 'slug' => sanitize_title($slug), 'excerpt' => $excerpt, 'kw' => $kw, 'body' => $body, 'faq' => $faq, 'cslug' => $cslug];
}
function ap_art_save_meta($id, $a, $veh, $pid) {
    update_post_meta($id, '_ap_gen_key', $a['key']);
    update_post_meta($id, '_ap_gen_v', AP_ART_VER);
    update_post_meta($id, '_ap_faq', wp_slash(wp_json_encode($a['faq'], JSON_UNESCAPED_UNICODE)));
    update_post_meta($id, '_ap_rel', wp_slash(wp_json_encode(['veh' => (string) $veh, 'cats' => [$a['cslug']], 'ids' => [(int) $pid]], JSON_UNESCAPED_UNICODE)));
    ap_art_seo_meta($id, $a['title'], $a['excerpt'], $a['kw']);
}
/* یک مقاله برای [مدل، قطعه، نوعِ مقاله]؛ false اگه قبلاً ساخته شده یا داده کافی نیست */
function ap_art_generate_one($veh, $ps, $pid, $topic) {
    global $wpdb;
    if ($wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ap_gen_key' AND meta_value = %s LIMIT 1", $veh . ':' . $ps . ':' . $topic))) return false;
    $a = ap_art_build($veh, $ps, $pid, $topic);
    if (!$a || $a['slug'] === '' || get_page_by_path($a['slug'], OBJECT, 'ap_article')) return false;
    $id = wp_insert_post(['post_type' => 'ap_article', 'post_status' => 'publish', 'post_name' => $a['slug'], 'post_title' => $a['title'],
        'post_excerpt' => $a['excerpt'], 'post_content' => wp_slash($a['body'])]);
    if (!$id || is_wp_error($id)) return false;
    ap_art_save_meta($id, $a, $veh, $pid);
    return true;
}
/* مقاله‌های کوتاهِ نسخه‌ی قبل: همون نشانی، متنِ جدید */
function ap_art_upgrade_batch($n = 40) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare("SELECT k.post_id, k.meta_value AS gk FROM {$wpdb->postmeta} k
        JOIN {$wpdb->posts} p ON p.ID = k.post_id AND p.post_type = 'ap_article' AND p.post_status = 'publish'
        LEFT JOIN {$wpdb->postmeta} v ON v.post_id = k.post_id AND v.meta_key = '_ap_gen_v'
        WHERE k.meta_key = '_ap_gen_key' AND v.meta_id IS NULL LIMIT %d", $n));
    $done = 0;
    foreach ((array) $rows as $r) {
        $id = (int) $r->post_id;
        update_post_meta($id, '_ap_gen_v', AP_ART_VER);   /* حتی اگه نشه ساخت، دوباره سراغش نمیایم */
        $bits = explode(':', (string) $r->gk);
        if (count($bits) !== 3) continue;
        $rel = json_decode((string) get_post_meta($id, '_ap_rel', true), true);
        $pid = (int) ($rel['ids'][0] ?? 0);
        $a = $pid ? ap_art_build((int) $bits[0], $bits[1], $pid, $bits[2]) : null;
        if (!$a) continue;
        /* اسلاگ صریحاً همون قبلی می‌مونه (نشانی عوض نمی‌شه) */
        wp_update_post(['ID' => $id, 'post_name' => get_post_field('post_name', $id), 'post_title' => $a['title'], 'post_excerpt' => $a['excerpt'], 'post_content' => wp_slash($a['body'])]);
        ap_art_save_meta($id, $a, (int) $bits[0], $pid);
        $done++;
    }
    return ['found' => count((array) $rows), 'done' => $done];
}
function ap_art_count() { return (int) (wp_count_posts('ap_article')->publish ?? 0); }
function ap_art_run_batch($n = AP_ART_DAILY) {
    if (get_transient('ap_art_lock')) return 0;
    set_transient('ap_art_lock', 1, 900);
    @set_time_limit(600);
    global $wpdb;
    $made = 0;
    $have = array_flip((array) $wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_ap_gen_key'"));
    $queue = ap_art_queue();
    $tries = 0;
    foreach ($queue as $c) {
        if ($made >= $n || $tries >= $n * 8) break;
        if (isset($have[$c[4] . ':' . $c[5] . ':' . $c[7]])) continue;
        $tries++;
        if (ap_art_generate_one($c[4], $c[5], $c[6], $c[7])) $made++;
    }
    update_option('ap_art_last', ['date' => (new DateTime('now', new DateTimeZone('Asia/Tehran')))->format('Y-m-d'), 'made' => $made, 'total' => count($queue), 'have' => count($have) + $made, 'count' => ap_art_count()], false);
    if ($made && function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['articles']);
    delete_transient('ap_art_lock');
    return $made;
}
/* زمان‌بندی: هر روز ساعتِ ۱۶ به وقتِ تهران (کرانِ وردپرس + چکِ پشتیبان بعد از جواب‌دادنِ بازدیدها) */
function ap_art_next_16() {
    $tz = new DateTimeZone('Asia/Tehran');
    $d = new DateTime('today 16:00', $tz);
    if ($d->getTimestamp() <= time()) $d->modify('+1 day');
    return $d->getTimestamp();
}
add_action('init', function () { if (!wp_next_scheduled('ap_art_daily')) wp_schedule_event(ap_art_next_16(), 'daily', 'ap_art_daily'); });
add_action('ap_art_daily', function () { ap_art_run_batch(); });
add_action('shutdown', function () {
    if (get_transient('ap_art_lock') || get_transient('ap_art_tried')) return;
    $tz = new DateTimeZone('Asia/Tehran');
    $now = new DateTime('now', $tz);
    /* ۱) به‌روزرسانیِ مقاله‌های نسخه‌ی قبل  ۲) رسوندنِ تعداد به AP_ART_TARGET  ۳) سهمِ روزانه بعد از ساعتِ ۱۶ */
    $upgrade = get_option('ap_art_upgrade_v2') !== 'done';
    $boost = !$upgrade && get_option('ap_art_boost_v2') !== 'done';
    if (!$upgrade && !$boost) {
        if ((int) $now->format('G') < 16) return;
        $last = (array) get_option('ap_art_last', []);
        if (($last['date'] ?? '') === $now->format('Y-m-d')) return;
    }
    set_transient('ap_art_tried', 1, ($upgrade || $boost) ? 90 : 600);
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
    elseif (!is_admin()) return;
    @ignore_user_abort(true);
    if ($upgrade) {
        @set_time_limit(300);
        $r = ap_art_upgrade_batch(40);
        if (!$r['found']) update_option('ap_art_upgrade_v2', 'done', false);
        if (function_exists('ap_pub_cache_clear')) ap_pub_cache_clear(['articles']);
    } elseif ($boost) {
        $left = AP_ART_TARGET - ap_art_count();
        if ($left <= 0 || !ap_art_run_batch(min(40, $left))) update_option('ap_art_boost_v2', 'done', false);
    } else {
        ap_art_run_batch();
    }
}, 998);

/* =========================================================================
 * کارتِ محصول دقیقاً مثلِ صفحه‌ی اصلی (برای «محصولاتِ مرتبط» زیرِ مقاله):
 * CSS کارت‌ها (همه‌ی قانون‌های .card/.grid/... حتی داخلِ @media و حالتِ شب) و تابع‌های JS
 * (cardHtml، badgesHtml، icon، fmt و ...) مستقیم از site.html برداشته می‌شن؛ پس هر تغییری
 * در کارتِ صفحه‌ی اصلی، خودکار اینجا هم اعمال می‌شه. داده‌ی محصول‌ها هم همون لیستِ کش‌شده‌ی API.
 * ========================================================================= */
function ap_css_pick($css, $re) {
    $out = ''; $i = 0; $n = strlen($css);
    while ($i < $n) {
        $o = strpos($css, '{', $i); if ($o === false) break;
        $sel = trim(substr($css, $i, $o - $i));
        $sel = trim(preg_replace('#/\*.*?\*/#s', '', $sel));
        $d = 1; $j = $o + 1;
        while ($j < $n && $d > 0) { if ($css[$j] === '{') $d++; elseif ($css[$j] === '}') $d--; $j++; }
        $body = substr($css, $o + 1, $j - $o - 2);
        if (stripos($sel, '@media') === 0 || stripos($sel, '@supports') === 0) {
            $inner = ap_css_pick($body, $re);
            if ($inner !== '') $out .= $sel . '{' . $inner . "}\n";
        } elseif ($sel !== '' && $sel[0] !== '@' && preg_match($re, $sel)) {
            $out .= $sel . '{' . $body . "}\n";
        }
        $i = $j;
    }
    return $out;
}
function ap_js_pick($h, $name) {
    foreach (["\nfunction $name(", "\nconst $name ="] as $k) {
        $a = strpos($h, $k); if ($a === false) continue;
        $a++;
        if (strpos($k, 'function') === 1) {
            $o = strpos($h, '{', $a); $d = 1; $j = $o + 1; $n = strlen($h);
            while ($j < $n && $d > 0) { if ($h[$j] === '{') $d++; elseif ($h[$j] === '}') $d--; $j++; }
            return substr($h, $a, $j - $a) . "\n";
        }
        $eq = strpos($h, '=', $a); $rest = ltrim(substr($h, $eq + 1));
        if ($rest !== '' && $rest[0] === '{') {
            $o = strpos($h, '{', $eq); $d = 1; $j = $o + 1; $n = strlen($h);
            while ($j < $n && $d > 0) { if ($h[$j] === '{') $d++; elseif ($h[$j] === '}') $d--; $j++; }
            return substr($h, $a, $j - $a) . ";\n";
        }
        $e = strpos($h, ";\n", $a);
        return substr($h, $a, $e - $a + 1) . "\n";
    }
    return '';
}
function ap_home_card_kit() {
    static $kit = null;
    if ($kit !== null) return $kit;
    $f = get_template_directory() . '/site.html';
    $key = 'ap_card_kit_' . (int) @filemtime($f) . '_' . (int) @filemtime(__FILE__);
    $kit = get_transient($key);
    if (is_array($kit)) return $kit;
    $h = (string) @file_get_contents($f);
    $css = '';
    if (preg_match_all('#<style[^>]*>(.*?)</style>#s', $h, $m)) {
        $css = ap_css_pick(implode("\n", $m[1]), '/\.(card|grid\b|price|add-btn|cv-row|cv-chip|cv-more|spec\b|reveal|ap-call-price)/');
    }
    $js = '';
    foreach (['escHtml', 'badgesHtml', 'ICONS', 'icon', 'fmt', 'cardVariantsHtml', 'minVariantPrice', 'priceRange', 'brandCardColor', 'CONTACT_PHONE', 'CALL_PRICE_HTML', 'cardHtml'] as $nm) $js .= ap_js_pick($h, $nm);
    $kit = ['css' => $css, 'js' => $js];
    set_transient($key, $kit, WEEK_IN_SECONDS);
    return $kit;
}
/* داده‌ی چند محصول با همون شکلِ API، مستقیم از متاها (فقط همین چند تا؛ قبلاً کلِ لیستِ چند هزارتاییِ محصولات
   برای هر مقاله خونده می‌شد) */
function ap_art_items($ids) {
    if (!$ids) return [];
    $out = [];
    foreach ($ids as $id) {
        $id = (int) $id;
        if (get_post_type($id) !== 'ap_product' || get_post_status($id) !== 'publish') continue;
        $g = function_exists('ap_gallery_urls') ? array_values(array_filter((array) ap_gallery_urls($id))) : [];
        $img = $g ? $g[0] : get_the_post_thumbnail_url($id, 'medium');
        $thumb = function_exists('ap_card_thumb_url') ? ap_card_thumb_url($id) : '';
        $badge = (string) get_post_meta($id, '_ap_badge', true);
        $vp = json_decode((string) get_post_meta($id, '_ap_variant_prices', true), true);
        $vg = json_decode((string) get_post_meta($id, '_ap_variant_groups', true), true);
        $csv = function ($k) use ($id) { return array_values(array_filter(array_map('trim', explode(',', (string) get_post_meta($id, $k, true))))); };
        $out[] = ['id' => (string) $id, 'title' => get_the_title($id), 'spec' => (string) get_post_meta($id, '_ap_spec', true),
            'price' => (int) get_post_meta($id, '_ap_price', true), 'color' => (string) get_post_meta($id, '_ap_color', true),
            'ic' => get_post_meta($id, '_ap_icon', true) ?: 'disc',
            'badges' => $badge !== '' ? array_values(array_filter(array_map('trim', explode('|', $badge)), 'strlen')) : [],
            'url' => get_permalink($id), 'image' => $img ?: null, 'thumb' => ($thumb ?: $img) ?: null,
            'variantPrices' => (is_array($vp) && $vp) ? $vp : (object) [], 'variantGroups' => is_array($vg) ? $vg : [],
            'colors' => $csv('_ap_colors'), 'storages' => $csv('_ap_storages')];
    }
    return $out;
}
function ap_art_related_cards_html($ids, $title = 'محصولاتِ مرتبط با این مقاله') {
    $items = ap_art_items($ids);
    if (!$items) return '';
    $kit = ap_home_card_kit();
    $phone = (string) get_theme_mod('ap_contact_phone', '');
    /* همون ریستِ پایه‌ی صفحه‌ی اصلی (فقط داخلِ این بخش) تا کارت‌ها دقیقاً یکی بشن */
    $reset = '.art-rel,.art-rel *,.art-rel *::before,.art-rel *::after{box-sizing:border-box;margin:0;padding:0}.art-rel a{color:inherit;text-decoration:none}'
        . '.art-rel button{font-family:inherit;cursor:pointer;border:none}.art-rel img,.art-rel svg{display:block}.art-rel{font-family:Vazirmatn,Tahoma,sans-serif}';
    return '<style>' . $reset . $kit['css'] . '.art-rel{max-width:760px;margin:26px auto 0}.art-rel h2{font-size:17px;margin:0 2px 12px !important;font-weight:800}'
        . '.art-rel .grid{grid-template-columns:repeat(auto-fill,minmax(200px,1fr))}@media (max-width:520px){.art-rel .grid{grid-template-columns:repeat(2,1fr)}}.art-rel .card{cursor:pointer}</style>'
        . '<section class="art-rel"><h2>' . esc_html($title) . '</h2><div class="grid" id="artRelGrid"></div></section>'
        . '<script>(function(){window.AP_CONTACT_PHONE=' . wp_json_encode($phone) . ';' . $kit['js']
        . 'var items=' . wp_json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';'
        . 'items=items.map(function(p){p=Object.assign({badges:[],variantPrices:{},variantGroups:[],colors:[],storages:[]},p);p.price=Number(p.price)||0;'
        . 'if(typeof brandCardColor==="function")p.color=brandCardColor(p.color);if(!p.badges.length&&p.badge)p.badges=[p.badge];return p;});'
        . 'var g=document.getElementById("artRelGrid");g.innerHTML=items.map(cardHtml).join("");'
        . 'g.addEventListener("click",function(e){if(e.target.closest("a[href^=\'tel:\']"))return;var c=e.target.closest(".card");if(c&&c.dataset.url)location.href=c.dataset.url;});'
        . '})();</script>';
}
