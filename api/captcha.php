<?php
// Captcha generator using SVG (independent of GD library)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: image/svg+xml');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha = '';
for ($i = 0; $i < 5; $i++) {
    $captcha .= $chars[random_int(0, strlen($chars) - 1)];
}
$_SESSION['captcha'] = $captcha;

$width = 140;
$height = 48;

$colors = ['#ffffff', '#64dc78', '#ffd264', '#ff6b6b', '#64b5f6'];
$lines = '';
for ($i = 0; $i < 8; $i++) {
    $x1 = rand(0, $width);
    $y1 = rand(0, $height);
    $x2 = rand(0, $width);
    $y2 = rand(0, $height);
    $color = $colors[array_rand($colors)];
    $lines .= "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"$color\" stroke-width=\"1.5\" opacity=\"0.4\" />";
}

$circles = '';
for ($i = 0; $i < 40; $i++) {
    $cx = rand(0, $width);
    $cy = rand(0, $height);
    $r = rand(1, 3);
    $color = $colors[array_rand($colors)];
    $circles .= "<circle cx=\"$cx\" cy=\"$cy\" r=\"$r\" fill=\"$color\" opacity=\"0.3\" />";
}

$textElements = '';
$x = 15;
for ($i = 0; $i < strlen($captcha); $i++) {
    $color = $colors[array_rand($colors)];
    $angle = rand(-20, 20);
    $y = rand(28, 36);
    $fontSize = rand(22, 28);
    $char = $captcha[$i];
    $textElements .= "<text x=\"$x\" y=\"$y\" font-family=\"Courier New, monospace, sans-serif\" font-size=\"{$fontSize}px\" font-weight=\"bold\" fill=\"$color\" transform=\"rotate($angle, $x, $y)\">$char</text>";
    $x += 24;
}

echo '<?xml version="1.0" standalone="no"?>' . "\n";
?>
<svg width="<?= $width ?>" height="<?= $height ?>" viewBox="0 0 <?= $width ?> <?= $height ?>" xmlns="http://www.w3.org/2000/svg">
  <rect width="100%" height="100%" fill="#161b26" rx="10" />
  <?= $lines ?>
  <?= $circles ?>
  <?= $textElements ?>
</svg>

