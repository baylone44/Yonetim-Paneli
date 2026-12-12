<?php
/**
 * Panel itemshop_item -> item_shop_table.
 * One write batch. The send path does not change table structure.
 */

function nesne_market_creds()
{
    $host = defined('Metin2Host') ? Metin2Host : '127.0.0.1';
    $user = defined('Metin2User') ? Metin2User : '';
    $pass = defined('Metin2Password') ? Metin2Password : '';
    if (defined('Metin2Host')) {
        return array($host, $user, $pass);
    }
    $file = 'C:/xampp/htdocs/app/Config/Constants.php';
    if (is_file($file)) {
        $t = file_get_contents($file);
        if (preg_match("/define\\(\\s*'Metin2Host'\\s*,\\s*'([^']*)'/", $t, $m)) { $host = $m[1]; }
        if (preg_match("/define\\(\\s*'Metin2User'\\s*,\\s*'([^']*)'/", $t, $m)) { $user = $m[1]; }
        if (preg_match("/define\\(\\s*'Metin2Password'\\s*,\\s*'([^']*)'/", $t, $m)) { $pass = $m[1]; }
    }
    return array($host, $user, $pass);
}

function nesne_market_game_db()
{
    list($host, $user, $pass) = nesne_market_creds();
    $mysqli = mysqli_init();
    if (!$mysqli) {
        return null;
    }
    $mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
    if (defined('MYSQLI_OPT_READ_TIMEOUT')) {
        $mysqli->options(MYSQLI_OPT_READ_TIMEOUT, 8);
    }
    if (!@$mysqli->real_connect($host, $user, $pass, 'player')) {
        return null;
    }
    $mysqli->set_charset('latin5');
    return $mysqli;
}

function nesne_market_cols($db, $table)
{
    $out = array();
    $r = @$db->query('SHOW COLUMNS FROM `' . $table . '`');
    if (!$r) {
        return $out;
    }
    while ($row = $r->fetch_assoc()) {
        $out[strtolower($row['Field'])] = $row;
    }
    return $out;
}

function nesne_market_has($cols, $name)
{
    return isset($cols[strtolower($name)]);
}

