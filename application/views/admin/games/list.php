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
<div class="content-wrapper">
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
                        <?php if (!empty($can_add)) { ?>
                            <div class="box-tools pull-right">
                                <a href="<?php echo site_url('admin/games/create'); ?>" class="btn btn-primary btn-sm">
                                    <i class="fa fa-plus"></i> New Game
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="box-body">
                        <div class="table-responsive mailbox-messages overflow-visible">
                            <div class="download_label"><?php echo html_escape($title); ?></div>
                            <table class="table table-striped table-bordered table-hover example" data-export-title="<?php echo html_escape($title); ?>">
                                <thead>
                                    <tr>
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
                                                            <form method="post" action="<?php echo $row_actions['delete'] . (int) $record['id']; ?>" class="inline-delete-form" onsubmit="return confirm('Delete this game?');">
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
</style>
<script>
(function ($) {
    'use strict';
    $(document).on('click', '.game-row-clickable td', function (event) {
        if ($(event.target).closest('a, button, form, input').length) {
            return;
        }
        var href = $(this).closest('tr').data('href');
        if (href) {
            window.location.href = href;
        }
    });
})(jQuery);
</script>
