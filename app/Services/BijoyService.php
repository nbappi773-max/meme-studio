<?php
/**
 * Meme Studio — BijoyService (M4). Bijoy (SutonnyMJ) <-> Unicode conversion
 * in PHP, mirroring public/assets/js/tools/bijoy.js exactly (same table,
 * same algorithm, same test vectors — see the JS file header for sources).
 * FR-TOOL-13: text conversion both directions. FR-TOOL-14: .docx conversion
 * with best-effort formatting preservation.
 *
 * .docx strategy (deliberate): the PRIMARY path edits word/document.xml
 * inside the .docx zip (ZipArchive, no library needed) and converts only
 * the <w:t> text nodes + the font names. That preserves paragraph structure,
 * headings, bold/italic, lists, tables and page layout EXACTLY, because
 * nothing else in the file is touched. PhpWord (vendored) is the FALLBACK
 * for files whose zip cannot be opened cleanly, and is used to rebuild a
 * plain .docx from extracted paragraphs. Honest limit (shown in the UI):
 * a word split across two text runs converts run-by-run, so a kar that
 * spans the split can come out wrong — the mandatory side-by-side preview
 * exists so the shop checks before downloading.
 *
 * Fonts: Unicode -> Bijoy maps SutonnyMJ-family fonts back in, Bijoy ->
 * Unicode maps them to Noto Sans Bengali (SolaimanLipi as the fallback
 * name the shop may prefer). Font mapping touches w:rFonts attributes only.
 */
declare(strict_types=1);

