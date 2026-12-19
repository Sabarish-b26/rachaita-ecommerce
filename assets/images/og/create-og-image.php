<?php
/**
 * Run this script ONCE on the server to generate the default Open Graph image.
 * Usage: php create-og-image.php
 * Then delete this script.
 *
 * Creates a 1200x630 branded OG image for social media sharing.
 */

$width = 1200;
$height = 630;

$img = imagecreatetruecolor($width, $height);

// Background gradient (dark elegant)
$bgColor = imagecolorallocate($img, 18, 18, 24); // Dark
$accentColor = imagecolorallocate($img, 212, 175, 55); // Gold accent
$textColor = imagecolorallocate($img, 255, 255, 255);
$subtextColor = imagecolorallocate($img, 180, 180, 180);

imagefilledrectangle($img, 0, 0, $width, $height, $bgColor);

// Decorative accent line
imagefilledrectangle($img, 0, 0, $width, 4, $accentColor);

// Brand name
$fontSize = 60;
$brandText = 'Rachaita';
$brandWidth = imagefontwidth(5) * strlen($brandText);
$x = ($width - $brandWidth * 6) / 2;
imagestring($img, 5, (int)(($width - 8 * strlen($brandText) * 5) / 2), 240, $brandText, $accentColor);

// Tagline
$tagline = 'Style for Every Generation';
imagestring($img, 4, (int)(($width - 8 * strlen($tagline) * 3.5) / 2), 320, $tagline, $textColor);

// Sub text
$subtext = 'Premium Clothing for Men, Women & Kids';
imagestring($img, 3, (int)(($width - 8 * strlen($subtext) * 3) / 2), 380, $subtext, $subtextColor);

// Save
$destPath = __DIR__ . '/default-og.jpg';
imagejpeg($img, $destPath, 90);
imagedestroy($img);

echo "Created: {$destPath}\n";
echo "Size: " . filesize($destPath) . " bytes\n";
echo "\nIMPORTANT: Delete this script after running it.\n";
