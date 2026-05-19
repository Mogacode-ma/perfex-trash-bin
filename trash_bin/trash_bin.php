<?php
defined('BASEPATH') or exit('No direct script access allowed');
/*
Module Name: Trash Bin
Description: 30-day undo for accidental deletes on Perfex CRM. Snapshots invoices, estimates, proposals, credit notes, projects, tasks, clients, contracts, expenses, leads, and tickets to a dedicated trash table on before_*_deleted hooks. Restore in one click; auto-purge after a configurable retention window.
Author: MogaCode
Author URI: https://mogacode.ma
Module URI: https://github.com/onimperium/perfex-trash-bin
Version: 1.0.0
Requires at least: 3.0.0
*/

define('TRASHBIN_MODULE_NAME', 'trash_bin');
define('TRASHBIN_MODULE_VERSION', '1.0.0');
define('TRASHBIN_RETENTION_OPTION', 'trash_bin_retention_days');
define('TRASHBIN_RETENTION_DEFAULT', 30);

require_once(__DIR__ . '/hooks.php');

hooks()->add_action('admin_init', 'trashbin_init_menu');
hooks()->add_action('app_cron', 'trashbin_cron_purge');

function trashbin_init_menu()
{
    $CI = &get_instance();
    if (is_admin()) {
        $CI->app_menu->add_setup_menu_item('trash_bin', [
            'name'     => _l('trashbin_menu'),
            'href'     => admin_url('trash_bin'),
            'position' => 12,
            'icon'     => 'fa-solid fa-trash-can-arrow-up',
        ]);
    }
}

register_activation_hook(TRASHBIN_MODULE_NAME, 'trashbin_activation_hook');
function trashbin_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

register_language_files(TRASHBIN_MODULE_NAME, [TRASHBIN_MODULE_NAME]);

function trashbin_cron_purge()
{
    $CI = &get_instance();
    $days = (int) get_option(TRASHBIN_RETENTION_OPTION);
    if ($days <= 0) $days = TRASHBIN_RETENTION_DEFAULT;
    $CI->db->where('deleted_at <', date('Y-m-d H:i:s', strtotime("-{$days} days")))
           ->delete(db_prefix() . 'trash');
}
