<?php
$render_game_cell = function ($record, $column_key) {
    if ($column_key === 'status') {
        $status = isset($record['status']) ? $record['status'] : '';
        $class  = $status === 'published' ? 'label-success' : ($status === 'draft' ? 'label-warning' : 'label-default');
        return '<span class="label ' . $class . '">' . html_escape(ucfirst($status)) . '</span>';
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
        $text    = empty($record['next_level']) ? $label : $label . ' - ' . $percent . '% (' . $next . ' pts left)';
        return '<div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:' . $percent . '%"></div></div><span class="small text-muted">' . html_escape($text) . '</span>';
    }

    return html_escape(isset($record[$column_key]) ? $record[$column_key] : '');
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <?php if (!empty($level_summary)) { ?>
                    <div class="box box-primary">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-3 col-sm-6">
                                    <strong>My Level</strong>
                                    <div><span class="label <?php echo $level_summary['level_tier'] === 'advanced' ? 'label-success' : ($level_summary['level_tier'] === 'intermediate' ? 'label-info' : 'label-default'); ?>"><?php echo html_escape($level_summary['level_label']); ?></span></div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <strong>Total Points</strong>
                                    <div><?php echo html_escape($level_summary['total_points']); ?></div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <strong>Class Rank</strong>
                                    <div><?php echo !empty($level_summary['class_rank']) ? html_escape($level_summary['class_rank'] . ' / ' . $level_summary['class_size']) : 'N/A'; ?></div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <strong>Progress</strong>
                                    <div class="progress progress-xs">
                                        <div class="progress-bar progress-bar-primary" style="width:<?php echo (int) $level_summary['progress_percent']; ?>%"></div>
                                    </div>
                                    <span class="small text-muted">
                                        <?php echo empty($level_summary['next_level']) ? html_escape($level_summary['progress_label']) : html_escape($level_summary['progress_label'] . ' - ' . $level_summary['progress_percent'] . '% to ' . $level_summary['next_rank_title']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
                <div class="box box-info">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-gamepad"></i> <?php echo html_escape($title); ?></h3>
                    </div>
                    <div class="box-body table-responsive">
                        <table class="table table-hover table-striped table-bordered example" data-export-title="<?php echo html_escape($title); ?>">
                            <thead>
                                <tr>
                                    <?php foreach ($columns as $column_key => $column_label) { ?>
                                        <th><?php echo html_escape($column_label); ?></th>
                                    <?php } ?>
                                    <?php if (!empty($row_actions)) { ?>
                                        <th class="text-right">Actions</th>
                                    <?php } ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($records)) { ?>
                                    <?php foreach ($records as $record) { ?>
                                        <tr class="<?php echo !empty($row_actions) ? 'game-row-clickable' : ''; ?>" data-href="<?php echo !empty($row_actions['challenges']) ? html_escape($row_actions['challenges'] . (int) $record['id']) : (!empty($row_actions['play']) ? html_escape($row_actions['play'] . (int) $record['id']) : ''); ?>">
                                            <?php foreach ($columns as $column_key => $column_label) { ?>
                                                <td><?php echo $render_game_cell($record, $column_key); ?></td>
                                            <?php } ?>
                                            <?php if (!empty($row_actions)) { ?>
                                                <td class="text-right white-space-nowrap">
                                                    <?php if (!empty($row_actions['challenges'])) { ?>
                                                        <a href="<?php echo $row_actions['challenges'] . (int) $record['id']; ?>" class="btn btn-primary btn-xs">Challenges</a>
                                                    <?php } ?>
                                                    <?php if (!empty($row_actions['leaderboard'])) { ?>
                                                        <a href="<?php echo $row_actions['leaderboard'] . (int) $record['id']; ?>" class="btn btn-default btn-xs">Leaderboard</a>
                                                    <?php } ?>
                                                    <?php if (!empty($row_actions['play'])) { ?>
                                                        <a href="<?php echo $row_actions['play'] . (int) $record['id']; ?>" class="btn btn-success btn-xs"><i class="fa fa-play"></i> Start Quiz</a>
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
                <?php if (!empty($level_comparison)) { ?>
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Class Quiz Progress Comparison</h3>
                        </div>
                        <div class="box-body table-responsive">
                            <table class="table table-hover table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Student</th>
                                        <th>Total Points</th>
                                        <th>Level</th>
                                        <th>Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($level_comparison as $row) { ?>
                                        <tr>
                                            <td><?php echo html_escape($row['rank_position']); ?></td>
                                            <td><?php echo html_escape($row['student_name']); ?></td>
                                            <td><?php echo html_escape($row['total_points']); ?></td>
                                            <td><?php echo $render_game_cell($row, 'level_badge'); ?></td>
                                            <td><?php echo $render_game_cell($row, 'level_progress'); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>
</div>
<style>
.white-space-nowrap { white-space: nowrap; }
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
