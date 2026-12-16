<?php

namespace RiseRestApi\Libraries;

/**
 * Pure permission decisions for the REST API, mirroring RISE's
 * Security_Controller::get_access_info() and its can_* helpers.
 * No database / CodeIgniter dependency so it is unit-testable standalone.
 *
 * Model:
 *  - Admin staff: everything.
 *  - Non-admin staff: role permissions (serialized in roles.permissions).
 *    Projects are member-scoped unless can_manage_all_projects; tasks are
 *    assigned/collaborator-scoped when show_assigned_tasks_only is set,
 *    otherwise scoped to member projects; clients/leads/invoices/tickets
 *    follow their module permission (all/own/read_only/specific/...).
 *  - Client users: only their own client_id data (projects, invoices,
 *    tickets + ticket create/reply, own notifications). No clients, leads,
 *    team members, tasks or global dashboard.
 *  - No delete operations exist in this API at all.
 */
class Permissions {

    /** Parse roles.permissions (serialized string, array or null). */
    public static function parse($raw) {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && $raw !== '') {
            $parsed = @unserialize($raw, array('allowed_classes' => false));
            return is_array($parsed) ? $parsed : array();
        }
        return array();
    }

    public static function perm(array $perms, $key) {
        return isset($perms[$key]) ? $perms[$key] : null;
    }

    private static function flag(array $perms, $key) {
        $v = self::perm($perms, $key);
        return $v === '1' || $v === 1 || $v === true;
    }

    public static function isAdmin($user) {
        return $user && isset($user->user_type) && $user->user_type === 'staff'
            && !empty($user->is_admin);
    }

    public static function isStaff($user) {
        return $user && isset($user->user_type) && $user->user_type === 'staff';
    }

    public static function isClient($user) {
        return $user && isset($user->user_type) && $user->user_type === 'client';
    }

    /**
     * Module access type, mirroring get_access_info():
     * admin => 'all'; otherwise the stored permission value or ''.
     * $module is one of client|lead|ticket|invoice.
     */
    public static function accessType($user, array $perms, $module) {
        if (self::isAdmin($user)) {
            return 'all';
        }
        if (!self::isStaff($user)) {
            return '';
        }
        $value = self::perm($perms, $module);
        return is_string($value) ? $value : '';
    }

    public static function canManageAllProjects($user, array $perms) {
        return self::isAdmin($user) || self::flag($perms, 'can_manage_all_projects');
    }

    /**
     * Row-scope descriptor used by CrmApi to build WHERE clauses.
     * Returns one of: all, member, assigned, own, specific, assigned_only,
     * own_client, own_created, client_own, none.
     */
    public static function scopeType($user, array $perms, $entity) {
        if (self::isAdmin($user)) {
            return 'all';
        }
        if (self::isClient($user)) {
            return in_array($entity, array('projects', 'invoices', 'tickets'), true)
                ? 'client_own' : 'none';
        }
        if (!self::isStaff($user)) {
            return 'none';
        }
        switch ($entity) {
            case 'projects':
                if (self::flag($perms, 'do_not_show_projects')) {
                    return 'none';
                }
                return self::canManageAllProjects($user, $perms) ? 'all' : 'member';
            case 'tasks':
                // show_assigned_tasks_only restricts even project managers.
                if (self::flag($perms, 'show_assigned_tasks_only')) {
                    return 'assigned';
                }
                return self::canManageAllProjects($user, $perms) ? 'all' : 'member';
            case 'clients':
                $a = self::accessType($user, $perms, 'client');
                if ($a === 'all' || $a === 'read_only') {
                    return 'all';
                }
                return in_array($a, array('own', 'specific'), true) ? $a : 'none';
            case 'leads':
                $a = self::accessType($user, $perms, 'lead');
                return in_array($a, array('all', 'own'), true) ? $a : 'none';
            case 'invoices':
                $a = self::accessType($user, $perms, 'invoice');
                if ($a === 'all' || $a === 'read_only') {
                    return 'all';
                }
                if (in_array($a, array('manage_own_client_invoices',
                    'manage_own_client_invoices_except_delete',
                    'view_own_client_invoices'), true)) {
                    return 'own_client';
                }
                if (in_array($a, array('manage_only_own_created_invoices',
                    'manage_only_own_created_invoices_except_delete'), true)) {
                    return 'own_created';
                }
                return 'none';
            case 'tickets':
                $a = self::accessType($user, $perms, 'ticket');
                return in_array($a, array('all', 'assigned_only', 'specific'), true) ? $a : 'none';
        }
        return 'none';
    }

    /**
     * Endpoint-level gate. $action: read|create|update|status|reply.
     * Row-level scoping is applied separately via scopeType().
     */
    public static function can($user, array $perms, $entity, $action) {
        if (!$user) {
            return false;
        }
        if (self::isAdmin($user)) {
            return true;
        }
        if (self::isClient($user)) {
            switch ($entity) {
                case 'projects':
                case 'invoices':
                    return $action === 'read';
                case 'tickets':
                    return in_array($action, array('read', 'create', 'reply'), true);
                case 'task-statuses':
                case 'notifications':
                    return $action === 'read' || $action === 'update';
                default:
                    return false;
            }
        }
        if (!self::isStaff($user)) {
            return false;
        }
        switch ($entity) {
            case 'dashboard':
                return $action === 'read';
            case 'team-members':
                return $action === 'read' && !self::flag($perms, 'hide_team_members_list');
            case 'task-statuses':
            case 'notifications':
                return $action === 'read' || $action === 'update';
            case 'projects':
                if ($action === 'read') {
                    return self::scopeType($user, $perms, 'projects') !== 'none';
                }
                if ($action === 'create') {
                    return self::canManageAllProjects($user, $perms)
                        || self::flag($perms, 'can_create_projects');
                }
                if ($action === 'update') {
                    return self::canManageAllProjects($user, $perms)
                        || self::flag($perms, 'can_edit_projects')
                        || self::flag($perms, 'can_edit_only_own_created_projects');
                }
                return false;
            case 'tasks':
                if ($action === 'read') {
                    return !self::flag($perms, 'do_not_show_projects');
                }
                if ($action === 'create') {
                    return self::canManageAllProjects($user, $perms)
                        || self::flag($perms, 'can_create_tasks');
                }
                if ($action === 'update') {
                    return self::canManageAllProjects($user, $perms)
                        || self::flag($perms, 'can_edit_tasks');
                }
                if ($action === 'status') {
                    return self::canManageAllProjects($user, $perms)
                        || self::flag($perms, 'can_edit_tasks')
                        || self::flag($perms, 'can_update_only_assigned_tasks_status');
                }
                return false;
            case 'clients':
                $a = self::accessType($user, $perms, 'client');
                if ($action === 'read') {
                    return in_array($a, array('all', 'own', 'read_only', 'specific'), true);
                }
                // read_only may never write (mirrors can_edit_clients).
                return in_array($a, array('all', 'own', 'specific'), true);
            case 'leads':
                $a = self::accessType($user, $perms, 'lead');
                return in_array($a, array('all', 'own'), true);
            case 'invoices':
                // Read-only API surface for invoices (list/get only).
                return $action === 'read'
                    && self::scopeType($user, $perms, 'invoices') !== 'none';
            case 'tickets':
                $a = self::accessType($user, $perms, 'ticket');
                return in_array($a, array('all', 'assigned_only', 'specific'), true);
        }
        return false;
    }

    /** Extra row-level write checks that scopeType alone cannot express. */
    public static function canUpdateProjectRow($user, array $perms, $project) {
        if (self::isAdmin($user) || self::canManageAllProjects($user, $perms)
            || self::flag($perms, 'can_edit_projects')) {
            return true;
        }
        return self::flag($perms, 'can_edit_only_own_created_projects')
            && $project && isset($project->created_by)
            && (int) $project->created_by === (int) $user->id;
    }

    public static function canUpdateTaskStatusRow($user, array $perms, $task) {
        if (self::isAdmin($user) || self::canManageAllProjects($user, $perms)
            || self::flag($perms, 'can_edit_tasks')) {
            return true;
        }
        return self::flag($perms, 'can_update_only_assigned_tasks_status')
            && $task && isset($task->assigned_to)
            && (int) $task->assigned_to === (int) $user->id;
    }
}
