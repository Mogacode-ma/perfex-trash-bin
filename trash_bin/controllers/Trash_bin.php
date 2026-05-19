<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Trash_bin extends AdminController
{
    private $primary_table_map = [
        'invoice'     => ['invoices',    'id'],
        'estimate'    => ['estimates',   'id'],
        'proposal'    => ['proposals',   'id'],
        'credit_note' => ['creditnotes', 'id'],
        'project'     => ['projects',    'id'],
        'task'        => ['tasks',       'id'],
        'client'      => ['clients',     'userid'],
        'contract'    => ['contracts',   'id'],
        'expense'     => ['expenses',    'id'],
        'lead'        => ['leads',       'id'],
        'ticket'      => ['tickets',     'ticketid'],
    ];

    public function index()
    {
        if (!is_admin()) access_denied('trash_bin');
        $filter = $this->input->get('type') ?: '';
        $this->db->order_by('deleted_at', 'desc');
        if ($filter) $this->db->where('entity_type', $filter);
        $this->db->where('restored_at IS NULL', null, false);
        $data['rows']      = $this->db->get(db_prefix() . 'trash')->result_array();
        $data['filter']    = $filter;
        $data['retention'] = (int) get_option('trash_bin_retention_days') ?: 30;
        $data['title']     = _l('trashbin_menu');
        $this->load->view('trash_bin/trash/index', $data);
    }

    public function restore($id)
    {
        if (!is_admin()) access_denied('trash_bin');
        $row = $this->db->where('id', (int) $id)->get(db_prefix() . 'trash')->row_array();
        if (!$row || $row['restored_at']) {
            set_alert('warning', _l('trashbin_already_restored'));
            redirect(admin_url('trash_bin'));
        }
        $type = $row['entity_type'];
        if (!isset($this->primary_table_map[$type])) {
            set_alert('danger', _l('trashbin_unknown_type'));
            redirect(admin_url('trash_bin'));
        }
        [$table, $pk] = $this->primary_table_map[$type];
        $payload = json_decode($row['payload'], true);
        if (!is_array($payload)) {
            set_alert('danger', _l('trashbin_invalid_payload'));
            redirect(admin_url('trash_bin'));
        }
        // If the original id is free, reuse it; otherwise let MySQL auto-increment a new id.
        $exists = $this->db->where($pk, (int) $row['original_id'])->count_all_results(db_prefix() . $table);
        if ($exists) {
            unset($payload[$pk]);
        }
        $this->db->trans_begin();
        $this->db->insert(db_prefix() . $table, $payload);
        $new_id = $exists ? $this->db->insert_id() : (int) $row['original_id'];

        // Restore children if any
        $children = json_decode($row['child_payloads'] ?? '[]', true);
        if (is_array($children)) {
            foreach ($children as $child_table => $rows) {
                if (!$this->db->table_exists(db_prefix() . $child_table)) continue;
                foreach ($rows as $crow) {
                    // Re-point FK columns to the (possibly new) parent id
                    foreach (['rel_id','project_id','taskid','ticketid','userid','itemid','relid'] as $fk) {
                        if (isset($crow[$fk]) && (int) $crow[$fk] === (int) $row['original_id']) {
                            $crow[$fk] = $new_id;
                        }
                    }
                    unset($crow['id']);
                    $this->db->insert(db_prefix() . $child_table, $crow);
                }
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            set_alert('danger', _l('trashbin_restore_failed'));
            redirect(admin_url('trash_bin'));
        }
        $this->db->trans_commit();
        $this->db->where('id', (int) $id)->update(db_prefix() . 'trash', ['restored_at' => date('Y-m-d H:i:s')]);
        set_alert('success', _l('trashbin_restored'));
        redirect(admin_url('trash_bin'));
    }

    public function purge($id)
    {
        if (!is_admin()) access_denied('trash_bin');
        $this->db->where('id', (int) $id)->delete(db_prefix() . 'trash');
        set_alert('success', _l('trashbin_purged'));
        redirect(admin_url('trash_bin'));
    }

    public function empty_trash()
    {
        if (!is_admin()) access_denied('trash_bin');
        $this->db->where('restored_at IS NULL', null, false)->delete(db_prefix() . 'trash');
        set_alert('success', _l('trashbin_emptied'));
        redirect(admin_url('trash_bin'));
    }

    public function save_retention()
    {
        if (!is_admin()) access_denied('trash_bin');
        $days = max(1, min(365, (int) $this->input->post('retention_days')));
        update_option('trash_bin_retention_days', (string) $days);
        set_alert('success', _l('trashbin_retention_saved'));
        redirect(admin_url('trash_bin'));
    }
}
