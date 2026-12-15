<?php

namespace App\Libraries;

/**
 * Reads the text of public web pages (to train the ai agents).
 *
 * Security (the url comes from the user and the links from the remote site):
 * - only http/https on port 80/443, no user:password in the url
 * - every host is resolved and must be a public ip (no private, loopback, link local, reserved ranges)
 * - curl connects to the checked ip only (CURLOPT_RESOLVE, no proxy), so dns rebinding can't change it
 * - redirects are followed manually and checked again
 * - limited response size, time, pages and content types (html, plain text, xml sitemap)
 * - only pages of the same site are crawled, robots.txt is respected
 */
class Url_crawler {

    const MAX_DEPTH = 3;
    const MAX_PAGES = 50;
    const MAX_REDIRECTS = 3;
    const MAX_RESPONSE_SIZE = 3145728; // 3MB
    const REQUEST_TIMEOUT = 15;
    const TOTAL_TIME_LIMIT = 120; // seconds for the whole crawl
    const MIN_PAGE_TEXT_LENGTH = 50;

    private $user_agent = "Mozilla/5.0 (compatible; RISE-AI-Trainer/1.0)";
    private $robots_rules = array(); // host => rules
    private $start_time = 0;
    private $errors = array();
    private $AI_assistant = null;

    /**
     * crawl pages starting from the url
     * options: depth (0 = only this page), max_pages, same_path (only the pages under the path of the url)
     * a sitemap url (.xml) reads the page urls from the sitemap instead of following the links
     * returns array("pages" => [[url, title, text]], "errors" => [url => reason], "error" => reason of a failed start url)
     */
    function crawl($start_url, $options = array()) {
        $this->start_time = time();
        $this->errors = array();

        $depth = min(max((int) get_array_value($options, "depth"), 0), self::MAX_DEPTH);
        $max_pages = min(max((int) get_array_value($options, "max_pages"), 1), self::MAX_PAGES);
        $same_path = get_array_value($options, "same_path") ? true : false;

        $start_url = $this->normalize_url(trim((string) $start_url));
        $url_error = $start_url ? $this->get_url_error($start_url) : "invalid_url";
        if ($url_error) {
            return array("pages" => array(), "errors" => array(), "error" => $url_error);
        }

        $start_parts = parse_url($start_url);
        $start_host = $this->_get_comparable_host($start_parts["host"]);
        $path_prefix = "";
        if ($same_path) {
            $path = get_array_value($start_parts, "path") ?: "/";
            $path_prefix = substr($path, 0, strrpos($path, "/") + 1); // the folder of the url
        }

        $queue = array(array($start_url, 0));
        $is_sitemap = preg_match('/\.xml$/i', (string) get_array_value($start_parts, "path"));
        if ($is_sitemap) {
            $sitemap_urls = $this->_get_sitemap_urls($start_url, $start_host, $max_pages);
            if (!$sitemap_urls) {
                return array("pages" => array(), "errors" => $this->errors, "error" => get_array_value($this->errors, $start_url) ?: "no_pages_found");
            }

            $queue = array();
            foreach ($sitemap_urls as $sitemap_url) {
                $queue[] = array($sitemap_url, $depth); // don't follow the links of the sitemap pages
            }
        }

        $visited = array();
        $content_hashes = array();
        $pages = array();

        while ($queue && count($pages) < $max_pages && !$this->_is_time_over()) {
            list($url, $level) = array_shift($queue);
            if (isset($visited[$url])) {
                continue;
            }
            $visited[$url] = true;

            if (!$this->_is_allowed_by_robots($url)) {
                $this->errors[$url] = "blocked_by_robots_txt";
                continue;
            }

            $response = $this->fetch($url, array("text/html", "application/xhtml+xml", "text/plain"));
            if (!$response["success"]) {
                $this->errors[$url] = $response["error"];
                continue;
            }

            $final_url = $response["url"]; // after redirects
            $visited[$final_url] = true;
            if ($this->_get_comparable_host(parse_url($final_url, PHP_URL_HOST)) !== $start_host) {
                $this->errors[$url] = "redirected_to_another_site";
                continue;
            }

            if (strpos($response["content_type"], "text/plain") === 0) {
                $page = array("title" => basename((string) parse_url($final_url, PHP_URL_PATH)) ?: $final_url, "text" => trim($response["body"]), "links" => array());
            } else {
                $page = $this->extract_html($response["body"], $final_url);
            }

            $hash = md5($page["text"]);
            if (mb_strlen($page["text"]) >= self::MIN_PAGE_TEXT_LENGTH && !isset($content_hashes[$hash])) {
                $content_hashes[$hash] = true;
                $pages[] = array("url" => $final_url, "title" => $page["title"], "text" => $page["text"]);
            }

            if ($level >= $depth) {
                continue;
            }

            foreach ($page["links"] as $link) {
                $link_parts = parse_url($link);
                if ($this->_get_comparable_host(get_array_value($link_parts, "host")) !== $start_host) {
                    continue; // only the same site
                }

                if ($path_prefix && strpos((string) get_array_value($link_parts, "path"), $path_prefix) !== 0) {
                    continue;
                }

                if (!isset($visited[$link])) {
                    $queue[] = array($link, $level + 1);
                }
            }

            usleep(200000); // be polite to the site
        }

        $error = "";
        if (!$pages) {
            $error = get_array_value($this->errors, $start_url) ?: "no_pages_found";
        }

        return array("pages" => $pages, "errors" => $this->errors, "error" => $error);
    }

