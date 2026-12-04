<?php
/**
 * Meme Studio — ImageService (M4). Server-side image work with PHP GD.
 * FR-TOOL-10/11 (govt photo & signature), FR-TOOL-17 (resize),
 * FR-TOOL-18 (KB compression), FR-TOOL-19 (format conversion),
 * FR-TOOL-20 (image to PDF, via TCPDF).
 *
 * The browser does the same work first (Canvas, public/assets/js/tools/),
 * so the phone stays fast; these server methods are the fallback and the
 * validation path — every file the shop saves through the server is
 * re-checked here for exact pixels and KB before it is stored.
 * Never crashes when GD is missing: available() is false and callers show
 * the browser-only message. JPG output always flattens transparency onto
 * white (FR-TOOL-19). No eval, no shell.
 */
declare(strict_types=1);

class ImageService
{
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }

    public static function webpSupported(): bool
    {
        return function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0;
    }

    /** Basic info: width, height, mime, bytes, or null when unreadable. */
    public static function info(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        $size = @getimagesize($path);
        if ($size === false) {
            return null;
        }
        return [
            'width' => (int) $size[0],
            'height' => (int) $size[1],
            'mime' => (string) $size['mime'],
            'bytes' => (int) filesize($path),
        ];
    }

    /** Load an image into a GD resource. Returns null on failure. */
    public static function load(string $path): ?array
    {
        $info = self::info($path);
        if ($info === null) {
            return null;
        }
        $img = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'image/gif' => @imagecreatefromgif($path),
            default => false,
        };
        if ($img === false) {
            return null;
        }
        return ['image' => $img, 'info' => $info];
    }

    /** Flatten transparency onto a white background (needed for JPG). */
    public static function flattenOnWhite(GdImage $img, int $width, int $height): GdImage
    {
        $flat = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($flat, 255, 255, 255);
        imagefilledrectangle($flat, 0, 0, $width, $height, $white);
        imagecopy($flat, $img, 0, 0, 0, 0, $width, $height);
        return $flat;
    }

    /**
     * Resize a GD image to exact dimensions (cover-crop when the ratio
     * differs, so the output is exactly $width x $height with no stretch).
     */
    public static function resizeExact(GdImage $src, int $srcW, int $srcH, int $width, int $height): GdImage
    {
        $dst = imagecreatetruecolor($width, $height);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $scale = max($width / $srcW, $height / $srcH);
        $cropW = (int) round($width / $scale);
        $cropH = (int) round($height / $scale);
        $srcX = (int) max(0, ($srcW - $cropW) / 2);
        $srcY = (int) max(0, ($srcH - $cropH) / 2);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $width, $height, $cropW, $cropH);
        return $dst;
    }

    /** Scale a GD image by a factor (aspect preserved). */
    public static function scale(GdImage $src, int $srcW, int $srcH, float $factor): GdImage
    {
        $w = max(1, (int) round($srcW * $factor));
        $h = max(1, (int) round($srcH * $factor));
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $srcW, $srcH);
        return $dst;
    }

    /**
     * Write a GD image to disk. $format: jpg|png|webp. JPG flattens onto
     * white. Returns bytes written, or false.
     */
    public static function save(GdImage $img, string $dest, string $format, int $quality = 85): int|false
    {
        $format = strtolower($format);
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if ($format === 'jpg' || $format === 'jpeg') {
            $w = imagesx($img);
            $h = imagesy($img);
            $flat = self::flattenOnWhite($img, $w, $h);
            $ok = imagejpeg($flat, $dest, max(0, min(100, $quality)));
            imagedestroy($flat);
        } elseif ($format === 'webp') {
            if (!self::webpSupported()) {
                return false;
            }
            $ok = imagewebp($img, $dest, max(0, min(100, $quality)));
        } else {
            $ok = imagepng($img, $dest, 6);
        }
        if (!$ok) {
            return false;
        }
        clearstatcache(true, $dest);
        return (int) filesize($dest);
    }

    /**
     * Compress an image until it is at or under $targetKb (binary search on
     * quality, then downscale steps when $allowShrink is true). Works for
     * JPG/WebP; PNG uses max compression + optional downscale. Returns
     * ['bytes','width','height','quality','met','format'] or null.
     */
    public static function compressToKb(
        string $srcPath,
        string $dest,
        int $targetKb,
        string $format = 'jpg',
        bool $allowShrink = false,
        int $qualityFloor = 30
    ): ?array {
        if (!self::available()) {
            return null;
        }
        $loaded = self::load($srcPath);
        if ($loaded === null) {
            return null;
        }
        $img = $loaded['image'];
        $info = $loaded['info'];
        $targetBytes = $targetKb * 1024;
        $format = strtolower($format) === 'png' ? 'png' : (strtolower($format) === 'webp' ? 'webp' : 'jpg');
        if ($format === 'webp' && !self::webpSupported()) {
            $format = 'jpg';
        }
        $width = $info['width'];
        $height = $info['height'];
        $best = null;
        $current = $img;
        $curW = $width;
        $curH = $height;
        for ($attempt = 0; $attempt < 6; $attempt++) {
            if ($format === 'png') {
                $bytes = self::save($current, $dest, 'png');
                $best = ['bytes' => $bytes, 'width' => $curW, 'height' => $curH, 'quality' => null, 'met' => $bytes !== false && $bytes <= $targetBytes, 'format' => 'png'];
                if ($best['met'] || !$allowShrink) {
                    break;
                }
            } else {
                $lo = $qualityFloor;
                $hi = 92;
                $candidate = null;
                while ($lo <= $hi) {
                    $mid = (int) (($lo + $hi) / 2);
                    $bytes = self::save($current, $dest, $format, $mid);
                    if ($bytes === false) {
                        break 2;
                    }
                    $candidate = ['bytes' => $bytes, 'width' => $curW, 'height' => $curH, 'quality' => $mid, 'met' => $bytes <= $targetBytes, 'format' => $format];
                    if ($bytes <= $targetBytes) {
                        $best = $candidate;
                        $lo = $mid + 1; // try a higher quality that still fits
                    } else {
                        $hi = $mid - 1;
                    }
                }
                $best = $candidate ?? $best;
                if ($best !== null && $best['met']) {
                    break;
                }
                // Even the floor quality is too big: keep the smallest file.
                if ($candidate !== null) {
                    $best = $candidate;
                }
                if (!$allowShrink) {
                    break;
                }
            }
            if (!$allowShrink) {
                break;
            }
            /* Downscale 15% and try again (only with the shop's permission). */
            $nextW = max(1, (int) round($curW * 0.85));
            $nextH = max(1, (int) round($curH * 0.85));
            if ($nextW === $curW && $nextH === $curH) {
                break;
            }
            $scaled = self::scale($current, $curW, $curH, 0.85);
            if ($current !== $img) {
                imagedestroy($current);
            }
            $current = $scaled;
            $curW = $nextW;
            $curH = $nextH;
        }
        if ($current !== $img) {
            imagedestroy($current);
        }
        imagedestroy($img);
        if ($best === null || $best['bytes'] === false) {
            return null;
        }
        /* Re-write the winning file at its winning quality (the loop's last
         * write may be a lower-quality probe). */
        if ($format !== 'png' && $best['quality'] !== null) {
            $reloaded = self::load($dest);
            if ($reloaded !== null) {
                $check = self::info($dest);
                if ($check !== null && ($check['width'] !== $best['width'] || $check['height'] !== $best['height'])) {
                    /* Dimensions differ — the file on disk is from a probe;
                     * rebuild from the source at the winning size. */
                    $orig = self::load($srcPath);
                    if ($orig !== null) {
                        $resized = self::resizeExact($orig['image'], $orig['info']['width'], $orig['info']['height'], $best['width'], $best['height']);
                        self::save($resized, $dest, $format, $best['quality']);
                        imagedestroy($resized);
                        imagedestroy($orig['image']);
                    }
                }
                imagedestroy($reloaded['image']);
            }
            clearstatcache(true, $dest);
            $best['bytes'] = (int) filesize($dest);
            $best['met'] = $best['bytes'] <= $targetBytes;
        }
        return $best;
    }

    /**
     * Resize to exact pixels (aspect lock optional) and save. Returns info
     * ['bytes','width','height','format'] or null.
     */
    public static function resizeTo(
        string $srcPath,
        string $dest,
        int $width,
        int $height,
        string $format = 'jpg',
        int $quality = 88,
        bool $keepAspect = true
    ): ?array {
        if (!self::available()) {
            return null;
        }
        $loaded = self::load($srcPath);
        if ($loaded === null) {
            return null;
        }
        $img = $loaded['image'];
        $info = $loaded['info'];
        if ($keepAspect) {
            $scale = min($width / $info['width'], $height / $info['height']);
            $outW = max(1, (int) round($info['width'] * $scale));
            $outH = max(1, (int) round($info['height'] * $scale));
            $resized = self::scale($img, $info['width'], $info['height'], $scale);
            $finalW = $outW;
            $finalH = $outH;
        } else {
            $resized = self::resizeExact($img, $info['width'], $info['height'], $width, $height);
            $finalW = $width;
            $finalH = $height;
        }
        $format = strtolower($format);
        if ($format === 'webp' && !self::webpSupported()) {
            $format = 'jpg';
        }
        if (!in_array($format, ['jpg', 'png', 'webp'], true)) {
            $format = 'jpg';
        }
        $bytes = self::save($resized, $dest, $format, $quality);
        imagedestroy($resized);
        imagedestroy($img);
        if ($bytes === false) {
            return null;
        }
        return ['bytes' => $bytes, 'width' => $finalW, 'height' => $finalH, 'format' => $format];
    }

    /**
     * Convert format (JPG/PNG/WebP). JPG flattens transparency on white.
     * Returns info array or null.
     */
    public static function convertFormat(string $srcPath, string $dest, string $format, int $quality = 88): ?array
    {
        if (!self::available()) {
            return null;
        }
        $loaded = self::load($srcPath);
        if ($loaded === null) {
            return null;
        }
        $img = $loaded['image'];
        $info = $loaded['info'];
        $format = strtolower($format);
        if ($format === 'webp' && !self::webpSupported()) {
            imagedestroy($img);
            return null;
        }
        if (!in_array($format, ['jpg', 'png', 'webp'], true)) {
            imagedestroy($img);
            return null;
        }
        $bytes = self::save($img, $dest, $format, $quality);
        imagedestroy($img);
        if ($bytes === false) {
            return null;
        }
        return ['bytes' => $bytes, 'width' => $info['width'], 'height' => $info['height'], 'format' => $format];
    }

    /**
     * Government photo / signature (FR-TOOL-10/11): exact pixels + KB cap.
     * $kind 'photo' | 'signature'. Signatures get a background-to-white
     * clean first (near-white pixels become pure white). Returns info
     * ['bytes','width','height','met','quality','format'] or null.
     */
    public static function govPhoto(
        string $srcPath,
        string $dest,
        int $width,
        int $height,
        int $targetKb,
        string $kind = 'photo',
        bool $allowShrink = false
    ): ?array {
        if (!self::available()) {
            return null;
        }
        $loaded = self::load($srcPath);
        if ($loaded === null) {
            return null;
        }
        $img = $loaded['image'];
        $info = $loaded['info'];
        $work = $img;
        if ($kind === 'signature') {
            $work = self::cleanSignatureBackground($img, $info['width'], $info['height']);
            imagedestroy($img);
        }
        $resized = self::resizeExact($work, $info['width'], $info['height'], $width, $height);
        imagedestroy($work);
        $tmp = $dest . '.tmp.jpg';
        $bytes = self::save($resized, $tmp, 'jpg', 90);
        imagedestroy($resized);
        if ($bytes === false) {
            return null;
        }
        $result = self::compressToKb($tmp, $dest, $targetKb, 'jpg', $allowShrink);
        @unlink($tmp);
        if ($result === null) {
            return null;
        }
        $result['width'] = $width;
        $result['height'] = $height;
        return $result;
    }

    /**
     * Signature clean-up: pixels that are near-white become pure white,
     * which also makes the file compress much smaller. Dark ink is kept.
     */
    public static function cleanSignatureBackground(GdImage $img, int $width, int $height): GdImage
    {
        $out = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefilledrectangle($out, 0, 0, $width, $height, $white);
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                if ($r >= 225 && $g >= 225 && $b >= 225) {
                    continue; // stays white
                }
                $gray = (int) round(0.299 * $r + 0.587 * $g + 0.114 * $b);
                /* Slight contrast lift on the ink so a faint pen still reads. */
                $gray = max(0, min(255, (int) round(($gray - 20) * 1.15)));
                $c = imagecolorallocate($out, $gray, $gray, $gray);
                imagesetpixel($out, $x, $y, $c);
            }
        }
        return $out;
    }

    /**
     * Images -> one A4 PDF (FR-TOOL-20). $images: ordered list of paths.
     * $layout 'single' (one image per page) or 'grid' (2x2 per page).
     * Returns page count, or null when TCPDF is unavailable.
     */
    public static function imagesToPdf(array $images, string $dest, string $layout = 'single'): ?int
    {
        if (!PdfService::tcpdfAvailable()) {
            error_log('Meme Studio ImageService: TCPDF not installed — image-to-PDF unavailable.');
            return null;
        }
        require_once BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Meme Studio');
        $pdf->SetTitle('Images to PDF');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);
        $margin = 15;
        $pageW = 210 - 2 * $margin;
        $pageH = 297 - 2 * $margin;
        $pages = 0;
        if ($layout === 'grid') {
            $cellW = ($pageW - 5) / 2;
            $cellH = ($pageH - 5) / 2;
            $slot = 0;
            foreach ($images as $path) {
                if ($slot % 4 === 0) {
                    $pdf->AddPage();
                    $pages++;
                }
                $col = $slot % 2;
                $row = (int) (($slot % 4) / 2);
                $x = $margin + $col * ($cellW + 5);
                $y = $margin + $row * ($cellH + 5);
                $pdf->Image($path, $x, $y, $cellW, $cellH, '', '', '', false, 300, '', false, false, 0, true);
                $slot++;
            }
        } else {
            foreach ($images as $path) {
                $pdf->AddPage();
                $pages++;
                $info = self::info($path);
                if ($info === null) {
                    continue;
                }
                $wMm = $info['width'] * 0.264583; /* px -> mm at ~96 DPI */
                $hMm = $info['height'] * 0.264583;
                $fit = min($pageW / $wMm, $pageH / $hMm, 1.0);
                $wMm *= $fit;
                $hMm *= $fit;
                $x = $margin + ($pageW - $wMm) / 2;
                $y = $margin + ($pageH - $hMm) / 2;
                $pdf->Image($path, $x, $y, $wMm, $hMm, '', '', '', false, 300, '', false, false, 0, true);
            }
        }
        if ($pages === 0) {
            return null;
        }
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $pdf->Output($dest, 'F');
        return $pages;
    }
}