class BijoyService
{
    /* ------------------------------------------------------------------ */
    /* Mapping table — generated from public/assets/js/tools/bijoy.js.     */
    /* Do NOT hand-edit entries here; edit the JS file and regenerate.     */
    /* ------------------------------------------------------------------ */
    // Generated from public/assets/js/tools/bijoy.js BIJOY_MAP — keep in sync.
    private const MAP = [
        '০' => '0',
        '১' => '1',
        '২' => '2',
        '৩' => '3',
        '৪' => '4',
        '৫' => '5',
        '৬' => '6',
        '৭' => '7',
        '৮' => '8',
        '৯' => '9',
        'ৎ' => 'r',
        'ঁ' => 'u',
        'ং' => 's',
        'ঃ' => 't',
        '৳' => '$',
        '“' => 'Ò',
        '”' => 'Ó',
        '‘' => 'Ô',
        '’' => 'Õ',
        'অ' => 'A',
        'আ' => 'Av',
        'ই' => 'B',
        'ঈ' => 'C',
        'উ' => 'D',
        'ঊ' => 'E',
        'ঋ' => 'F',
        'এ' => 'G',
        'ঐ' => 'H',
        'ও' => 'I',
        'ঔ' => 'J',
        'ক' => 'K',
        'খ' => 'L',
        'গ' => 'M',
        'ঘ' => 'N',
        'ঙ' => 'O',
        'চ' => 'P',
        'ছ' => 'Q',
        'জ' => 'R',
        'ঝ' => 'S',
        'ঞ' => 'T',
        'ট' => 'U',
        'ঠ' => 'V',
        'ড' => 'W',
        'ঢ' => 'X',
        'ণ' => 'Y',
        'ত' => 'Z',
        'থ' => '_',
        'দ' => '`',
        'ধ' => 'a',
        'ন' => 'b',
        'প' => 'c',
        'ফ' => 'd',
        'ব' => 'e',
        'ভ' => 'f',
        'ম' => 'g',
        'য' => 'h',
        'র' => 'i',
        'ল' => 'j',
        'শ' => 'k',
        'ষ' => 'l',
        'স' => 'm',
        'হ' => 'n',
        'ঢ়' => 'p',
        'ড়' => 'o',
        'য়' => 'q',
        'স্প্র' => '¯cÖ',
        'স্ত্র' => '¯¿',
        'স্ত্ব' => '¯—¡',
        'স্ট্র' => '÷ª',
        'স্ক্র' => '¯Œ',
        'ষ্প্র' => '®cÖ',
        'ষ্ট্র' => 'óª',
        'ষ্ক্র' => '®Œ',
        'ষ্ক্ব' => '®‹¡',
        'শ্ল' => 'k−',
        'ম্ভ্র' => '¤£',
        'ম্ব্র' => '¤^ª',
        'ম্প্র' => '¤cÖ',
        'ন্ধ্র' => 'Üª',
        'ন্দ্র' => '›`ª',
        'ন্দ্ব' => '›Ø',
        'ন্থ্র' => 'š’ª',
        'ন্ত্র' => 'š¿',
        'ন্ত্ব' => 'š—¡',
        'ন্ড্র' => 'Ûª',
        'ন্ট্র' => '›Uª',
        'ন্স' => 'Ý',
        'দ্ভ্র' => '™£',
        'দ্দ্ব' => 'Ï¡',
        'ত্ত্র' => 'Ë«',
        'ত্ত্ব' => 'Ë¡',
        'ণ্ড্র' => 'Êª',
        'জ্জ্ব' => '¾¡',
        'চ্ছ্র' => '”Qª',
        'চ্ছ্ব' => '”Q¡',
        'ঙ্ঘ্র' => '•Nª',
        'ঙ্ক্ষ' => '•¶',
        'গ্ধ্র' => '»ª',
        'ক্ষ্ম' => '²',
        'ক্ষ্ব' => '¶¡',
        'ক্ষ্ণ' => '¶è',
        'ক্ত্র' => '³«',
        'ক্ট্র' => '±ª',
        'হ্র' => 'nª',
        'হ্ম' => 'þ',
        'হ্ব' => 'nŸ',
        'হ্ন' => 'ý',
        'হ্ণ' => 'nœ',
        'হ্ল' => 'n¬',
        'স্ল' => '¯¬',
        'স্র' => 'mª',
        'স্ম' => '¯§',
        'স্ব' => '¯^',
        'স্ফ' => 'ù',
        'স্প' => '¯c',
        'স্প্ল' => '¯c−',
        'স্ন' => 'ø',
        'স্থ' => '¯’',
        'স্ত' => '¯—',
        'স্ট' => '÷',
        'স্খ' => 'ö',
        'স্ক' => '¯‹',
        'ষ্ম' => '®§',
        'ষ্ব' => '®^',
        'ষ্ফ' => 'õ',
        'ষ্প' => '®c',
        'ষ্ণ' => 'ò',
        'ষ্ণ্ব' => 'ò¡',
        'ষ্ঠ' => 'ô',
        'ষ্ট' => 'ó',
        'ষ্ক' => '®‹',
        'শ্র' => 'kª',
        'শ্ম' => 'k¥',
        'শ্ব' => 'k¦',
        'শ্ন' => 'kœ',
        'শ্ছ' => 'ñ',
        'শ্চ' => 'ð',
        'ল্ল' => 'j−',
        'ল্ম' => 'j¥',
        'ল্ব' => 'j¡',
        'ল্প' => 'í',
        'ল্ড' => 'ì',
        'ল্ট' => 'ë',
        'ল্গ' => 'ê',
        'ল্ক' => 'é',
        'ল্ভ' => 'j¢',
        'ল্ফ' => 'î',
        'ম্ল' => '¤¬',
        'ম্র' => 'gª',
        'ম্ম' => '¤§',
        'ম্ভ' => '¤¢',
        'ম্ব' => '¤^',
        'ম্ফ' => 'ç',
        'ম্প' => '¤c',
        'ম্ন' => 'æ',
        'ভ্র' => 'å',
        'ভ্ব' => 'f¡',
        'ভ্ল' => 'f¬',
        'ব্র' => 'eª',
        'ব্ব' => 'eŸ',
        'ব্ধ' => 'ä',
        'ব্দ' => 'ã',
        'ব্জ' => 'â',
        'ব্ল' => 'e',
        'ফ্ল' => 'd¬',
        'ফ্র' => 'd«',
        'প্স' => 'á',
        'প্র' => 'cÖ',
        'প্প' => 'à',
        'প্ল' => 'c',
        'প্ন' => 'cœ',
        'প্ত' => 'ß',
        'প্ট' => 'Þ',
        'ন্ম' => 'b¥',
        'ন্ব' => 'š^',
        'ন্ন' => 'bœ',
        'ন্হ' => '›n',
        'ন্ধ' => 'Ü',
        'ন্দ' => '›`',
        'ন্থ' => 'š’',
        'ন্ত' => 'š—',
        'ন্ড' => 'Û',
        'ন্ঠ' => 'Ú',
        'ন্ট' => '›U',
        'ধ্র' => 'aª',
        'ধ্ম' => 'a¥',
        'ধ্ব' => 'aŸ',
        'ধ্ন' => 'aœ',
        'দ্র' => '`ª',
        'দ্ম' => 'Ù',
        'দ্ভ' => '™¢',
        'দ্ব' => 'Ø',
        'দ্ধ' => '×',
        'দ্দ' => 'Ï',
        'দ্ঘ' => '™N',
        'দ্গ' => '˜M',
        'থ্র' => '_ª',
        'থ্ব' => '_¡',
        'ত্র' => 'Î',
        'ত্ম' => 'Í',
        'ত্ব' => 'Z¡',
        'ত্ন' => 'Zœ',
        'ত্থ' => 'Ì',
        'ত্ত' => 'Ë',
        'ণ্ম' => 'Y¥',
        'ণ্ব' => 'Y¡',
        'ণ্ণ' => 'Yè',
        'ণ্ঢ' => 'YX',
        'ণ্ড' => 'Ê',
        'ণ্ঠ' => 'É',
        'ণ্ট' => 'È',
        'ঢ্র' => 'Xª',
        'ড্র' => 'Wª',
        'ড্ব' => 'W¡',
        'ড্ড' => 'Ç',
        'ড্ম' => 'W¥',
        'ন্ড্ব' => 'Û¡',
        'ট্র' => 'Uª',
        'ট্ম' => 'U¥',
        'ট্ব' => 'U¡',
        'ট্ট' => 'Æ',
        'ঞ্ঝ' => 'Å',
        'ঞ্জ' => 'Ä',
        'ঞ্ছ' => 'Ã',
        'ঞ্চ' => 'Â',
        'জ্র' => 'Rª',
        'জ্ব' => 'R¡',
        'জ্ঞ' => 'Á',
        'জ্ঝ' => 'À',
        'জ্জ' => '¾',
        'চ্ব' => '”¡',
        'চ্ঞ' => '”T',
        'চ্ছ' => '”Q',
        'চ্চ' => '”P',
        'ঙ্ম' => '•g',
        'ঙ্ঘ' => '•N',
        'ঙ্গ' => '½',
        'ঙ্খ' => '•L',
        'ঙ্ক' => '¼',
        'ঘ্র' => 'Nª',
        'ঘ্ন' => 'Nœ',
        'গ্র' => 'MÖ',
        'গ্ম' => 'M¥',
        'গ্ব' => 'M¦',
        'গ্ন' => 'Mœ',
        'গ্ল' => 'M−',
        'গ্ধ' => '»',
        'খ্র' => 'Lª',
        'ক্স' => '·',
        'ক্ষ' => '¶',
        'ক্ল' => 'K¬',
        'ক্ন' => 'Kè',
        'ক্র' => 'µ',
        'ক্ম' => '´',
        'ক্ব' => 'K¡',
        'ক্ত' => '³',
        'ক্ট' => '±',
        'ক্ক' => '°',
        'ড়্গ' => 'ÿ',
    ];