    // the error of an url which can't be fetched safely (empty if it's fine)
    function get_url_error($url) {
        $parts = parse_url($url);
        if (!$parts || !isset($parts["scheme"], $parts["host"])) {
            return "invalid_url";
        }

        if (!in_array(strtolower($parts["scheme"]), array("http", "https"))) {
            return "invalid_url";
        }

        if (isset($parts["user"]) || isset($parts["pass"])) {
            return "invalid_url";
        }

        $port = get_array_value($parts, "port");
        if ($port && !in_array((int) $port, array(80, 443))) {
            return "url_port_not_allowed";
        }

        if (!$this->_resolve_public_ip($parts["host"])) {
            return "url_not_public";
        }

        return "";
    }

    /**
     * get an url with all safety checks
     * returns array("success", "url" => final url, "content_type", "body", "error")
     */
    function fetch($url, $allowed_content_types = array("text/html")) {
        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; $redirect++) {
            $url_error = $this->get_url_error($url);
            if ($url_error) {
                return array("success" => false, "error" => $url_error);
            }

            $parts = parse_url($url);
            $host = $parts["host"];
            $scheme = strtolower($parts["scheme"]);
            $port = (int) (get_array_value($parts, "port") ?: ($scheme == "https" ? 443 : 80));
            $ip = $this->_resolve_public_ip($host);
            if (!$ip) {
                return array("success" => false, "error" => "url_not_public");
            }

            $body = "";
            $too_large = false;
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RESOLVE => array($host . ":" . $port . ":" . (strpos($ip, ":") !== false ? "[$ip]" : $ip)), // connect only to the checked ip
                CURLOPT_PROXY => "",
                CURLOPT_NOPROXY => "*",
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT,
                CURLOPT_USERAGENT => $this->user_agent,
                CURLOPT_HTTPHEADER => array("Accept: text/html,application/xhtml+xml,text/plain,application/xml;q=0.9,*/*;q=0.5"),
                CURLOPT_ENCODING => "",
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HEADER => false,
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, &$too_large) {
                    if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE_SIZE) {
                        $too_large = true;
                        return 0; // abort
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                }
            ));

            curl_exec($ch);
            $curl_error = curl_errno($ch) ? curl_error($ch) : "";
            $status_code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $content_type = strtolower((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
            $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);

            if ($too_large) {
                return array("success" => false, "error" => "url_content_too_large");
            }

            if ($curl_error) {
                log_message('error', 'Url_crawler: ' . $url . ' ' . $curl_error);
                return array("success" => false, "error" => "url_could_not_be_reached");
            }

            if ($status_code >= 300 && $status_code < 400 && $location) {
                $url = $this->normalize_url($location, $url);
                if (!$url) {
                    return array("success" => false, "error" => "invalid_url");
                }
                continue;
            }

            if ($status_code != 200) {
                return array("success" => false, "error" => "url_could_not_be_reached");
            }

            $is_allowed_type = false;
            foreach ($allowed_content_types as $allowed_content_type) {
                if (strpos($content_type, $allowed_content_type) === 0) {
                    $is_allowed_type = true;
                }
            }

            if (!$is_allowed_type) {
                return array("success" => false, "error" => "url_content_type_not_supported");
            }

            return array("success" => true, "url" => $url, "content_type" => $content_type, "body" => $this->_to_utf8($body, $content_type), "error" => "");
        }

        return array("success" => false, "error" => "url_too_many_redirects");
    }

    // title, main text and the links of a html page
    function extract_html($html, $page_url) {
        $result = array("title" => "", "text" => "", "links" => array());
        if (!trim($html)) {
            return $result;
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $title_node = $xpath->query("//title")->item(0);
        $result["title"] = $title_node ? trim(preg_replace('/\s+/', ' ', $title_node->textContent)) : "";

        // links (also from the menus, they are removed from the text later)
        $base_url = $page_url;
        $base_node = $xpath->query("//base[@href]")->item(0);
        if ($base_node) {
            $base_url = $this->normalize_url($base_node->getAttribute("href"), $page_url) ?: $page_url;
        }

        $is_nofollow = $xpath->query("//meta[@name='robots' and contains(translate(@content, 'NOFOLW', 'nofolw'), 'nofollow')]")->length > 0;
        if (!$is_nofollow) {
            foreach ($xpath->query("//a[@href]") as $link_node) {
                if (stripos($link_node->getAttribute("rel"), "nofollow") !== false) {
                    continue;
                }

                $link = $this->normalize_url($link_node->getAttribute("href"), $base_url);
                if ($link && !$this->_is_skipped_file_url($link)) {
                    $result["links"][$link] = $link;
                }
            }
        }
        $result["links"] = array_values($result["links"]);

        // remove the parts which aren't the content of the page
        $removable_nodes = $xpath->query("//script|//style|//noscript|//template|//svg|//iframe|//form|//nav|//header|//footer|//aside|//button|//select|//*[@role='navigation']|//*[@aria-hidden='true']");
        foreach (iterator_to_array($removable_nodes) as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        // use the main content if the page has it
        $content_node = null;
        foreach (array("//main", "//*[@role='main']", "//article") as $query) {
            $node = $xpath->query($query)->item(0);
            if ($node && mb_strlen(trim($node->textContent)) >= 200) {
                $content_node = $node;
                break;
            }
        }

        if (!$content_node) {
            $content_node = $xpath->query("//body")->item(0);
        }

        if ($content_node) {
            if (!$this->AI_assistant) {
                $this->AI_assistant = new AI_assistant();
            }
            $result["text"] = $this->AI_assistant->get_plain_text($dom->saveHTML($content_node));
        }

        return $result;
    }

    // absolute url without the fragment (empty if it can't be crawled)
    function normalize_url($url, $base_url = "") {
        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, "UTF-8"));
        if ($url === "" || preg_match('/^(#|mailto:|tel:|javascript:|data:|ftp:|file:)/i', $url)) {
            return "";
        }

        if ($base_url && !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            $url = $this->_resolve_relative_url($url, $base_url);
        }

        $parts = parse_url($url);
        if (!$parts || !isset($parts["scheme"], $parts["host"]) || !in_array(strtolower($parts["scheme"]), array("http", "https"))) {
            return "";
        }

        $scheme = strtolower($parts["scheme"]);
        $host = strtolower($parts["host"]);
        if (function_exists("idn_to_ascii") && preg_match('/[^\x20-\x7e]/', $host)) {
            $host = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $host;
        }

        $port = get_array_value($parts, "port");
        if (($scheme == "http" && $port == 80) || ($scheme == "https" && $port == 443)) {
            $port = "";
        }

        $user_info = "";
        if (isset($parts["user"])) {
            $user_info = $parts["user"] . (isset($parts["pass"]) ? ":" . $parts["pass"] : "") . "@"; // kept, so the url is rejected
        }

        return $scheme . "://" . $user_info . $host . ($port ? ":" . $port : "")
            . (get_array_value($parts, "path") ?: "/")
            . (isset($parts["query"]) && $parts["query"] !== "" ? "?" . $parts["query"] : "");
    }

    private function _resolve_relative_url($url, $base_url) {
        $base = parse_url($base_url);
        $origin = $base["scheme"] . "://" . $base["host"] . (isset($base["port"]) ? ":" . $base["port"] : "");

        if (strpos($url, "//") === 0) {
            return $base["scheme"] . ":" . $url;
        }

        if (strpos($url, "?") === 0) {
            return $origin . (get_array_value($base, "path") ?: "/") . $url;
        }

        if (strpos($url, "/") === 0) {
            $path = $url;
        } else {
            $base_path = get_array_value($base, "path") ?: "/";
            $path = substr($base_path, 0, strrpos($base_path, "/") + 1) . $url;
        }

        // remove the dot segments
        $query = "";
        if (strpos($path, "?") !== false) {
            list($path, $query) = explode("?", $path, 2);
            $query = "?" . $query;
        }

        $segments = array();
        foreach (explode("/", $path) as $segment) {
            if ($segment == "..") {
                array_pop($segments);
            } else if ($segment != ".") {
                $segments[] = $segment;
            }
        }

        $path = implode("/", $segments);
        if (strpos($path, "/") !== 0) {
            $path = "/" . $path;
        }

        return $origin . $path . $query;
    }

    // a public ip of the host, or false
    private function _resolve_public_ip($host) {
        $host = trim(strtolower((string) $host), "[]");
        if ($host === "" || $host === "localhost" || preg_match('/\.(localhost|local|internal|localdomain)$/', $host)) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = array($host);
        } else {
            $ips = array();
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            foreach ($records ?: array() as $record) {
                if (isset($record["ip"])) {
                    $ips[] = $record["ip"];
                } else if (isset($record["ipv6"])) {
                    $ips[] = $record["ipv6"];
                }
            }

            if (!$ips) {
                $ips = @gethostbynamel($host) ?: array(); // also resolves numeric hosts like 2130706433
            }
        }

        if (!$ips) {
            return false;
        }

        // every ip of the host must be public, otherwise a site can point a second record to the local network
        foreach ($ips as $ip) {
            if (!$this->_is_public_ip($ip)) {
                return false;
            }
        }

        return $ips[0];
    }

    private function _is_public_ip($ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        $ipv4 = $ip;
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $packed = inet_pton($ip);

            // ipv4 mapped (::ffff:a.b.c.d), ipv4 compatible, nat64 (64:ff9b::/96) and 6to4 (2002::/16) addresses carry an ipv4
            if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff" || substr($packed, 0, 12) === str_repeat("\0", 12) || substr($packed, 0, 12) === "\x00\x64\xff\x9b" . str_repeat("\0", 8)) {
                $ipv4 = inet_ntop(substr($packed, 12));
            } else if (substr($packed, 0, 2) === "\x20\x02") {
                $ipv4 = inet_ntop(substr($packed, 2, 4));
            } else {
                // unique local (fc00::/7), link local (fe80::/10), site local (fec0::/10), multicast, documentation
                $first_byte = ord($packed[0]);
                $second_byte = ord($packed[1]);
                if (($first_byte & 0xfe) == 0xfc || $first_byte == 0xff || ($first_byte == 0xfe && ($second_byte & 0xc0) >= 0x80) || substr($packed, 0, 4) === "\x20\x01\x0d\xb8") {
                    return false;
                }
                return true;
            }

            if (!filter_var($ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        // ranges not covered by the php filters: carrier grade nat, benchmark, ietf, test nets, multicast
        $long = ip2long($ipv4);
        $blocked_ranges = array("0.0.0.0/8", "100.64.0.0/10", "192.0.0.0/24", "192.0.2.0/24", "198.18.0.0/15", "198.51.100.0/24", "203.0.113.0/24", "224.0.0.0/3");
        foreach ($blocked_ranges as $range) {
            list($subnet, $bits) = explode("/", $range);
            $mask = -1 << (32 - (int) $bits);
            if (($long & $mask) == (ip2long($subnet) & $mask)) {
                return false;
            }
        }

        return true;
    }

    // www.example.com and example.com are the same site
    private function _get_comparable_host($host) {
        return preg_replace('/^www\./', '', strtolower((string) $host));
    }

    private function _is_skipped_file_url($url) {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        return (bool) preg_match('/\.(pdf|docx?|xlsx?|pptx?|zip|rar|gz|tar|7z|jpe?g|png|gif|webp|svg|ico|bmp|tiff?|mp3|mp4|m4a|wav|avi|mov|webm|css|js|json|xml|rss|woff2?|ttf|eot|exe|dmg|apk)$/', $path);
    }

    private function _is_time_over() {
        return (time() - $this->start_time) > self::TOTAL_TIME_LIMIT;
    }

    private function _to_utf8($body, $content_type) {
        $charset = "";
        if (preg_match('/charset=["\']?([a-z0-9_-]+)/i', $content_type, $matches)) {
            $charset = $matches[1];
        } else if (preg_match('/<meta[^>]+charset=["\']?([a-z0-9_-]+)/i', substr($body, 0, 4096), $matches)) {
            $charset = $matches[1];
        }

        $charset = strtoupper($charset);
        if ($charset && $charset != "UTF-8" && in_array($charset, array_map("strtoupper", mb_list_encodings()))) {
            $body = mb_convert_encoding($body, "UTF-8", $charset);
        }

        return mb_check_encoding($body, "UTF-8") ? $body : mb_convert_encoding($body, "UTF-8", "UTF-8");
    }

    private function _is_allowed_by_robots($url) {
        $parts = parse_url($url);
        $origin = strtolower($parts["scheme"]) . "://" . $parts["host"] . (isset($parts["port"]) ? ":" . $parts["port"] : "");

        if (!isset($this->robots_rules[$origin])) {
            $this->robots_rules[$origin] = array();
            $response = $this->fetch($origin . "/robots.txt", array("text/plain"));
            if ($response["success"]) {
                $this->robots_rules[$origin] = $this->_parse_robots_txt($response["body"]);
            }
        }

        $path = (get_array_value($parts, "path") ?: "/") . (isset($parts["query"]) ? "?" . $parts["query"] : "");
        $matched_length = -1;
        $is_allowed = true;
        foreach ($this->robots_rules[$origin] as $rule) {
            $pattern = '/^' . str_replace(array('\*', '\$'), array('.*', '$'), preg_quote($rule["path"], '/')) . '/';
            if (preg_match($pattern, $path) && strlen($rule["path"]) > $matched_length) {
                $matched_length = strlen($rule["path"]); // the longest rule wins
                $is_allowed = $rule["allow"];
            }
        }

        return $is_allowed;
    }

    // allow/disallow rules for our user agent (or *)
    private function _parse_robots_txt($content) {
        $groups = array(); // user agent => rules
        $current_agents = array();
        $last_was_agent = false;

        foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if (!$line || strpos($line, ":") === false) {
                continue;
            }

            list($key, $value) = array_map("trim", explode(":", $line, 2));
            $key = strtolower($key);

            if ($key == "user-agent") {
                if (!$last_was_agent) {
                    $current_agents = array();
                }
                $current_agents[] = strtolower($value);
                $last_was_agent = true;
                continue;
            }

            $last_was_agent = false;
            if (($key == "allow" || $key == "disallow") && $current_agents) {
                foreach ($current_agents as $agent) {
                    if ($value !== "") {
                        $groups[$agent][] = array("path" => $value, "allow" => $key == "allow");
                    } else if (!isset($groups[$agent])) {
                        $groups[$agent] = array(); // empty disallow = everything allowed
                    }
                }
            }
        }

        foreach ($groups as $agent => $rules) {
            if ($agent !== "*" && strpos("rise-ai-trainer", $agent) !== false) {
                return $rules;
            }
        }

        return get_array_value($groups, "*") ?: array();
    }

    private function _get_sitemap_urls($sitemap_url, $start_host, $max_pages, $level = 0) {
        $response = $this->fetch($sitemap_url, array("application/xml", "text/xml", "text/plain"));
        if (!$response["success"]) {
            $this->errors[$sitemap_url] = $response["error"];
            return array();
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response["body"], "SimpleXMLElement", LIBXML_NONET);
        libxml_clear_errors();
        if (!$xml) {
            $this->errors[$sitemap_url] = "invalid_sitemap";
            return array();
        }

        $urls = array();
        $xml->registerXPathNamespace("s", "http://www.sitemaps.org/schemas/sitemap/0.9");
        $is_index = strtolower($xml->getName()) == "sitemapindex";
        $locs = $xml->xpath($is_index ? "//s:sitemap/s:loc" : "//s:url/s:loc") ?: $xml->xpath($is_index ? "//sitemap/loc" : "//url/loc");

        foreach ($locs ?: array() as $loc) {
            if (count($urls) >= $max_pages) {
                break;
            }

            $url = $this->normalize_url((string) $loc);
            if (!$url || $this->_get_comparable_host(parse_url($url, PHP_URL_HOST)) !== $start_host) {
                continue;
            }

            if ($is_index) {
                if ($level < 1) { // only one level of nested sitemaps
                    $urls = array_merge($urls, $this->_get_sitemap_urls($url, $start_host, $max_pages - count($urls), $level + 1));
                }
            } else if (!$this->_is_skipped_file_url($url)) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }
}
