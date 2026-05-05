<?php
$status_label = function ($status) {
    $class = 'label-default';
    if ($status === 'published') {
        $class = 'label-success';
    } elseif ($status === 'draft') {
        $class = 'label-warning';
    }

    return '<span class="label ' . $class . '">' . html_escape(ucfirst($status)) . '</span>';
};

$runtime_label = function ($status) {
    $class = 'label-success';
    $label = 'Active';
    if ($status === 'upcoming') {
        $class = 'label-info';
        $label = 'Upcoming';
    } elseif ($status === 'ended') {
        $class = 'label-default';
        $label = 'Closed';
    }

    return '<span class="label ' . $class . '">' . html_escape($label) . '</span>';
};

$active_label = function ($active) {
    return '<span class="label ' . ((int) $active === 1 ? 'label-success' : 'label-default') . '">' . ((int) $active === 1 ? 'Yes' : 'No') . '</span>';
};

$report_url = function ($record) {
    $params = array_filter(array(
        'game_id'      => isset($record['id']) ? (int) $record['id'] : null,
        'game_type_id' => isset($record['game_type_id']) ? (int) $record['game_type_id'] : null,
        'class_id'     => isset($record['assigned_class_id']) ? (int) $record['assigned_class_id'] : null,
        'section_id'   => isset($record['assigned_section_id']) ? (int) $record['assigned_section_id'] : null,
    ));

    return site_url('report/games') . (!empty($params) ? '?' . http_build_query($params) : '');
};