    private const KAR_FRONT = ['ি' => 'w', 'ে' => '‡', 'ৈ' => '‰'];
    private const KAR_FRONT_WORD_START = ['ে' => '†', 'ৈ' => 'ˆ'];
    private const KAR_BACK = ['া' => 'v', 'ী' => 'x'];
    /** Replace-form specials: glyph is consonant + kar in one. */
    private const KAR_SPECIAL_U = ['গ' => '¸', 'শ' => 'ï', 'হ' => 'û'];
    /** Append-form specials: kar-only glyph after the consonant code. */
    private const KAR_SPECIAL_U_APPEND = ['র' => '“', 'ড়' => '–', 'ঢ়' => '–'];
    private const KAR_SPECIAL_UU_APPEND = ['র' => 'ƒ'];
    private const KAR_SPECIAL_RRI = ['হ' => 'ü'];
    private const U_Y_AFTER = ['ন', 'ণ', 'ষ', 'দ', 'ধ', 'ব', 'ভ', 'ম', 'য', 'ল', 'স'];
    private const UU_TILDE_AFTER = ['ণ', 'ষ', 'ম', 'ব', 'ভ', 'য', 'ল', 'স', 'দ', 'ধ', 'ন', 'র'];
    private const RRI_GLYPH_AFTER = ['র', 'ন', 'য', 'ল', 'ব', 'ম', 'স', 'শ', 'ষ', 'হ'];
    private const HASANTA = '্';
    private const ZWNJ = '‌';
    private const ZWJ = '‍';

