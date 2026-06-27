<?php
declare(strict_types=1);

namespace Analyzers;

use Analyzers\Interfaces\AnalyzerInterface;

class SecurityAnalyzer implements AnalyzerInterface
{
    /**
     * Run all 8 security header checks.
     *
     * @param mixed ...$args [$headers]
     * @return array
     */
    public function analyze(...$args): array
    {
        [$headers] = $args;

        return [
            $this->checkHSTS($headers),
            $this->checkCSP($headers),
            $this->checkXFrame($headers),
            $this->checkXCTO($headers),
            $this->checkReferrer($headers),
            $this->checkPermissions($headers),
            $this->checkServerHidden($headers),
            $this->checkXPoweredBy($headers),
        ];
    }

    private function makeSeverity(int $deduction): string
    {
        if ($deduction >= 8) return 'critical';
        if ($deduction >= 5) return 'high';
        if ($deduction >= 3) return 'medium';
        return 'low';
    }

    private function checkHSTS(array $headers): array
    {
        $maxDed = 15;
        $warnDed = 8;
        $key = 'strict-transport-security';

        if (!isset($headers[$key]) || empty($headers[$key])) {
            return [
                'id' => 'hsts', 'name' => 'Strict-Transport-Security', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
                'deduction' => $maxDed, 'detail' => 'HSTS header not set — add Strict-Transport-Security header',
            ];
        }

        $value = $headers[$key];
        if (preg_match('/max-age=(\d+)/i', $value, $m)) {
            $maxAge = (int) $m[1];
            if ($maxAge >= 2592000) {
                return [
                    'id' => 'hsts', 'name' => 'Strict-Transport-Security', 'category' => 'Security',
                    'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                    'deduction' => 0, 'detail' => "HSTS enabled with max-age=$maxAge (≥30 days)",
                ];
            }
            return [
                'id' => 'hsts', 'name' => 'Strict-Transport-Security', 'category' => 'Security',
                'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
                'deduction' => $warnDed, 'detail' => "HSTS set but max-age=$maxAge is less than 30 days (2592000)",
            ];
        }

        return [
            'id' => 'hsts', 'name' => 'Strict-Transport-Security', 'category' => 'Security',
            'severity' => $this->makeSeverity($warnDed), 'status' => 'warning',
            'deduction' => $warnDed, 'detail' => "HSTS header present but max-age not found: $value",
        ];
    }

    private function checkCSP(array $headers): array
    {
        $maxDed = 15;
        if (isset($headers['content-security-policy']) && !empty($headers['content-security-policy'])) {
            return [
                'id' => 'csp', 'name' => 'Content-Security-Policy', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'CSP header is set',
            ];
        }
        return [
            'id' => 'csp', 'name' => 'Content-Security-Policy', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No Content-Security-Policy header — protects against XSS and injection',
        ];
    }

    private function checkXFrame(array $headers): array
    {
        $maxDed = 10;
        if (isset($headers['x-frame-options'])) {
            $value = strtoupper(trim($headers['x-frame-options']));
            if ($value === 'DENY' || $value === 'SAMEORIGIN') {
                return [
                    'id' => 'xframe', 'name' => 'X-Frame-Options', 'category' => 'Security',
                    'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                    'deduction' => 0, 'detail' => "X-Frame-Options set to $value",
                ];
            }
        }
        return [
            'id' => 'xframe', 'name' => 'X-Frame-Options', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'X-Frame-Options not set to DENY or SAMEORIGIN — protects against clickjacking',
        ];
    }

    private function checkXCTO(array $headers): array
    {
        $maxDed = 10;
        if (isset($headers['x-content-type-options']) && strtolower(trim($headers['x-content-type-options'])) === 'nosniff') {
            return [
                'id' => 'xcto', 'name' => 'X-Content-Type-Options', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'X-Content-Type-Options set to nosniff',
            ];
        }
        return [
            'id' => 'xcto', 'name' => 'X-Content-Type-Options', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'X-Content-Type-Options not set to nosniff — prevents MIME type sniffing',
        ];
    }

    private function checkReferrer(array $headers): array
    {
        $maxDed = 8;
        if (isset($headers['referrer-policy']) && !empty($headers['referrer-policy'])) {
            return [
                'id' => 'referrer', 'name' => 'Referrer-Policy', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Referrer-Policy set: ' . $headers['referrer-policy'],
            ];
        }
        return [
            'id' => 'referrer', 'name' => 'Referrer-Policy', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No Referrer-Policy header — controls what info is sent in Referer header',
        ];
    }

    private function checkPermissions(array $headers): array
    {
        $maxDed = 5;
        if (isset($headers['permissions-policy']) && !empty($headers['permissions-policy'])) {
            return [
                'id' => 'permissions', 'name' => 'Permissions-Policy', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Permissions-Policy header is set',
            ];
        }
        return [
            'id' => 'permissions', 'name' => 'Permissions-Policy', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'No Permissions-Policy header — controls browser feature access',
        ];
    }

    private function checkServerHidden(array $headers): array
    {
        $maxDed = 5;
        if (!isset($headers['server']) || empty($headers['server'])) {
            return [
                'id' => 'server_hidden', 'name' => 'Server Version Hidden', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'Server header is not exposed',
            ];
        }
        if (preg_match('/\d/', $headers['server'])) {
            return [
                'id' => 'server_hidden', 'name' => 'Server Version Hidden', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
                'deduction' => $maxDed, 'detail' => 'Server header exposes version info: ' . $headers['server'],
            ];
        }
        return [
            'id' => 'server_hidden', 'name' => 'Server Version Hidden', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
            'deduction' => 0, 'detail' => 'Server header present but no version number exposed: ' . $headers['server'],
        ];
    }

    private function checkXPoweredBy(array $headers): array
    {
        $maxDed = 5;
        if (!isset($headers['x-powered-by']) || empty($headers['x-powered-by'])) {
            return [
                'id' => 'xpoweredby', 'name' => 'X-Powered-By Hidden', 'category' => 'Security',
                'severity' => $this->makeSeverity($maxDed), 'status' => 'pass',
                'deduction' => 0, 'detail' => 'X-Powered-By header is not exposed',
            ];
        }
        return [
            'id' => 'xpoweredby', 'name' => 'X-Powered-By Hidden', 'category' => 'Security',
            'severity' => $this->makeSeverity($maxDed), 'status' => 'fail',
            'deduction' => $maxDed, 'detail' => 'X-Powered-By exposes: ' . $headers['x-powered-by'] . ' — remove this header',
        ];
    }
}
