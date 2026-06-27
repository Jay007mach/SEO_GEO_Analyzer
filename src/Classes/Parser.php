<?php
/*
--------------------------------------------------
Parser Class (Extended)

Purpose:
Full HTML parser extracting meta tags, headings,
images, schema, links, body text, form inputs,
and accessibility data using DOMDocument + DOMXPath.
--------------------------------------------------
*/

class Parser
{

    /**
     * Comprehensive parse of HTML content.
     * Returns structured data for all analyzer checks.
     */
    public function parse($html, $pageUrl)
    {

        // Limit input to MAX_HTML_BYTES
        if (defined('MAX_HTML_BYTES')) {
            $html = substr($html, 0, MAX_HTML_BYTES);
        }

        $result = [
            'title' => '',
            'description' => '',
            'h1_tags' => [],
            'h2_tags' => [],
            'h3_tags' => [],
            'h4_tags' => [],
            'heading_order' => [],
            'canonical' => null,
            'lang' => null,
            'charset' => null,
            'viewport' => false,
            'og_title' => '',
            'og_description' => '',
            'og_image' => '',
            'twitter_card' => '',
            'twitter_title' => '',
            'json_ld' => [],
            'schema_types' => [],
            'has_faq_schema' => false,
            'has_org_schema' => false,
            'has_author' => false,
            'images' => [],
            'image_count' => 0,
            'images_with_alt' => 0,
            'webp_count' => 0,
            'internal_links' => [],
            'external_links' => [],
            'body_text' => '',
            'word_count' => 0,
            'first_150_words' => '',
            'has_cta_words' => false,
            'form_inputs' => [],
            'buttons_no_text' => 0,
        ];

        if (empty(trim($html))) {
            return $result;
        }

        libxml_use_internal_errors(true);

        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'), LIBXML_NOERROR);

        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // --- Title ---
        $titleNodes = $dom->getElementsByTagName('title');
        if ($titleNodes->length > 0) {
            $result['title'] = trim($titleNodes->item(0)->textContent);
        }

        // --- Meta tags ---
        $metas = $dom->getElementsByTagName('meta');
        foreach ($metas as $meta) {

            $name = strtolower(trim($meta->getAttribute('name')));
            $property = strtolower(trim($meta->getAttribute('property')));
            $content = trim($meta->getAttribute('content'));
            $charset = $meta->getAttribute('charset');

            if ($charset) {
                $result['charset'] = $charset;
            }

            if ($name === 'description') {
                $result['description'] = $content;
            }

            if ($name === 'viewport') {
                $result['viewport'] = true;
            }

            if ($name === 'author') {
                $result['has_author'] = true;
            }

            // Open Graph
            if ($property === 'og:title') {
                $result['og_title'] = $content;
            }
            if ($property === 'og:description') {
                $result['og_description'] = $content;
            }
            if ($property === 'og:image') {
                $result['og_image'] = $content;
            }

            // Twitter
            if ($name === 'twitter:card') {
                $result['twitter_card'] = $content;
            }
            if ($name === 'twitter:title') {
                $result['twitter_title'] = $content;
            }

            // Charset via http-equiv
            if (strtolower(trim($meta->getAttribute('http-equiv'))) === 'content-type') {
                if (preg_match('/charset=([^\s;]+)/i', $content, $m)) {
                    $result['charset'] = $m[1];
                }
            }
        }

        // --- Canonical ---
        $links = $xpath->query('//link[@rel="canonical"]');
        if ($links->length > 0) {
            $result['canonical'] = trim($links->item(0)->getAttribute('href'));
        }

        // --- Language ---
        $htmlTags = $dom->getElementsByTagName('html');
        if ($htmlTags->length > 0) {
            $lang = $htmlTags->item(0)->getAttribute('lang');
            if (!empty($lang)) {
                $result['lang'] = $lang;
            }
        }

        // --- Headings ---
        for ($level = 1; $level <= 4; $level++) {

            $headings = $dom->getElementsByTagName('h' . $level);
            $key = 'h' . $level . '_tags';

            foreach ($headings as $h) {
                $text = trim($h->textContent);
                $result[$key][] = $text;
                $result['heading_order'][] = [
                    'level' => $level,
                    'text' => $text,
                ];
            }
        }

        // --- JSON-LD Schema ---
        $scripts = $xpath->query('//script[@type="application/ld+json"]');
        foreach ($scripts as $script) {

            $json = trim($script->textContent);
            $decoded = json_decode($json, true);

            if ($decoded) {
                $result['json_ld'][] = $decoded;
                $this->extractSchemaTypes($decoded, $result['schema_types']);
            }
        }

        $result['schema_types'] = array_unique($result['schema_types']);
        $result['has_faq_schema'] = in_array('FAQPage', $result['schema_types']);
        $result['has_org_schema'] = in_array('Organization', $result['schema_types']);

        // Check Person in schema for author
        if (in_array('Person', $result['schema_types'])) {
            $result['has_author'] = true;
        }

        // --- Images ---
        $imgs = $dom->getElementsByTagName('img');
        $altCount = 0;
        $webpCount = 0;

        foreach ($imgs as $img) {

            $src = trim($img->getAttribute('src'));
            $alt = $img->getAttribute('alt');
            $hasAlt = $img->hasAttribute('alt') && trim($alt) !== '';
            $isWebp = false;

            if (preg_match('/\.webp(\?|$)/i', $src)) {
                $isWebp = true;
                $webpCount++;
            }

            if ($hasAlt) {
                $altCount++;
            }

            $result['images'][] = [
                'src' => $src,
                'alt' => $alt,
                'has_alt' => $hasAlt,
                'is_webp' => $isWebp,
            ];
        }

        // Also check <picture><source> for webp
        $sources = $xpath->query('//picture/source');
        foreach ($sources as $source) {
            $type = strtolower(trim($source->getAttribute('type')));
            $srcset = trim($source->getAttribute('srcset'));
            if ($type === 'image/webp' || preg_match('/\.webp(\?|$)/i', $srcset)) {
                $webpCount++;
            }
        }

        $result['image_count'] = count($result['images']);
        $result['images_with_alt'] = $altCount;
        $result['webp_count'] = $webpCount;

        // --- Links ---
        $pageHost = strtolower(parse_url($pageUrl, PHP_URL_HOST) ?: '');
        $pageScheme = parse_url($pageUrl, PHP_URL_SCHEME) ?: 'https';

        $anchors = $dom->getElementsByTagName('a');
        $internalLinks = [];
        $externalLinks = [];
        $buttonsNoText = 0;

        foreach ($anchors as $anchor) {

            $href = trim($anchor->getAttribute('href'));
            $text = trim($anchor->textContent);

            // Check for buttons/links with no visible text
            if (empty($text) && !$anchor->getElementsByTagName('img')->length) {
                $ariaLabel = trim($anchor->getAttribute('aria-label'));
                $title = trim($anchor->getAttribute('title'));
                if (empty($ariaLabel) && empty($title)) {
                    $buttonsNoText++;
                }
            }

            if (
                empty($href) || $href === '#' || strpos($href, '#') === 0
                || strpos($href, 'javascript:') === 0 || strpos($href, 'mailto:') === 0
                || strpos($href, 'tel:') === 0
            ) {
                continue;
            }

            // Make absolute
            $absUrl = $this->makeAbsoluteUrl($href, $pageUrl);

            $linkHost = strtolower(parse_url($absUrl, PHP_URL_HOST) ?: '');

            if ($linkHost === $pageHost) {
                $internalLinks[] = $absUrl;
            } else {
                $externalLinks[] = $absUrl;
            }
        }

        $result['internal_links'] = array_values(array_unique($internalLinks));
        $result['external_links'] = array_values(array_unique($externalLinks));

        // --- Buttons with no text ---
        $buttons = $dom->getElementsByTagName('button');
        foreach ($buttons as $btn) {
            $text = trim($btn->textContent);
            if (empty($text)) {
                $ariaLabel = trim($btn->getAttribute('aria-label'));
                if (empty($ariaLabel)) {
                    $buttonsNoText++;
                }
            }
        }
        $result['buttons_no_text'] = $buttonsNoText;

        // --- Body text ---
        $body = $dom->getElementsByTagName('body');
        if ($body->length > 0) {
            // Remove script and style tags from body content
            $bodyClone = $body->item(0)->cloneNode(true);
            $scriptsToRemove = [];
            $stylesToRemove = [];

            foreach ($bodyClone->getElementsByTagName('script') as $s) {
                $scriptsToRemove[] = $s;
            }
            foreach ($bodyClone->getElementsByTagName('style') as $s) {
                $stylesToRemove[] = $s;
            }
            foreach ($scriptsToRemove as $s) {
                $s->parentNode->removeChild($s);
            }
            foreach ($stylesToRemove as $s) {
                $s->parentNode->removeChild($s);
            }

            $bodyText = trim(strip_tags($dom->saveHTML($bodyClone)));
            // Normalize whitespace
            $bodyText = preg_replace('/\s+/', ' ', $bodyText);
            $result['body_text'] = $bodyText;

            $words = preg_split('/\s+/', $bodyText, -1, PREG_SPLIT_NO_EMPTY);
            $result['word_count'] = count($words);

            $first150 = array_slice($words, 0, 150);
            $result['first_150_words'] = implode(' ', $first150);
        }

        // --- CTA words in description ---
        $ctaWords = ['get', 'learn', 'start', 'find', 'try', 'discover'];
        $descLower = strtolower($result['description']);
        foreach ($ctaWords as $cta) {
            if (strpos($descLower, $cta) !== false) {
                $result['has_cta_words'] = true;
                break;
            }
        }

        // --- Form inputs ---
        $inputs = $xpath->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button")]');
        $selects = $xpath->query('//select');
        $textareas = $xpath->query('//textarea');

        $formInputs = [];

        $allInputElements = [];
        foreach ($inputs as $el) {
            $allInputElements[] = $el;
        }
        foreach ($selects as $el) {
            $allInputElements[] = $el;
        }
        foreach ($textareas as $el) {
            $allInputElements[] = $el;
        }

        foreach ($allInputElements as $input) {

            $id = trim($input->getAttribute('id'));
            $name = trim($input->getAttribute('name'));
            $ariaLabel = trim($input->getAttribute('aria-label'));
            $ariaLabelledBy = trim($input->getAttribute('aria-labelledby'));
            $hasAria = !empty($ariaLabel) || !empty($ariaLabelledBy);

            // Check if there's a label for this input
            $hasLabel = false;
            if (!empty($id)) {
                $labels = $xpath->query('//label[@for="' . $id . '"]');
                if ($labels->length > 0) {
                    $hasLabel = true;
                }
            }

            // Check if input is wrapped in a label
            if (!$hasLabel) {
                $parent = $input->parentNode;
                while ($parent && $parent->nodeName !== 'body') {
                    if ($parent->nodeName === 'label') {
                        $hasLabel = true;
                        break;
                    }
                    $parent = $parent->parentNode;
                }
            }

            $formInputs[] = [
                'id' => $id ?: $name,
                'has_label' => $hasLabel,
                'has_aria' => $hasAria,
            ];
        }

        $result['form_inputs'] = $formInputs;

        return $result;

    }

