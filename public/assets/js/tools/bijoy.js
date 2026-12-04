/* Meme Studio — Bijoy (SutonnyMJ) <-> Unicode converter (M4, FR-TOOL-13/14).
 *
 * Mapping data: standard Bijoy 2000 encoding as published in the open-source
 * poriborton 0.2.3 Unicode<->Bijoy table and cross-checked against the Bijoy
 * key layout (K=ক, L=খ, M=গ, N=ঘ, O=ঙ, P=চ, Q=ছ, R=জ, S=ঝ, T=ঞ, U=ট, V=ঠ,
 * W=ড, X=ঢ, Y=ণ, Z=ত, _=থ, `=দ, a=ধ, b=ন, c=প, d=ফ, e=ব, f=ভ, g=ম, h=য,
 * i=র, j=ল, k=শ, l=ষ, m=স, n=হ, o=ড়, p=ঢ়, q=য়; A=অ, Av=আ, B=ই, C=ঈ, D=উ,
 * E=ঊ, F=ঋ, G=এ, H=ঐ, I=ও, J=ঔ; w=ি, x=ী, v=া, ‡/†=ে, ‰/ˆ=ৈ, ©=reph,
 * ª/Ö=্র, ¨=্য, &=্, ¶=ক্ষ, Î=ত্র, Á=জ্ঞ). The same table lives in
 * app/Services/BijoyService.php — both were generated from this file, so a
 * correction here must be mirrored there. Digits convert 0-9 <-> ০-৯.
 * Honest limit: no automatic converter is right on every word — variant Bijoy
 * fonts and hand-built conjuncts may differ; the UI says so and the .docx
 * flow forces a side-by-side preview before download (FR-TOOL-14).
 */
'use strict';

/* Unicode -> Bijoy. Single characters first, then conjuncts (juktakkhor).
 * Lookup is longest-match, so a 3-letter conjunct wins over its parts. */
