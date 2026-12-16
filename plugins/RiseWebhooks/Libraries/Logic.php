<?php

namespace RiseWebhooks\Libraries;

/**
 * Pure, DB-free logic for the Rise Webhooks plugin: event catalogue,
 * table -> event derivation, HMAC signing, retry schedule and incoming
 * payload field mapping. Kept separate so it is unit-testable standalone
 * (tests/run_tests.php) without booting CodeIgniter.
 */
class Logic {

    /** CRM table (without prefix) => event entity name. */
    public static function entityForTable($table) {
        $map = array(
            'projects' => 'project',
            'tasks' => 'task',
            'clients' => 'client', // leads are clients.is_lead=1; refined below
            'invoices' => 'invoice',
            'tickets' => 'ticket',
            'invoice_payments' => 'payment',
        );
        return isset($map[$table]) ? $map[$table] : null;
    }

    /** All subscribable outgoing events. */
    public static function events() {
        $events = array();
        foreach (array('project', 'task', 'client', 'lead', 'invoice', 'ticket') as $entity) {
            foreach (array('created', 'updated', 'deleted', 'status_changed') as $verb) {
                $events[] = $entity . '.' . $verb;
            }
        }
        $events[] = 'payment.received';
        $events[] = 'webhook.test';
        return $events;
    }

    /**
     * Derive event names from a Crud_model hook payload.
     * $kind: insert|update|delete. Returns array of event strings
     * (an update touching status also yields *.status_changed).
     */
    public static function eventsForHook($kind, $table, array $data) {
        $entity = self::entityForTable($table);
        if (!$entity) {
            return array();
        }
        if ($entity === 'client' && !empty($data['is_lead'])) {
            $entity = 'lead';
        }
        if ($entity === 'payment') {
            return $kind === 'insert' ? array('payment.received') : array();
        }
        $verb = $kind === 'insert' ? 'created' : ($kind === 'delete' ? 'deleted' : 'updated');
        $events = array($entity . '.' . $verb);
        if ($kind === 'update' && (array_key_exists('status', $data) || array_key_exists('status_id', $data))) {
            $events[] = $entity . '.status_changed';
        }
        return $events;
    }

    /** Strip secrets/internal fields before a row leaves the CRM. */
    public static function cleanData(array $data) {
        foreach (array('password', 'stripe_customer_id', 'stripe_card_ending_digit', 'activity_log_id') as $k) {
            unset($data[$k]);
        }
        return $data;
    }

    public static function payload($event, $id, array $data) {
        return array(
            'event' => $event,
            'id' => $id !== null ? (int) $id : null,
            'data' => self::cleanData($data),
            'occurred_at' => date('c'),
            'source' => 'rise-crm',
        );
    }

    public static function sign($secret, $body) {
        return 'sha256=' . hash_hmac('sha256', $body, (string) $secret);
    }

    public static function verify($secret, $body, $signature) {
        return is_string($signature) && hash_equals(self::sign($secret, $body), $signature);
    }

    /** Seconds to wait before retry attempt N (1-based, after first failure). */
    public static function retryDelay($attempt) {
        $delays = array(60, 300, 1800, 7200, 43200); // 1m 5m 30m 2h 12h
        return isset($delays[$attempt - 1]) ? $delays[$attempt - 1] : null; // null = give up
    }

    public static function maxAttempts() {
        return 6; // initial try + 5 retries
    }

    /** Read a dot-path ("contact.email") out of a decoded payload. */
    public static function dig(array $payload, $path) {
        $cur = $payload;
        foreach (explode('.', (string) $path) as $part) {
            if (!is_array($cur) || !array_key_exists($part, $cur)) {
                return null;
            }
            $cur = $cur[$part];
        }
        return is_scalar($cur) ? $cur : null;
    }

    /**
     * Apply a mapping {target_field: payload.path} to a payload.
     * With an empty mapping, fall back to same-name fields plus a few
     * common aliases (name -> company_name/title).
     */
    public static function mapPayload(array $payload, array $mapping, array $allowedFields) {
        $out = array();
        if ($mapping) {
            foreach ($mapping as $target => $path) {
                if (!in_array($target, $allowedFields, true)) {
                    continue;
                }
                $value = self::dig($payload, $path);
                if ($value !== null && $value !== '') {
                    $out[$target] = is_string($value) ? trim($value) : $value;
                }
            }
            return $out;
        }
        foreach ($allowedFields as $field) {
            $value = self::dig($payload, $field);
            if ($value !== null && $value !== '') {
                $out[$field] = is_string($value) ? trim($value) : $value;
            }
        }
        if (empty($out['company_name']) && in_array('company_name', $allowedFields, true)) {
            $name = self::dig($payload, 'name');
            if ($name) {
                $out['company_name'] = trim((string) $name);
            }
        }
        if (empty($out['title']) && in_array('title', $allowedFields, true)) {
            $name = self::dig($payload, 'name');
            if ($name) {
                $out['title'] = trim((string) $name);
            }
        }
        if (empty($out['description']) && in_array('description', $allowedFields, true)) {
            foreach (array('message', 'note', 'details') as $alias) {
                $value = self::dig($payload, $alias);
                if ($value) {
                    $out['description'] = trim((string) $value);
                    break;
                }
            }
        }
        return $out;
    }

    /** Incoming actions: action => [model, allowed fields, required, defaults]. */
    public static function incomingActions() {
        return array(
            'none' => null,
            'lead' => array(
                'model' => 'App\\Models\\Clients_model',
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'lead_status_id', 'lead_source_id', 'owner_id'),
                'required' => 'company_name',
                'defaults' => array('is_lead' => 1, 'type' => 'organization'),
            ),
            'client' => array(
                'model' => 'App\\Models\\Clients_model',
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'vat_number', 'gst_number'),
                'required' => 'company_name',
                'defaults' => array('is_lead' => 0, 'type' => 'organization'),
            ),
            'task' => array(
                'model' => 'App\\Models\\Tasks_model',
                'fields' => array('title', 'description', 'project_id', 'assigned_to', 'deadline', 'start_date', 'status_id', 'priority_id', 'points', 'labels', 'milestone_id'),
                'required' => 'title',
                'defaults' => array(),
            ),
            'ticket' => array(
                'model' => 'App\\Models\\Tickets_model',
                'fields' => array('title', 'client_id', 'project_id', 'ticket_type_id', 'assigned_to', 'status', 'labels'),
                'required' => 'title',
                'defaults' => array('status' => 'new', 'client_id' => 0),
            ),
        );
    }

    /** Only http/https targets; block cloud metadata endpoint. */
    public static function validTargetUrl($url) {
        $parts = parse_url((string) $url);
        if (!$parts || !in_array(isset($parts['scheme']) ? $parts['scheme'] : '', array('http', 'https'), true)) {
            return false;
        }
        if (empty($parts['host']) || $parts['host'] === '169.254.169.254' || $parts['host'] === 'metadata.google.internal') {
            return false;
        }
        return true;
    }
}
