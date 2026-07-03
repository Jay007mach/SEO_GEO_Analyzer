<?php
declare(strict_types=1);

namespace OptimAI\FileGeneration\Generators;

use OptimAI\FileGeneration\Contracts\GeneratorInterface;
use OptimAI\FileGeneration\Context\WebsiteContext;
use OptimAI\FileGeneration\Validators\ValidationResult;
use OptimAI\FileGeneration\Validators\OrganizationSchemaValidator;
use OptimAI\FileGeneration\Helpers\GeneratorHelper;

/**
 * OrganizationSchemaGenerator
 *
 * Produces enterprise-quality Organization JSON-LD, validated against
 * the Schema.org Organization specification. Only verified, non-placeholder
 * values collected by the crawler/analyzer are ever emitted.
 */
class OrganizationSchemaGenerator implements GeneratorInterface
{
    public function generate(WebsiteContext $context): string
    {
        $org = $context->organization;

        $name = $this->verified($org['name'] ?? null) ?? $this->verified($context->title) ?? $context->domain;
        $url = $this->verified($org['url'] ?? null) ?? $context->finalUrl;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $context->hasProductSchema ? ['Organization', 'OnlineStore'] : 'Organization',
            'name' => $name,
            'url' => $url,
        ];

        if ($this->verified($org['description'] ?? null)) {
            $schema['description'] = $org['description'];
        }

        if ($this->verified($org['logo'] ?? null) && GeneratorHelper::validateUrl($org['logo'])) {
            // Represent the logo as an ImageObject when possible, per
            // Schema.org's recommended Organization.logo structure.
            $schema['logo'] = [
                '@type' => 'ImageObject',
                'url' => $org['logo'],
            ];
        }

        if (!empty($org['contactPoint']) && is_array($org['contactPoint'])) {
            $schema['contactPoint'] = $org['contactPoint'];
        }

        if (!empty($org['address']) && is_array($org['address'])) {
            $schema['address'] = $org['address'];
        }

        if (!empty($org['sameAs']) && is_array($org['sameAs'])) {
            $sameAs = array_values(array_filter($org['sameAs'], [GeneratorHelper::class, 'validateUrl']));
            if (!empty($sameAs)) {
                $schema['sameAs'] = GeneratorHelper::sortOutput(GeneratorHelper::removeDuplicates($sameAs));
            }
        }

        if ($this->verified($org['email'] ?? null)) {
            $schema['email'] = $org['email'];
        }

        if ($this->verified($org['telephone'] ?? null)) {
            $schema['telephone'] = $org['telephone'];
        }

        if ($this->verified($org['foundingDate'] ?? null) && strtotime($org['foundingDate']) !== false) {
            $schema['foundingDate'] = date('Y-m-d', strtotime($org['foundingDate']));
        }

        if (!empty($org['areaServed'])) {
            $schema['areaServed'] = $org['areaServed'];
        }

        if (!empty($org['serviceArea'])) {
            $schema['serviceArea'] = $org['serviceArea'];
        }

        if (!empty($org['knowsAbout']) && is_array($org['knowsAbout'])) {
            $schema['knowsAbout'] = GeneratorHelper::filterInvalidEntries($org['knowsAbout']);
        }

        if (!empty($org['brand'])) {
            $schema['brand'] = $org['brand'];
        }

        if (!empty($org['parentOrganization'])) {
            $schema['parentOrganization'] = $org['parentOrganization'];
        }

        return json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Return the value only if it's a verified, non-placeholder string.
     */
    private function verified(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        return GeneratorHelper::isVerifiedValue($value) ? trim($value) : null;
    }

    public function validate(string $content): ValidationResult
    {
        $validator = new OrganizationSchemaValidator();
        return $validator->validate($content);
    }
    
    public function export(string $content): string
    {
        return $content;
    }
}