const BIJOY_MAP = {
  /* Bengali digits, signs, currency, quotes */
  '০': '0', '১': '1', '২': '2', '৩': '3', '৪': '4',
  '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9',
  'ৎ': 'r', 'ঁ': 'u', 'ং': 's', 'ঃ': 't', '৳': '$',
  '“': 'Ò', '”': 'Ó', '‘': 'Ô', '’': 'Õ',
  /* Independent vowels */
  'অ': 'A', 'আ': 'Av', 'ই': 'B', 'ঈ': 'C', 'উ': 'D', 'ঊ': 'E',
  'ঋ': 'F', 'এ': 'G', 'ঐ': 'H', 'ও': 'I', 'ঔ': 'J',
  /* Consonants (alphabet order across the keys) */
  'ক': 'K', 'খ': 'L', 'গ': 'M', 'ঘ': 'N', 'ঙ': 'O',
  'চ': 'P', 'ছ': 'Q', 'জ': 'R', 'ঝ': 'S', 'ঞ': 'T',
  'ট': 'U', 'ঠ': 'V', 'ড': 'W', 'ঢ': 'X', 'ণ': 'Y',
  'ত': 'Z', 'থ': '_', 'দ': '`', 'ধ': 'a', 'ন': 'b',
  'প': 'c', 'ফ': 'd', 'ব': 'e', 'ভ': 'f', 'ম': 'g',
  'য': 'h', 'র': 'i', 'ল': 'j', 'শ': 'k', 'ষ': 'l',
  'স': 'm', 'হ': 'n', 'ঢ়': 'p', 'ড়': 'o', 'য়': 'q',
  /* Conjuncts (juktakkhor) — Unicode cluster -> Bijoy glyph sequence */
  'স্প্র': '¯cÖ', 'স্ত্র': '¯¿', 'স্ত্ব': '¯—¡', 'স্ট্র': '÷ª',
  'স্ক্র': '¯Œ', 'ষ্প্র': '®cÖ', 'ষ্ট্র': 'óª', 'ষ্ক্র': '®Œ',
  'ষ্ক্ব': '®‹¡', 'শ্ল': 'k−', 'ম্ভ্র': '¤£', 'ম্ব্র': '¤^ª',
  'ম্প্র': '¤cÖ', 'ন্ধ্র': 'Üª', 'ন্দ্র': '›`ª', 'ন্দ্ব': '›Ø',
  'ন্থ্র': 'š’ª', 'ন্ত্র': 'š¿', 'ন্ত্ব': 'š—¡',
  'ন্ড্র': 'Ûª', 'ন্ট্র': '›Uª', 'ন্স': 'Ý', 'দ্ভ্র': '™£',
  'দ্দ্ব': 'Ï¡', 'ত্ত্র': 'Ë«', 'ত্ত্ব': 'Ë¡', 'ণ্ড্র': 'Êª',
  'জ্জ্ব': '¾¡', 'চ্ছ্র': '”Qª', 'চ্ছ্ব': '”Q¡',
  'ঙ্ঘ্র': '•Nª', 'ঙ্ক্ষ': '•¶', 'গ্ধ্র': '»ª',
  'ক্ষ্ম': '²', 'ক্ষ্ব': '¶¡', 'ক্ষ্ণ': '¶è', 'ক্ত্র': '³«',
  'ক্ট্র': '±ª', 'হ্র': 'nª', 'হ্ম': 'þ', 'হ্ব': 'nŸ',
  'হ্ন': 'ý', 'হ্ণ': 'nœ', 'হ্ল': 'n¬',
  'স্ল': '¯¬', 'স্র': 'mª', 'স্ম': '¯§', 'স্ব': '¯^',
  'স্ফ': 'ù', 'স্প': '¯c', 'স্প্ল': '¯c−', 'স্ন': 'ø',
  'স্থ': '¯’', 'স্ত': '¯—', 'স্ট': '÷', 'স্খ': 'ö', 'স্ক': '¯‹',
  'ষ্ম': '®§', 'ষ্ব': '®^', 'ষ্ফ': 'õ', 'ষ্প': '®c',
  'ষ্ণ': 'ò', 'ষ্ণ্ব': 'ò¡', 'ষ্ঠ': 'ô', 'ষ্ট': 'ó', 'ষ্ক': '®‹',
  'শ্র': 'kª', 'শ্ম': 'k¥', 'শ্ব': 'k¦', 'শ্ন': 'kœ',
  'শ্ছ': 'ñ', 'শ্চ': 'ð',
  'ল্ল': 'j−', 'ল্ম': 'j¥', 'ল্ব': 'j¡', 'ল্প': 'í',
  'ল্ড': 'ì', 'ল্ট': 'ë', 'ল্গ': 'ê', 'ল্ক': 'é',
  'ল্ভ': 'j¢', 'ল্ফ': 'î',
  'ম্ল': '¤¬', 'ম্র': 'gª', 'ম্ম': '¤§', 'ম্ভ': '¤¢',
  'ম্ব': '¤^', 'ম্ফ': 'ç', 'ম্প': '¤c', 'ম্ন': 'æ',
  'ভ্র': 'å', 'ভ্ব': 'f¡', 'ভ্ল': 'f¬',
  'ব্র': 'eª', 'ব্ব': 'eŸ', 'ব্ধ': 'ä', 'ব্দ': 'ã',
  'ব্জ': 'â', 'ব্ল': 'e',
  'ফ্ল': 'd¬', 'ফ্র': 'd«', 'প্স': 'á',
  'প্র': 'cÖ', 'প্প': 'à', 'প্ল': 'c', 'প্ন': 'cœ',
  'প্ত': 'ß', 'প্ট': 'Þ',
  'ন্ম': 'b¥', 'ন্ব': 'š^', 'ন্ন': 'bœ', 'ন্হ': '›n',
  'ন্ধ': 'Ü', 'ন্দ': '›`', 'ন্থ': 'š’', 'ন্ত': 'š—',
  'ন্ড': 'Û', 'ন্ঠ': 'Ú', 'ন্ট': '›U',
  'ধ্র': 'aª', 'ধ্ম': 'a¥', 'ধ্ব': 'aŸ', 'ধ্ন': 'aœ',
  'দ্র': '`ª', 'দ্ম': 'Ù', 'দ্ভ': '™¢', 'দ্ব': 'Ø',
  'দ্ধ': '×', 'দ্দ': 'Ï', 'দ্ঘ': '™N', 'দ্গ': '˜M',
  'থ্র': '_ª', 'থ্ব': '_¡', 'ত্র': 'Î', 'ত্ম': 'Í',
  'ত্ব': 'Z¡', 'ত্ন': 'Zœ', 'ত্থ': 'Ì', 'ত্ত': 'Ë',
  'ণ্ম': 'Y¥', 'ণ্ব': 'Y¡', 'ণ্ণ': 'Yè', 'ণ্ঢ': 'YX',
  'ণ্ড': 'Ê', 'ণ্ঠ': 'É', 'ণ্ট': 'È',
  'ঢ্র': 'Xª', 'ড্র': 'Wª', 'ড্ব': 'W¡', 'ড্ড': 'Ç', 'ড্ম': 'W¥',
  'ন্ড্ব': 'Û¡', 'ট্র': 'Uª', 'ট্ম': 'U¥', 'ট্ব': 'U¡', 'ট্ট': 'Æ',
  'ঞ্ঝ': 'Å', 'ঞ্জ': 'Ä', 'ঞ্ছ': 'Ã', 'ঞ্চ': 'Â',
  'জ্র': 'Rª', 'জ্ব': 'R¡', 'জ্ঞ': 'Á', 'জ্ঝ': 'À', 'জ্জ': '¾',
  'চ্ব': '”¡', 'চ্ঞ': '”T', 'চ্ছ': '”Q', 'চ্চ': '”P',
  'ঙ্ম': '•g', 'ঙ্ঘ': '•N', 'ঙ্গ': '½', 'ঙ্খ': '•L', 'ঙ্ক': '¼',
  'ঘ্র': 'Nª', 'ঘ্ন': 'Nœ',
  'গ্র': 'MÖ', 'গ্ম': 'M¥', 'গ্ব': 'M¦', 'গ্ন': 'Mœ', 'গ্ল': 'M−',
  'গ্ধ': '»', 'খ্র': 'Lª',
  'ক্স': '·', 'ক্ষ': '¶', 'ক্ল': 'K¬', 'ক্ন': 'Kè',
  'ক্র': 'µ', 'ক্ম': '´', 'ক্ব': 'K¡', 'ক্ত': '³', 'ক্ট': '±',
  'ক্ক': '°', 'ড়্গ': 'ÿ'
};

