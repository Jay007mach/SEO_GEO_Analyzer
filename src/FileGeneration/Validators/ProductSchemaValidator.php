<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Validators;

class ProductSchemaValidator
{
    public function validate(string $content): ValidationResult
    {
        $result = new ValidationResult();

        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $result->addError("Invalid JSON: " . json_last_error_msg());
            return $result;
        }

        // An empty array is a valid, honest result when no verified
        // product data exists — nothing further to validate.
        if ($decoded === []) {
            return $result;
        }

        $products = isset($decoded['@type']) ? [$decoded] : $decoded;

        if (!is_array($products) || empty($products)) {
            $result->addError("Product schema payload must be a Product object or a non-empty array of Product objects.");
            return $result;
        }

        $seenSignatures = [];

        foreach ($products as $index => $product) {
            if (!is_array($product)) {
                $result->addError("Product entry at index {$index} is not a valid object.");
                continue;
            }

            if (($product['@type'] ?? null) !== 'Product') {
                $result->addError("Product entry at index {$index} has missing or invalid @type; expected 'Product'.");
            }

            if (empty($product['@context']) || strpos(strtolower((string) $product['@context']), 'schema.org') === false) {
                $result->addError("Product entry at index {$index} is missing a valid @context (https://schema.org).");
            }

            if (empty($product['name'])) {
                $result->addError("Product entry at index {$index} is missing a name.");
            }

            if (isset($product['offers'])) {
                $offer = $product['offers'];
                if (empty($offer['price']) || empty($offer['priceCurrency'])) {
                    $result->addError("Product entry at index {$index} has an offers block missing price or priceCurrency.");
                }
                if (isset($offer['price']) && !is_numeric($offer['price'])) {
                    $result->addError("Product entry at index {$index} has a non-numeric offer price.");
                }
            }

            if (isset($product['aggregateRating'])) {
                $rating = $product['aggregateRating'];
                $value = $rating['ratingValue'] ?? null;
                if (!is_numeric($value) || $value < 0 || $value > 5) {
                    $result->addError("Product entry at index {$index} has an aggregateRating.ratingValue out of the valid 0-5 range.");
                }
                if (empty($rating['reviewCount'])) {
                    $result->addError("Product entry at index {$index} has an aggregateRating missing reviewCount.");
                }
            }

            $signature = strtolower((string) ($product['name'] ?? '')) . '|' . (string) ($product['sku'] ?? '');
            if (isset($seenSignatures[$signature])) {
                $result->addError("Duplicate product detected for signature: {$signature}");
            }
            $seenSignatures[$signature] = true;
        }

        return $result;
    }
}