function nesne_market_sync_to_game(): array
{
    $db = nesne_market_game_db();
    if (!$db) {
        return array('ok' => false, 'error' => 'db connect timeout/fail', 'synced' => 0);
    }
    $src = nesne_market_cols($db, 'itemshop_item');
    $dst = nesne_market_cols($db, 'item_shop_table');
    if (!$src || !$dst) {
        $err = $db->error ? $db->error : 'table missing';
        $db->close();
        return array('ok' => false, 'error' => $err, 'synced' => 0);
    }

    $vnum = nesne_market_has($src, 'vnum') ? 'vnum' : (nesne_market_has($src, 'item_vnum') ? 'item_vnum' : '');
    $price = nesne_market_has($src, 'price') ? 'price' : (nesne_market_has($src, 'item_price') ? 'item_price' : '');
    $count = nesne_market_has($src, 'count') ? 'count' : (nesne_market_has($src, 'item_count') ? 'item_count' : '');
    $cat = nesne_market_has($src, 'category_id') ? 'category_id' : '';
    if ($vnum === '' || !nesne_market_has($src, 'id')) {
        $db->close();
        return array('ok' => false, 'error' => 'id/vnum column missing', 'synced' => 0);
    }

    $sel = array('id', $vnum . ' AS vnum');
    if ($cat !== '') { $sel[] = $cat . ' AS category_id'; }
    if ($price !== '') { $sel[] = $price . ' AS price'; }
    if ($count !== '') { $sel[] = $count . ' AS count'; }
    $subSrc = '';
    foreach (array('sub_category_id', 'subcategory_id', 'subcategoryid') as $cand) {
        if (nesne_market_has($src, $cand)) {
            $subSrc = $src[strtolower($cand)]['Field'];
            break;
        }
    }
    if ($subSrc !== '') { $sel[] = '`' . $subSrc . '` AS subcategory_id'; }
    if (nesne_market_has($src, 'socket0')) { $sel[] = 'socket0'; }
    for ($i = 1; $i <= 3; $i++) {
        if (nesne_market_has($src, 'socket' . $i)) { $sel[] = 'socket' . $i; }
    }
    for ($i = 0; $i < 7; $i++) {
        if (nesne_market_has($src, 'attrtype' . $i)) { $sel[] = 'attrtype' . $i; }
        if (nesne_market_has($src, 'attrvalue' . $i)) { $sel[] = 'attrvalue' . $i; }
    }
    $where = nesne_market_has($src, 'status') ? ' WHERE status=1' : '';
    $res = @$db->query('SELECT ' . implode(',', $sel) . ' FROM itemshop_item' . $where . ' LIMIT 5000');
    if (!$res) {
        $err = $db->error;
        $db->close();
        return array('ok' => false, 'error' => 'select: ' . $err, 'synced' => 0);
    }

    $pairs = array(
        'itemID' => 'id',
        'categoryID' => 'category_id',
        'subCategoryID' => 'subcategory_id',
        'itemVnum' => 'vnum',
        'itemPrice' => 'price',
        'itemCount' => 'count',
        'itemSocketZero' => 'socket0',
        'itemSocket1' => 'socket1',
        'itemSocket2' => 'socket2',
        'itemSocket3' => 'socket3',
    );
    for ($i = 0; $i < 7; $i++) {
        $pairs['attrtype' . $i] = 'attrtype' . $i;
        $pairs['attrvalue' . $i] = 'attrvalue' . $i;
    }
    $cols = array();
    $keys = array();
    $seen = array();
    foreach ($pairs as $column => $key) {
        if (!nesne_market_has($dst, $column)) { continue; }
        $cols[] = '`' . $column . '`';
        $keys[] = $key;
        $seen[strtolower($column)] = true;
    }
    foreach ($dst as $lk => $meta) {
        if (isset($seen[$lk])) { continue; }
        $extra = isset($meta['Extra']) ? $meta['Extra'] : '';
        if (stripos($extra, 'auto_increment') !== false) { continue; }
        $nullable = isset($meta['Null']) && strtoupper($meta['Null']) === 'YES';
        $hasDefault = array_key_exists('Default', $meta) && $meta['Default'] !== null;
        if ($nullable || $hasDefault) { continue; }
        $cols[] = '`' . $meta['Field'] . '`';
        $keys[] = '__zero';
    }
    if (!$cols) {
        $db->close();
        return array('ok' => false, 'error' => 'item_shop_table columns missing', 'synced' => 0);
    }
    $head = 'REPLACE INTO item_shop_table (' . implode(',', $cols) . ') VALUES ';
    $n = 0;
    $fail = '';
    $batch = array();
    $flush = function () use ($db, $head, &$batch, &$n, &$fail) {
        if (!$batch) { return; }
        if (!@$db->query($head . implode(',', $batch))) {
            if ($fail === '') { $fail = $db->error; }
        } else {
            $n += count($batch);
        }
        $batch = array();
    };
    while ($row = $res->fetch_assoc()) {
        $vnumV = isset($row['vnum']) ? (int) $row['vnum'] : 0;
        if ($vnumV <= 0) { continue; }
        $vals = array();
        foreach ($keys as $key) {
            if ($key === '__zero') {
                $vals[] = 0;
            } elseif ($key === 'category_id') {
                $c = isset($row['category_id']) ? (int) $row['category_id'] : 0;
                if ($c === 255) { $c = 0; }
                $vals[] = $c;
            } elseif ($key === 'count') {
                $c = isset($row['count']) ? (int) $row['count'] : 1;
                if ($c <= 0) { $c = 1; }
                $vals[] = $c;
            } else {
                $vals[] = isset($row[$key]) ? (int) $row[$key] : 0;
            }
        }
        $batch[] = '(' . implode(',', $vals) . ')';
        if (count($batch) >= 200) { $flush(); }
    }
    $flush();
    $keep = nesne_market_has($src, 'status') ? ' WHERE status=1' : '';
    if (!@$db->query('DELETE FROM item_shop_table WHERE itemID NOT IN (SELECT id FROM (SELECT id FROM itemshop_item' . $keep . ') x)') && $fail === '') { $fail = 'sil: ' . $db->error; }
    $db->close();
    nesne_market_flag_reload();
    return array('ok' => $fail === '', 'synced' => $n, 'error' => $fail);
}