    private const UNICODE_FONT = 'Noto Sans Bengali';
    private const BIJOY_FONTS = ['SutonnyMJ', 'SutonnyOMJ', 'Bijoy', 'Siyam Rupali'];

    /** Reverse map (Bijoy code -> Unicode), built once, first wins. */
    private static ?array $reverse = null;

    private static function reverse(): array
    {
        if (self::$reverse !== null) {
            return self::$reverse;
        }
        $rev = [];
        foreach (self::MAP as $uni => $bijoy) {
            if (!isset($rev[$bijoy])) {
                $rev[$bijoy] = $uni;
            }
        }
        $rev['¸'] = 'গু'; $rev['ï'] = 'শু'; $rev['û'] = 'হু';
        $rev['ü'] = 'হৃ'; $rev['“'] = 'রু'; $rev['ƒ'] = 'রূ';
        $rev['–'] = 'ড়ু';
        $rev['v'] = 'া'; $rev['x'] = 'ী'; $rev['y'] = 'ু';
        $rev['z'] = 'ু'; $rev['~'] = 'ূ'; $rev['‚'] = 'ূ';
        $rev['„'] = 'ৃ'; $rev['…'] = 'ৃ'; $rev['Š'] = 'ৗ';
        $rev['s'] = 'ং'; $rev['t'] = 'ঃ'; $rev['u'] = 'ঁ';
        $rev['|'] = '।'; $rev['\\'] = '॥'; $rev['$'] = '৳';
        $rev['Ò'] = '“'; $rev['Ó'] = '”';
        $rev['Ô'] = '‘'; $rev['Õ'] = '’';
        $rev['¯'] = 'স্'; $rev['®'] = 'ষ্'; $rev['¤'] = 'ম্';
        $rev['›'] = 'ন্'; $rev['š'] = 'ন্'; $rev['”'] = 'চ্';
        $rev['•'] = 'ঙ্'; $rev['™'] = 'দ্';
        $rev['‘'] = 'ু';
        uksort($rev, fn($a, $b) => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));
        return self::$reverse = $rev;
    }

    /** Split a UTF-8 string into an array of characters. */
    private static function chars(string $text): array
    {
        return $text === '' ? [] : (mb_str_split($text, 1, 'UTF-8') ?: []);
    }

    private static function lastBaseChar(string $cluster): string
    {
        $stripped = str_replace(self::HASANTA, '', $cluster);
        $chars = self::chars($stripped);
        return $chars === [] ? '' : $chars[count($chars) - 1];
    }

    /* ------------------------- Unicode -> Bijoy ------------------------ */

    public static function unicodeToBijoy(string $input, bool $digits = true): string
    {
        $chars = self::chars($input);
        $output = '';
        $buffer = '';
        $pendingHasanta = false;
        $wordEmitted = false;

        $flush = function () use (&$output, &$buffer, &$wordEmitted): void {
            if ($buffer === '') {
                return;
            }
            $reph = false; $yaFola = false; $hasanta = false;
            $zwj = self::ZWJ; $zwnj = self::ZWNJ;
            if (str_starts_with($buffer, 'র' . $zwj) || str_starts_with($buffer, 'র' . $zwnj)) {
                $buffer = mb_substr($buffer, 0, 1, 'UTF-8') . mb_substr($buffer, 2, null, 'UTF-8');
            }
            if (mb_substr($buffer, -2, null, 'UTF-8') === '্য') {
                $buffer = mb_substr($buffer, 0, -2, 'UTF-8');
                $yaFola = true;
            } elseif (str_starts_with($buffer, 'র্')) {
                $buffer = mb_substr($buffer, 2, null, 'UTF-8');
                $reph = true;
            }
            if (mb_substr($buffer, -1, null, 'UTF-8') === self::HASANTA) {
                $buffer = mb_substr($buffer, 0, -1, 'UTF-8');
                $hasanta = true;
            }
            if ($buffer !== '') {
                $wordEmitted = true;
                if (isset(self::MAP[$buffer])) {
                    $output .= self::MAP[$buffer];
                } else {
                    foreach (self::chars($buffer) as $ch) {
                        $output .= $ch === self::HASANTA ? '&' : (self::MAP[$ch] ?? $ch);
                    }
                }
            }
            $buffer = '';
            if ($yaFola) {
                $output .= '¨';
            }
            if ($reph) {
                $output .= '©';
            }
            if ($hasanta) {
                $output .= '&';
            }
        };

        $karCode = function (string $kar, string $cluster): string {
            if ($kar === 'া') {
                return 'v';
            }
            if ($kar === 'ী') {
                return 'x';
            }
            if ($kar === 'ু') {
                if ($cluster === 'ক্ষ') {
                    return 'z';
                }
                if (mb_substr($cluster, -2, null, 'UTF-8') === '্ত') {
                    return '‘';
                }
                return in_array(self::lastBaseChar($cluster), self::U_Y_AFTER, true) ? 'y' : 'z';
            }
            if ($kar === 'ূ') {
                if ($cluster === 'ক্ষ') {
                    return '‚';
                }
                return in_array(self::lastBaseChar($cluster), self::UU_TILDE_AFTER, true) ? '~' : '‚';
            }
            if ($kar === 'ৃ') {
                return in_array(self::lastBaseChar($cluster), self::RRI_GLYPH_AFTER, true) ? '„' : '…';
            }
            return '';
        };

        $wordBoundary = fn(string $ch): bool => $ch === ' ' || $ch === "\n" || $ch === "\t"
            || str_contains('.,;:!?()[]{}"\'|।॥—–-', $ch);

        foreach ($chars as $ch) {
            if ($ch === 'ো') {
                $output .= !$wordEmitted ? '†' : '‡';
                $flush();
                $output .= 'v';
                continue;
            }
            if ($ch === 'ৌ') {
                $output .= !$wordEmitted ? '†' : '‡';
                $flush();
                $output .= 'Š';
                continue;
            }
            if (isset(self::KAR_FRONT[$ch])) {
                $output .= (!$wordEmitted && isset(self::KAR_FRONT_WORD_START[$ch]))
                    ? self::KAR_FRONT_WORD_START[$ch] : self::KAR_FRONT[$ch];
                $flush();
                continue;
            }
            if (isset(self::KAR_BACK[$ch]) || $ch === 'ু' || $ch === 'ূ' || $ch === 'ৃ') {
                $special = ($ch === 'ু' && isset(self::KAR_SPECIAL_U[$buffer])) ? self::KAR_SPECIAL_U[$buffer]
                    : (($ch === 'ৃ' && isset(self::KAR_SPECIAL_RRI[$buffer])) ? self::KAR_SPECIAL_RRI[$buffer] : '');
                if ($special !== '') {
                    $buffer = '';
                    $output .= $special;
                    continue;
                }
                $lastBase = self::lastBaseChar($buffer);
                $append = ($ch === 'ু' && isset(self::KAR_SPECIAL_U_APPEND[$lastBase])) ? self::KAR_SPECIAL_U_APPEND[$lastBase]
                    : (($ch === 'ূ' && isset(self::KAR_SPECIAL_UU_APPEND[$lastBase])) ? self::KAR_SPECIAL_UU_APPEND[$lastBase] : '');
                if ($append !== '') {
                    $flush();
                    $output .= $append;
                    continue;
                }
                if ($ch === 'ু' && mb_substr($buffer, -2, null, 'UTF-8') === '্ত') {
                    $flush();
                    $output = mb_substr($output, 0, -1, 'UTF-8') . '‘';
                    continue;
                }
                $code = isset(self::KAR_BACK[$ch]) ? self::KAR_BACK[$ch] : $karCode($ch, $buffer);
                $flush();
                $output .= $code;
                continue;
            }
            if ($ch === self::HASANTA) {
                $pendingHasanta = true;
                $buffer .= self::HASANTA;
                continue;
            }
            if ($ch === '।') {
                $flush();
                $output .= '|';
                $wordEmitted = false;
                continue;
            }
            if ($ch === '॥') {
                $flush();
                $output .= '\\';
                $wordEmitted = false;
                continue;
            }
            if ($ch === self::ZWJ) {
                $buffer .= self::ZWJ;
                continue;
            }
            if ($ch === self::ZWNJ) {
                if (mb_substr($buffer, -1, null, 'UTF-8') === self::HASANTA) {
                    $buffer = mb_substr($buffer, 0, -1, 'UTF-8');
                    $flush();
                    $output .= '&';
                } elseif ($buffer !== '') {
                    $buffer .= self::ZWNJ;
                }
                continue;
            }
            if ($pendingHasanta) {
                $buffer .= $ch;
                $pendingHasanta = false;
                continue;
            }
            if (preg_match('/[\x{0980}-\x{09FF}“”‘’]/u', $ch) === 1 || isset(self::MAP[$ch])) {
                $flush();
                $buffer = $ch;
                continue;
            }
            $flush();
            $output .= $ch;
            $wordEmitted = !$wordBoundary($ch);
        }
        $flush();
        return $output;
    }

    /* ------------------------- Bijoy -> Unicode ------------------------ */

    public static function bijoyToUnicode(string $input, bool $digits = true): string
    {
        $chars = self::chars($input);
        $reverse = self::reverse();
        $frontKar = ['w' => 'ি', '†' => 'ে', '‡' => 'ে', 'ˆ' => 'ৈ', '‰' => 'ৈ'];
        $trailingKar = ['v', 'x', 'y', 'z', '~', '‚', '„', '…', 'Š', 's', 't', 'u', '“', 'ƒ', '–', '‘'];
        $output = '';
        $i = 0;
        $n = count($chars);
        while ($i < $n) {
            $front = '';
            while ($i < $n && isset($frontKar[$chars[$i]])) {
                $front = $frontKar[$chars[$i]];
                $i++;
            }
            if ($i >= $n) {
                $output .= $front;
                break;
            }
            $cluster = null;
            $used = 0;
            foreach ($reverse as $code => $uni) {
                $len = mb_strlen($code, 'UTF-8');
                if ($i + $len > $n) {
                    continue;
                }
                if (implode('', array_slice($chars, $i, $len)) === $code) {
                    $cluster = $uni;
                    $used = $len;
                    break;
                }
            }
            if ($cluster === null) {
                $ch = $chars[$i];
                $output .= (preg_match('/[0-9]/', $ch) === 1 && $digits)
                    ? mb_substr('০১২৩৪৫৬৭৮৯', (int) $ch, 1, 'UTF-8') : $ch;
                $i++;
                continue;
            }
            $i += $used;
            $raFola = false; $yaFola = false; $reph = false; $hasanta = false;
            $trailing = '';
            while ($i < $n) {
                $c = $chars[$i];
                if ($c === 'ª' || $c === 'Ö') {
                    $raFola = true;
                    $i++;
                } elseif ($c === '¨') {
                    $yaFola = true;
                    $i++;
                } elseif ($c === '©') {
                    $reph = true;
                    $i++;
                } elseif ($c === '&') {
                    $hasanta = true;
                    $i++;
                } elseif ($c === '‘' && mb_substr($cluster, -1, null, 'UTF-8') === self::HASANTA) {
                    $trailing .= 'তু';
                    $i++;
                } elseif (in_array($c, $trailingKar, true)) {
                    $trailing .= $reverse[$c] ?? $c;
                    $i++;
                } else {
                    break;
                }
            }
            $vowel = '';
            if (($front === 'ে' || $front === 'ৈ') && str_starts_with($trailing, 'া')) {
                $vowel = $front === 'ে' ? 'ো' : 'ৌ';
                $trailing = mb_substr($trailing, 1, null, 'UTF-8');
            } elseif ($front === 'ে' && str_starts_with($trailing, 'ৗ')) {
                $vowel = 'ৌ';
                $trailing = mb_substr($trailing, 1, null, 'UTF-8');
            } else {
                $vowel = $front;
            }
            $uni = $cluster;
            if ($reph) {
                $uni = 'র্' . $uni;
            }
            if ($raFola) {
                $uni .= '্র';
            }
            if ($yaFola) {
                $uni .= '্য';
            }
            if ($hasanta) {
                $uni .= '্';
            }
            $output .= $uni . $vowel . $trailing;
        }
        return $output;
    }

    public static function convert(string $text, string $direction, bool $digits = true): string
    {
        return $direction === 'unicode_to_bijoy'
            ? self::unicodeToBijoy($text, $digits)
            : self::bijoyToUnicode($text, $digits);
    }

    /* ------------------------------ .docx ------------------------------ */

    /** Is PhpWord available (vendored or composer-installed)? */
    public static function phpWordAvailable(): bool
    {
        return is_file(BASE_PATH . '/vendor/phpoffice/phpword/src/PhpWord/PhpWord.php');
    }

    /** Register the vendored PhpWord + Math autoloaders (no composer needed). */
    public static function ensurePhpWord(): bool
    {
        if (!self::phpWordAvailable()) {
            return false;
        }
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;
        $base = BASE_PATH . '/vendor/phpoffice/phpword/src/PhpWord';
        if (is_file($base . '/Autoloader.php')) {
            require_once $base . '/Autoloader.php';
            if (class_exists('PhpOffice\\PhpWord\\Autoloader', false)) {
                \PhpOffice\PhpWord\Autoloader::register();
            }
        }
        spl_autoload_register(function (string $class) {
            if (str_starts_with($class, 'PhpOffice\\Math\\')) {
                $file = BASE_PATH . '/vendor/phpoffice/math/src/Math/'
                    . str_replace('\\', '/', substr($class, strlen('PhpOffice\\Math\\'))) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }
        });
        return true;
    }

    /**
     * Extract plain paragraphs from a .docx (for the side-by-side preview).
     * Returns ['paragraphs' => string[], 'error' => ?string].
     */
    public static function docxParagraphs(string $path): array
    {
        $xml = self::docxDocumentXml($path);
        if ($xml === null) {
            return ['paragraphs' => [], 'error' => 'docx_unreadable'];
        }
        return ['paragraphs' => self::xmlParagraphs($xml), 'error' => null];
    }

    /** Read word/document.xml out of a .docx zip, or null. */
    private static function docxDocumentXml(string $path): ?string
    {
        if (!is_file($path) || !class_exists('ZipArchive')) {
            return null;
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        return $xml === false ? null : $xml;
    }

    /** Paragraph texts from document.xml (w:p -> concatenated w:t). */
    private static function xmlParagraphs(string $xml): array
    {
        $out = [];
        if (preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $matches) !== 1) {
            return $out;
        }
        foreach ($matches[0] as $para) {
            $text = '';
            if (preg_match_all('/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $para, $runs) === 1) {
                foreach ($runs[1] as $run) {
                    $text .= html_entity_decode($run, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
            $out[] = $text;
        }
        return $out;
    }

    /**
     * Convert a .docx file. Primary path: edit document.xml in place
     * (formatting untouched). Fallback: rebuild with PhpWord. Returns
     * ['path' => ?string, 'method' => 'xml'|'phpword'|'text', 'error' => ?string,
     *  'preview' => [['orig'=>string,'converted'=>string], ...]].
     * $direction: 'bijoy_to_unicode' | 'unicode_to_bijoy'.
     */
    public static function convertDocx(string $srcPath, string $direction, string $destPath, bool $digits = true): array
    {
        $paragraphs = self::docxParagraphs($srcPath)['paragraphs'];
        $preview = [];
        foreach ($paragraphs as $para) {
            $preview[] = ['orig' => $para, 'converted' => self::convert($para, $direction, $digits)];
        }
        $xml = self::docxDocumentXml($srcPath);
        if ($xml !== null) {
            $newXml = self::convertDocumentXml($xml, $direction, $digits);
            $zip = new ZipArchive();
            if ($zip->open($srcPath) === true) {
                $tmp = $destPath . '.tmp';
                if (copy($srcPath, $tmp)) {
                    $z2 = new ZipArchive();
                    if ($z2->open($tmp) === true) {
                        $z2->addFromString('word/document.xml', $newXml);
                        $z2->close();
                        rename($tmp, $destPath);
                        return ['path' => $destPath, 'method' => 'xml', 'error' => null, 'preview' => $preview];
                    }
                    @unlink($tmp);
                }
                $zip->close();
            }
        }
        /* Fallback: rebuild a plain .docx with PhpWord (formatting is then
         * best-effort: paragraphs + bold/italic are NOT carried over here,
         * so the UI must say so). Text-only fallback if PhpWord is absent. */
        $text = implode("\n", array_column($preview, 'converted'));
        if (self::ensurePhpWord()) {
            try {
                $phpWord = new \PhpOffice\PhpWord\PhpWord();
                $section = $phpWord->addSection();
                foreach (array_column($preview, 'converted') as $para) {
                    $section->addText($para === '' ? ' ' : $para, ['name' => self::fontFor($direction)]);
                }
                $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
                $writer->save($destPath);
                return ['path' => $destPath, 'method' => 'phpword', 'error' => null, 'preview' => $preview];
            } catch (Throwable $e) {
                error_log('Meme Studio BijoyService PhpWord fallback failed: ' . $e->getMessage());
            }
        }
        file_put_contents($destPath . '.txt', $text);
        return ['path' => $destPath . '.txt', 'method' => 'text', 'error' => 'docx_fallback_text', 'preview' => $preview];
    }

    /** Convert every <w:t> node + font names inside document.xml. */
    private static function convertDocumentXml(string $xml, string $direction, bool $digits): string
    {
        $xml = preg_replace_callback(
            '/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s',
            function (array $m) use ($direction, $digits): string {
                $text = html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                $converted = self::convert($text, $direction, $digits);
                return str_replace($m[1], htmlspecialchars($converted, ENT_QUOTES | ENT_XML1, 'UTF-8'), $m[0]);
            },
            $xml
        );
        /* Font mapping: SutonnyMJ <-> Noto Sans Bengali in w:rFonts. */
        $xml = self::mapFontsInXml((string) $xml, $direction);
        return $xml;
    }

    private static function mapFontsInXml(string $xml, string $direction): string
    {
        $unicodeFont = self::UNICODE_FONT;
        if ($direction === 'bijoy_to_unicode') {
            foreach (self::BIJOY_FONTS as $bijoyFont) {
                $xml = str_replace($bijoyFont, $unicodeFont, $xml);
            }
        } else {
            $xml = str_replace($unicodeFont, 'SutonnyMJ', $xml);
            $xml = str_replace('SolaimanLipi', 'SutonnyMJ', $xml);
        }
        return $xml;
    }

    private static function fontFor(string $direction): string
    {
        return $direction === 'bijoy_to_unicode' ? self::UNICODE_FONT : 'SutonnyMJ';
    }
}
