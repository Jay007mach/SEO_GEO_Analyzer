<?php
/*
--------------------------------------------------
URLManager Class (Fixed)

Purpose:
Responsible for validating, cleaning,
normalizing and filtering URLs before crawling.

Fixes:
- Bug 2: makeAbsolute() now properly resolves
  relative paths like ../about and ./contact
--------------------------------------------------
*/

class URLManager
{

    /*
    ------------------------------------
    Main Function
    Processes all extracted links
    ------------------------------------
    */

    public function processLinks($baseURL, $links)
    {

        $cleanLinks = [];

        foreach ($links as $link) {

            if (!$this->isValid($link)) {
                continue;
            }

            $absolute = $this->makeAbsolute($baseURL, $link);

            if (!$this->isInternal($baseURL, $absolute)) {
                continue;
            }

            $absolute = $this->normalize($absolute);

            $cleanLinks[] = $absolute;

        }

        return array_values(array_unique($cleanLinks));

    }


    /*
    ------------------------------------
    Check if URL should be crawled
    ------------------------------------
    */

    private function isValid($url)
    {

        $url = trim($url);

        if ($url == "")
            return false;

        if ($url == "#")
            return false;

        if (str_starts_with($url, "#"))
            return false;

        if (str_starts_with($url, "javascript:"))
            return false;

        if (str_starts_with($url, "mailto:"))
            return false;

        if (str_starts_with($url, "tel:"))
            return false;

        return true;

    }


    /*
    ------------------------------------
    Convert Relative URL to Absolute URL
    FIX: properly resolve relative paths
    like ../about and ./contact
    ------------------------------------
    */

    private function makeAbsolute($baseURL, $url)
    {

        // Already absolute
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        $base = parse_url($baseURL);

        $scheme = $base["scheme"];

        $host = $base["host"];

        // Protocol-relative
        if (strpos($url, '//') === 0) {
            return $scheme . ':' . $url;
        }

        // Root-relative URL
        if (str_starts_with($url, "/")) {
            return $scheme . "://" . $host . $url;
        }

        // Relative URL — FIX: use dirname of base path properly
        $basePath = isset($base["path"]) ? dirname($base["path"]) : "/";
        if ($basePath === '\\' || $basePath === '.') {
            $basePath = '/';
        }

        $resolved = $basePath . "/" . $url;

        // Resolve ../ and ./ segments
        $resolved = $this->resolveRelativePath($resolved);

        return $scheme . "://" . $host . $resolved;

    }

    /**
     * Resolve ../ and ./ path segments in a URL path.
     */
    private function resolveRelativePath($path)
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


    /*
    ------------------------------------
    Check if URL belongs to same domain
    ------------------------------------
    */

    private function isInternal($baseURL, $url)
    {

        $baseHost = parse_url($baseURL, PHP_URL_HOST);

        $urlHost = parse_url($url, PHP_URL_HOST);

        return strtolower($baseHost) == strtolower($urlHost);

    }


    /*
    ------------------------------------
    Normalize URL
    Remove: #fragment, trailing /
    ------------------------------------
    */

    private function normalize($url)
    {

        $url = strtok($url, "#");

        return rtrim($url, "/");

    }

}