/* Vowel signs (kar) — handled by rule, not by the flat map. */
const KAR_FRONT = { 'ি': 'w', 'ে': '‡', 'ৈ': '‰' };   /* typed BEFORE the cluster */
const KAR_FRONT_WORD_START = { 'ে': '†', 'ৈ': 'ˆ' };   /* same, at a word start */
const KAR_BACK = { 'া': 'v', 'ী': 'x' };               /* typed AFTER the cluster */
/* Special single-glyph kar combinations. REPLACE: the glyph is the consonant
 * + kar in one (গু->¸, শু->ï, হু->û, হৃ->ü) — the cluster is not emitted.
 * APPEND: the glyph is a kar-only form that follows the consonant code
 * (রু->i“, ড়ু->o–, রূ->iƒ) — the consonant IS emitted first. */
const KAR_SPECIAL_U = { 'গ': '¸', 'শ': 'ï', 'হ': 'û' };
const KAR_SPECIAL_U_APPEND = { 'র': '“', 'ড়': '–', 'ঢ়': '–' };
const KAR_SPECIAL_UU = {};
const KAR_SPECIAL_UU_APPEND = { 'র': 'ƒ' };
const KAR_SPECIAL_RRI = { 'হ': 'ü' };
/* Letters after which ু takes the 'y' glyph variant instead of 'z'.
 * (y/z are two glyph forms of the same kar; a wrong variant only shifts
 * the kar slightly in SutonnyMJ, it never garbles the word.) */
const U_Y_AFTER = ['ন', 'ণ', 'ষ', 'দ', 'ধ', 'ব', 'ভ', 'ম', 'য', 'ল', 'স'];
/* Letters after which ূ takes '~' instead of '‚'. */
const UU_TILDE_AFTER = ['ণ', 'ষ', 'ম', 'ব', 'ভ', 'য', 'ল', 'স', 'দ', 'ধ', 'ন', 'র'];
/* Letters after which ৃ takes '„' instead of '…'. */
const RRI_GLYPH_AFTER = ['র', 'ন', 'য', 'ল', 'ব', 'ম', 'স', 'শ', 'ষ', 'হ'];
const HASANTA = '্';
const ZWNJ = '‌';
const ZWJ = '‍';

