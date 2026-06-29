<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * MetaAnalyzer handles metadata title and description checks.
 */
class MetaAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkTitleExists(array $parsed): array
    {
        $maxDed = 8;
        $title = $parsed['title'];

        if (!empty($title)) {
            return [
                'id' => 'meta_title_exists',
                'name' => 'Meta Title Exists',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Title found: '" . mb_substr($title, 0, 60) . "' (" . mb_strlen($title) . " chars)",
            ];
        }

        return [
            'id' => 'meta_title_exists',
            'name' => 'Meta Title Exists',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No <title> tag found',
        ];
    }

    public function checkTitleLength(array $parsed): array
    {
        $maxDed = 5;
        $warnDed = 2;
        $title = $parsed['title'];
        $len = mb_strlen($title);

        if (empty($title)) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No title to measure',
            ];
        }

        if ($len >= 50 && $len <= 60) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Title is $len chars — ideal range (50–60)",
            ];
        }

        if (($len >= 40 && $len < 50) || ($len > 60 && $len <= 70)) {
            return [
                'id' => 'title_length',
                'name' => 'Title Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => "Title is $len chars — close to ideal (50–60), but could be optimized",
            ];
        }

        return [
            'id' => 'title_length',
            'name' => 'Title Length',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Title is $len chars — outside ideal range (50–60)",
        ];
    }

    public function checkTitleFrontloaded(array $parsed): array
    {
        $maxDed = 4;
        $title = $parsed['title'];

        if (empty($title)) {
            return [
                'id' => 'title_frontloaded',
                'name' => 'Title Front-loaded',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No title to check',
            ];
        }

        $stopwords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'is', 'it', 'by', 'with'];
        $words = preg_split('/\s+/', strtolower($title), -1, PREG_SPLIT_NO_EMPTY);
        $first3 = array_slice($words, 0, 3);

        $hasKeyword = false;
        foreach ($first3 as $word) {
            $word = preg_replace('/[^a-z0-9]/', '', $word);
            if (!empty($word) && !in_array($word, $stopwords, true)) {
                $hasKeyword = true;
                break;
            }
        }

        if ($hasKeyword) {
            return [
                'id' => 'title_frontloaded',
                'name' => 'Title Front-loaded',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Non-stopword keyword found in first 3 words of title',
            ];
        }

        return [
            'id' => 'title_frontloaded',
            'name' => 'Title Front-loaded',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'First 3 words of title are all stopwords — front-load with a keyword',
        ];
    }

    public function checkMetaDescription(array $parsed): array
    {
        $maxDed = 6;

        if (!empty($parsed['description'])) {
            return [
                'id' => 'meta_description',
                'name' => 'Meta Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Description found (" . mb_strlen($parsed['description']) . " chars)",
            ];
        }

        return [
            'id' => 'meta_description',
            'name' => 'Meta Description',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No meta description tag found',
        ];
    }

    public function checkDescriptionLength(array $parsed): array
    {
        $maxDed = 5;
        $warnDed = 2;
        $desc = $parsed['description'];
        $len = mb_strlen($desc);

        if (empty($desc)) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No description to measure',
            ];
        }

        if ($len >= 150 && $len <= 160) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => "Description is $len chars — ideal range (150–160)",
            ];
        }

        if (($len >= 130 && $len < 150) || ($len > 160 && $len <= 180)) {
            return [
                'id' => 'description_length',
                'name' => 'Description Length',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => "Description is $len chars — close to ideal (150–160)",
            ];
        }

        return [
            'id' => 'description_length',
            'name' => 'Description Length',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => "Description is $len chars — outside ideal range (150–160)",
        ];
    }

    public function checkDescriptionCTA(array $parsed): array
    {
        $maxDed = 3;

        if (empty($parsed['description'])) {
            return [
                'id' => 'description_cta',
                'name' => 'Action-Oriented Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'fail',
                'deduction' => $maxDed,
                'detail' => 'No description found',
            ];
        }

        if ($parsed['has_cta_words']) {
            return [
                'id' => 'description_cta',
                'name' => 'Action-Oriented Description',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'Description contains action-oriented words (get/learn/start/find/try/discover)',
            ];
        }

        return [
            'id' => 'description_cta',
            'name' => 'Action-Oriented Description',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Description lacks action-oriented words — add get/learn/start/find/try/discover',
        ];
    }
}
