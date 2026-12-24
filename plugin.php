<?php
/*
dj_plugin_name: Djebel External Links
dj_plugin_uri: https://djebel.com/plugins/djebel-external-links
dj_description: Adds rel="nofollow noopener" and target="_blank" to outgoing (external) links so they open in a new tab and are not followed.
dj_version: 1.0.0
dj_load_priority: 20
dj_tags: links, external links, outgoing links, nofollow, seo
dj_stable_version: 1.0.0
dj_min_php_ver: 7.4
dj_min_dj_app_ver: 1.0.0
dj_tested_with_dj_app_ver: 1.0.0
dj_author_name: Svetoslav Marinov (Slavi)
dj_company_name: Orbisius
dj_author_uri: https://orbisius.com
dj_text_domain: djebel-external-links
dj_license: gpl2
*/

$obj = Djebel_Plugin_External_Links::getInstance();
Dj_App_Hooks::addAction('app.core.init', [$obj, 'init']);

class Djebel_Plugin_External_Links
{
    private $plugin_id = 'djebel-external-links';
    private $site_host = '';

    public static function getInstance()
    {
        static $instance = null;

        if (is_null($instance)) {
            $instance = new self();
        }

        return $instance;
    }

    public function init()
    {
        // Run late (priority 100) so URLs are already final after magic-var / asset link correction
        Dj_App_Hooks::addFilter('app.page.full_content', [$this, 'processContent'], 100);
    }

    /**
     * Rewrites outgoing links in the full page HTML
     * @param string $buff
     * @return string
     */
    public function processContent($buff)
    {
        if (empty($buff)) {
            return $buff;
        }

        // Config gate before any buffer work — a disabled plugin does nothing.
        $options_obj = Dj_App_Options::getInstance();
        $is_disabled = $options_obj->isDisabled('plugins.djebel-external-links.enabled');

        if ($is_disabled) {
            return $buff;
        }

        $site_host = $this->getSiteHost();

        if (empty($site_host)) {
            return $buff;
        }

        // Most expensive guard LAST: a full-buffer scan, only once we know we'd act.
        if (strpos($buff, 'http') === false) {
            return $buff;
        }

        // Match each <a …> open tag linking to an absolute http(s) URL and capture that URL
        // (group 1). The href may be single/double-quoted or unquoted, anywhere among the attrs.
        $buff = preg_replace_callback('#<a\s[^>]*?href\s*=[\s"\']*(https?://[^"\'>\s]+)[^>]*>#si', [$this, 'processLink'], $buff);

        return $buff;
    }

    /**
     * Adds rel + target attributes to a single external <a> open tag
     * @param array $matches
     * @return string
     */
    public function processLink($matches)
    {
        $tag = $matches[0];
        $href = $matches[1];

        if (!$this->isExternal($href)) {
            return $tag;
        }

        $ctx = [
            'href' => $href,
        ];

        $process = Dj_App_Hooks::applyFilter('app.plugin.external_links.process_link', true, $ctx);

        if (empty($process)) {
            return $tag;
        }

        $tag = $this->applyAttributes($tag);

        return $tag;
    }

    /**
     * Adds the rel / target attributes and the processed-marker class to the tag
     * @param string $tag
     * @return string
     */
    public function applyAttributes($tag)
    {
        $options_obj = Dj_App_Options::getInstance();
        $rel = $options_obj->get('plugins.djebel-external-links.rel', 'nofollow noopener');
        $target = $options_obj->get('plugins.djebel-external-links.target', '_blank');

        $extra_attribs = '';

        // Respect an existing rel: only append nofollow when it's missing
        if (stripos($tag, ' rel=') === false) {
            $extra_attribs .= ' rel="' . $rel . '"';
        } elseif (stripos($tag, 'nofollow') === false) {
            $tag = preg_replace('#(rel\s*=\s*[\'"])([^\'"]*)([\'"])#i', '$1$2 nofollow$3', $tag);
        }

        if (!empty($target) && stripos($tag, ' target=') === false) {
            $extra_attribs .= ' target="' . $target . '"';
        }

        // Stamp a marker class so processed external links are identifiable in CSS / QA.
        // Merge into an existing class attr, or add one when the tag has none.
        $marker_class = 'djebel-plugin-external-links-link';

        if (stripos($tag, ' class=') === false) {
            $extra_attribs .= ' class="' . $marker_class . '"';
        } elseif (stripos($tag, $marker_class) === false) {
            // `class="…"` / `class='…'` — capture the quote + value + close quote, append our marker inside
            $tag = preg_replace('#(class\s*=\s*[\'"])([^\'"]*)([\'"])#i', '$1$2 ' . $marker_class . '$3', $tag);
        }

        if (empty($extra_attribs)) {
            return $tag;
        }

        $tag = rtrim($tag);
        $tag = substr($tag, 0, -1);
        $tag = $tag . $extra_attribs . '>';

        return $tag;
    }

    /**
     * Whether the href points to a different host than the current site
     * @param string $href
     * @return bool
     */
    public function isExternal($href)
    {
        $href_lc = strtolower($href);
        $host = parse_url($href_lc, PHP_URL_HOST);

        if (empty($host)) {
            return false;
        }

        $host = preg_replace('#^www\.#', '', $host);
        $is_external = $host != $this->site_host;

        return $is_external;
    }

    /**
     * Current site host (from SERVER_NAME) without port or www prefix (cached)
     * @return string
     */
    public function getSiteHost()
    {
        if (!empty($this->site_host)) {
            return $this->site_host;
        }

        $req_obj = Dj_App_Request::getInstance();
        $host = $req_obj->getHost();

        if (empty($host)) {
            return '';
        }

        $host = strtolower($host);

        // Drop a port if the host header carried one
        $port_pos = strpos($host, ':');

        if ($port_pos !== false) {
            $host = substr($host, 0, $port_pos);
        }

        $host = preg_replace('#^www\.#', '', $host);
        $this->site_host = $host;

        return $this->site_host;
    }
}