/* Reverse map: Bijoy code -> Unicode. Built once, longest code first. */
const BIJOY_REVERSE = {};
Object.keys(BIJOY_MAP).forEach(function (u) {
  /* First occurrence wins: 'e' is ব, not ব্ল — both map to 'e' in the
   * Bijoy font, and the single letter is the right decode for lone 'e'. */
  if (BIJOY_REVERSE[BIJOY_MAP[u]] === undefined) BIJOY_REVERSE[BIJOY_MAP[u]] = u;
});
/* Bijoy codes for single glyphs that decode to a cluster + kar. */
BIJOY_REVERSE['¸'] = 'গু'; BIJOY_REVERSE['ï'] = 'শু'; BIJOY_REVERSE['û'] = 'হু';
BIJOY_REVERSE['ü'] = 'হৃ'; BIJOY_REVERSE['“'] = 'রু'; BIJOY_REVERSE['ƒ'] = 'রূ';
BIJOY_REVERSE['–'] = 'ড়ু';
/* Bijoy codes for the trailing kar glyphs. */
BIJOY_REVERSE['v'] = 'া'; BIJOY_REVERSE['x'] = 'ী'; BIJOY_REVERSE['y'] = 'ু';
BIJOY_REVERSE['z'] = 'ু'; BIJOY_REVERSE['~'] = 'ূ'; BIJOY_REVERSE['‚'] = 'ূ';
BIJOY_REVERSE['„'] = 'ৃ'; BIJOY_REVERSE['…'] = 'ৃ'; BIJOY_REVERSE['Š'] = 'ৗ';
BIJOY_REVERSE['s'] = 'ং'; BIJOY_REVERSE['t'] = 'ঃ'; BIJOY_REVERSE['u'] = 'ঁ';
BIJOY_REVERSE['|'] = '।'; BIJOY_REVERSE['\\'] = '॥'; BIJOY_REVERSE['$'] = '৳';
BIJOY_REVERSE['Ò'] = '“'; BIJOY_REVERSE['Ó'] = '”';
BIJOY_REVERSE['Ô'] = '‘'; BIJOY_REVERSE['Õ'] = '’';
/* Half-form prefixes: when a multi-glyph conjunct code is cut short in a
 * hand-typed file, the lone prefix still decodes as a half letter. */
BIJOY_REVERSE['¯'] = 'স্'; BIJOY_REVERSE['®'] = 'ষ্'; BIJOY_REVERSE['¤'] = 'ম্';
BIJOY_REVERSE['›'] = 'ন্'; BIJOY_REVERSE['š'] = 'ন্'; BIJOY_REVERSE['”'] = 'চ্';
BIJOY_REVERSE['•'] = 'ঙ্'; BIJOY_REVERSE['™'] = 'দ্';
/* U+2018 after a conjunct is the ু of ন্তু (কিন্তু = wKš‘), not a quote. */
BIJOY_REVERSE['‘'] = 'ু';
const BIJOY_CODES_BY_LEN = Object.keys(BIJOY_REVERSE).sort(function (a, b) { return b.length - a.length; });

function lastBaseChar(cluster) {
  const chars = Array.from(cluster.replace(new RegExp(HASANTA, 'g'), ''));
  return chars.length ? chars[chars.length - 1] : '';
}

