<?php
declare(strict_types=1);

namespace OptimAI\SEO;

/**
 * ImageAnalyzer checks image alt texts and formats.
 */
class ImageAnalyzer
{
    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    public function checkImageAltText(array $parsed): array
    {
        $maxDed = 5;
        $warnDed = 3;

        if ($parsed['image_count'] === 0) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No images found on page',
            ];
        }

        $pct = ($parsed['images_with_alt'] / $parsed['image_count']) * 100;

        if ($pct > 80) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => round($pct) . '% of images have alt text (' . $parsed['images_with_alt'] . '/' . $parsed['image_count'] . ')',
            ];
        }

        if ($pct >= 60) {
            return [
                'id' => 'image_alt_text',
                'name' => 'Image Alt Coverage',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($warnDed),
                'status' => 'warning',
                'deduction' => $warnDed,
                'detail' => round($pct) . '% of images have alt text — aim for >80%',
            ];
        }

        return [
            'id' => 'image_alt_text',
            'name' => 'Image Alt Coverage',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'Only ' . round($pct) . '% of images have alt text — need >80%',
        ];
    }

    public function checkWebpImages(array $parsed): array
    {
        $maxDed = 3;

        if ($parsed['image_count'] === 0) {
            return [
                'id' => 'webp_images',
                'name' => 'WEBP Images',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => 'No images on page',
            ];
        }

        if ($parsed['webp_count'] > 0) {
            return [
                'id' => 'webp_images',
                'name' => 'WEBP Images',
                'category' => 'SEO',
                'severity' => $this->makeSeverity($maxDed),
                'status' => 'pass',
                'deduction' => 0,
                'detail' => $parsed['webp_count'] . ' WEBP image(s) detected',
            ];
        }

        return [
            'id' => 'webp_images',
            'name' => 'WEBP Images',
            'category' => 'SEO',
            'severity' => $this->makeSeverity($maxDed),
            'status' => 'fail',
            'deduction' => $maxDed,
            'detail' => 'No WEBP images found — consider converting to WEBP for better performance',
        ];
    }
}
