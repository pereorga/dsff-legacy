<?php

final readonly class Terme
{
    public string $nid;
    public string $title;
    public string $title_normalized_wp;
    public string $title_normalized_wpc;
    public string $definicio;
    public string $font_definicio;
    public string $accepcio_concepte;
    public string $antonim_concepte;
    public string $exemples;
    public string $font_exemples;
    public string $sinonims;
    public string $altres_relacions;
    public string $categoria;
    public string $nova_incorporacio;
    public string $observacions;
    public string $marcatge_dialectal;
    public string $variants_dialectals;
    public string $concepte;
    public string $concepte_normalized;
}

/**
 * Returns the database connection.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $pdo = new PDO('sqlite:file:' . __DIR__ . '/../database.sqlite?immutable=1', options: [
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_ORACLE_NULLS => PDO::NULL_TO_STRING,
            PDO::ATTR_STRINGIFY_FETCHES => true,
            PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
        ]);

        return $pdo;
    } catch (Exception) {
        ob_end_clean();

        http_response_code(500);

        exit;
    }
}

/**
 * Returns the category in HTML, with <em> and <abbr> tags.
 */
function get_categoria(string $key): string
{
    $categories = [
        'o' => 'O',
        'sa' => 'SA',
        'sadv' => 'SAdv',
        'sconj' => 'SConj',
        'scoord' => 'SCoord',
        'sd' => 'SD',
        'sn' => 'SN',
        'sp' => 'SP',
        'sq' => 'SQ',
        'sv' => 'SV',
    ];

    $abbr = [
        'o' => 'oració',
        'sa' => 'sintagma adjectival',
        'sadv' => 'sintagma adverbial',
        'sconj' => 'sintagma conjuntiu',
        'scoord' => 'sintagma coordinat',
        'sd' => 'sintagma determinant',
        'sn' => 'sintagma nominal',
        'sp' => 'sintagma preposicional',
        'sq' => 'sintagma quantificador',
        'sv' => 'sintagma verbal',
    ];

    if (!isset($categories[$key])) {
        return $key;
    }

    return '<em><abbr title="' . $abbr[$key] . '">' . $categories[$key] . '</abbr></em>';
}

/**
 * Returns an array of all abbreviations.
 *
 * @return array<string, string>
 */
function get_all_abbreviations(): array
{
    return [
        'ant.' => 'antonímia',
        'aprox.' => 'aproximadament',
        'esp.' => 'especialment',
        'euf.' => 'eufemisme',
        'fam.' => 'familiar, familiarment',
        'fig.' => 'valor figurat del concepte',
        'interj.' => 'interjecció',
        'inv.' => 'inversió',
        'iròn.' => '[emprat] irònicament',
        'met.' => 'metàfora, metafòric',
        'per ex.' => 'per exemple',
        'p.ext.' => 'per extensió',
        'pop.' => '[cançó] popular',
        'v.f.' => 'variant formal',
        'vg.' => 'vegeu',
        'Barc.' => 'Barcelona',
        'Bal.' => 'Balears i baleàric',
        'Camp de Tarr.' => 'Camp de Tarragona',
        'Cast.' => 'Castelló',
        'Cat.' => 'Catalunya',
        'Eiv.' => 'Eivissa',
        'Emp.' => 'Empordà',
        'Gir.' => 'Girona',
        'Mall.' => 'Mallorca i mallorquí',
        'Men.' => 'Menorca i menorquí',
        'Or.' => 'català oriental (català central)',
        'Occ.' => 'català (nord)occidental',
        'Pir-or.' => 'pirinenc-oriental',
        'Ross.' => 'Rosselló',
        'Tarr.' => 'Tarragona',
        'Val.' => 'València i valencià',
    ];
}

/**
 * Returns an array of all fonts.
 *
 * @return array<string, string>
 */