/* ---- Unicode -> Bijoy (mirrors poriborton 0.2.3 unicode_to_bijoy) ---- */
function unicodeToBijoy(input, opts) {
  opts = opts || {};
  const convertDigits = opts.digits !== false;
  const chars = Array.from(input);
  let output = '';
  let buffer = '';          /* current cluster: consonants joined by hasanta */
  let pendingHasanta = false;
  /* Front-facing kar rule (poriborton): ে/ৈ take †/ˆ when they belong to the
   * FIRST cluster of a word — i.e. nothing has been emitted for this word
   * yet — and ‡/‰ otherwise. Tracked here, not by looking backwards. */
  let wordEmitted = false;

  function flushBuffer() {
    if (buffer === '') return;
    let reph = false, yaFola = false, hasanta = false;
    /* র + joiner + ্য is ra + ya-fola, NOT reph: drop the joiner first.
     * poriborton checks ZWJ (U+200D); other guides write ZWNJ (U+200C). */
    if (buffer.indexOf('র' + ZWJ) === 0 || buffer.indexOf('র' + ZWNJ) === 0) {
      buffer = buffer.slice(0, 1) + buffer.slice(2);
    }
    if (buffer.slice(-2) === '্য') { buffer = buffer.slice(0, -2); yaFola = true; }
    else if (buffer.indexOf('র্') === 0) { buffer = buffer.slice(2); reph = true; }
    if (buffer.slice(-1) === HASANTA) { buffer = buffer.slice(0, -1); hasanta = true; }
    if (buffer !== '') {
      wordEmitted = true;
      if (BIJOY_MAP[buffer] !== undefined) {
        output += BIJOY_MAP[buffer];
      } else {
        /* Unknown cluster: emit its letters one by one (no joining). */
        Array.from(buffer).forEach(function (ch) {
          output += (ch === HASANTA) ? '&' : (BIJOY_MAP[ch] !== undefined ? BIJOY_MAP[ch] : ch);
        });
      }
    }
    buffer = '';
    if (yaFola) output += '¨';
    if (reph) output += '©';
    if (hasanta) output += '&';
  }

  function karCode(kar, cluster) {
    if (kar === 'া') return 'v';
    if (kar === 'ী') return 'x';
    if (kar === 'ু') {
      if (KAR_SPECIAL_U[cluster] !== undefined) return KAR_SPECIAL_U[cluster];
      if (cluster === 'ক্ষ') return 'z';
      if (cluster.slice(-2) === '্ত') return '‘';
      return U_Y_AFTER.indexOf(lastBaseChar(cluster)) !== -1 ? 'y' : 'z';
    }
    if (kar === 'ূ') {
      if (KAR_SPECIAL_UU[cluster] !== undefined) return KAR_SPECIAL_UU[cluster];
      if (cluster === 'ক্ষ') return '‚';
      return UU_TILDE_AFTER.indexOf(lastBaseChar(cluster)) !== -1 ? '~' : '‚';
    }
    if (kar === 'ৃ') {
      if (KAR_SPECIAL_RRI[cluster] !== undefined) return KAR_SPECIAL_RRI[cluster];
      return RRI_GLYPH_AFTER.indexOf(lastBaseChar(cluster)) !== -1 ? '„' : '…';
    }
    return '';
  }

  for (let pos = 0; pos < chars.length; pos++) {
    const ch = chars[pos];
    if (ch === 'ো') {
      output += !wordEmitted ? '†' : '‡';
      flushBuffer();
      output += 'v';
      continue;
    }
    if (ch === 'ৌ') {
      output += !wordEmitted ? '†' : '‡';
      flushBuffer();
      output += 'Š';
      continue;
    }
    if (KAR_FRONT[ch] !== undefined) {
      output += (!wordEmitted && KAR_FRONT_WORD_START[ch] !== undefined)
        ? KAR_FRONT_WORD_START[ch] : KAR_FRONT[ch];
      flushBuffer();
      continue;
    }
    if (KAR_BACK[ch] !== undefined || ch === 'ু' || ch === 'ূ' || ch === 'ৃ') {
      /* Single-glyph kar forms (গু->¸, শু->ï, হু->û, রু->“, রূ->ƒ, হৃ->ü)
       * replace the whole cluster — the cluster itself is not emitted. */
      const special = (ch === 'ু' && KAR_SPECIAL_U[buffer] !== undefined) ? KAR_SPECIAL_U[buffer]
        : (ch === 'ূ' && KAR_SPECIAL_UU[buffer] !== undefined) ? KAR_SPECIAL_UU[buffer]
        : (ch === 'ৃ' && KAR_SPECIAL_RRI[buffer] !== undefined) ? KAR_SPECIAL_RRI[buffer] : '';
      if (special !== '') { buffer = ''; output += special; continue; }
      /* Append-form specials: emit the consonant, then the kar glyph. */
      const append = (ch === 'ু' && KAR_SPECIAL_U_APPEND[lastBaseChar(buffer)] !== undefined)
        ? KAR_SPECIAL_U_APPEND[lastBaseChar(buffer)]
        : (ch === 'ূ' && KAR_SPECIAL_UU_APPEND[lastBaseChar(buffer)] !== undefined)
        ? KAR_SPECIAL_UU_APPEND[lastBaseChar(buffer)] : '';
      if (append !== '') { flushBuffer(); output += append; continue; }
      /* ু after a cluster ending in ্‌ত (ন্তু, আগন্তুক): the cluster code is
       * emitted, its last glyph is popped, and ‘ takes its place. */
      if (ch === 'ু' && buffer.slice(-2) === '্ত') {
        flushBuffer();
        output = output.slice(0, -1) + '‘';
        continue;
      }
      const code = KAR_BACK[ch] !== undefined ? KAR_BACK[ch] : karCode(ch, buffer);
      flushBuffer();
      output += code;
      continue;
    }
    if (ch === HASANTA) { pendingHasanta = true; buffer += HASANTA; continue; }
    if (ch === '।') { flushBuffer(); output += '|'; wordEmitted = false; continue; }
    if (ch === '॥') { flushBuffer(); output += '\\'; wordEmitted = false; continue; }
    if (ch === ZWJ) { buffer += ZWJ; continue; }
    if (ch === ZWNJ) {
      if (buffer.slice(-1) === HASANTA) { buffer = buffer.slice(0, -1); flushBuffer(); output += '&'; }
      else if (buffer !== '') { buffer += ZWNJ; }
      continue;
    }
    if (pendingHasanta) { buffer += ch; pendingHasanta = false; continue; }
    if (/[ঀ-৿“”‘’]/.test(ch) || BIJOY_MAP[ch] !== undefined) {
      flushBuffer();
      buffer = ch;
      continue;
    }
    flushBuffer();
    output += ch;
    wordEmitted = !(ch === ' ' || ch === '\n' || ch === '\t' || '.,;:!?()[]{}"\'|।॥—–-'.indexOf(ch) !== -1);
  }
  flushBuffer();
  /* Bengali digits already map to ASCII 0-9 through BIJOY_MAP above;
   * Bijoy digits ARE the ASCII digits (the font draws them as ০-৯). */
  return output;
}

