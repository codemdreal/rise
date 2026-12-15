<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

/**
 * RISE override of CI4's render_backtrace(): used for every logged trace
 * (exceptions + deprecations). Never writes argument values to the log
 * (e.g. raw emails, push payloads, tokens) – only their types/sizes.
 */
if (!function_exists('render_backtrace')) {

    function render_backtrace(array $backtrace): string {
        $backtraces = [];

        foreach ($backtrace as $index => $trace) {
            $frame = $trace + ['file' => '[internal function]', 'line' => 0, 'class' => '', 'type' => '', 'args' => []];

            if ($frame['file'] !== '[internal function]') {
                $frame['file'] = sprintf('%s(%s)', $frame['file'], $frame['line']);
            }

            $idx = str_pad((string) ($index + 1), 2, ' ', STR_PAD_LEFT);

            $args = implode(', ', array_map(static fn ($value): string => match (true) {
                is_object($value) => sprintf('Object(%s)', $value::class),
                is_array($value) => $value !== [] ? '[...]' : '[]',
                $value === null => 'null',
                is_resource($value) => sprintf('resource (%s)', get_resource_type($value)),
                is_string($value) => sprintf('string(%d)', strlen($value)),
                default => var_export($value, true), // int, float, bool
            }, $frame['args']));

            $backtraces[] = sprintf(
                '%s %s: %s%s%s(%s)',
                $idx,
                clean_path($frame['file']),
                $frame['class'],
                $frame['type'],
                $frame['function'],
                $args
            );
        }

        return implode("\n", $backtraces);
    }
}