function get_all_fonts()
{
    // TODO: consider getting them from Drupal, as this is now content-managed.
    return [
        '*' => 'no prové de cap obra lexicogràfica',
        'A-M' => 'Alcover, A. M. - F. de B. Moll, Diccionari Català-Valencià-Balear',
        'B' => 'Balbastre, J., Nou Recull de Modismes i Frases Fetes. Català-castellà / castellà-català',
        'EC' => 'Enciclopèdia Catalana, Diccionaris',
        'ECe' => "Enciclopèdia Catalana i Universitat Politècnica de Catalunya, Diccionari d'Economia i Gestió",
        'F' => 'Fabra, P., Diccionari General de la Llengua Catalana',
        'Fr' => 'Franquesa, M., Diccionari de Sinònims',
        'GEC' => 'Gran Enciclopèdia Catalana',
        'DIEC1' => "Institut d'Estudis Catalans, Diccionari de la Llengua Catalana",
        'P' => 'Peris, A., Diccionari de Locucions i Frases Llatines',
        'PDL' => "Institut d'Estudis Catalans, Portal de Dades Lingüístiques",
        'R-M' => 'Raspall, J. - J. Martí, Diccionari de Locucions i de Frases Fetes',
        'R' => 'Riera Jaume, A., Així Xerram a Mallorca',
        'SP' => 'Perramón, S., Proverbis, Dites i Frases Fetes de la Llengua Catalana',
        'T' => 'Termcat',
    ];
}

/**
 * Replaces abbreviations wrapped in parentheses with <abbr> HTML tags.
 */
function replace_abbreviations_parentheses(string $text): string
{
    $output = $text;
    $abbreviations = get_all_abbreviations();
    foreach ($abbreviations as $short => $long) {
        $pattern = '/\(' . preg_quote($short, '/') . '\)/';
        $replacement = '(<abbr title="' . $long . '">' . $short . '</abbr>)';
        $output = preg_replace($pattern, $replacement, $output);
        assert($output !== null);
    }

    return $output;
}

/**
 * Replaces abbreviations with <abbr> HTML tags.
 */
function replace_abbreviations(string $text): string
{
    $output = $text;
    $abbreviations = get_all_abbreviations();
    foreach ($abbreviations as $short => $long) {
        $replacement = '<abbr title="' . $long . '">' . $short . '</abbr>';
        $output = str_replace($short, $replacement, $output);
    }

    return $output;
}

/**
 * Replaces fonts wrapped in parentheses with <abbr> HTML tags.
 */
function replace_font_abbreviations(string $text): string
{
    $output = $text;
    $fonts = get_all_fonts();
    foreach ($fonts as $short => $long) {
        $pattern = '/\(' . preg_quote($short, '/') . '\)/';
        $replacement = '(<abbr title="' . $long . '">' . $short . '</abbr>)';
        $output = preg_replace($pattern, $replacement, $output);
        assert($output !== null);
    }

    return $output;
}

/**
 * Returns the fonts field in HTML, without parentheses and with <abbr> tags.
 */
function get_fonts(string $fonts): string
{
    $clean_fonts = trim(str_replace(['(', ')'], '', $fonts));
    if ($clean_fonts === '') {
        return '';
    }

    $all_fonts = get_all_fonts();

    $fonts_array = explode(',', $clean_fonts);
    $fonts_abbr_array = [];
    foreach ($fonts_array as $font) {
        $font = trim($font);
        if (isset($all_fonts[$font])) {
            $fonts_abbr_array[] = '<abbr title="' . $all_fonts[$font] . '">' . $font . '</abbr>';
        } else {
            $fonts_abbr_array[] = $font;
        }
    }

    return '(' . implode(',&nbsp;', $fonts_abbr_array) . ')';
}

/**
 * Returns a single sentence bold and clickable.
 */
function get_frase(string $title, string $nova_incorporacio, string $nid): string
{
    return ($nova_incorporacio ? '■ ' : '') . bold_sentences($title, nid: $nid);
}

/**
 * Returns whether a sentence exists in the database.
 */