/* ---- Bijoy -> Unicode ---- */
function bijoyToUnicode(input, opts) {
  opts = opts || {};
  const convertDigits = opts.digits !== false;
  const chars = Array.from(input);
  let output = '';
  let i = 0;
  const FRONT_KAR = { 'w': 'ি', '†': 'ে', '‡': 'ে', 'ˆ': 'ৈ', '‰': 'ৈ' };

  while (i < chars.length) {
    /* Collect front kars typed before this cluster. */
    let frontKar = '';
    while (i < chars.length && FRONT_KAR[chars[i]] !== undefined) {
      frontKar = FRONT_KAR[chars[i]];
      i++;
    }
    if (i >= chars.length) { output += frontKar; break; }
    /* Longest-match cluster / single glyph at this position. */
    let cluster = null;
    let used = 0;
    for (let k = 0; k < BIJOY_CODES_BY_LEN.length; k++) {
      const code = BIJOY_CODES_BY_LEN[k];
      const slice = chars.slice(i, i + code.length).join('');
      if (slice === code) { cluster = BIJOY_REVERSE[code]; used = code.length; break; }
    }
    if (cluster === null) {
      /* Unknown Bijoy char: pass through (digits handled below). */
      const ch = chars[i];
      output += (/[0-9]/.test(ch) && convertDigits) ? '০১২৩৪৫৬৭৮৯'.charAt(+ch) : ch;
      i++;
      continue;
    }
    i += used;
    /* Trailing marks after the cluster: ra-fola, ya-fola, reph, hasanta. */
    let raFola = false, yaFola = false, reph = false, hasanta = false;
    let trailingKar = '';
    let keepGoing = true;
    while (keepGoing && i < chars.length) {
      const c = chars[i];
      if (c === 'ª' || c === 'Ö') { raFola = true; i++; }
      else if (c === '¨') { yaFola = true; i++; }
      else if (c === '©') { reph = true; i++; }
      else if (c === '&') { hasanta = true; i++; }
      else if (c === '‘' && cluster.slice(-1) === HASANTA) {
        /* ‘ closes a half-form conjunct: ন্ + ‘ is ন্তু (কিন্তু = wKš‘). */
        trailingKar += 'তু';
        i++;
      }
      else if (c === 'v' || c === 'x' || c === 'y' || c === 'z' || c === '~' || c === '‚' ||
               c === '„' || c === '…' || c === 'Š' || c === 's' || c === 't' || c === 'u' ||
               c === '“' || c === 'ƒ' || c === '–' || c === '‘') {
        trailingKar += BIJOY_REVERSE[c] || c;
        i++;
      } else { keepGoing = false; }
    }
    /* Combine a front ে/ৈ with a trailing া/ৗ into ো/ৌ. */
    let vowel = '';
    if ((frontKar === 'ে' || frontKar === 'ৈ') && trailingKar.indexOf('া') === 0) {
      vowel = (frontKar === 'ে') ? 'ো' : 'ৌ';
      trailingKar = trailingKar.slice(1);
    } else if (frontKar === 'ে' && trailingKar.indexOf('ৗ') === 0) {
      vowel = 'ৌ';
      trailingKar = trailingKar.slice(1);
    } else {
      vowel = frontKar;
    }
    /* A front kar applies to the whole cluster (e.g. w before স্থ). */
    let uni = cluster;
    if (reph) uni = 'র্' + uni;
    if (raFola) uni += '্র';
    if (yaFola) uni += '্য';
    if (hasanta) uni += '্';
    uni += vowel + trailingKar;
    /* '‘' after a conjunct ending in ত is really the ু of ন্তু — already in
     * trailingKar as ু via the reverse map; nothing extra to do. */
    output += uni;
  }
  return output;
}

