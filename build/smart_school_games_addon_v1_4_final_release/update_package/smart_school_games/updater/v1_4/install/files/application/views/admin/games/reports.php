<?php
$class_options   = array();
$section_options = array();
foreach ($class_sections as $class_section) {
    $class_id = (int) $class_section['class_id'];
    if (!isset($class_options[$class_id])) {
        $class_options[$class_id] = $class_section['class'];
    }
    $section_options[] = array(
        'class_id'   => $class_id,
        'section_id' => (int) $class_section['section_id'],
        'section'    => $class_section['section'],
    );
}
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-bar-chart"></i> <?php echo html_escape($title); ?></h1>
    </section>
    <section class="content">
        <div class="box box-primary">
            <div class="box-header ptbnull">
                <h3 class="box-title titlefix">Quiz Report Filters</h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="form-group col-md-3">
                        <label>Class</label><small class="req"> *</small>
                        <select id="report_class_id" class="form-control">
                            <option value="">Select Class</option>
                            <?php foreach ($class_options as $class_id => $class_name) { ?>
                                <option value="<?php echo (int) $class_id; ?>"><?php echo html_escape($class_name); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Section</label><small class="req"> *</small>
                        <select id="report_section_id" class="form-control" disabled>
                            <option value="">Select Section</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Quiz Type</label><small class="req"> *</small>
                        <select id="report_game_type_id" class="form-control">
                            <option value="">Select Quiz Type</option>
                            <?php foreach ($game_types as $type) { ?>
                                <option value="<?php echo (int) $type['id']; ?>"><?php echo html_escape($type['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Quiz</label><small class="req"> *</small>
                        <select id="report_game_id" class="form-control" disabled>
                            <option value="">Select Quiz</option>
                        </select>
                    </div>
                </div>
                <div class="text-right">
                    <button type="button" id="loadReport" class="btn btn-primary"><i class="fa fa-search"></i> Load Report</button>
                </div>
            </div>
        </div>

        <div id="reportEmpty" class="alert alert-info">
            Select Class, Section, Quiz Type, and Quiz to load the report.
        </div>

        <div id="reportContent" class="hidden">
            <div class="row">
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-aqua"><div class="inner"><h3 id="sumParticipants">0</h3><p>Participants</p></div><div class="icon"><i class="fa fa-users"></i></div></div>
                </div>
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-green"><div class="inner"><h3 id="sumCompleted">0</h3><p>Completed</p></div><div class="icon"><i class="fa fa-check"></i></div></div>
                </div>
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-yellow"><div class="inner"><h3 id="sumPending">0</h3><p>Pending</p></div><div class="icon"><i class="fa fa-hourglass-half"></i></div></div>
                </div>
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-purple"><div class="inner"><h3 id="sumLeaderboard">0</h3><p>Ranked</p></div><div class="icon"><i class="fa fa-trophy"></i></div></div>
                </div>
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-teal"><div class="inner"><h3 id="sumAchievements">0</h3><p>Achievements</p></div><div class="icon"><i class="fa fa-certificate"></i></div></div>
                </div>
                <div class="col-md-2 col-sm-4">
                    <div class="small-box bg-red"><div class="inner"><h3 id="sumAttempts">0</h3><p>Attempts</p></div><div class="icon"><i class="fa fa-history"></i></div></div>
                </div>
            </div>

            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#participantsTab" data-toggle="tab">Participants</a></li>
                    <li><a href="#leaderboardTab" data-toggle="tab">Leaderboard</a></li>
                    <li><a href="#achievementsTab" data-toggle="tab">Achievements</a></li>
                    <li><a href="#attemptsTab" data-toggle="tab">Attempts</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane active" id="participantsTab">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover report-table" id="participantsTable">
                                <thead><tr><th>Student Name</th><th>Class / Section</th><th>Points</th><th>Score</th><th>Percentage</th><th>Rank</th><th>Level</th><th>Attempts</th><th>Status</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="leaderboardTab">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover report-table" id="leaderboardTable">
                                <thead><tr><th>Rank</th><th>Student Name</th><th>Points</th><th>Total Points</th><th>Level</th><th>Progress</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="achievementsTab">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover report-table" id="achievementsTable">
                                <thead><tr><th>Student Name</th><th>Achievement</th><th>Points</th><th>Rank / Badge</th><th>Awarded</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane" id="attemptsTab">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover report-table" id="attemptsTable">
                                <thead><tr><th>Student Name</th><th>Attempt</th><th>Time Taken</th><th>Score</th><th>Percentage</th><th>Status</th><th>Submitted</th></tr></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.report-table td, .report-table th { vertical-align: middle !important; }
.status-completed { color: var(--games-success); font-weight: 600; }
.status-pending { color: var(--games-warning); font-weight: 600; }
</style>
<script>
(function ($) {
    'use strict';
    var sectionOptions = <?php echo json_encode($section_options); ?>;
    var gamesUrl = '<?php echo site_url('admin/gamereports/games'); ?>';
    var dataUrl = '<?php echo site_url('admin/gamereports/data'); ?>';

    function escapeHtml(value) {
        return $('<div>').text(value === null || value === undefined ? '' : value).html();
    }

    function filters() {
        return {
            class_id: $('#report_class_id').val(),
            section_id: $('#report_section_id').val(),
            game_type_id: $('#report_game_type_id').val(),
            game_id: $('#report_game_id').val()
        };
    }

    function refreshSections() {
        var classId = $('#report_class_id').val();
        var $section = $('#report_section_id');
        $section.empty().append($('<option>', {value: '', text: 'Select Section'}));
        $.each(sectionOptions, function (_, item) {
            if (String(item.class_id) === String(classId)) {
                $section.append($('<option>', {value: item.section_id, text: item.section}));
            }
        });
        $section.prop('disabled', !classId);
        resetGames();
    }

    function resetGames() {
        $('#report_game_id').empty().append($('<option>', {value: '', text: 'Select Quiz'})).prop('disabled', true);
        $('#reportContent').addClass('hidden');
        $('#reportEmpty').removeClass('hidden').text('Select Class, Section, Quiz Type, and Quiz to load the report.');
    }

    function refreshGames() {
        var f = filters();
        resetGames();
        if (!f.class_id || !f.section_id || !f.game_type_id) {
            return;
        }
        $.getJSON(gamesUrl, f, function (response) {
            var $game = $('#report_game_id');
            $.each(response.data || [], function (_, game) {
                $game.append($('<option>', {value: game.id, text: game.title}));
            });
            $game.prop('disabled', false);
        });
    }

    function renderLevel(row) {
        var tier = row.level_tier || 'basic';
        var labelClass = tier === 'advanced' ? 'label-success' : (tier === 'intermediate' ? 'label-info' : 'label-default');
        return '<span class="label ' + labelClass + '">' + escapeHtml(row.level_label || '') + '</span>';
    }

    function renderProgress(row) {
        var percent = parseInt(row.progress_percent || 0, 10);
        return '<div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:' + percent + '%"></div></div><span class="small text-muted">' + escapeHtml(row.progress_label || '') + '</span>';
    }

    function reportTitle(label) {
        var game = $('#report_game_id option:selected').text() || 'Quiz';
        return label + ' - ' + game;
    }

    function reportContext() {
        return 'Game: ' + ($('#report_game_id option:selected').text() || '') +
            ' | Class: ' + ($('#report_class_id option:selected').text() || '') +
            ' | Section: ' + ($('#report_section_id option:selected').text() || '');
    }

    function renderStatus(data) {
        var status = data || '';
        var statusClass = status === 'completed' ? 'status-completed' : 'status-pending';
        return '<span class="' + statusClass + '">' + escapeHtml(status) + '</span>';
    }

    function renderClassSection(data, type, row) {
        return escapeHtml((row.class || '') + (row.section ? ' - ' + row.section : ''));
    }

    function renderPercent(data) {
        if (data === null || data === undefined || data === '') {
            return '';
        }
        return escapeHtml(data) + '%';
    }

    function exportButtons(title) {
        return [
            {extend: 'copy', title: title, messageTop: reportContext()},
            {extend: 'csvHtml5', title: title, messageTop: reportContext()},
            {extend: 'excelHtml5', title: title, messageTop: reportContext()},
            {extend: 'pdfHtml5', title: title, messageTop: reportContext(), orientation: 'landscape', pageSize: 'A4'},
            {extend: 'print', title: title, messageTop: reportContext()}
        ];
    }

    function destroyReportTable(selector) {
        if (!$.fn.DataTable) {
            return;
        }
        var table = $(selector);
        if ($.fn.DataTable.isDataTable(table)) {
            table.DataTable().clear().destroy();
        }
        table.find('tbody').empty();
    }

    function initReportTable(selector, rows, columns, title) {
        rows = $.isArray(rows) ? rows : [];
        destroyReportTable(selector);
        if (!$.fn.DataTable) {
            return;
        }
        $(selector).DataTable({
            data: rows,
            columns: columns,
            pageLength: 25,
            ordering: true,
            searching: true,
            lengthChange: false,
            autoWidth: false,
            dom: 'Bfrtip',
            buttons: exportButtons(title),
            language: {
                emptyTable: 'No records found.'
            }
        });
    }

    function resetReportTables() {
        destroyReportTable('#participantsTable');
        destroyReportTable('#leaderboardTable');
        destroyReportTable('#achievementsTable');
        destroyReportTable('#attemptsTable');
    }

    var reportColumns = {
        participants: [
            {data: 'student_name', defaultContent: ''},
            {data: null, defaultContent: '', render: renderClassSection},
            {data: 'points', defaultContent: ''},
            {data: 'score', defaultContent: ''},
            {data: 'percentage', defaultContent: '', render: renderPercent},
            {data: 'rank', defaultContent: ''},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderLevel(row); }},
            {data: 'attempts_count', defaultContent: ''},
            {data: 'status', defaultContent: '', render: renderStatus}
        ],
        leaderboard: [
            {data: 'rank_position', defaultContent: ''},
            {data: 'student_name', defaultContent: ''},
            {data: 'points', defaultContent: ''},
            {data: 'total_points', defaultContent: ''},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderLevel(row); }},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderProgress(row); }}
        ],
        achievements: [
            {data: 'student_name', defaultContent: ''},
            {data: 'title', defaultContent: ''},
            {data: 'points', defaultContent: ''},
            {data: null, defaultContent: '', render: function (data, type, row) { return escapeHtml(row.rank || row.badge_icon || row.achievement_type || ''); }},
            {data: 'awarded_at', defaultContent: ''}
        ],
        attempts: [
            {data: 'student_name', defaultContent: ''},
            {data: 'attempt_no', defaultContent: ''},
            {data: 'duration_seconds', defaultContent: ''},
            {data: 'score', defaultContent: ''},
            {data: 'percentage', defaultContent: '', render: renderPercent},
            {data: 'status', defaultContent: ''},
            {data: 'submitted_at', defaultContent: ''}
        ]
    };

    function initReportTables(data) {
        initReportTable('#participantsTable', data.participants, reportColumns.participants, reportTitle('Participants'));
        initReportTable('#leaderboardTable', data.leaderboard, reportColumns.leaderboard, reportTitle('Leaderboard'));
        initReportTable('#achievementsTable', data.achievements, reportColumns.achievements, reportTitle('Achievements'));
        initReportTable('#attemptsTable', data.attempts, reportColumns.attempts, reportTitle('Attempts'));
    }

    function loadReport() {
        var f = filters();
        if (!f.class_id || !f.section_id || !f.game_type_id || !f.game_id) {
            $('#reportContent').addClass('hidden');
            $('#reportEmpty').removeClass('hidden').text('Select Class, Section, Quiz Type, and Quiz to load the report.');
            return;
        }

        $('#reportEmpty').removeClass('hidden').text('Loading report...');
        $('#reportContent').addClass('hidden');

        $.getJSON(dataUrl, f, function (response) {
            if (!response.status) {
                $('#reportEmpty').removeClass('hidden').text(response.message || 'Could not load report.');
                return;
            }

            var data = response.data || {};
            var summary = data.summary || {};
            resetReportTables();
            $('#sumParticipants').text(summary.participants || 0);
            $('#sumCompleted').text(summary.completed || 0);
            $('#sumPending').text(summary.pending || 0);
            $('#sumLeaderboard').text(summary.leaderboard || 0);
            $('#sumAchievements').text(summary.achievements || 0);
            $('#sumAttempts').text(summary.attempts || 0);

            $('#reportEmpty').addClass('hidden');
            $('#reportContent').removeClass('hidden');
            initReportTables(data);
        });
    }

    $(document).ready(function () {
        $('#report_class_id').on('change', refreshSections);
        $('#report_section_id, #report_game_type_id').on('change', refreshGames);
        $('#report_game_id').on('change', function () {
            $('#reportContent').addClass('hidden');
            $('#reportEmpty').removeClass('hidden').text('Click Load Report to view results.');
        });
        $('#loadReport').on('click', loadReport);
        $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
            if ($.fn.DataTable) {
                $.fn.dataTable.tables({visible: true, api: true}).columns.adjust();
            }
        });
    });
})(jQuery);
</script>
