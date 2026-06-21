<?php
/**
 * Image Generator — run once via browser:
 * http://localhost/pcbuilding/generate_images.php
 */

if (!function_exists('imagecreatetruecolor')) {
    die('<b>Erreur:</b> La librairie GD n\'est pas activée dans php.ini.');
}

require_once "config/database.php";
$db       = Database::getConnection();
$products = $db->query("SELECT * FROM produits")->fetchAll(PDO::FETCH_ASSOC);

// ── COLOUR MAP ────────────────────────────────────────────────
$palette = [
    'GPU'         => [56,  189, 248],   // cyan
    'CPU'         => [139, 92,  246],   // violet
    'RAM'         => [16,  185, 129],   // emerald
    'Motherboard' => [245, 158, 11],    // amber
    'SSD'         => [236, 72,  153],   // pink
    'PSU'         => [234, 179, 8],     // yellow
    'Case'        => [100, 116, 139],   // slate
    'NVMe'        => [239, 68,  68],    // red
];

// ── DIRECTORIES ───────────────────────────────────────────────
$prodDir = __DIR__ . "/public/images/produits/";
$imgDir  = __DIR__ . "/public/images/";
foreach ([$prodDir, $imgDir] as $d) {
    if (!is_dir($d)) mkdir($d, 0755, true);
}

$log = [];

// ════════════════════════════════════════════════════════════════
// HELPER FUNCTIONS
// ════════════════════════════════════════════════════════════════

function gradientBg($im, $w, $h, array $top, array $bot) {
    for ($y = 0; $y < $h; $y++) {
        $t  = $y / $h;
        $c  = imagecolorallocate($im,
            (int)($top[0] + ($bot[0] - $top[0]) * $t),
            (int)($top[1] + ($bot[1] - $top[1]) * $t),
            (int)($top[2] + ($bot[2] - $top[2]) * $t)
        );
        imageline($im, 0, $y, $w - 1, $y, $c);
        imagecolordeallocate($im, $c);
    }
}

function glowOrb($im, $cx, $cy, array $rgb, $rings = 10, $maxSize = 300) {
    [$r, $g, $b] = $rgb;
    for ($i = $rings; $i >= 1; $i--) {
        $a  = (int)(127 - ($i * (127 / $rings)));
        $gc = imagecolorallocatealpha($im, $r, $g, $b, max(0, min(127, $a)));
        $sz = (int)($maxSize * ($i / $rings));
        imagefilledellipse($im, $cx, $cy, $sz, $sz, $gc);
        imagecolordeallocate($im, $gc);
    }
}

function grid($im, $w, $h, $step = 40) {
    $c = imagecolorallocatealpha($im, 255, 255, 255, 122);
    for ($x = 0; $x < $w; $x += $step) imageline($im, $x, 0, $x, $h, $c);
    for ($y = 0; $y < $h; $y += $step) imageline($im, 0, $y, $w, $y, $c);
    imagecolordeallocate($im, $c);
}

function accentBar($im, $w, array $rgb, $thickness = 5) {
    $c = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
    imagefilledrectangle($im, 0, 0, $w, $thickness, $c);
    imagecolordeallocate($im, $c);
}

function centeredText($im, $font, $text, $y, array $rgb, $w) {
    $c  = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
    $tw = imagefontwidth($font) * strlen($text);
    imagestring($im, $font, (int)(($w - $tw) / 2), $y, $text, $c);
    imagecolordeallocate($im, $c);
}

function wrapText($im, $font, $text, $startY, array $rgb, $w, $pad = 40) {
    $maxChars = (int)(($w - $pad * 2) / imagefontwidth($font));
    $lineH    = imagefontheight($font) + 5;
    $words    = explode(' ', $text);
    $lines    = []; $line = '';
    foreach ($words as $word) {
        $test = trim($line . ' ' . $word);
        if (strlen($test) <= $maxChars) {
            $line = $test;
        } else {
            if ($line !== '') $lines[] = $line;
            $line = $word;
        }
    }
    if ($line !== '') $lines[] = $line;
    $colors = [
        imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]),
        imagecolorallocate($im, 248, 250, 252),
        imagecolorallocate($im, 148, 163, 184),
    ];
    foreach ($lines as $i => $ln) {
        $ci = min($i, count($colors) - 1);
        $lw = imagefontwidth($font) * strlen($ln);
        imagestring($im, $font, (int)(($w - $lw) / 2), $startY + $i * $lineH, $ln, $colors[$ci]);
    }
    foreach ($colors as $co) imagecolordeallocate($im, $co);
    return $startY + count($lines) * $lineH;
}