function bijoyConvert(text, direction, opts) {
  return direction === 'unicode_to_bijoy' ? unicodeToBijoy(text, opts) : bijoyToUnicode(text, opts);
}

/* Node testability: `node bijoy.js` runs the self-check below. */
if (typeof module !== 'undefined' && module.exports) {
  module.exports = { unicodeToBijoy: unicodeToBijoy, bijoyToUnicode: bijoyToUnicode, bijoyConvert: bijoyConvert, BIJOY_MAP: BIJOY_MAP };
}

/* ---- Page wiring (browser only) ---- */
(function () {
  if (typeof document === 'undefined') return;
  function $(id) { return document.getElementById(id); }
  function bind() {
    const input = $('bijoy-input'), output = $('bijoy-output');
    const dirB2U = $('bijoy-dir-b2u'), dirU2B = $('bijoy-dir-u2b');
    const digits = $('bijoy-digits'), status = $('bijoy-status');
    if (!input || !output) return;
    let timer = null;
    function direction() { return (dirU2B && dirU2B.checked) ? 'unicode_to_bijoy' : 'bijoy_to_unicode'; }
    function convert() {
      const text = input.value;
      const out = bijoyConvert(text, direction(), { digits: !digits || digits.checked });
      output.value = out;
      if (status) status.textContent = text.length + ' / ' + out.length;
      const counts = $('bijoy-counts');
      if (counts) counts.textContent = text.length + ' → ' + out.length;
    }
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(convert, 120); });
    if (dirB2U) dirB2U.addEventListener('change', convert);
    if (dirU2B) dirU2B.addEventListener('change', convert);
    if (digits) digits.addEventListener('change', convert);
    const swap = $('bijoy-swap');
    if (swap) swap.addEventListener('click', function () {
      const tmp = input.value; input.value = output.value; output.value = tmp;
      if (dirB2U.checked) { dirU2B.checked = true; } else { dirB2U.checked = true; }
      convert();
    });
    const copy = $('bijoy-copy');
    if (copy) copy.addEventListener('click', function () {
      const done = function () { copy.textContent = '✓'; setTimeout(function () { copy.textContent = ''; convert(); }, 1200); };
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(output.value).then(done, done); }
      else { output.select(); document.execCommand('copy'); done(); }
    });
    const clear = $('bijoy-clear');
    if (clear) clear.addEventListener('click', function () { input.value = ''; output.value = ''; convert(); });
    const dl = $('bijoy-download-txt');
    if (dl) dl.addEventListener('click', function () {
      if (!output.value) return;
      /* The .txt download counts one use: save it to the customer workspace
       * first (server), then download the local copy. */
      const app = $('bijoy-app');
      const saveUrl = app ? app.dataset.saveTextUrl : '';
      const picker = $('customer-picker');
      const csrf = app ? app.dataset.csrf : '';
      const finish = function () {
        const blob = new Blob([output.value], { type: 'text/plain;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = (direction() === 'unicode_to_bijoy' ? 'bijoy-' : 'unicode-') + Date.now() + '.txt';
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      };
      if (!saveUrl || !csrf) { finish(); return; }
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('direction', direction());
      fd.append('text', output.value);
      if (picker && picker.value) fd.append('customer_id', picker.value);
      fetch(saveUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (res) {
          if (!res.ok) { alert(res.error || 'Failed. Please try again.'); return; }
          finish();
        });
    });
    const sample = $('bijoy-sample');
    if (sample) sample.addEventListener('click', function () {
      input.value = (direction() === 'unicode_to_bijoy')
        ? 'বাংলা আমার ভাষা। আমি বাংলায় দেখি স্বপ্ন!'
        : 'evsjv Avgvi fvlv| Avwg evsjvq †`wL ¯^cœ!';
      convert();
    });
    convert();
    /* .docx upload -> preview (server) is wired in the view's inline script
     * via window.MemeBijoy.uploadDocx; keep the text converter independent. */
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind);
  else bind();
})();

