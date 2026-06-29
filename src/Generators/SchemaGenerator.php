<?php
declare(strict_types=1);

namespace OptimAI\Generators;

/**
 * Generates JSON-LD schema markup.
 */
class SchemaGenerator
{
    public function generateWebsiteSchema(string $name, string $url): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => $name,
            'url'      => $url,
        ];
        return json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function generateOrganizationSchema(string $name, string $url, ?string $logo = null): string
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $name,
            'url'      => $url,
        ];
        if ($logo) {
            $schema['logo'] = $logo;
        }
        return json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
