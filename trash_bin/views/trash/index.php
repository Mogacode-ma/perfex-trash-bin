<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<style>
.tb-toolbar { display:flex; gap:14px; align-items:center; margin-bottom:18px; flex-wrap:wrap; }
.tb-toolbar .form-control { width:auto; }
.tb-row { display:flex; align-items:center; gap:12px; padding:12px 14px; border-radius:8px; background:#fafafa; margin-bottom:6px; border-left:4px solid #cbd5e1; }
.tb-row .icon { width:36px; height:36px; border-radius:8px; background:#e2e8f0; display:flex; align-items:center; justify-content:center; color:#475569; }
.tb-row .meta { flex:1; min-width:0; }
.tb-row .meta .lbl { font-weight:600; color:#0f172a; }
.tb-row .meta .sub { color:#64748b; font-size:12px; }
.tb-row .pill { font-size:10px; text-transform:uppercase; letter-spacing:.06em; padding:3px 10px; border-radius:999px; background:#dbeafe; color:#1d4ed8; font-weight:600; }
.tb-row .actions { display:flex; gap:6px; }
.tb-empty { padding:60px 20px; text-align:center; color:#94a3b8; font-size:14px; }
.tb-empty i { font-size:48px; margin-bottom:14px; display:block; color:#cbd5e1; }
</style>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body">
            <h3 class="no-mtop"><i class="fa-solid fa-trash-can-arrow-up"></i> <?= htmlspecialchars($title); ?></h3>
            <p class="text-muted"><?= _l('trashbin_intro', $retention); ?></p>

            <div class="tb-toolbar">
              <form method="get" style="display:flex;gap:10px;align-items:center;">
                <label class="text-muted" style="margin:0;"><?= _l('trashbin_filter'); ?></label>
                <select name="type" class="form-control" onchange="this.form.submit();">
                  <option value=""><?= _l('trashbin_all_types'); ?></option>
                  <?php foreach (['invoice','estimate','proposal','credit_note','project','task','client','contract','expense','lead','ticket'] as $t): ?>
                    <option value="<?= $t; ?>" <?= $filter === $t ? 'selected' : ''; ?>><?= ucfirst(str_replace('_',' ',$t)); ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
              <form method="post" action="<?= admin_url('trash_bin/save_retention'); ?>" style="display:flex;gap:8px;align-items:center;margin-left:auto;">
                <label class="text-muted" style="margin:0;"><?= _l('trashbin_retention_label'); ?></label>
                <input type="number" name="retention_days" class="form-control" value="<?= (int) $retention; ?>" min="1" max="365" style="width:90px;">
                <button class="btn btn-default"><?= _l('trashbin_save'); ?></button>
              </form>
              <?php if (!empty($rows)): ?>
                <a href="<?= admin_url('trash_bin/empty_trash'); ?>" class="btn btn-danger _delete" data-confirm-msg="<?= _l('trashbin_confirm_empty'); ?>">
                  <i class="fa-solid fa-broom"></i> <?= _l('trashbin_empty'); ?>
                </a>
              <?php endif; ?>
            </div>

            <?php if (empty($rows)): ?>
              <div class="tb-empty">
                <i class="fa-solid fa-trash-can"></i>
                <?= _l('trashbin_empty_state'); ?>
              </div>
            <?php else: foreach ($rows as $r): ?>
              <div class="tb-row">
                <div class="icon"><i class="fa-solid fa-file"></i></div>
                <div class="meta">
                  <div class="lbl"><?= htmlspecialchars($r['label']); ?></div>
                  <div class="sub">
                    <?= _l('trashbin_deleted_by'); ?> <strong><?= htmlspecialchars($r['deleted_by_name'] ?: '—'); ?></strong>
                    · <?= _dt($r['deleted_at']); ?>
                    · ID #<?= (int) $r['original_id']; ?>
                  </div>
                </div>
                <span class="pill"><?= htmlspecialchars(str_replace('_',' ',$r['entity_type'])); ?></span>
                <div class="actions">
                  <a href="<?= admin_url('trash_bin/restore/' . (int) $r['id']); ?>" class="btn btn-success btn-sm">
                    <i class="fa-solid fa-rotate-left"></i> <?= _l('trashbin_restore'); ?>
                  </a>
                  <a href="<?= admin_url('trash_bin/purge/' . (int) $r['id']); ?>" class="btn btn-danger btn-sm _delete" data-confirm-msg="<?= _l('trashbin_confirm_purge'); ?>">
                    <i class="fa-solid fa-xmark"></i>
                  </a>
                </div>
              </div>
            <?php endforeach; endif; ?>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
</body>
</html>
