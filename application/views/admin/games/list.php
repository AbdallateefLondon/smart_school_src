<?php
$render_game_cell = function ($record, $column_key) {
    if ($column_key === 'status') {
        $status = isset($record['status']) ? $record['status'] : '';
        $class  = $status === 'published' ? 'label-success' : ($status === 'draft' ? 'label-warning' : 'label-default');
        return '<span class="label ' . $class . '">' . html_escape(ucfirst($status)) . '</span>';
    }

    if ($column_key === 'is_active') {
        $active = isset($record['is_active']) && (int) $record['is_active'] === 1;
        return '<span class="label ' . ($active ? 'label-success' : 'label-default') . '">' . ($active ? 'Active' : 'Inactive') . '</span>';
    }

    if ($column_key === 'level_badge') {
        $tier  = isset($record['level_tier']) ? $record['level_tier'] : 'basic';
        $class = $tier === 'advanced' ? 'label-success' : ($tier === 'intermediate' ? 'label-info' : 'label-default');
        $label = isset($record['level_label']) ? $record['level_label'] : (isset($record['level_badge']) ? $record['level_badge'] : '');
        return '<span class="label ' . $class . '">' . html_escape($label) . '</span>';
    }

    if ($column_key === 'level_progress') {
        $percent = isset($record['progress_percent']) ? (int) $record['progress_percent'] : 0;
        $label   = isset($record['progress_label']) ? $record['progress_label'] : '';
        $next    = isset($record['points_to_next']) ? (float) $record['points_to_next'] : 0;
        $text    = empty($record['next_level']) ? 'Level 10 reached' : $label . ' - ' . $percent . '% (' . $next . ' pts left)';
        return '<div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:' . $percent . '%"></div></div><span class="small text-muted">' . html_escape($text) . '</span>';
    }

    return html_escape(isset($record[$column_key]) ? $record[$column_key] : '');
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-gamepad"></i> <?php echo html_escape($title); ?></h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <?php echo $this->session->flashdata('msg'); ?>
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo html_escape($title); ?></h3>
                        <?php if (!empty($can_add) || !empty($bulk_delete_url)) { ?>
                            <div class="box-tools pull-right">
                                <?php if (!empty($bulk_delete_url)) { ?>
                                    <button type="submit" form="bulkDeleteGamesForm" class="btn btn-danger btn-sm" id="bulkDeleteGamesBtn" disabled onclick="return confirm('Delete selected quizzes?');">
                                        <i class="fa fa-trash"></i> Delete Selected
                                    </button>
                                <?php } ?>
                                <?php if (!empty($can_add)) { ?>
                                    <a href="<?php echo site_url('admin/games/create'); ?>" class="btn btn-primary btn-sm">
                                        <i class="fa fa-plus"></i> New Quiz
                                    </a>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="box-body">
                        <?php if (!empty($bulk_delete_url)) { ?>
                            <div class="games-list-toolbar">
                                <span class="text-muted">Select multiple quizzes, then delete them in one action.</span>
                                <span class="pull-right selected-count" id="selectedGamesCount">0 selected</span>
                            </div>
                        <?php } ?>
                        <div class="table-responsive mailbox-messages overflow-visible">
                            <div class="download_label"><?php echo html_escape($title); ?></div>
                            <form method="post" action="<?php echo !empty($bulk_delete_url) ? $bulk_delete_url : '#'; ?>" id="bulkDeleteGamesForm">
                                <?php if (!empty($bulk_delete_url)) { echo $this->customlib->getCSRF(); } ?>
                            <table class="table table-striped table-bordered table-hover example" data-export-title="<?php echo html_escape($title); ?>">
                                <thead>
                                    <tr>
                                        <?php if (!empty($bulk_delete_url)) { ?>
                                            <th class="noExport bulk-select-col"><input type="checkbox" id="selectAllGames"></th>
                                        <?php } ?>
                                        <?php foreach ($columns as $column_key => $column_label) { ?>
                                            <th><?php echo html_escape($column_label); ?></th>
                                        <?php } ?>
                                        <?php if (!empty($row_actions)) { ?>
                                            <th class="text-right noExport">Actions</th>
                                        <?php } ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($records)) { ?>
                                        <?php foreach ($records as $record) { ?>
                                            <tr class="<?php echo !empty($row_actions['view']) ? 'game-row-clickable' : ''; ?>" data-href="<?php echo !empty($row_actions['view']) ? html_escape($row_actions['view'] . (int) $record['id']) : ''; ?>">
                                                <?php if (!empty($bulk_delete_url)) { ?>
                                                    <td class="bulk-select-col"><input type="checkbox" class="game-bulk-check" name="game_ids[]" value="<?php echo (int) $record['id']; ?>"></td>
                                                <?php } ?>
                                                <?php foreach ($columns as $column_key => $column_label) { ?>
                                                    <td><?php echo $render_game_cell($record, $column_key); ?></td>
                                                <?php } ?>
                                                <?php if (!empty($row_actions)) { ?>
                                                    <td class="text-right white-space-nowrap">
                                                        <?php if (!empty($row_actions['view'])) { ?>
                                                            <a href="<?php echo $row_actions['view'] . (int) $record['id']; ?>" class="btn btn-default btn-xs" title="View"><i class="fa fa-eye"></i></a>
                                                        <?php } ?>
                                                        <?php if (!empty($row_actions['edit'])) { ?>
                                                            <a href="<?php echo $row_actions['edit'] . (int) $record['id']; ?>" class="btn btn-primary btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
                                                        <?php } ?>
                                                        <?php if (!empty($row_actions['questions'])) { ?>
                                                            <a href="<?php echo $row_actions['questions'] . (int) $record['id']; ?>" class="btn btn-info btn-xs" title="Manage Questions"><i class="fa fa-question-circle"></i></a>
                                                        <?php } ?>
                                                        <?php if (!empty($row_actions['delete'])) { ?>
                                                            <form method="post" action="<?php echo $row_actions['delete'] . (int) $record['id']; ?>" class="inline-delete-form" onsubmit="return confirm('Delete this quiz?');">
                                                                <button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-trash"></i></button>
                                                            </form>
                                                        <?php } ?>
                                                    </td>
                                                <?php } ?>
                                            </tr>
                                        <?php } ?>
                                    <?php } ?>
                                </tbody>
                            </table>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.white-space-nowrap { white-space: nowrap; }
.inline-delete-form { display: inline-block; margin: 0; }
.game-row-clickable { cursor: pointer; }
.games-list-toolbar { border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-soft-bg); color: var(--games-body-color); padding: 9px 12px; margin-bottom: 12px; }
.bulk-select-col { width: 36px; text-align: center; vertical-align: middle !important; }
.selected-count { font-weight: 600; color: var(--games-muted-color); }
</style>
<script>
(function ($) {
    'use strict';
    function updateBulkState() {
        var count = $('.game-bulk-check:checked').length;
        $('#bulkDeleteGamesBtn').prop('disabled', count === 0);
        $('#selectedGamesCount').text(count + ' selected');
        $('#selectAllGames').prop('checked', count > 0 && count === $('.game-bulk-check').length);
    }

    $(document).on('click', '.game-row-clickable td', function (event) {
        if ($(event.target).closest('a, button, form, input').length) {
            return;
        }
        var href = $(this).closest('tr').data('href');
        if (href) {
            window.location.href = href;
        }
    });

    $(document).on('change', '#selectAllGames', function () {
        $('.game-bulk-check').prop('checked', this.checked);
        updateBulkState();
    });

    $(document).on('change', '.game-bulk-check', updateBulkState);

    $(document).ready(updateBulkState);
})(jQuery);
</script>
