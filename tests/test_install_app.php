<?php
// ============================================================
// Unit test — Install app (Android home screen)
//
// Run inside the LAMP php container:
//   docker exec lamp-php83 php /var/www/html/ledger/tests/test_install_app.php
//
// Static checks over manifest.json, the icon PNGs and the page templates.
// Each block is named after the acceptance criterion it covers. The install
// flow itself (Chrome's dialog, home screen, splash) is checked by hand on a
// phone; the button's JS logic is covered by tests/install_app.test.js.
// ============================================================

$root = realpath(__DIR__ . '/..');

$failures = 0;
function check(string $label, bool $cond): void
{
    global $failures;
    echo ($cond ? '  PASS: ' : '  FAIL: ') . $label . "\n";
    if (!$cond) $failures++;
}

function src(string $rel): string
{
    global $root;
    return is_file("$root/$rel") ? (string) file_get_contents("$root/$rel") : '';
}

$header = src('header.php');
$login  = src('login.php');

// ------------------------------------------------------------
echo "9. Manifest parses with all icons and no installability errors\n";
// ------------------------------------------------------------
// Served as manifest.css: the hosting's bot check skips .css but challenges
// .json, so Google's WebAPK server (no cookie) would get the challenge page.
check('no manifest.json left behind (the hosting would challenge it)', !is_file("$root/manifest.json"));
$manifest = json_decode(src('manifest.css'), true);
check('manifest.css exists in the app root and is valid JSON', is_array($manifest));
check('.htaccess serves manifest.css as application/manifest+json',
    (bool) preg_match('/<Files\s+"manifest\.css">\s*ForceType\s+application\/manifest\+json\s*<\/Files>/', src('.htaccess')));
$manifest = is_array($manifest) ? $manifest : [];
$expect = [
    'name' => 'MyFinance', 'short_name' => 'MyFinance',
    'start_url' => 'index.php', 'scope' => './', 'display' => 'standalone',
    'background_color' => '#09090B', 'theme_color' => '#09090B',
];
foreach ($expect as $k => $v) {
    check("manifest $k is \"$v\"", ($manifest[$k] ?? null) === $v);
}

$want_icons = [
    ['192x192', 'any'],
    ['512x512', 'any'],
    ['512x512', 'maskable'],
];
$icons = $manifest['icons'] ?? [];
foreach ($want_icons as [$size, $purpose]) {
    $found = array_values(array_filter($icons, fn ($i) =>
        ($i['sizes'] ?? '') === $size && ($i['purpose'] ?? 'any') === $purpose));
    check("manifest lists a $size icon with purpose \"$purpose\"", count($found) === 1);
    if (!$found) continue;
    $icon = $found[0];
    $rel  = $icon['src'] ?? '';
    check("$size $purpose icon src is relative ($rel)", $rel !== '' && $rel[0] !== '/' && !preg_match('#^[a-z]+:#i', $rel));
    check("$size $purpose icon type is image/png", ($icon['type'] ?? '') === 'image/png');
    $info = is_file("$root/$rel") ? getimagesize("$root/$rel") : false;
    [$w, $h] = array_map('intval', explode('x', $size));
    check("$rel exists and is a {$size} PNG",
        $info !== false && $info[0] === $w && $info[1] === $h && $info[2] === IMAGETYPE_PNG);
}

// ------------------------------------------------------------
echo "3. The maskable icon keeps the three-bar mark inside the 80% safe zone\n";
// ------------------------------------------------------------
$mask = array_values(array_filter($icons, fn ($i) => ($i['purpose'] ?? '') === 'maskable'))[0]['src'] ?? '';
$img  = ($mask && is_file("$root/$mask")) ? imagecreatefrompng("$root/$mask") : false;
check('maskable icon loads', $img !== false);
if ($img) {
    $n = imagesx($img);
    $c = ($n - 1) / 2;
    $safe = 0.4 * $n;                       // radius of the 80% safe circle
    $outside_ok = true; $accent_inside = false;
    for ($y = 0; $y < $n; $y += 4) {
        for ($x = 0; $x < $n; $x += 4) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255;
            $is_bg = abs($r - 0x09) < 4 && abs($g - 0x09) < 4 && abs($b - 0x0B) < 4;
            if (hypot($x - $c, $y - $c) > $safe && !$is_bg) $outside_ok = false;
            if (abs($r - 0x5E) < 4 && abs($g - 0x5C) < 4 && abs($b - 0xE6) < 4) $accent_inside = true;
        }
    }
    check('everything outside the safe circle is the #09090B background', $outside_ok);
    check('the accent (#5E5CE6) tile is present', $accent_inside);
}
foreach (array_filter($icons, fn ($i) => ($i['purpose'] ?? 'any') === 'any') as $icon) {
    $rel = $icon['src'] ?? '';
    $im  = is_file("$root/$rel") ? imagecreatefrompng("$root/$rel") : false;
    $corner = $im ? imagecolorat($im, 0, 0) : 0;
    check("$rel has the #09090B background in its corner", $im && ($corner & 0xFFFFFF) === 0x09090B);
}

// ------------------------------------------------------------
echo "9. Both pages declare the manifest through asset_url(), with credentials\n";
// ------------------------------------------------------------
foreach (['header.php' => $header, 'login.php' => $login] as $p => $html) {
    check("$p links manifest.css via asset_url() with crossorigin=\"use-credentials\"",
        (bool) preg_match('/<link\s+rel="manifest"\s+href="<\?= asset_url\(\'manifest\.css\'\) \?>"\s+crossorigin="use-credentials">/', $html));
}

// ------------------------------------------------------------
echo "1. Signed-in pages carry the install button in the top bar, hidden until JS reveals it\n";
// ------------------------------------------------------------
check('header.php has a <button id="install-btn"> with btn-icon',
    (bool) preg_match('/<button[^>]*id="install-btn"[^>]*>/', $header, $m) && str_contains($m[0], 'btn-icon'));
$btn = $m[0] ?? '';
check('install button is hidden by default', (bool) preg_match('/\shidden[\s>]/', $btn));
check('install button has type="button"', str_contains($btn, 'type="button"'));
check('install button has aria-label="Install app"', str_contains($btn, 'aria-label="Install app"'));
check('install button has title="Install app"', str_contains($btn, 'title="Install app"'));
$topbar = preg_match('/<header class="app-topbar">(.*?)<\/header>/s', $header, $tb) ? $tb[1] : '';
$pos_btn = strpos($topbar, 'id="install-btn"');
$pos_av  = strpos($topbar, 'topbar-avatar');
check('install button sits in the top bar, just before the avatar',
    $pos_btn !== false && $pos_av !== false && $pos_btn < $pos_av);

// ------------------------------------------------------------
echo "8. The login page has no install button\n";
// ------------------------------------------------------------
check('login.php has no install button', !str_contains($login, 'install-btn') && !str_contains($login, 'Install app'));

echo $failures ? "\n$failures check(s) failed\n" : "\nAll checks passed\n";
exit($failures ? 1 : 0);
