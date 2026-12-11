<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$admin = require_role(['admin', 'staff']);

function admin_only(): void
{
    if (!has_role('admin')) {
        http_response_code(403);
        exit('<h1>Access denied</h1><p>Only administrators can open this page.</p>');
    }
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

function admin_delete_form(string $id, string $label, string $message): string
{
    return '<form method="post" class="inline-form">' . csrf_field()
        . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . e($id) . '">'
        . '<button type="submit" class="btn btn-danger btn-sm" data-confirm="' . e($message) . '">' . e($label) . '</button></form>';
}
