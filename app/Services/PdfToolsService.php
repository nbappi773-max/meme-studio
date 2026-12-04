<?php
/**
 * Meme Studio — PdfToolsService (M4). The seven PDF tools (FR-TOOL-15/16).
 *
 * Merge / split / reorder / page numbers run on FPDI + TCPDF, BOTH vendored
 * in this build (vendor/setasign/fpdi 2.6.4, vendor/tecnickcom/tcpdf), so
 * they work on plain XAMPP with `composer install` OR with the vendored
 * copy — no Composer run is needed for these four tools.
 *
 * Compress: Ghostscript when the server has it (best reduction), otherwise
 * an honest FPDI re-save that is LABELLED 'resaved' in the result — it
 * rewrites the file structure but barely shrinks it, and the UI says so.
 * It never fails silently (FR-TOOL-16).
 *
 * PDF to image: Ghostscript, else Poppler (pdftoppm), else the browser
 * fallback (PDF.js render + canvas export, labelled in the UI).
 *
 * PDF to text: a small pure-PHP extractor for text-based PDFs (FlateDecode
 * streams + Tj/TJ operators). Scanned PDFs (no text layer) are reported as
 * scanned and the UI links to the OCR tool — never an empty file passed
 * off as a result.
 *
 * Every method returns a result array and never throws for a missing
 * library: availability is checked first and the gap is logged.
 */
declare(strict_types=1);

class PdfToolsService
{
    /** Register the vendored FPDI autoloader (PSR-4, no Composer needed). */
    public static function ensureFpdi(): bool
    {
        if (!PdfService::fpdiAvailable() || !PdfService::tcpdfAvailable()) {
            return false;
        }
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;
        require_once BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        spl_autoload_register(function (string $class) {
            if (str_starts_with($class, 'setasign\\Fpdi\\')) {
                $file = BASE_PATH . '/vendor/setasign/fpdi/src/'
                    . str_replace('\\', '/', substr($class, strlen('setasign\\Fpdi\\'))) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }
        });
        return true;
    }

    public static function fpdiReady(): bool
    {
        return self::ensureFpdi() && class_exists('setasign\\Fpdi\\Tcpdf\\Fpdi');
    }

    /** Page count via FPDI (null when the file cannot be read). */
    public static function pageCount(string $path): ?int
    {
        if (!self::fpdiReady()) {
            return self::pageCountFallback($path);
        }
        try {
            $pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
            return (int) $pdf->setSourceFile($path);
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService pageCount failed: ' . $e->getMessage());
            return self::pageCountFallback($path);
        }
    }

    /** Cheap fallback: count "/Type /Page" markers (not "/Pages"). */
    private static function pageCountFallback(string $path): ?int
    {
        $data = @file_get_contents($path, false, null, 0, 2000000);
        if ($data === false) {
            return null;
        }
        if (preg_match_all('/\/Type\s*\/Page\b/', $data, $m) < 1) {
            return null;
        }
        return count($m[0]);
    }

    /** Validate size + pages against the Admin maxima. Returns error key or ''. */
    public static function checkLimits(string $path, ?int $pages = null): string
    {
        $maxMb = Settings::getInt('max_pdf_mb', 25);
        $maxPages = Settings::getInt('max_pdf_pages', 200);
        if (is_file($path) && filesize($path) > $maxMb * 1024 * 1024) {
            return 'pdf_too_big';
        }
        if ($pages !== null && $pages > $maxPages) {
            return 'pdf_too_many_pages';
        }
        if ($pages === null) {
            $counted = self::pageCount($path);
            if ($counted !== null && $counted > $maxPages) {
                return 'pdf_too_many_pages';
            }
        }
        return '';
    }

    private static function newFpdi(): \setasign\Fpdi\Tcpdf\Fpdi
    {
        $pdf = new \setasign\Fpdi\Tcpdf\Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Meme Studio');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        return $pdf;
    }