function priceTag($im, $prix, $y, array $rgb, $w) {
    [$r, $g, $b] = $rgb;
    $font  = 5;
    $text  = number_format((float)$prix, 0, ',', ' ') . ' DH';
    $tw    = imagefontwidth($font) * strlen($text);
    $pad   = 16;
    $x1    = (int)(($w - $tw) / 2 - $pad);
    $x2    = (int)(($w + $tw) / 2 + $pad);
    $bg    = imagecolorallocatealpha($im, $r, $g, $b, 95);
    imagefilledrectangle($im, $x1, $y, $x2, $y + imagefontheight($font) + 10, $bg);
    imagecolordeallocate($im, $bg);
    $tc = imagecolorallocate($im, $r, $g, $b);
    imagestring($im, $font, (int)(($w - $tw) / 2), $y + 5, $text, $tc);
    imagecolordeallocate($im, $tc);
}

// ════════════════════════════════════════════════════════════════
// 1. PRODUCT IMAGES  (500 × 400)
// ════════════════════════════════════════════════════════════════
foreach ($products as $p) {
    $dest  = $prodDir . $p['image'];
    $type  = $p['type_composant'] ?? 'GPU';
    $rgb   = $palette[$type] ?? [56, 189, 248];
    $w = 500; $h = 400;

    $im = imagecreatetruecolor($w, $h);
    imagesavealpha($im, true);

    gradientBg($im, $w, $h, [13, 20, 36], [5, 8, 18]);
    glowOrb($im, $w - 70, 70, $rgb, 10, 280);
    grid($im, $w, $h, 45);
    accentBar($im, $w, $rgb, 5);

    // Type badge
    $badgeBg = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], 95);
    imagefilledrectangle($im, $w/2 - 55, 90, $w/2 + 55, 128, $badgeBg);
    imagecolordeallocate($im, $badgeBg);
    centeredText($im, 5, strtoupper($type), 100, $rgb, $w);

    // Product name
    $white = imagecolorallocate($im, 248, 250, 252);
    $endY  = wrapText($im, 4, $p['nom'], 150, [248, 250, 252], $w);

    // Specs line
    $muted = imagecolorallocate($im, 100, 116, 139);
    if (!empty($p['socket_type'])) {
        $spec = 'Socket: ' . $p['socket_type'];
        $sw   = imagefontwidth(2) * strlen($spec);
        imagestring($im, 2, ($w - $sw) / 2, $endY + 6, $spec, $muted);
    }
    imagecolordeallocate($im, $white);
    imagecolordeallocate($im, $muted);

    priceTag($im, $p['prix'], $h - 75, $rgb, $w);

    // Outer border
    $border = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], 105);
    imagerectangle($im, 0, 0, $w - 1, $h - 1, $border);
    imagecolordeallocate($im, $border);

    imagepng($im, $dest);
    imagedestroy($im);

    $log[] = ['ok', $p['image']];
}

// ════════════════════════════════════════════════════════════════
// 2. HOME CATEGORY CARDS  (400 × 320)
// ════════════════════════════════════════════════════════════════
$homeCards = [
    ['file' => 'gpu.jpg',  'label' => 'GPU',  'rgb' => [56,  189, 248]],
    ['file' => 'cpu.png',  'label' => 'CPU',  'rgb' => [139, 92,  246]],
    ['file' => 'ram.png',  'label' => 'RAM',  'rgb' => [16,  185, 129]],
];

