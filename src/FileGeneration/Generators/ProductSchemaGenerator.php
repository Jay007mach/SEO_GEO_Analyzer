<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Generators;

use OptimAI\FileGeneration\Contracts\GeneratorInterface;
use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;
use OptimAI\FileGeneration\Validators\ProductSchemaValidator;
use OptimAI\FileGeneration\Helpers\GeneratorHelper;

/**
 * ProductSchemaGenerator
 *
 * Produces Product JSON-LD from Product entries verified during
 * crawling/analysis (WebsiteContext::$products). Never fabricates
 * price, SKU, rating, or availability — properties without verified
 * evidence are omitted entirely rather than filled with placeholders.
 */
class ProductSchemaGenerator implements GeneratorInterface
{
    public function generate(WebsiteContext $context): string
    {
        $products = [];

        foreach ($context->products as $raw) {
            $product = $this->buildProduct($raw);
            if ($product !== null) {
                $products[] = $product;
            }
        }

        // Deduplicate by name+sku signature, deterministic order.
        $products = $this->deduplicate($products);
        usort($products, static fn ($a, $b) => strcmp($a['name'], $b['name']));

        if (empty($products)) {
            // No verified product data was collected. Emit an empty
            // array rather than fabricating a placeholder product.
            return json_encode([], JSON_PRETTY_PRINT);
        }

        // A single verified product renders as one JSON-LD object;
        // multiple products render as a JSON-LD array, both valid
        // consumption patterns for structured data parsers.
        $payload = count($products) === 1 ? $products[0] : $products;

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function buildProduct(array $raw): ?array
    {
        $name = $this->str($raw['name'] ?? null);
        if ($name === null) {
            // A product without a verified name carries no reliable
            // identity — skip it rather than invent one.
            return null;
        }

        $product = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $name,
        ];

        if (($brand = $this->str($raw['brand']['name'] ?? $raw['brand'] ?? null)) !== null) {
            $product['brand'] = ['@type' => 'Brand', 'name' => $brand];
        }

        if (($description = $this->str($raw['description'] ?? null)) !== null) {
            $product['description'] = $description;
        }

        if (($category = $this->str($raw['category'] ?? null)) !== null) {
            $product['category'] = $category;
        }

        $image = $raw['image'] ?? null;
        if (is_string($image) && GeneratorHelper::validateUrl($image)) {
            $product['image'] = $image;
        } elseif (is_array($image)) {
            $images = array_values(array_filter($image, static fn ($i) => is_string($i) && GeneratorHelper::validateUrl($i)));
            if (!empty($images)) {
                $product['image'] = count($images) === 1 ? $images[0] : $images;
            }
        }

        if (($sku = $this->str($raw['sku'] ?? null)) !== null) {
            $product['sku'] = $sku;
        }

        if (($mpn = $this->str($raw['mpn'] ?? null)) !== null) {
            $product['mpn'] = $mpn;
        }

        foreach (['gtin', 'gtin8', 'gtin12', 'gtin13', 'gtin14'] as $gtinKey) {
            if (($gtin = $this->str($raw[$gtinKey] ?? null)) !== null && ctype_digit($gtin)) {
                $product[$gtinKey] = $gtin;
                break;
            }
        }

        $offer = $this->buildOffer($raw['offers'] ?? $raw['offer'] ?? null);
        if ($offer !== null) {
            $product['offers'] = $offer;
        }

        $rating = $this->buildAggregateRating($raw['aggregateRating'] ?? null);
        if ($rating !== null) {
            $product['aggregateRating'] = $rating;
        }

        $reviews = $this->buildReviews($raw['review'] ?? $raw['reviews'] ?? null);
        if (!empty($reviews)) {
            $product['review'] = $reviews;
        }

        return $product;
    }

    private function buildOffer(mixed $raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }

        // Some sources nest a single offer inside a list.
        if (isset($raw[0]) && is_array($raw[0])) {
            $raw = $raw[0];
        }

        $price = $raw['price'] ?? null;
        $currency = $this->str($raw['priceCurrency'] ?? null);

        if ($price === null || !is_numeric($price) || (float) $price <= 0 || $currency === null) {
            // Price and currency must both be verified together —
            // a lone number with no currency is not deployable data.
            return null;
        }

        $offer = [
            '@type' => 'Offer',
            'price' => (string) $price,
            'priceCurrency' => strtoupper($currency),
        ];

        $availability = $this->str($raw['availability'] ?? null);
        if ($availability !== null) {
            // Normalize to full Schema.org availability URI when a bare
            // keyword (e.g. "InStock") was captured instead.
            if (!str_starts_with($availability, 'http')) {
                $availability = 'https://schema.org/' . ltrim($availability, '/');
            }
            $offer['availability'] = $availability;
        }

        if (($url = $this->str($raw['url'] ?? null)) !== null && GeneratorHelper::validateUrl($url)) {
            $offer['url'] = $url;
        }

        return $offer;
    }

    private function buildAggregateRating(mixed $raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }

        $value = $raw['ratingValue'] ?? null;
        $count = $raw['reviewCount'] ?? $raw['ratingCount'] ?? null;

        if (!is_numeric($value) || !is_numeric($count) || (int) $count <= 0) {
            return null;
        }

        $rating = (float) $value;
        if ($rating < 0 || $rating > 5) {
            // Out-of-range rating is unverifiable noise, not evidence.
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => $rating,
            'reviewCount' => (int) $count,
        ];
    }

    private function buildReviews(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        // Normalize to a list of review entries.
        $entries = isset($raw['@type']) ? [$raw] : $raw;
        $reviews = [];

        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $author = $this->str($entry['author']['name'] ?? $entry['author'] ?? null);
            $body = $this->str($entry['reviewBody'] ?? null);
            $ratingValue = $entry['reviewRating']['ratingValue'] ?? null;

            if ($author === null || ($body === null && !is_numeric($ratingValue))) {
                continue;
            }

            $review = [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $author],
            ];

            if ($body !== null) {
                $review['reviewBody'] = $body;
            }

            if (is_numeric($ratingValue)) {
                $review['reviewRating'] = [
                    '@type' => 'Rating',
                    'ratingValue' => (float) $ratingValue,
                ];
            }

            $reviews[] = $review;
        }

        return $reviews;
    }

    private function deduplicate(array $products): array
    {
        $seen = [];
        $unique = [];

        foreach ($products as $product) {
            $signature = strtolower($product['name']) . '|' . ($product['sku'] ?? '');
            if (isset($seen[$signature])) {
                continue;
            }
            $seen[$signature] = true;
            $unique[] = $product;
        }

        return $unique;
    }

    private function str(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = GeneratorHelper::cleanWhitespace($value);

        return GeneratorHelper::isVerifiedValue($value) ? $value : null;
    }

    public function validate(string $content): ValidationResult
    {
        $validator = new ProductSchemaValidator();
        return $validator->validate($content);
    }

    public function export(string $content): string
    {
        return $content;
    }
}
