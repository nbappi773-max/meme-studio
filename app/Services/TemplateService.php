<?php
/**
 * Meme Studio — TemplateService (M3). Renders a template's layout_data HTML
 * with {{field}} tokens replaced by escaped values, and turns the rendered
 * HTML into a print-ready PDF.
 *
 * CORE-GAP (reported, not fixed in Core): PdfService::htmlToPdf() hard-codes
 * A4 and offers no paper-size parameter, but ready-made documents need the
 * correct paper size (dolil is Legal in Bangladesh — PRD FR-TOOL-09). This
 * service therefore uses TCPDF directly when the template paper is not A4,
 * and PdfService for A4. If TCPDF is absent it returns null and the caller
 * must offer the browser-print fallback — it never fails silently.
 *
 * Print output is ALWAYS white background, dark text (FR-THEME-04).
 */
declare(strict_types=1);

class TemplateService
{
    /** Replace {{key}} tokens in $html with escaped values from $data. */
    public static function renderHtml(string $html, array $data): string
    {
        $flat = self::flatten($data);
        $out = preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_\.\-]+)\s*\}\}/',
            static function (array $m) use ($flat): string {
                $key = $m[1];
                if (!array_key_exists($key, $flat)) {
                    return '';
                }
                $value = (string) $flat[$key];
                if ($key === 'photo') {
                    // CV photo: a data-URI or a local temp file becomes an
                    // <img>; anything else renders nothing, never raw text.
                    if (str_starts_with($value, 'data:image/')) {
                        return '<img src="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" style="width:110px;height:140px;object-fit:cover;border:1px solid #999;">';
                    }
                    if ($value !== '' && is_file($value)) {
                        return '<img src="' . htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" style="width:110px;height:140px;object-fit:cover;border:1px solid #999;">';
                    }
                    return '';
                }
                return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
            $html
        );
        // List values are joined with <br> by flatten(); restore the tag so
        // education/experience rows actually break lines in the PDF.
        return str_replace('&lt;br&gt;', '<br>', (string) $out);
    }

    /**
     * Render one template (system or shop) with $data into a PDF.
     * Returns PDF bytes, or null when no PDF engine is available.
     * $paper: 'A4' (default) or 'Legal' — taken from the template layout.
     */
    public static function renderPdf(array $template, array $data): ?string
    {
        $html = self::renderHtml($template['layout_html'] ?? '', $data);
        $paper = strtoupper((string) ($template['paper'] ?? 'A4'));
        $title = (string) ($template['name'] ?? $template['name_en'] ?? 'Meme Studio');
        if ($paper === 'A4') {
            return PdfService::htmlToPdf(self::printShell($html, $title), $title);
        }
        if (!PdfService::tcpdfAvailable()) {
            error_log('Meme Studio TemplateService: TCPDF not installed — cannot build ' . $paper . ' PDF.');
            return null;
        }
        require_once BASE_PATH . '/vendor/tecnickcom/tcpdf/tcpdf.php';
        $pdf = new TCPDF('P', 'mm', $paper === 'LEGAL' ? 'LEGAL' : 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Meme Studio');
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(27, 23, 19);
        $pdf->writeHTML(self::printShell($html, $title), true, false, true, false, '');
        return $pdf->Output('', 'S');
    }

    /** Wrap rendered template HTML in a white, print-ready shell. */
    public static function printShell(string $bodyHtml, string $title): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<div style="background:#ffffff;color:#1B1713;font-family:dejavusans,helvetica,sans-serif;font-size:12pt;line-height:1.6;">'
            . $bodyHtml
            . '</div>';
    }

    /** Flatten nested data (education[], experience[]) to dotted keys for tokens. */
    private static function flatten(array $data, string $prefix = ''): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                if (self::isList($value)) {
                    // Lists render as lines joined with <br> via {{key}} and
                    // as {{key.0}}, {{key.1}} … for templates that place rows.
                    $lines = [];
                    foreach ($value as $i => $item) {
                        if (is_array($item)) {
                            $lines[] = implode(' — ', array_map('strval', array_filter($item, 'is_scalar')));
                            foreach (self::flatten($item, $full . '.' . $i) as $k => $v) {
                                $out[$k] = $v;
                            }
                        } else {
                            $lines[] = (string) $item;
                        }
                    }
                    $out[$full] = implode('<br>', $lines);
                } else {
                    foreach (self::flatten($value, $full) as $k => $v) {
                        $out[$k] = $v;
                    }
                }
            } elseif (is_scalar($value) || $value === null) {
                $out[$full] = $value === null ? '' : $value;
            }
        }
        return $out;
    }

    private static function isList(array $arr): bool
    {
        if ($arr === []) {
            return true;
        }
        return array_keys($arr) === range(0, count($arr) - 1);
    }

    /**
     * M7 — sanitise shop-authored template layout HTML before it is stored.
     * A shop template's HTML is rendered raw on the customer page
     * (templates.php) and inside PDFs, so a <script>, an on* handler or a
     * javascript: link in it would run for everyone in the shop who opens
     * that page — including the Owner, while the author may only be Staff.
     * This strips executable content with DOMDocument and keeps the
     * printable-layout tags/attributes templates actually need (div/span/
     * table/p/img with src, style, class …). {{field}} tokens are plain
     * text and survive untouched. Best-effort allowlist sanitising, not a
     * full HTML purifier: Admin-authored system templates are trusted and
     * are not passed through here.
     */
    public static function sanitizeLayoutHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $dropTags = ['script', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base', 'title', 'frame', 'frameset', 'applet', 'audio', 'video', 'source'];
        $allowedAttrs = ['id', 'class', 'style', 'src', 'alt', 'width', 'height', 'colspan', 'rowspan', 'align', 'border', 'cellpadding', 'cellspacing'];
        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xpath = new DOMXPath($doc);
        foreach ($xpath->query('//*') as $node) {
            /** @var DOMElement $node */
            $tag = strtolower($node->tagName);
            if (in_array($tag, $dropTags, true)) {
                $node->parentNode?->removeChild($node);
                continue;
            }
            foreach (iterator_to_array($node->attributes ?? []) as $attr) {
                $name = strtolower($attr->name);
                $value = trim((string) $attr->value);
                $isEventHandler = str_starts_with($name, 'on');
                $isDangerousUrl = in_array($name, ['href', 'src', 'action'], true)
                    && preg_match('/^\s*(javascript|data:text\/html|vbscript)\s*:/i', $value) === 1;
                $isDangerousStyle = $name === 'style'
                    && preg_match('/expression\s*\(|javascript\s*:|url\s*\(\s*[\'"]?\s*data:/i', $value) === 1;
                if (!in_array($name, $allowedAttrs, true) || $isEventHandler || $isDangerousUrl || $isDangerousStyle) {
                    $node->removeAttribute($attr->name);
                }
            }
        }
        $out = $doc->saveHTML() ?: '';
        // DOMDocument wraps fragments in <html><body> when NOIMPLIED is
        // ignored by older libxml; unwrap if present.
        if (preg_match('/<body[^>]*>(.*)<\/body>/is', $out, $m) === 1) {
            $out = $m[1];
        }
        return trim($out);
    }

    /** Field definitions of a template, localised labels for the form. */
    public static function formFields(array $template): array
    {
        $fields = $template['fields'] ?? [];
        $out = [];
        foreach ($fields as $field) {
            if (!is_array($field) || empty($field['key'])) {
                continue;
            }
            $label = current_locale() === 'bn'
                ? ($field['label_bn'] ?? $field['label_en'] ?? $field['key'])
                : ($field['label_en'] ?? $field['key']);
            $out[] = [
                'key' => (string) $field['key'],
                'label' => (string) $label,
                'type' => (string) ($field['type'] ?? 'text'),
                'required' => !empty($field['required']),
                'options' => is_array($field['options'] ?? null) ? $field['options'] : [],
            ];
        }
        return $out;
    }
}
