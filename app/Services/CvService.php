<?php
/**
 * Meme Studio — CvService (M3). CV builder support (PRD §8.4, FR-TOOL-06/07).
 * The ≥4 CV designs live in the template library, category 3 — never hard-coded
 * here. Switching designs keeps the entered data because the data lives in one
 * array and only the design id changes. CV data is saved to the customer
 * workspace (work_outputs.settings) so it can be re-edited and re-exported
 * without re-typing.
 *
 * Photo: a square-cropped photo data URL from the browser (Cropper.js). For
 * the PDF it is embedded as a JPEG data URI; TCPDF's writeHTML handles data
 * URIs, and when the photo is missing the template's {{photo}} token renders
 * an empty placeholder instead of breaking the layout.
 */
declare(strict_types=1);

class CvService
{
    /** CV designs = active system templates in category 3. */
    public static function designs(): array
    {
        return (new Template())->forCategory(3);
    }

    public static function findDesign(int $id): ?array
    {
        $row = (new Template())->find($id);
        if ($row === null || (int) $row['category_id'] !== 3) {
            return null;
        }
        return $row;
    }

    /** Normalise + validate posted CV form data. Returns [data, errors]. */
    public static function parseInput(array $post): array
    {
        $errors = [];
        $text = static fn(string $k): string => trim((string) ($post[$k] ?? ''));
        $data = [
            'full_name' => $text('full_name'),
            'title' => $text('title'),
            'phone' => $text('phone'),
            'email' => $text('email'),
            'address' => $text('address'),
            'summary' => $text('summary'),
            'skills' => self::splitLines($text('skills')),
            'education' => self::parseRows($post, 'education'),
            'experience' => self::parseRows($post, 'experience'),
            'photo' => '',
        ];
        if ($data['full_name'] === '') {
            $errors['full_name'] = t('form.required');
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('form.invalid_email');
        }
        if ($data['phone'] !== '' && !preg_match('/^01[3-9]\d{8}$/', $data['phone'])) {
            $errors['phone'] = t('form.invalid_mobile');
        }
        return [$data, $errors];
    }

    /** Rows posted as education[0][field] / experience[0][field]. */
    private static function parseRows(array $post, string $key): array
    {
        $rows = $post[$key] ?? [];
        if (!is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $clean = [];
            foreach (['institution', 'degree', 'year', 'company', 'role', 'period', 'detail'] as $f) {
                $v = trim((string) ($row[$f] ?? ''));
                if ($v !== '') {
                    $clean[$f] = $v;
                }
            }
            if ($clean !== []) {
                $out[] = $clean;
            }
        }
        return array_slice($out, 0, 10);
    }

    private static function splitLines(string $text): array
    {
        $lines = array_map('trim', preg_split('/[\r\n,]+/', $text) ?: []);
        return array_values(array_filter($lines, static fn(string $l): bool => $l !== ''));
    }

    /**
     * Build the CV PDF for a design + data. Returns PDF bytes or null when
     * TCPDF is unavailable (caller then offers browser print instead).
     * TCPDF's writeHTML does not reliably read data-URI images, so a photo
     * data URL is first written to a temp JPEG file and the token is pointed
     * at that file; the temp file is removed right after the PDF is built.
     */
    public static function exportPdf(array $design, array $data): ?string
    {
        $tmpPhoto = null;
        if (!empty($data['photo']) && str_starts_with((string) $data['photo'], 'data:image/')) {
            $parts = explode(',', (string) $data['photo'], 2);
            $bytes = count($parts) === 2 ? base64_decode($parts[1], true) : false;
            if ($bytes !== false && $bytes !== '') {
                $tmpPhoto = tempnam(sys_get_temp_dir(), 'meme-cv-') . '.jpg';
                if (file_put_contents($tmpPhoto, $bytes) !== false) {
                    $data['photo'] = $tmpPhoto;
                } else {
                    $tmpPhoto = null;
                    $data['photo'] = '';
                }
            } else {
                $data['photo'] = '';
            }
        }
        $html = TemplateService::renderHtml($design['layout_html'], $data);
        $name = trim((string) ($data['full_name'] ?? 'CV'));
        $pdf = PdfService::htmlToPdf(TemplateService::printShell($html, $name), $name);
        if ($tmpPhoto !== null) {
            @unlink($tmpPhoto);
        }
        return $pdf;
    }

    /** Client-side preview HTML for a design + data (escaped, white shell). */
    public static function previewHtml(array $design, array $data): string
    {
        return TemplateService::printShell(
            TemplateService::renderHtml($design['layout_html'], $data),
            (string) ($data['full_name'] ?? 'CV')
        );
    }
}