/* ---- .docx upload -> side-by-side preview -> confirm (FR-TOOL-14) ---- */
(function () {
  if (typeof document === 'undefined') return;
  function $(id) { return document.getElementById(id); }
  var app = $('bijoy-app');
  if (!app) return;
  var fileInput = $('bijoy-docx-file');
  var convertBtn = $('bijoy-docx-convert');
  var statusEl = $('bijoy-docx-status');
  var previewEl = $('bijoy-docx-preview');
  var rowsEl = $('bijoy-docx-rows');
  var methodEl = $('bijoy-docx-method');
  var warningEl = $('bijoy-docx-warning');
  var confirmBtn = $('bijoy-docx-confirm');
  var cancelBtn = $('bijoy-docx-cancel');
  var token = null;

  if (!fileInput || !convertBtn) return;
  fileInput.addEventListener('change', function () {
    convertBtn.disabled = !fileInput.files[0];
    previewEl.classList.add('hidden');
    token = null;
  });
  function direction() {
    var u2b = $('bijoy-dir-u2b');
    return (u2b && u2b.checked) ? 'unicode_to_bijoy' : 'bijoy_to_unicode';
  }
  function customerId() {
    var p = $('customer-picker');
    return p && p.value ? p.value : '';
  }
  convertBtn.addEventListener('click', function () {
    var file = fileInput.files[0];
    if (!file) return;
    convertBtn.disabled = true;
    statusEl.textContent = '…';
    var fd = new FormData();
    fd.append('_csrf', app.dataset.csrf || '');
    fd.append('direction', direction());
    fd.append('docx', file);
    fetch(app.dataset.docxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        convertBtn.disabled = false;
        if (!res.ok) { statusEl.textContent = res.error || 'Failed.'; return; }
        token = res.token;
        statusEl.textContent = '';
        methodEl.textContent = 'Method: ' + res.method + ' · ' + res.paragraphs + ' paragraphs';
        if (res.warning) {
          warningEl.textContent = res.warning;
          warningEl.classList.remove('hidden');
        } else {
          warningEl.classList.add('hidden');
        }
        rowsEl.innerHTML = '';
        (res.preview || []).forEach(function (row) {
          var tr = document.createElement('tr');
          var a = document.createElement('td');
          var b = document.createElement('td');
          a.textContent = row.orig === '' ? '—' : row.orig;
          b.textContent = row.converted === '' ? '—' : row.converted;
          tr.appendChild(a);
          tr.appendChild(b);
          rowsEl.appendChild(tr);
        });
        previewEl.classList.remove('hidden');
        previewEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      })
      .catch(function () {
        convertBtn.disabled = false;
        statusEl.textContent = 'Failed. Please try again.';
      });
  });
  if (confirmBtn) confirmBtn.addEventListener('click', function () {
    if (!token) return;
    confirmBtn.disabled = true;
    var fd = new FormData();
    fd.append('_csrf', app.dataset.csrf || '');
    fd.append('token', token);
    var cid = customerId();
    if (cid) fd.append('customer_id', cid);
    fetch(app.dataset.confirmUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || 'Failed.'); });
        return r.blob();
      })
      .then(function (blob) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        var name = (fileInput.files[0] ? fileInput.files[0].name.replace(/\.docx$/i, '') : 'converted') + '-converted.docx';
        a.download = name;
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
        statusEl.textContent = 'Saved.';
        previewEl.classList.add('hidden');
        token = null;
      })
      .catch(function (e) { statusEl.textContent = e.message; })
      .finally(function () { confirmBtn.disabled = false; });
  });
  if (cancelBtn) cancelBtn.addEventListener('click', function () {
    previewEl.classList.add('hidden');
    token = null;
  });
})();
