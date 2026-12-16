<?php
/**
 * ДЕМО данни за Gnar Shop.
 *
 * ВНИМАНИЕ: съвместимостите тук са измислени за да има какво да се гледа,
 * с изключение на Drag → Pilo D24 / D83, които идват от реалния каталог.
 * Преди реален старт всяка връзка марка/модел/година → код се потвърждава
 * с Elanus или с измерване на реална част.
 *
 * Пуска се вътре в php контейнера:
 *   docker exec sites-php-apache-1 php /var/www/html/gnarshop/bin/seed.php
 */

chdir(dirname(__DIR__));
require __DIR__ . '/../autoload.php';

use Core\Db;

$pdo = Db::load();
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach (['fitments', 'product_crossrefs', 'order_items', 'orders', 'inquiries', 'products', 'bike_models', 'bike_brands', 'categories', 'admins'] as $t) {
    $pdo->exec("TRUNCATE TABLE `$t`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

/* ------------------------------------------------------------------ категории */

$categories = [
    ['ushi-za-derailyor', 'Уши за дерайльор', 'Ако ухото се счупи, колелото спира. Казваме ти кое пасва — по марка, модел и година.', 1],
    ['nakladki',          'Накладки за спирачки', 'Shimano и SRAM, resin и metallic. Бързооборотното, което държим на склад.', 2],
    ['verigi',            'Вериги и звена', '11 и 12 скорости, с заключващо звено.', 3],
    ['tubeless',          'Tubeless консумативи', 'Течност, вентили, ленти.', 4],
    ['drebno',            'Болтове и дребно', 'Болтове за ротор, за ухо, пинове за педали.', 5],
];
$catId = [];
$stm = $pdo->prepare("INSERT INTO categories (slug, name, intro, sort_order) VALUES (?, ?, ?, ?)");
foreach ($categories as $c) {
    $stm->execute($c);
    $catId[$c[0]] = (int) $pdo->lastInsertId();
}
echo "Категории: " . count($catId) . "\n";

/* --------------------------------------------------------------- марки колела */

$brands = [
    'cube'        => ['Cube', 0, ['stereo-140' => ['Stereo 140', 'trail'], 'stereo-150' => ['Stereo 150', 'enduro'], 'reaction' => ['Reaction', 'xc'], 'attention' => ['Attention', 'trail']]],
    'merida'      => ['Merida', 0, ['one-sixty' => ['One-Sixty', 'enduro'], 'one-forty' => ['One-Forty', 'trail'], 'big-trail' => ['Big Trail', 'trail'], 'ninety-six' => ['Ninety-Six', 'xc']]],
    'cross'       => ['Cross', 1, ['traction' => ['Traction', 'trail'], 'fusion' => ['Fusion', 'trail'], 'rebel' => ['Rebel', 'xc'], 'grx' => ['GRX', 'xc']]],
    'sprint'      => ['Sprint', 1, ['apolon' => ['Apolon', 'trail'], 'maverick' => ['Maverick', 'xc'], 'sintero' => ['Sintero', 'city']]],
    'drag'        => ['Drag', 1, ['tundra' => ['Tundra', 'xc'], 'grace' => ['Grace', 'trail'], 'shift' => ['Shift', 'trail']]],
    'canyon'      => ['Canyon', 0, ['spectral' => ['Spectral', 'trail'], 'neuron' => ['Neuron', 'trail'], 'torque' => ['Torque', 'enduro'], 'sender' => ['Sender', 'dh']]],
    'scott'       => ['Scott', 0, ['genius' => ['Genius', 'trail'], 'spark' => ['Spark', 'xc'], 'ransom' => ['Ransom', 'enduro'], 'aspect' => ['Aspect', 'trail']]],
    'specialized' => ['Specialized', 0, ['stumpjumper' => ['Stumpjumper', 'trail'], 'enduro' => ['Enduro', 'enduro'], 'rockhopper' => ['Rockhopper', 'xc'], 'demo' => ['Demo', 'dh']]],
    'trek'        => ['Trek', 0, ['fuel-ex' => ['Fuel EX', 'trail'], 'remedy' => ['Remedy', 'enduro'], 'marlin' => ['Marlin', 'xc'], 'session' => ['Session', 'dh']]],
    'giant'       => ['Giant', 0, ['trance' => ['Trance', 'trail'], 'reign' => ['Reign', 'enduro'], 'talon' => ['Talon', 'xc']]],
    'kellys'      => ['Kellys', 0, ['gibon' => ['Gibon', 'trail'], 'theos' => ['Theos', 'trail'], 'spider' => ['Spider', 'xc']]],
    'bergamont'   => ['Bergamont', 0, ['trailster' => ['Trailster', 'trail'], 'contrail' => ['Contrail', 'trail']]],
    'commencal'   => ['Commencal', 0, ['meta-am' => ['Meta AM', 'enduro'], 'supreme-dh' => ['Supreme DH', 'dh']]],
    'yt'          => ['YT', 0, ['capra' => ['Capra', 'enduro'], 'jeffsy' => ['Jeffsy', 'trail'], 'tues' => ['Tues', 'dh']]],
];

$brandStm = $pdo->prepare("INSERT INTO bike_brands (slug, name, is_bulgarian, sort_order) VALUES (?, ?, ?, ?)");
$modelStm = $pdo->prepare("INSERT INTO bike_models (brand_id, slug, name, discipline) VALUES (?, ?, ?, ?)");
$modelId = [];
$i = 0;
foreach ($brands as $bslug => [$bname, $isBg, $models]) {
    $brandStm->execute([$bslug, $bname, $isBg, $isBg ? $i : 100 + $i]);
    $bid = (int) $pdo->lastInsertId();
    foreach ($models as $mslug => [$mname, $disc]) {
        $modelStm->execute([$bid, $mslug, $mname, $disc]);
        $modelId["$bslug/$mslug"] = (int) $pdo->lastInsertId();
    }
    $i++;
}
echo "Марки: " . count($brands) . ", модели: " . count($modelId) . "\n";

/* -------------------------------------------------------------------- продукти */

// [sku, name, price_cents, stock, lead_days, crossrefs, fitments[[brand/model, from, to]], featured]
$hangers = [
    ['PILO-D24', 'Ухо за дерайльор Pilo D24 (универсално)', 1890, 6, 0,
        [['Marwi', 'GH-021'], ['Drag', 'DH-24']],
        [['drag/tundra', 2015, 2022], ['drag/grace', 2015, 2021], ['drag/shift', 2016, 2020]], 1],
    ['PILO-D83', 'Ухо за дерайльор Pilo D83', 1890, 4, 0,
        [['Marwi', 'GH-092'], ['Kross', 'KRH-83']],
        [['drag/grace', 2013, 2015], ['kellys/spider', 2014, 2018]], 0],
    ['PILO-D19', 'Ухо за дерайльор Pilo D19', 1790, 5, 0,
        [['Marwi', 'GH-021'], ['Giant', 'RE78']],
        [['giant/talon', 2014, 2019], ['giant/trance', 2013, 2016]], 0],
    ['PILO-D125', 'Ухо за дерайльор Pilo D125', 1990, 3, 0,
        [['Marwi', 'GH-160']],
        [['cube/stereo-140', 2015, 2019], ['cube/attention', 2016, 2020]], 1],
    ['PILO-D170', 'Ухо за дерайльор Pilo D170', 2090, 2, 0,
        [['Marwi', 'GH-183']],
        [['cube/stereo-150', 2018, 2022], ['cube/stereo-140', 2020, 2023]], 1],
    ['PILO-D209', 'Ухо за дерайльор Pilo D209', 1990, 0, 7,
        [['Marwi', 'GH-201']],
        [['merida/one-sixty', 2016, 2020], ['merida/one-forty', 2016, 2020]], 0],
    ['PILO-D239', 'Ухо за дерайльор Pilo D239', 2190, 2, 0,
        [['Marwi', 'GH-244']],
        [['merida/one-sixty', 2021, 2024], ['merida/big-trail', 2019, 2023]], 0],
    ['PILO-D262', 'Ухо за дерайльор Pilo D262', 1890, 4, 0,
        [['Marwi', 'GH-262']],
        [['cross/traction', 2016, 2021], ['cross/fusion', 2017, 2021]], 1],
    ['PILO-D275', 'Ухо за дерайльор Pilo D275', 1890, 3, 0,
        [['Marwi', 'GH-275']],
        [['cross/rebel', 2015, 2020], ['cross/grx', 2018, 2022]], 0],
    ['PILO-D284', 'Ухо за дерайльор Pilo D284', 1890, 2, 0,
        [['Marwi', 'GH-284']],
        [['sprint/apolon', 2016, 2022], ['sprint/maverick', 2015, 2021]], 0],
    ['PILO-D300', 'Ухо за дерайльор Pilo D300', 1790, 5, 0,
        [['Marwi', 'GH-300']],
        [['sprint/sintero', 2014, 2020], ['kellys/spider', 2019, 2023]], 0],
    ['PILO-D318', 'Ухо за дерайльор Pilo D318', 2290, 1, 0,
        [['Marwi', 'GH-318'], ['Canyon', 'CY-318']],
        [['canyon/spectral', 2018, 2021], ['canyon/neuron', 2018, 2021]], 1],
    ['PILO-D338', 'Ухо за дерайльор Pilo D338', 2390, 0, 7,
        [['Marwi', 'GH-338']],
        [['canyon/torque', 2019, 2023], ['canyon/sender', 2019, 2022]], 0],
    ['PILO-D386', 'Ухо за дерайльор Pilo D386', 2090, 3, 0,
        [['Marwi', 'GH-386']],
        [['scott/genius', 2017, 2021], ['scott/spark', 2017, 2021]], 0],
    ['PILO-D411', 'Ухо за дерайльор Pilo D411', 2190, 2, 0,
        [['Marwi', 'GH-411']],
        [['scott/ransom', 2018, 2022], ['scott/aspect', 2016, 2021]], 0],
    ['PILO-D432', 'Ухо за дерайльор Pilo D432', 2290, 2, 0,
        [['Marwi', 'GH-432'], ['Specialized', 'S192500003']],
        [['specialized/stumpjumper', 2016, 2020], ['specialized/enduro', 2017, 2020]], 0],
    ['PILO-D457', 'Ухо за дерайльор Pilo D457', 2290, 0, 7,
        [['Marwi', 'GH-457']],
        [['specialized/rockhopper', 2015, 2021], ['specialized/demo', 2016, 2019]], 0],
    ['PILO-D488', 'Ухо за дерайльор Pilo D488', 2190, 3, 0,
        [['Marwi', 'GH-488'], ['Trek', 'W522545']],
        [['trek/fuel-ex', 2016, 2020], ['trek/remedy', 2016, 2020]], 0],
    ['PILO-D533', 'Ухо за дерайльор Pilo D533', 2090, 2, 0,
        [['Marwi', 'GH-533']],
        [['trek/marlin', 2015, 2022], ['trek/session', 2017, 2020]], 0],
    ['PILO-D577', 'Ухо за дерайльор Pilo D577', 2190, 1, 0,
        [['Marwi', 'GH-577']],
        [['giant/reign', 2015, 2020], ['giant/trance', 2017, 2021]], 0],
    ['PILO-D609', 'Ухо за дерайльор Pilo D609', 2290, 0, 10,
        [['Marwi', 'GH-609']],
        [['yt/capra', 2018, 2022], ['yt/jeffsy', 2018, 2022], ['yt/tues', 2018, 2021]], 0],
    ['PILO-D640', 'Ухо за дерайльор Pilo D640', 2390, 1, 0,
        [['Marwi', 'GH-640']],
        [['commencal/meta-am', 2019, 2023], ['commencal/supreme-dh', 2019, 2022]], 0],
    ['PILO-D661', 'Ухо за дерайльор Pilo D661', 1990, 3, 0,
        [['Marwi', 'GH-661']],
        [['bergamont/trailster', 2016, 2021], ['bergamont/contrail', 2016, 2021]], 0],
    ['PILO-D702', 'Ухо за дерайльор Pilo D702', 1990, 2, 0,
        [['Marwi', 'GH-702']],
        [['kellys/gibon', 2018, 2023], ['kellys/theos', 2019, 2023]], 0],
    ['SRAM-UDH', 'Универсално ухо SRAM UDH', 2490, 4, 0,
        [['SRAM', '00.7918.089.000'], ['Pilo', 'DU1']],
        [['canyon/spectral', 2022, 2026], ['trek/fuel-ex', 2021, 2026], ['specialized/stumpjumper', 2021, 2026], ['merida/one-sixty', 2025, 2026]], 1],
];

$consumables = [
    // [category, sku, name, price, stock, lead, summary, image_kind]
    ['nakladki', 'SH-M8100-MET', 'Накладки Shimano XT/Saint M8100 — metallic', 2490, 8, 0, 'За 4-бутални XT, Saint, Zee. Metallic — за мокро и дълги спускания.', 'pads'],
    ['nakladki', 'SH-M6100-RES', 'Накладки Shimano Deore M6100 — resin', 1690, 10, 0, 'Тихи, за сухо и всекидневно каране.', 'pads'],
    ['nakladki', 'SRAM-CODE-MET', 'Накладки SRAM Code RSC/R — metallic', 2690, 5, 0, 'За Code и Guide RE. Metallic, стоманена основа.', 'pads'],
    ['verigi',   'SH-CN-M8100', 'Верига Shimano XT CN-M8100 12sk', 3490, 4, 0, '126 звена, Hyperglide+, с quick link.', 'chain'],
    ['verigi',   'SRAM-GX-E12', 'Верига SRAM GX Eagle 12sk', 3290, 3, 0, '126 звена, с PowerLock.', 'chain'],
    ['verigi',   'SH-SMCN910', 'Заключващо звено Shimano 12sk (2 бр.)', 890, 12, 0, 'Оригинални quick link за 12 скорости.', 'chain'],
    ['tubeless', 'STANS-946', 'Tubeless течност Stan\'s NoTubes 946 ml', 2290, 6, 0, 'Стига за 4–6 гуми 29".', 'tubeless'],
    ['tubeless', 'VALVE-44', 'Tubeless вентили 44 мм (чифт)', 1190, 9, 0, 'Алуминиеви, с подвижно ядро.', 'tubeless'],
    ['drebno',   'BOLT-T25-12', 'Болтове за ротор Torx T25 (12 бр.)', 790, 15, 0, 'Стоманени, за Centerlock и 6-bolt ротори.', 'bolts'],
    ['drebno',   'BOLT-HANGER-3', 'Болтове за ухо M5 (3 бр.)', 590, 20, 0, 'Резервните болтчета, които винаги липсват.', 'bolts'],
];

$pStm = $pdo->prepare("INSERT INTO products
    (category_id, sku, slug, name, summary, description, price_cents, stock, lead_time_days, material, weight_g, image_kind, is_active, is_featured)
    VALUES (:category_id, :sku, :slug, :name, :summary, :description, :price_cents, :stock, :lead_time_days, :material, :weight_g, :image_kind, 1, :is_featured)");
$xStm = $pdo->prepare("INSERT INTO product_crossrefs (product_id, brand, code) VALUES (?, ?, ?)");
$fStm = $pdo->prepare("INSERT INTO fitments (product_id, bike_model_id, year_from, year_to) VALUES (?, ?, ?, ?)");

$slugify = function (string $s): string {
    $map = ['а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sht','ъ'=>'a','ь'=>'y','ю'=>'yu','я'=>'ya'];
    $s = mb_strtolower($s, 'UTF-8');
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/u', '-', $s);
    return trim($s, '-');
};

$fitCount = 0;
foreach ($hangers as [$sku, $name, $price, $stock, $lead, $crossrefs, $fits, $featured]) {
    $bikes = [];
    foreach ($fits as [$key, $from, $to]) {
        [$b, $m] = explode('/', $key);
        // Скобите са задължителни: тирето „–" е валиден символ в име на променлива.
        $bikes[] = $brands[$b][0] . ' ' . $brands[$b][2][$m][0] . ' ' . ($from === $to ? $from : "{$from}–{$to}");
    }

    $pStm->execute([
        'category_id'    => $catId['ushi-za-derailyor'],
        'sku'            => $sku,
        'slug'           => $slugify(str_replace('Ухо за дерайльор ', 'uho-', $name)),
        'name'           => $name,
        'summary'        => 'Пасва на: ' . implode(', ', array_slice($bikes, 0, 3)) . (count($bikes) > 3 ? ' и още' : ''),
        'description'    => "CNC алуминий 6061 T651. Ухото е проектирано да поеме удара вместо перото на рамата — затова се чупи то, а не рамата.\n\nПреди да поръчаш: сравни своето старо ухо със снимката и провери междуосието на болтовете. Ако не си сигурен, прати снимка и ти казваме кое е.",
        'price_cents'    => $price,
        'stock'          => $stock,
        'lead_time_days' => $lead,
        'material'       => 'Алуминий 6061 T651, CNC',
        'weight_g'       => rand(18, 34),
        'image_kind'     => 'hanger',
        'is_featured'    => $featured,
    ]);
    $pid = (int) $pdo->lastInsertId();

    foreach ($crossrefs as [$brand, $code]) {
        $xStm->execute([$pid, $brand, $code]);
    }
    foreach ($fits as [$key, $from, $to]) {
        if (!isset($modelId[$key])) continue;
        $fStm->execute([$pid, $modelId[$key], $from, $to]);
        $fitCount++;
    }
}

foreach ($consumables as [$cat, $sku, $name, $price, $stock, $lead, $summary, $kind]) {
    $pStm->execute([
        'category_id'    => $catId[$cat],
        'sku'            => $sku,
        'slug'           => $slugify($name),
        'name'           => $name,
        'summary'        => $summary,
        'description'    => $summary . "\n\nБързооборотна част — държим я на склад и тръгва в същия ден.",
        'price_cents'    => $price,
        'stock'          => $stock,
        'lead_time_days' => $lead,
        'material'       => null,
        'weight_g'       => null,
        'image_kind'     => $kind,
        'is_featured'    => 0,
    ]);
}

echo "Продукти: " . (count($hangers) + count($consumables)) . ", съвместимости: $fitCount\n";

/* ---------------------------------------------------------------------- админ */

$pdo->prepare("INSERT INTO admins (email, name, password_hash) VALUES (?, ?, ?)")
    ->execute(['ilian@gnarshop.bg', 'Илиан', password_hash('gnar', PASSWORD_DEFAULT)]);

echo "\nАдмин: ilian@gnarshop.bg / gnar\n";
echo "Готово.\n";