    /** Import one source page into $pdf, keeping its size/orientation. */
    private static function importPage(\setasign\Fpdi\Tcpdf\Fpdi $pdf, string $src, int $pageNo): void
    {
        $pdf->setSourceFile($src);
        $tpl = $pdf->importPage($pageNo);
        $size = $pdf->getTemplateSize($tpl);
        $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
        $pdf->AddPage($orientation, [$size['width'], $size['height']]);
        $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);
    }

    /** Merge 2+ PDFs in the given order. Returns bytes or null. */
    public static function merge(array $paths, string $dest): ?int
    {
        if (!self::fpdiReady() || count($paths) < 2) {
            return null;
        }
        try {
            $pdf = self::newFpdi();
            foreach ($paths as $path) {
                $count = $pdf->setSourceFile($path);
                for ($p = 1; $p <= $count; $p++) {
                    self::importPage($pdf, $path, $p);
                }
            }
            $pdf->Output($dest, 'F');
            return (int) filesize($dest);
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService merge failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Split a PDF. $ranges: list of [from, to] (1-based, inclusive), or the
     * string 'pages' for one file per page. Returns list of created paths.
     */
    public static function split(string $path, string $destDir, array|string $ranges): array
    {
        if (!self::fpdiReady()) {
            return [];
        }
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        try {
            $count = self::pageCount($path) ?? 0;
            if ($count === 0) {
                return [];
            }
            $jobs = [];
            if ($ranges === 'pages') {
                for ($p = 1; $p <= $count; $p++) {
                    $jobs[] = [$p, $p, 'page-' . $p];
                }
            } else {
                foreach ($ranges as $i => $range) {
                    $from = max(1, (int) $range[0]);
                    $to = min($count, (int) $range[1]);
                    if ($from > $to) {
                        continue;
                    }
                    $jobs[] = [$from, $to, 'part-' . ($i + 1) . '-p' . $from . '-' . $to];
                }
            }
            $out = [];
            foreach ($jobs as [$from, $to, $name]) {
                $pdf = self::newFpdi();
                for ($p = $from; $p <= $to; $p++) {
                    self::importPage($pdf, $path, $p);
                }
                $file = rtrim($destDir, '/') . '/' . $name . '.pdf';
                $pdf->Output($file, 'F');
                $out[] = $file;
            }
            return $out;
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService split failed: ' . $e->getMessage());
            return [];
        }
    }

    /** Reorder pages: $order is a list of 1-based page numbers in new order. */
    public static function reorder(string $path, array $order, string $dest): ?int
    {
        if (!self::fpdiReady()) {
            return null;
        }
        try {
            $count = self::pageCount($path) ?? 0;
            $order = array_values(array_unique(array_map('intval', $order)));
            $order = array_filter($order, fn($p) => $p >= 1 && $p <= $count);
            if (count($order) !== $count) {
                return null; // must be a complete permutation
            }
            $pdf = self::newFpdi();
            foreach ($order as $pageNo) {
                self::importPage($pdf, $path, $pageNo);
            }
            $pdf->Output($dest, 'F');
            return (int) filesize($dest);
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService reorder failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Add page numbers. $position: tl|tc|tr|bl|bc|br. $format: 'n' | 'page-n' |
     * 'n-of-total'. Returns bytes or null.
     */
    public static function addPageNumbers(string $path, string $dest, string $position = 'bc', string $format = 'n'): ?int
    {
        if (!self::fpdiReady()) {
            return null;
        }
        try {
            $count = self::pageCount($path) ?? 0;
            if ($count === 0) {
                return null;
            }
            $pdf = self::newFpdi();
            for ($p = 1; $p <= $count; $p++) {
                $pdf->setSourceFile($path);
                $tpl = $pdf->importPage($p);
                $size = $pdf->getTemplateSize($tpl);
                $orientation = $size['width'] > $size['height'] ? 'L' : 'P';
                $pdf->AddPage($orientation, [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);
                $label = match ($format) {
                    'page-n' => 'Page ' . $p,
                    'n-of-total' => $p . ' / ' . $count,
                    default => (string) $p,
                };
                $pdf->SetFont('helvetica', '', 10);
                $pdf->SetTextColor(90, 90, 90);
                $w = $size['width'];
                $h = $size['height'];
                $y = str_starts_with($position, 't') ? 10 : $h - 15;
                $x = match (substr($position, 1)) {
                    'l' => 15,
                    'r' => $w - 35,
                    default => ($w - 20) / 2,
                };
                $pdf->SetXY($x, $y);
                $pdf->Cell(20, 8, $label, 0, 0, 'C');
            }
            $pdf->Output($dest, 'F');
            return (int) filesize($dest);
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService pagenum failed: ' . $e->getMessage());
            return null;
        }
    }

    /* --------------------------- compression --------------------------- */

    /** Locate a binary on PATH (gs / pdftoppm), or '' when unavailable. */
    public static function findBinary(string $name): string
    {
        if (!function_exists('shell_exec')) {
            return '';
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('shell_exec', $disabled, true)) {
            return '';
        }
        $which = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'where ' : 'command -v ';
        $out = @shell_exec($which . escapeshellarg($name) . ' 2>&1');
        if ($out === null) {
            return '';
        }
        $first = trim(explode("\n", trim($out))[0] ?? '');
        return $first !== '' && !str_contains(strtolower($first), 'not found') ? $first : '';
    }

    public static function ghostscriptAvailable(): bool
    {
        return self::findBinary('gs') !== '' || self::findBinary('gswin64c') !== '';
    }

    public static function popplerAvailable(): bool
    {
        return self::findBinary('pdftoppm') !== '';
    }

    /**
     * Compress a PDF. Returns ['bytes','method','before'] where method is
     * 'ghostscript' (real reduction) or 'resave' (FPDI rewrite, labelled
     * honestly — small reduction only). Never silently pretends success.
     */
    public static function compress(string $path, string $dest, string $quality = 'screen'): ?array
    {
        $before = (int) filesize($path);
        $gs = self::findBinary('gs') !== '' ? 'gs' : self::findBinary('gswin64c');
        $setting = match ($quality) {
            'print' => '/printer',
            'ebook' => '/ebook',
            default => '/screen',
        };
        if ($gs !== '') {
            $cmd = escapeshellarg($gs) . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4'
                . ' -dPDFSETTINGS=' . $setting . ' -dNOPAUSE -dBATCH -dQUIET'
                . ' -sOutputFile=' . escapeshellarg($dest) . ' ' . escapeshellarg($path) . ' 2>&1';
            @shell_exec($cmd);
            if (is_file($dest) && filesize($dest) > 0) {
                return ['bytes' => (int) filesize($dest), 'method' => 'ghostscript', 'before' => $before];
            }
            error_log('Meme Studio PdfToolsService: Ghostscript run produced no output for ' . $path);
        }
        /* Fallback: FPDI re-save (structure rewrite, small reduction only). */
        if (!self::fpdiReady()) {
            return null;
        }
        try {
            $count = self::pageCount($path) ?? 0;
            $pdf = self::newFpdi();
            for ($p = 1; $p <= $count; $p++) {
                self::importPage($pdf, $path, $p);
            }
            $pdf->Output($dest, 'F');
            return ['bytes' => (int) filesize($dest), 'method' => 'resave', 'before' => $before];
        } catch (Throwable $e) {
            error_log('Meme Studio PdfToolsService compress fallback failed: ' . $e->getMessage());
            return null;
        }
    }

    /* ------------------------- PDF to image ---------------------------- */

    /**
     * Render pages to JPG/PNG. Returns ['files'=>[], 'method'=>'ghostscript'|
     * 'poppler'|'browser'] — 'browser' means the server cannot render and
     * the UI must use the PDF.js + canvas fallback (labelled in the UI).
     */
    public static function toImages(string $path, string $destDir, string $format = 'jpg', int $dpi = 150): array
    {
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        $format = $format === 'png' ? 'png' : 'jpg';
        $count = self::pageCount($path) ?? 0;
        $gs = self::findBinary('gs') !== '' ? 'gs' : self::findBinary('gswin64c');
        if ($gs !== '') {
            $device = $format === 'png' ? 'pngalpha' : 'jpeg';
            $prefix = rtrim($destDir, '/') . '/page';
            $cmd = escapeshellarg($gs) . ' -sDEVICE=' . $device . ' -r' . $dpi
                . ' -dNOPAUSE -dBATCH -dQUIET -sOutputFile=' . escapeshellarg($prefix . '-%d.' . $format)
                . ' ' . escapeshellarg($path) . ' 2>&1';
            @shell_exec($cmd);
            $files = glob(rtrim($destDir, '/') . '/page-*.' . $format) ?: [];
            sort($files);
            if ($files !== []) {
                return ['files' => $files, 'method' => 'ghostscript'];
            }
        }
        $pdftoppm = self::findBinary('pdftoppm');
        if ($pdftoppm !== '') {
            $prefix = rtrim($destDir, '/') . '/page';
            $flag = $format === 'png' ? '-png' : '-jpeg';
            $cmd = escapeshellarg($pdftoppm) . ' ' . $flag . ' -r ' . $dpi . ' '
                . escapeshellarg($path) . ' ' . escapeshellarg($prefix) . ' 2>&1';
            @shell_exec($cmd);
            $files = glob(rtrim($destDir, '/') . '/page-*.' . $format) ?: [];
            sort($files);
            if ($files !== []) {
                return ['files' => $files, 'method' => 'poppler'];
            }
        }
        return ['files' => [], 'method' => 'browser', 'pages' => $count];
    }

    /* -------------------------- PDF to text ---------------------------- */

    /**
     * Extract text from a text-based PDF. Returns ['text'=>string,
     * 'scanned'=>bool, 'pages'=>int]. Scanned PDFs return scanned=true and
     * empty text — the UI routes those to the OCR tool.
     */
    public static function toText(string $path): array
    {
        $pages = self::pageCount($path) ?? 0;
        $data = @file_get_contents($path);
        if ($data === false) {
            return ['text' => '', 'scanned' => false, 'pages' => $pages];
        }
        $text = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $data, $streams) === 1) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = $stream;
                }
                $text .= self::extractTextOperators((string) $decoded) . "\n";
            }
        }
        $text = trim(preg_replace('/[ \t]+/', ' ', $text) ?? '');
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        return ['text' => $text, 'scanned' => $text === '', 'pages' => $pages];
    }

    /** Pull (string) Tj and [(...) ...] TJ operators out of a content stream. */
    private static function extractTextOperators(string $stream): string
    {
        $out = '';
        if (preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)\s*(?:Tj|TJ|\'|\")/s', $stream, $m) === 1) {
            foreach ($m[0] as $op) {
                if (preg_match_all('/\(([^()\\\\]*(?:\\\\.[^()\\\\]*)*)\)/', $op, $parts) === 1) {
                    foreach ($parts[1] as $part) {
                        $part = str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'], ['(', ')', '\\', "\n", "\r", "\t"], $part);
                        $out .= $part;
                    }
                }
                $out .= ' ';
            }
        }
        /* Tj at the end of a line without a following operator. */
        if (preg_match_all('/\((?:[^()\\\\]|\\\\.)*\)\s*Tj/s', $stream, $m2) === 1) {
            $out .= "\n";
        }
        return $out;
    }
}