function nesne_market_ensure_item_cols(): string
{
    $db = nesne_market_game_db();
    if (!$db) {
        return 'db connect fail';
    }
    $have = nesne_market_cols($db, 'itemshop_item');
    if (!$have) {
        $err = $db->error ? $db->error : 'itemshop_item yok';
        $db->close();
        return $err;
    }
    $add = array(
        'socket0' => 'INT NOT NULL DEFAULT 0',
        'socket1' => 'INT NOT NULL DEFAULT 0',
        'socket2' => 'INT NOT NULL DEFAULT 0',
        'socket3' => 'INT NOT NULL DEFAULT 0',
    );
    for ($i = 0; $i < 7; $i++) {
        $add['attrtype' . $i] = 'TINYINT NOT NULL DEFAULT 0';
        $add['attrvalue' . $i] = 'SMALLINT NOT NULL DEFAULT 0';
    }
    $n = 0;
    foreach ($add as $name => $def) {
        if (nesne_market_has($have, $name)) { continue; }
        if (@$db->query('ALTER TABLE itemshop_item ADD COLUMN `' . $name . '` ' . $def)) {
            $n++;
        }
    }
    $game = nesne_market_cols($db, 'item_shop_table');
    if ($game) {
        $gadd = array();
        for ($i = 0; $i < 7; $i++) {
            $gadd['attrtype' . $i] = 'TINYINT NOT NULL DEFAULT 0';
            $gadd['attrvalue' . $i] = 'SMALLINT NOT NULL DEFAULT 0';
        }
        if (nesne_market_has($game, 'itemSocketZero')) {
            $gadd['itemSocket1'] = 'INT NOT NULL DEFAULT 0';
            $gadd['itemSocket2'] = 'INT NOT NULL DEFAULT 0';
            $gadd['itemSocket3'] = 'INT NOT NULL DEFAULT 0';
        }
        foreach ($gadd as $name => $def) {
            if (nesne_market_has($game, $name)) { continue; }
            if (@$db->query('ALTER TABLE item_shop_table ADD COLUMN `' . $name . '` ' . $def)) {
                $n++;
            }
        }
    }
    $db->close();
    return 'kolon eklendi: ' . $n;
}

function nesne_market_flag_reload(): bool
{
    $db = nesne_market_game_db();
    if (!$db) {
        return false;
    }
    @$db->query('CREATE TABLE IF NOT EXISTS panel_reload_flag (id TINYINT NOT NULL PRIMARY KEY, reload_itemshop TINYINT NOT NULL DEFAULT 0, itemshop_rev INT UNSIGNED NOT NULL DEFAULT 0)');
    $col = @$db->query("SHOW COLUMNS FROM panel_reload_flag LIKE 'itemshop_rev'");
    if ($col && $col->num_rows === 0) {
        @$db->query('ALTER TABLE panel_reload_flag ADD COLUMN itemshop_rev INT UNSIGNED NOT NULL DEFAULT 0');
    }
    $col2 = @$db->query("SHOW COLUMNS FROM panel_reload_flag LIKE 'reload_itemshop'");
    if ($col2 && $col2->num_rows === 0) {
        @$db->query('ALTER TABLE panel_reload_flag ADD COLUMN reload_itemshop TINYINT NOT NULL DEFAULT 0');
    }
    $ok = @$db->query('INSERT INTO panel_reload_flag (id, reload_itemshop, itemshop_rev) VALUES (1,1,1) ON DUPLICATE KEY UPDATE reload_itemshop=1, itemshop_rev=itemshop_rev+1');
    if (!$ok) {
        $ok = @$db->query('INSERT INTO panel_reload_flag (id, itemshop_rev) VALUES (1,1) ON DUPLICATE KEY UPDATE itemshop_rev=itemshop_rev+1');
    }
    $db->close();
    return (bool) $ok;
}
