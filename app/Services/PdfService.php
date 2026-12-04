<?php
/**
 * Meme Studio — PdfService (M1). Server-side PDF generation via TCPDF.
 * Graceful fallback: TCPDF is vendored in this build (vendor/tecnickcom/tcpdf);
 * if it is absent (fresh `composer install` not run / vendor not copied),
 * methods log the gap and return false instead of crashing — callers must
 * show the browser-print / jsPDF fallback path. FPDI (merge/split/reorder)
 * is composer-only in M1 (not hand-vendored); M4 owns the PDF tools and
 * must check PdfService::fpdiAvailable() before offering them.
 * Print/PDF output is ALWAYS white background, dark text (FR-THEME-04).
 */
declare(strict_types=1);

class PdfService
{
    public static function tcpdfAvailable(): bool
    {
        return is_file(BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php');
    }

    public static function fpdiAvailable(): bool
    {
        return is_file(BASE_PATH . '/vendor/setasign/fpdi/src/Fpdi.php')
            || is_file(BASE_PATH . '/vendor/setasign/fpdi/src/Tcpdf/Fpdi.php');
    }

    /**
     * Build a simple A4 PDF from HTML. Returns the PDF bytes, or null when
     * TCPDF is unavailable (caller falls back to browser print).
     */
    public static function htmlToPdf(string $html, string $title = 'Meme Studio'): ?string
    {
        if (!self::tcpdfAvailable()) {
            error_log('Meme Studio PdfService: TCPDF not installed — run composer install.');
            return null;
        }
        require_once BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Meme Studio');
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        // White background, dark text — print output is never themed (FR-THEME-04).
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(27, 23, 19);
        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf->Output('', 'S');
    }

    /** Send a PDF to the browser as a download. Returns false when unavailable. */
    public static function download(string $html, string $filename, string $title = 'Meme Studio'): bool
    {
        $bytes = self::htmlToPdf($html, $title);
        if ($bytes === null) {
            return false;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($bytes));
        echo $bytes;
        return true;
    }
}
