<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
 * Trash Bin hooks — snapshot the row + its key children before Perfex deletes them.
 *
 * Strategy: each entity has its own pre-delete hook that fetches the row from
 * the primary table (+ child rows from related tables: items, items taxes,
 * tags, custom field values), serialises everything to JSON, and inserts into
 * tbltrash. Perfex's actual deletion still runs immediately after — so the
 * data goes away from its original tables but is retrievable from tbltrash.
 */

hooks()->add_action('before_invoice_deleted',     'trashbin_snapshot_invoice');
hooks()->add_action('before_estimate_deleted',    'trashbin_snapshot_estimate');
hooks()->add_action('before_proposal_deleted',    'trashbin_snapshot_proposal');
hooks()->add_action('before_credit_note_deleted', 'trashbin_snapshot_credit_note');
hooks()->add_action('before_project_deleted',     'trashbin_snapshot_project');
hooks()->add_action('before_task_deleted',        'trashbin_snapshot_task');
hooks()->add_action('before_client_deleted',      'trashbin_snapshot_client');
hooks()->add_action('before_contract_deleted',    'trashbin_snapshot_contract');
hooks()->add_action('before_expense_deleted',     'trashbin_snapshot_expense');
hooks()->add_action('before_lead_deleted',        'trashbin_snapshot_lead');
hooks()->add_action('before_ticket_deleted',      'trashbin_snapshot_ticket');

function trashbin_persist($entity_type, $id, $label, $payload, $children = [])
{
    $CI = &get_instance();
    $CI->db->insert(db_prefix() . 'trash', [
        'entity_type'    => $entity_type,
        'original_id'    => (int) $id,
        'label'          => mb_substr((string) $label, 0, 255),
        'payload'        => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE),
        'child_payloads' => $children ? json_encode($children, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE) : null,
        'deleted_by'     => (int) get_staff_user_id(),
        'deleted_by_name'=> get_staff_full_name(get_staff_user_id()),
        'deleted_at'     => date('Y-m-d H:i:s'),
    ]);
}

function trashbin_fetch_row($table, $id)
{
    return get_instance()->db->where('id', (int) $id)->get(db_prefix() . $table)->row_array();
}

function trashbin_fetch_children($table, $col, $id)
{
    return get_instance()->db->where($col, (int) $id)->get(db_prefix() . $table)->result_array();
}

function trashbin_doc_children($rel_type, $id, $extra_tables = [])
{
    $kids = [
        'itemable'            => trashbin_fetch_children('itemable', 'rel_id', $id),
        'item_tax'            => [],
        'customfieldsvalues'  => get_instance()->db
            ->where(['fieldto' => $rel_type, 'relid' => $id])
            ->get(db_prefix() . 'customfieldsvalues')->result_array(),
        'taggables'           => get_instance()->db
            ->where(['rel_type' => $rel_type, 'rel_id' => $id])
            ->get(db_prefix() . 'taggables')->result_array(),
    ];
    foreach ($kids['itemable'] as $it) {
        $kids['item_tax'] = array_merge($kids['item_tax'],
            get_instance()->db->where('itemid', (int) $it['id'])->get(db_prefix() . 'item_tax')->result_array()
        );
    }
    foreach ($extra_tables as $name => $cfg) {
        $kids[$name] = get_instance()->db->where($cfg[1], (int) $id)->get(db_prefix() . $cfg[0])->result_array();
    }
    return $kids;
}

function trashbin_snapshot_invoice($id)
{
    $row = trashbin_fetch_row('invoices', $id);
    if (!$row) return;
    $kids = trashbin_doc_children('invoice', $id);
    trashbin_persist('invoice', $id, ($row['prefix'] ?? '') . str_pad((string) ($row['number'] ?? 0), 6, '0', STR_PAD_LEFT), $row, $kids);
}
function trashbin_snapshot_estimate($id)
{
    $row = trashbin_fetch_row('estimates', $id);
    if (!$row) return;
    $kids = trashbin_doc_children('estimate', $id);
    trashbin_persist('estimate', $id, ($row['prefix'] ?? '') . str_pad((string) ($row['number'] ?? 0), 6, '0', STR_PAD_LEFT), $row, $kids);
}
function trashbin_snapshot_proposal($id)
{
    $row = trashbin_fetch_row('proposals', $id);
    if (!$row) return;
    $kids = trashbin_doc_children('proposal', $id);
    trashbin_persist('proposal', $id, $row['subject'] ?? ('Proposal #' . $id), $row, $kids);
}
function trashbin_snapshot_credit_note($id)
{
    $row = trashbin_fetch_row('creditnotes', $id);
    if (!$row) return;
    $kids = trashbin_doc_children('credit_note', $id);
    trashbin_persist('credit_note', $id, ($row['prefix'] ?? '') . str_pad((string) ($row['number'] ?? 0), 6, '0', STR_PAD_LEFT), $row, $kids);
}
function trashbin_snapshot_project($id)
{
    $row = trashbin_fetch_row('projects', $id);
    if (!$row) return;
    $kids = [
        'project_members'  => trashbin_fetch_children('project_members', 'project_id', $id),
        'project_settings' => trashbin_fetch_children('project_settings', 'project_id', $id),
    ];
    trashbin_persist('project', $id, $row['name'] ?? ('Project #' . $id), $row, $kids);
}
function trashbin_snapshot_task($id)
{
    $row = trashbin_fetch_row('tasks', $id);
    if (!$row) return;
    $kids = [
        'task_assigned'  => trashbin_fetch_children('task_assigned', 'taskid', $id),
        'task_followers' => trashbin_fetch_children('task_followers', 'taskid', $id),
        'task_comments'  => trashbin_fetch_children('task_comments', 'taskid', $id),
        'task_checklist_items' => trashbin_fetch_children('task_checklist_items', 'taskid', $id),
    ];
    trashbin_persist('task', $id, $row['name'] ?? ('Task #' . $id), $row, $kids);
}
function trashbin_snapshot_client($id)
{
    $CI = &get_instance();
    $row = $CI->db->where('userid', $id)->get(db_prefix() . 'clients')->row_array();
    if (!$row) return;
    $kids = [
        'contacts' => trashbin_fetch_children('contacts', 'userid', $id),
    ];
    trashbin_persist('client', $id, $row['company'] ?? ('Client #' . $id), $row, $kids);
}
function trashbin_snapshot_contract($id)
{
    $row = trashbin_fetch_row('contracts', $id);
    if (!$row) return;
    trashbin_persist('contract', $id, $row['subject'] ?? ('Contract #' . $id), $row, []);
}
function trashbin_snapshot_expense($id)
{
    $row = trashbin_fetch_row('expenses', $id);
    if (!$row) return;
    trashbin_persist('expense', $id, $row['expense_name'] ?? ('Expense #' . $id), $row, []);
}
function trashbin_snapshot_lead($id)
{
    $row = trashbin_fetch_row('leads', $id);
    if (!$row) return;
    trashbin_persist('lead', $id, $row['name'] ?? ('Lead #' . $id), $row, []);
}
function trashbin_snapshot_ticket($id)
{
    $CI = &get_instance();
    $row = $CI->db->where('ticketid', $id)->get(db_prefix() . 'tickets')->row_array();
    if (!$row) return;
    $kids = [
        'ticket_replies' => trashbin_fetch_children('ticket_replies', 'ticketid', $id),
    ];
    trashbin_persist('ticket', $id, $row['subject'] ?? ('Ticket #' . $id), $row, $kids);
}
