<?php
/**
 * Meme Studio — OcrService (M3). Exports CORRECTED OCR text (PRD §8.13,
 * FR-TOOL-21). Recognition itself runs in the browser with Tesseract.js;
 * this service only turns the shop-corrected text into files. The corrected
 * text is the source of truth — OCR output is never presented as final.
 *
 * .docx: PhpWord when it is actually installed (composer.json requires
 * phpoffice/phpword, but it is NOT vendored in this build — only PHPMailer
 * and TCPDF are). Detection is honest: vendor/autoload.php + the PhpWord
 * class must both exist, otherwise we fall back to a .doc file — a Word-
 * compatible HTML document Word opens natively — and the download is
 * labelled .doc so the shop is never misled about the format.
 * PDF: TCPDF via PdfService (vendored). When TCPDF is absent, null is
 * returned and the caller offers browser print instead.
 */
declare(strict_types=1);

class OcrService
{
    public static function phpWordAvailable(): bool
    {
        if (!is_file(BASE_PATH . '/vendor/autoload.php')) {
            return false;
        }
        require_once BASE_PATH . '/vendor/autoload.php';
        return class_exists('PhpOffice\\PhpWord\\PhpWord');
    }

    /**
     * Build a .docx (PhpWord) or .doc (Word-compatible HTML fallback).
     * Returns [bytes, filename, mime, format] where format is 'docx' or 'doc'.
     */
    public static function exportWord(string $correctedText, string $title): array
    {
        $safeTitle = self::safeFilename($title);
        if (self::phpWordAvailable()) {
            $phpWord = new PhpOffice\PhpWord\PhpWord();
            $section = $phpWord->addSection();
            $section->addTitle($title, 1);
            foreach (self::paragraphs($correctedText) as $para) {
                $section->addText($para);
            }
            $tmp = tempnam(sys_get_temp_dir(), 'meme-ocr-');
            $writer = PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tmp);
            $bytes = (string) file_get_contents($tmp);
            @unlink($tmp);
            return [$bytes, $safeTitle . '.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'docx'];
        }
        // Fallback: Word-compatible HTML saved as .doc (labelled honestly).
        $body = '';
        foreach (self::paragraphs($correctedText) as $para) {
            $body .= '<p>' . htmlspecialchars($para, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        }
        $html = '<html xmlns:w="urn:schemas-microsoft-com:office:word"><head><meta charset="UTF-8">'
            . '<title>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</title></head>'
            . '<body><h1>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>'
            . $body . '</body></html>';
        return [$html, $safeTitle . '.doc', 'application/msword', 'doc'];
    }

    /** Build a PDF of the corrected text. Null when TCPDF is unavailable. */
    public static function exportPdf(string $correctedText, string $title): ?string
    {
        $body = '<h1>' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>';
        foreach (self::paragraphs($correctedText) as $para) {
            $body .= '<p>' . htmlspecialchars($para, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        }
        return PdfService::htmlToPdf(TemplateService::printShell($body, $title), $title);
    }

    /** Split corrected text into paragraphs (blank line = new paragraph). */
    public static function paragraphs(string $text): array
    {
        $text = str_replace("\r\n", "\n", trim($text));
        $parts = preg_split('/\n\s*\n/', $text) ?: [];
        $out = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $out[] = $part;
            }
        }
        return $out !== [] ? $out : [''];
    }

    private static function safeFilename(string $title): string
    {
        $name = preg_replace('/[^\p{L}\p{N}_\- ]+/u', '', $title) ?? '';
        $name = trim((string) preg_replace('/\s+/', '-', $name));
        return $name !== '' ? mb_substr($name, 0, 80) : 'ocr-text';
    }
}