function sentence_exists(string $input): bool
{
    static $exists_stmt = null;
    if ($exists_stmt === null) {
        $exists_stmt = get_db()->prepare('SELECT EXISTS(SELECT 1 FROM terme WHERE title_normalized_wpc = :str)');
    }

    $exists_stmt->bindValue(':str', normalize_for_search(remove_parentheses_content($input)));
    $exists_stmt->execute();

    return (bool) $exists_stmt->fetchColumn();
}

/**
 * Returns the sentences array.
 *
 * @return array<string>
 */
function smart_split(string $str, string $separator): array
{
    $unused_character = '|';

    // Temporary replace the separator inside parentheses.
    $chars = preg_split('//u', $str, flags: PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {
        return [];
    }
    $depth = 0;
    $result = '';
    foreach ($chars as $char) {
        if ($char === '(') {
            $depth++;
        } elseif ($char === ')') {
            $depth--;
        } elseif ($char === $separator && $depth > 0) {
            $char = $unused_character;
        }
        $result .= $char;
    }

    assert($separator !== '');
    $parts = explode($separator, $result);

    $restored = array_map(static fn ($part) => str_replace($unused_character, $separator, trim($part)), $parts);

    return $restored;
}

/**
 * Returns the sentences bold and clickable.
 */
function bold_sentences(string $input, bool $create_link = true, string $nid = ''): string
{
    if (!$input) {
        return '';
    }

    // These sentences should never be linked or split. Hopefully this list won't grow.
    $whitelisted = [
        'Jesús, Maria i Josep (v.f.)',
        'en Pere, en Pau i en Berenguera (v.f.)',
        "córrer la Seca, la Meca i la vall d'Andorra (v.f.)",
    ];

    // By default, assume input can be multiple sentences separated by comma.
    $unused_character = '|';
    $separator = ',';

    if (sentence_exists($input) || in_array($input, $whitelisted, true)) {
        // If the provided input exists as a sentence, don't split it (for
        // that, we use an unused character as a separator).
        $separator = $unused_character;
    } elseif (str_contains($input, ';')) {
        // ';' is used as a separator in the CMS when at least 1 sentence
        // contains commas.
        $separator = ';';
    }

    $list = smart_split($input, $separator);
    foreach ($list as &$sentence) {
        $is_variant_formal = str_contains($sentence, ' (v.f.)');
        $should_create_link = $create_link && !$is_variant_formal;
        if ($should_create_link) {
            if (sentence_exists($sentence)) {
                $url = '/?mode=Conté&frase=' . urlencode(remove_parentheses_content($sentence));
                $nid_attr = '';
                if ($nid) {
                    $nid_attr = ' nid="' . $nid . '"';
                }
                $sentence = '<a' . $nid_attr . ' href="' . $url . '" rel="nofollow"><strong>' . $sentence . '</strong></a>';
            } else {
                // No reference found. This should not happen.
                $sentence = '<span class="bg-danger text-white py-1"><strong>' . $sentence . '</strong></span>';
            }
        } else {
            $sentence = '<strong>' . $sentence . '</strong>';
        }

        // Keep parentheses non-bold.
        $sentence = str_replace('(', '</strong>(', $sentence);
        $sentence = str_replace(')', ')<strong>', $sentence);

        // Remove superfluous tags.
        $sentence = str_replace('<strong></strong>', '', $sentence);
    }

    $ret = implode($separator . ' ', $list);

    return $ret;
}

/**
 * Gets a valid page number.
 */
function get_valid_page(string $input): int
{
    if (!is_numeric($input)) {
        return 1;
    }
    $page_number = (int) $input;

    return $page_number > 0 && $page_number < 1000 ? $page_number : 1;
}

/**
 * Returns $string with Catalan accents and dièresi removed.
 *
 * @param $string the input string, in lowercase
 */
function remove_lowercase_accents(string $string): string
{
    $unwanted_array = [
        'à' => 'a',
        'é' => 'e',
        'è' => 'e',
        'í' => 'i',
        'ï' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'ú' => 'u',
        'ü' => 'u',
    ];

    return strtr($string, $unwanted_array);
}

function remove_parentheses_content(string $input): string
{
    $string = $input;

    // Remove brackets/parentheses and their contents using regex
    $patterns = [
        '/\([^()]*\)/',      // Remove (parentheses) and contents
        '/\[[^\[\]]*\]/',    // Remove [square brackets] and contents
    ];

    // Apply each pattern until no more matches are found
    foreach ($patterns as $pattern) {
        while (preg_match($pattern, $string)) {
            $string = preg_replace($pattern, '', $string);
            assert(is_string($string));
        }
    }

    $string = str_replace(' , ', ', ', $string);
    $string = str_replace(' ; ', '; ', $string);

    $string = preg_replace('/\s+/', ' ', $string);

    assert(is_string($string));

    return trim($string);
}

/**
 * Returns the normalized string for search.
 */
function normalize_for_search(string $input): string
{
    $search_text = str_replace('’', "'", $input);
    $search_text = str_replace('...', '…', $search_text);
    $search_text = str_replace(['(', ')', '%', '.', '_'], '', $search_text);
    $search_text = preg_replace('/\s+/', ' ', $search_text);
    assert($search_text !== null);
    $search_text = trim($search_text, "-, \t\n\r\0\x0B");
    $search_text = mb_strtolower($search_text);

    return remove_lowercase_accents($search_text);
}

/**
 * Returns the concepte, in HTML.
 */
function get_concepte_html_title(string $concepte): string
{
    $concepte_html = preg_replace('/(\d)/', '<sup>$1</sup>', $concepte);
    assert($concepte_html !== null);

    return $concepte_html;
}

/**
 * Returns the concepte in plain text (without numbers).
 */
function get_concepte_title(string $concepte): string
{
    $concepte_title = preg_replace('/\d/', '', $concepte);
    assert($concepte_title !== null);

    return mb_strtolower($concepte_title);
}

/**
 * Returns the concepte path.
 */
function get_concepte_path(string $concepte): string
{
    return mb_strtolower(str_replace(' ', '_', $concepte));
}

/**
 * Returns the page name.
 */
function get_page_name(string $uri): string
{
    if ($uri === '/') {
        return 'cerca';
    }
    if (preg_match('#^/concepte/(.*?)/?$#', $uri)) {
        return 'concepte';
    }
    if (preg_match('#^/lletra/(.*?)/?$#', $uri)) {
        return 'lletra';
    }
    if (preg_match('#^/(abreviatures|coneix|credits|presentacio)/?$#', $uri, $matches)) {
        return $matches[1];
    }

    return '404';
}

/**
 * Returns the default page title.
 */
function get_default_title(string $page_name, string $site_title): string
{
    $page_titles = [
        'abreviatures' => 'Abreviatures',
        'coneix' => 'Coneix el diccionari',
        'credits' => 'Crèdits',
        'presentacio' => 'Presentació',
    ];

    if (isset($page_titles[$page_name])) {
        return $page_titles[$page_name] . ' | DSFF';
    }

    return $site_title;
}

/**
 * Custom sort function for sentences.
 */
function compare_by_accepcio(Terme $a, Terme $b): int
{
    $collator = new Collator('ca');
    $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);

    // 1) Compare by accepció
    $cmp = $collator->compare($a->accepcio_concepte, $b->accepcio_concepte);
    if ($cmp === false) {
        $cmp = 0;
    }
    if ($cmp !== 0) {
        return $cmp;
    }

    // 2) Put antonyms at the end.
    $cmp = ((int) $a->antonim_concepte) - ((int) $b->antonim_concepte);
    if ($cmp !== 0) {
        return $cmp;
    }

    // 3) Compare by the normalized title, ignoring content inside parentheses.
    $cmp = $collator->compare($a->title_normalized_wpc, $b->title_normalized_wpc);
    if ($cmp === false) {
        $cmp = 0;
    }

    return $cmp;
}

