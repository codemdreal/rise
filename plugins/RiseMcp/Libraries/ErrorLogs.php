<?php

namespace RiseMcp\Libraries;

/**
 * Read-only access to RISE error logs (writable/logs) for MCP.
 *
 * Strictly confined to the log directory: basename-only .log filenames,
 * realpath containment check, capped tail output, and secret redaction
 * before anything leaves the server. Framework-free for unit tests.
 */
class ErrorLogs {

    const MAX_LINES = 500;
    const MAX_BYTES = 65536;        // 64 KB of output
    const READ_WINDOW = 1048576;    // scan at most the last 1 MB

    private $dir;

    public function __construct($dir = null) {
        if ($dir) {
            $this->dir = $dir;
        } elseif (defined('WRITEPATH')) {
            $this->dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'logs';
        } else {
            $this->dir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable'
                . DIRECTORY_SEPARATOR . 'logs';
        }
    }

    public function listFiles() {
        $files = array();
        if (is_dir($this->dir)) {
            foreach (scandir($this->dir) as $name) {
                if (!self::isLogFilename($name)) {
                    continue;
                }
                $path = $this->dir . DIRECTORY_SEPARATOR . $name;
                if (!is_file($path)) {
                    continue;
                }
                $files[] = array(
                    'file' => $name,
                    'size_bytes' => filesize($path),
                    'modified' => date('Y-m-d H:i:s', filemtime($path)),
                );
            }
        }
        usort($files, function ($a, $b) {
            return strcmp($b['modified'], $a['modified']);
        });
        return array('log_directory' => 'writable/logs', 'files' => $files);
    }

    /**
     * Tail a log file. $file may be omitted = most recently modified.
     * Returns redacted text, capped at MAX_LINES / MAX_BYTES.
     */
    public function read($file = null, $lines = 200, $search = null) {
        $lines = max(1, min(self::MAX_LINES, (int) $lines));
        if ($file === null || $file === '') {
            $list = $this->listFiles();
            if (!$list['files']) {
                throw new \RuntimeException('No log files found in writable/logs');
            }
            $file = $list['files'][0]['file'];
        }
        $path = $this->resolve($file);

        $size = filesize($path);
        $window = min($size, self::READ_WINDOW);
        $handle = fopen($path, 'rb');
        if (!$handle) {
            throw new \RuntimeException('Cannot open log file: ' . $file);
        }
        if ($window < $size) {
            fseek($handle, $size - $window);
        }
        $raw = stream_get_contents($handle);
        fclose($handle);
        if ($raw === false) {
            $raw = '';
        }
        // Drop a partial first line when we started mid-file.
        if ($window < $size) {
            $pos = strpos($raw, "\n");
            $raw = $pos === false ? '' : substr($raw, $pos + 1);
        }

        $all = preg_split('/\r\n|\r|\n/', $raw);
        if ($search !== null && $search !== '') {
            $needle = (string) $search;
            $all = array_values(array_filter($all, function ($line) use ($needle) {
                return stripos($line, $needle) !== false;
            }));
        }
        $tail = array_slice($all, -$lines);
        $text = self::redact(implode("\n", $tail));
        if (strlen($text) > self::MAX_BYTES) {
            $text = substr($text, -self::MAX_BYTES);
            $pos = strpos($text, "\n");
            if ($pos !== false) {
                $text = substr($text, $pos + 1);
            }
        }
        return array(
            'file' => basename($path),
            'size_bytes' => $size,
            'lines_returned' => $text === '' ? 0 : substr_count($text, "\n") + 1,
            'search' => $search ?: null,
            'content' => $text,
        );
    }

    /** Basename-only .log names; no separators, no traversal. */
    public static function isLogFilename($name) {
        return is_string($name)
            && basename($name) === $name
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.log$/', $name) === 1
            && strpos($name, '..') === false;
    }

    private function resolve($file) {
        if (!self::isLogFilename($file)) {
            throw new \InvalidArgumentException(
                'Invalid log file name (basename of a .log file only): ' . $file);
        }
        $realDir = realpath($this->dir);
        $realPath = realpath($this->dir . DIRECTORY_SEPARATOR . $file);
        if (!$realDir || !$realPath || !is_file($realPath)
            || strpos($realPath, $realDir . DIRECTORY_SEPARATOR) !== 0) {
            throw new \RuntimeException('Log file not found: ' . $file);
        }
        return $realPath;
    }

    /** Redact credentials/secrets that may appear in log lines. */
    public static function redact($text) {
        $patterns = array(
            // key = value / key: value / 'key' => 'value'
            '/((?:pass(?:word|wd)?|pwd|token|secret|api[_-]?key|access[_-]?key|'
                . 'client[_-]?secret|access[_-]?token|refresh[_-]?token|authorization|'
                . 'db[_-]?password|database[_-]?password)["\']?\s*(?:=>|:|=)\s*["\']?)'
                . '[^\s"\',;\]]+/i' => '$1[redacted]',
            '/\bBearer\s+[A-Za-z0-9._~+\/-]+/i' => 'Bearer [redacted]',
            '/\brise_(?:mcp|code|refresh|secret|client)_[A-Za-z0-9]+/' => '[redacted]',
            '#\b(mysql|postgres|mongodb|redis)://[^\s/@]+:[^\s/@]+@#i' => '$1://[redacted]@',
            '/\bAKIA[0-9A-Z]{16}\b/' => '[redacted]',
            '/\bsk-[A-Za-z0-9_-]{16,}\b/' => '[redacted]',
        );
        foreach ($patterns as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }
        return $text;
    }
}