    /**
     * Extract @type values recursively from JSON-LD data.
     */
    private function extractSchemaTypes($data, &$types)
    {

        if (is_array($data)) {

            if (isset($data['@type'])) {
                $t = $data['@type'];
                if (is_array($t)) {
                    foreach ($t as $type) {
                        $types[] = $type;
                    }
                } else {
                    $types[] = $t;
                }
            }

            foreach ($data as $value) {
                if (is_array($value)) {
                    $this->extractSchemaTypes($value, $types);
                }
            }
        }

    }

    /**
     * Make a URL absolute relative to a base page URL.
     */
    private function makeAbsoluteUrl($url, $baseUrl)
    {

        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        // Protocol-relative
        if (strpos($url, '//') === 0) {
            $scheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
            return $scheme . ':' . $url;
        }

        $base = parse_url($baseUrl);
        $scheme = isset($base['scheme']) ? $base['scheme'] : 'https';
        $host = isset($base['host']) ? $base['host'] : '';

        // Root-relative
        if (strpos($url, '/') === 0) {
            return $scheme . '://' . $host . $url;
        }

        // Relative path
        $basePath = isset($base['path']) ? dirname($base['path']) : '/';
        if ($basePath === '\\' || $basePath === '.') {
            $basePath = '/';
        }

        $resolved = $basePath . '/' . $url;

        // Resolve ../ and ./ segments
        $resolved = $this->resolvePathSegments($resolved);

        return $scheme . '://' . $host . $resolved;

    }

    /**
     * Resolve ../ and ./ path segments.
     */
    private function resolvePathSegments($path)
    {

        $parts = explode('/', $path);
        $resolved = [];

        foreach ($parts as $part) {
            if ($part === '.' || $part === '') {
                if (empty($resolved)) {
                    $resolved[] = '';
                }
                continue;
            }
            if ($part === '..') {
                if (count($resolved) > 1) {
                    array_pop($resolved);
                }
            } else {
                $resolved[] = $part;
            }
        }

        $result = implode('/', $resolved);
        if (strpos($result, '/') !== 0) {
            $result = '/' . $result;
        }

        return $result;

    }

    /**
     * Backward-compatible link extraction for Crawler.php BFS.
     * Returns internal links from parse().
     */
    public function extractLinks($html)
    {

        $dom = new DOMDocument();

        libxml_use_internal_errors(true);
        $dom->loadHTML($html ?: '<html></html>', LIBXML_NOERROR);
        libxml_clear_errors();

        $links = [];
        $anchors = $dom->getElementsByTagName('a');

        foreach ($anchors as $anchor) {

            $href = trim($anchor->getAttribute('href'));

            if (!empty($href)) {
                $links[] = $href;
            }
        }

        return $links;

    }

}