foreach ($homeCards as $card) {
    $dest = $imgDir . $card['file'];
    $rgb  = $card['rgb'];
    $w = 400; $h = 320;

    $im = imagecreatetruecolor($w, $h);
    imagesavealpha($im, true);

    gradientBg($im, $w, $h, [13, 20, 36], [5, 8, 18]);
    glowOrb($im, $w / 2, $h / 2, $rgb, 12, 320);
    grid($im, $w, $h, 40);
    accentBar($im, $w, $rgb, 6);

    // Large label
    centeredText($im, 5, $card['label'], (int)($h / 2 - 15), $rgb, $w);

    $border = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], 90);
    imagerectangle($im, 0, 0, $w - 1, $h - 1, $border);
    imagecolordeallocate($im, $border);

    imagejpeg($im, $dest, 90);
    imagedestroy($im);

    $log[] = ['ok', 'images/' . $card['file']];
}

// ════════════════════════════════════════════════════════════════
// 3. HERO BACKGROUND  (1600 × 900)
// ════════════════════════════════════════════════════════════════
$dest = $imgDir . 'homebg.jpg';
$w = 1600; $h = 900;
$im = imagecreatetruecolor($w, $h);

gradientBg($im, $w, $h, [5, 9, 20], [2, 4, 12]);

// Multiple glows
glowOrb($im, (int)($w * 0.75), (int)($h * 0.25), [56,  189, 248], 14, 600);
glowOrb($im, (int)($w * 0.15), (int)($h * 0.70), [139, 92,  246], 10, 400);
glowOrb($im, (int)($w * 0.50), (int)($h * 0.80), [16,  185, 129], 8,  300);

// Fine grid
grid($im, $w, $h, 60);

// Diagonal circuit lines
$lineC = imagecolorallocatealpha($im, 56, 189, 248, 115);
for ($i = 0; $i < 12; $i++) {
    $x1 = rand(0, $w); $y1 = rand(0, $h);
    $x2 = $x1 + rand(-300, 300);
    $y2 = $y1 + rand(-150, 150);
    imageline($im, $x1, $y1, $x2, $y2, $lineC);
    // Node dots at intersections
    $dot = imagecolorallocatealpha($im, 56, 189, 248, 80);
    imagefilledellipse($im, $x1, $y1, 8, 8, $dot);
    imagefilledellipse($im, $x2, $y2, 8, 8, $dot);
    imagecolordeallocate($im, $dot);
}
imagecolordeallocate($im, $lineC);

imagejpeg($im, $dest, 92);
imagedestroy($im);

$log[] = ['ok', 'images/homebg.jpg'];

// ════════════════════════════════════════════════════════════════
// OUTPUT
// ════════════════════════════════════════════════════════════════
$ok = count(array_filter($log, fn($l) => $l[0] === 'ok'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Génération images</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#070b16; color:#f8fafc; font-family:'Segoe UI',sans-serif; padding:50px; }
        h1   { font-size:28px; margin-bottom:6px; background:linear-gradient(135deg,#fff,#38bdf8); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        p    { color:#64748b; margin-bottom:30px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:12px; margin-bottom:40px; }
        .row  { background:#111827; border:1px solid rgba(255,255,255,.07); border-radius:10px; padding:12px 16px; font-size:13px; display:flex; align-items:center; gap:10px; }
        .dot  { width:8px; height:8px; border-radius:50%; background:#22c55e; flex-shrink:0; }
        .file { color:#94a3b8; }
        .actions { display:flex; gap:14px; }
        a { display:inline-block; padding:13px 28px; border-radius:12px; background:linear-gradient(135deg,#0ea5e9,#38bdf8); color:white; text-decoration:none; font-weight:700; }
        a.sec { background:transparent; border:1px solid rgba(56,189,248,.4); color:#38bdf8; }
    </style>
</head>
<body>
    <h1>✓ <?= $ok ?> images générées</h1>
    <p>Toutes les images ont été créées dans <code>public/images/</code></p>

    <div class="grid">
        <?php foreach ($log as [$status, $file]): ?>
        <div class="row">
            <div class="dot"></div>
            <span class="file"><?= htmlspecialchars($file) ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="actions">
        <a href="/pcbuilding/views/products.php">→ Voir les produits</a>
        <a href="/pcbuilding/views/pc_builder.php" class="sec">→ PC Builder</a>
        <a href="/pcbuilding/index.php" class="sec">→ Accueil</a>
    </div>
</body>
</html>