$render_rows = function ($records) use ($status_label, $runtime_label, $active_label, $report_url, $can_edit, $can_delete, $can_assign, $can_questions, $can_evaluation, $can_reports) {
    foreach ((array) $records as $record) {
        ?>
        <tr class="game-row-clickable" data-href="<?php echo site_url('admin/games/view/' . (int) $record['id']); ?>">
            <td class="bulk-select-col">
                <input type="checkbox" class="game-bulk-check" name="game_ids[]" value="<?php echo (int) $record['id']; ?>">
            </td>
            <td>
                <strong><?php echo html_escape($record['title']); ?></strong><br>
                <span class="text-muted small"><?php echo html_escape($record['game_type_name']); ?></span>
            </td>
            <td><?php echo html_escape(isset($record['class']) ? $record['class'] : ''); ?></td>
            <td><?php echo html_escape(isset($record['section']) ? $record['section'] : ''); ?></td>
            <td><?php echo html_escape(isset($record['questions_count']) ? $record['questions_count'] : 0); ?></td>
            <td><?php echo html_escape(isset($record['participants_count']) ? $record['participants_count'] : 0); ?></td>
            <td><?php echo html_escape(isset($record['challenge_start_at']) ? $record['challenge_start_at'] : ''); ?></td>
            <td><?php echo html_escape(isset($record['challenge_end_at']) ? $record['challenge_end_at'] : ''); ?></td>
            <td><?php echo html_escape(isset($record['time_limit_seconds']) ? $record['time_limit_seconds'] : ''); ?></td>
            <td><?php echo html_escape(isset($record['max_attempts']) ? $record['max_attempts'] : ''); ?></td>
            <td><?php echo $runtime_label(isset($record['runtime_status']) ? $record['runtime_status'] : 'active'); ?></td>
            <td><?php echo $status_label(isset($record['status']) ? $record['status'] : 'draft'); ?></td>
            <td><?php echo $active_label(isset($record['is_active']) ? $record['is_active'] : 0); ?></td>
            <td><?php echo !empty($record['publish_result']) ? '<i class="fa fa-check-square-o"></i><span class="sr-only">Yes</span>' : '<i class="fa fa-exclamation-circle"></i><span class="sr-only">No</span>'; ?></td>
            <td class="text-right white-space-nowrap">
                <a href="<?php echo site_url('admin/games/view/' . (int) $record['id']); ?>" class="btn btn-default btn-xs" title="View"><i class="fa fa-eye"></i></a>
                <?php if (!empty($can_assign)) { ?>
                    <a href="<?php echo site_url('admin/games/assign/' . (int) $record['id']); ?>" class="btn btn-primary btn-xs" title="Assign Students"><i class="fa fa-tag"></i></a>
                <?php } ?>
                <?php if (!empty($can_questions)) { ?>
                    <a href="<?php echo site_url('admin/games/questions/' . (int) $record['id']); ?>" class="btn btn-info btn-xs" title="Manage Quiz Questions"><i class="fa fa-question-circle"></i></a>
                <?php } ?>
                <?php if (!empty($can_evaluation)) { ?>
                    <a href="<?php echo site_url('admin/games/evaluation/' . (int) $record['id']); ?>" class="btn btn-warning btn-xs" title="Evaluate Descriptive Answers"><i class="fa fa-pencil-square-o"></i></a>
                <?php } ?>
                <?php if (!empty($can_reports)) { ?>
                    <a href="<?php echo $report_url($record); ?>" class="btn btn-primary btn-xs" title="Reports"><i class="fa fa-bar-chart"></i></a>
                <?php } ?>
                <?php if (!empty($can_edit)) { ?>
                    <a href="<?php echo site_url('admin/games/edit/' . (int) $record['id']); ?>" class="btn btn-primary btn-xs" title="Edit"><i class="fa fa-pencil"></i></a>
                <?php } ?>
                <?php if (!empty($can_delete)) { ?>
                    <form method="post" action="<?php echo site_url('admin/games/delete/' . (int) $record['id']); ?>" class="inline-delete-form" onsubmit="return confirm('Delete this quiz?');">
                        <button type="submit" class="btn btn-danger btn-xs" title="Delete"><i class="fa fa-trash"></i></button>
                    </form>
                <?php } ?>
            </td>
        </tr>
        <?php
    }
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-gamepad"></i> <?php echo html_escape($title); ?></h1>
    </section>
    <section class="content">
        <?php echo $this->session->flashdata('msg'); ?>
        <div class="box box-primary">
            <div class="box-header ptbnull">
                <h3 class="box-title titlefix">Manage Quizzes</h3>
                <div class="box-tools pull-right">
                    <?php if (!empty($bulk_delete_url)) { ?>
                        <button type="submit" form="bulkDeleteGamesForm" class="btn btn-danger btn-sm" id="bulkDeleteGamesBtn" disabled onclick="return confirm('Delete selected quizzes?');">
                            <i class="fa fa-trash"></i> Delete Selected
                        </button>
                    <?php } ?>
                    <?php if (!empty($can_add)) { ?>
                        <a href="<?php echo site_url('admin/games/create'); ?>" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Create Quiz
                        </a>
                    <?php } ?>
                </div>
            </div>
            <div class="box-body">
                <div class="games-list-toolbar">
                    <span class="text-muted">Upcoming includes currently active quizzes. Closed contains quizzes whose availability window has ended.</span>
                    <span class="pull-right selected-count" id="selectedGamesCount">0 selected</span>
                </div>
                <form method="post" action="<?php echo !empty($bulk_delete_url) ? $bulk_delete_url : '#'; ?>" id="bulkDeleteGamesForm">
                    <?php if (!empty($bulk_delete_url)) { echo $this->customlib->getCSRF(); } ?>
                    <div class="nav-tabs-custom">
                        <ul class="nav nav-tabs">
                            <li class="active"><a href="#upcomingGamesTab" data-toggle="tab">Upcoming Quizzes</a></li>
                            <li><a href="#closedGamesTab" data-toggle="tab">Closed Quizzes</a></li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="upcomingGamesTab">
                                <div class="table-responsive mailbox-messages games-table-wrap">
                                    <table class="table table-striped table-bordered table-hover games-record-table">
                                        <thead>
                                            <tr>
                                                <th class="bulk-select-col"><input type="checkbox" id="selectAllGames"></th>
                                                <th>Quiz</th>
                                                <th>Class</th>
                                                <th>Section</th>
                                                <th>Questions</th>
                                                <th>Assigned</th>
                                                <th>Available From</th>
                                                <th>Available To</th>
                                                <th>Duration (sec)</th>
                                                <th>Attempts</th>
                                                <th>Window</th>
                                                <th>Status</th>
                                                <th>Active</th>
                                                <th>Results</th>
                                                <th class="text-right noExport">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $render_rows($upcoming_games); ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="tab-pane" id="closedGamesTab">
                                <div class="table-responsive mailbox-messages games-table-wrap">
                                    <table class="table table-striped table-bordered table-hover games-record-table">
                                        <thead>
                                            <tr>
                                                <th class="bulk-select-col"><input type="checkbox" class="select-tab-games"></th>
                                                <th>Quiz</th>
                                                <th>Class</th>
                                                <th>Section</th>
                                                <th>Questions</th>
                                                <th>Assigned</th>
                                                <th>Available From</th>
                                                <th>Available To</th>
                                                <th>Duration (sec)</th>
                                                <th>Attempts</th>
                                                <th>Window</th>
                                                <th>Status</th>
                                                <th>Active</th>
                                                <th>Results</th>
                                                <th class="text-right noExport">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $render_rows($closed_games); ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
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
.games-theme .nav-tabs-custom,
.games-theme .tab-content,
.games-theme .games-table-wrap,
.games-theme .dataTables_wrapper,
.games-theme .dataTables_scroll,
.games-theme .dataTables_scrollHead,
.games-theme .dataTables_scrollBody {
    max-width: 100%;
}
.games-theme .games-table-wrap {
    width: 100%;
    overflow-x: auto;
    overflow-y: hidden;
}
.games-theme .games-record-table {
    width: 100% !important;
    min-width: 980px;
}
.games-theme .dataTables_wrapper .row {
    margin-left: 0;
    margin-right: 0;
}
@media (max-width: 1199px) {
    .games-theme .games-record-table {
        min-width: 0;
    }
}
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

    $(document).on('change', '#selectAllGames, .select-tab-games', function () {
        $('.game-bulk-check').prop('checked', this.checked);
        updateBulkState();
    });

    $(document).on('change', '.game-bulk-check', updateBulkState);

    $(document).ready(function () {
        updateBulkState();
        if ($.fn.DataTable) {
            $('.games-record-table').DataTable({
                pageLength: 25,
                lengthChange: false,
                ordering: true,
                autoWidth: false
            });
        }
    });
})(jQuery);
</script>