/**
 * Returns the accepció HTML.
 */
function get_accepcio(string $accepcio): string
{
    $output = $accepcio;
    if (preg_match('/^\d+\./', $accepcio)) {
        $space_pos = mb_strpos($accepcio, ' ');
        if ($space_pos !== false) {
            $first_word = mb_substr($accepcio, 0, $space_pos);
            $rest = mb_substr($accepcio, $space_pos);

            $output = "<strong>{$first_word}</strong>{$rest}";
        }
    }

    return '<div class="accepcio">' . replace_abbreviations($output) . '</div>';
}

/**
 * Returns the sentences HTML. Used in the search page and in the concept page.
 *
 * @param list<Terme> $records
 */
function frases(array $records, bool $concepte_page = false): string
{
    $output = '';
    $accepcio_last = '';
    foreach ($records as $r) {
        if ($concepte_page) {
            // Print only different values, but check only first characters, just in case.
            if ($r->accepcio_concepte && mb_substr($r->accepcio_concepte, 0, 11) !== mb_substr($accepcio_last, 0, 11)) {
                if ($accepcio_last !== '') {
                    $output .= '<hr>';
                }
                $output .= get_accepcio($r->accepcio_concepte);
                $accepcio_last = $r->accepcio_concepte;
            }
            $output .= '<article class="entry frase">';
        } else {
            $output .= '<article class="entry frase">';
            $output .= '<h2 class="concepte">';
            $output .= '<a href="/concepte/' . get_concepte_path($r->concepte) . '">' . get_concepte_html_title($r->concepte) . '</a>';
            $output .= '</h2>';
        }
        if ($r->antonim_concepte) {
            $output .= '<div><abbr title="valor antònim del concepte">ANT</abbr></div>';
        }

        $output .= '<p>';
        $output .= get_frase($r->title, $r->nova_incorporacio, $r->nid) . ' ' . get_categoria($r->categoria) . ', ';
        $output .= $r->definicio . ' ' . get_fonts($r->font_definicio);
        $output .= '</p>';

        if ($r->exemples) {
            $output .= '<p>' . replace_abbreviations_parentheses($r->exemples) . ' ' . get_fonts($r->font_exemples) . '</p>';
        }
        if ($r->sinonims) {
            $output .= '<p><span class="simbol">→</span>' . replace_abbreviations_parentheses(bold_sentences($r->sinonims)) . '</p>';
        }
        if ($r->altres_relacions) {
            $output .= '<p><span class="simbol">▷</span>' . replace_abbreviations_parentheses(bold_sentences($r->altres_relacions)) . '</p>';
        }
        if ($r->variants_dialectals) {
            $output .= '<p><span class="simbol simbol-punt">•</span>' . replace_abbreviations(bold_sentences($r->variants_dialectals, create_link: false)) . '</p>';
        }
        if ($r->marcatge_dialectal) {
            $output .= '<p>[' . replace_font_abbreviations(replace_abbreviations($r->marcatge_dialectal)) . ']</p>';
        }
        if ($r->observacions) {
            $output .= '<p>[' . $r->observacions . ']</p>';
        }
        $output .= '</article>';
    }

    return $output;
}

function format_nombre(false|int|string|null $num): string
{
    return number_format(num: (float) $num, thousands_separator: '.');
}

function get_sentences_number(): string
{
    $stmt = get_db()->query('SELECT COUNT(DISTINCT title) FROM terme');
    assert($stmt !== false);

    return format_nombre($stmt->fetchColumn());
}

function get_all_sentences_number(): string
{
    $stmt = get_db()->query('SELECT COUNT(title) FROM terme');
    assert($stmt !== false);

    return format_nombre($stmt->fetchColumn());
}

function get_conceptes_number(): string
{
    $stmt = get_db()->query('SELECT COUNT(DISTINCT concepte) FROM terme');
    assert($stmt !== false);

    return format_nombre($stmt->fetchColumn());
}
