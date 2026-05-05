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
$initial_filters = isset($initial_filters) && is_array($initial_filters) ? $initial_filters : array();
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <?php $this->load->view('reports/_online_examinations'); ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box removeboxmius">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-search"></i> Select Criteria</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="form-group col-md-3">
                                <label>Class</label><small class="req"> *</small>
                                <select id="report_class_id" class="form-control">
                                    <option value="">Select Class</option>
                                    <?php foreach ($class_options as $class_id => $class_name) { ?>
                                        <option value="<?php echo (int) $class_id; ?>" <?php echo !empty($initial_filters['class_id']) && (int) $initial_filters['class_id'] === (int) $class_id ? 'selected' : ''; ?>>
                                            <?php echo html_escape($class_name); ?>
                                        </option>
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
                                        <option value="<?php echo (int) $type['id']; ?>" <?php echo !empty($initial_filters['game_type_id']) && (int) $initial_filters['game_type_id'] === (int) $type['id'] ? 'selected' : ''; ?>>
                                            <?php echo html_escape($type['name']); ?>
                                        </option>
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

                    <div id="reportEmpty" class="alert alert-info m-15">
            Select Class, Section, Quiz Type, and Quiz to load the report.
                    </div>

                    <div id="reportContent" class="hidden">
                        <div class="box-body">
                            <div class="row">
                                <div class="col-md-2 col-sm-4">
                                    <div class="small-box bg-aqua"><div class="inner"><h3 id="sumParticipants">0</h3><p>Students</p></div><div class="icon"><i class="fa fa-users"></i></div></div>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <div class="small-box bg-green"><div class="inner"><h3 id="sumCompleted">0</h3><p>Completed</p></div><div class="icon"><i class="fa fa-check"></i></div></div>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <div class="small-box bg-yellow"><div class="inner"><h3 id="sumPending">0</h3><p>Pending</p></div><div class="icon"><i class="fa fa-hourglass-half"></i></div></div>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <div class="small-box bg-gray"><div class="inner"><h3 id="sumUnassigned">0</h3><p>Not Assigned</p></div><div class="icon"><i class="fa fa-user-times"></i></div></div>
                                </div>
                                <div class="col-md-2 col-sm-4">
                                    <div class="small-box bg-purple"><div class="inner"><h3 id="sumLeaderboard">0</h3><p>Ranked</p></div><div class="icon"><i class="fa fa-trophy"></i></div></div>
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
                                                <thead>
                                                    <tr>
                                                        <th>Student Name</th>
                                                        <th>Class / Section</th>
                                                        <th>Assignment</th>
                                                        <th>Points</th>
                                                        <th>Score</th>
                                                        <th>Percentage</th>
                                                        <th>Rank</th>
                                                        <th>Level</th>
                                                        <th>Attempts</th>
                                                        <th>Status</th>
                                                        <th class="noExport">Action</th>
                                                    </tr>
                                                </thead>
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
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div id="gameResultModal" class="modal fade" role="dialog">
    <div class="modal-dialog pup100" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Quiz Result Review</h4>
            </div>
            <div class="modal-body">
                <div class="game-result-body"></div>
            </div>
        </div>
    </div>
</div>

<style>
.report-table td, .report-table th { vertical-align: middle !important; }
.report-table th { white-space: nowrap; }
.report-table .text-right { text-align: right; }
.report-table .text-center { text-align: center; }
.report-table .level-cell .label { display: inline-block; max-width: 100%; white-space: normal; }
.report-table .progress-cell { min-width: 180px; }
.report-table .student-cell { min-width: 180px; }
.report-table .datatable-badge { display: inline-block; min-width: 72px; text-align: center; }
#leaderboardTable td, #leaderboardTable th { white-space: nowrap; }
#leaderboardTable .rank-pill {
    background: #eef3ff;
    border-radius: 999px;
    color: #3c8dbc;
    display: inline-block;
    font-weight: 700;
    min-width: 36px;
    padding: 4px 10px;
    text-align: center;
}
#leaderboardTable .student-cell { min-width: 200px; }
#leaderboardTable .progress-wrap { min-width: 220px; }
.dt-buttons { margin-bottom: 10px; }
.status-completed { color: var(--games-success); font-weight: 600; }
.status-pending { color: var(--games-warning); font-weight: 600; }
.status-pending_evaluation { color: #d58512; font-weight: 700; }
.status-not_assigned { color: var(--games-muted-color); font-weight: 600; }
.m-15 { margin: 15px; }
</style>
<script>
(function ($) {
    'use strict';
    var sectionOptions = <?php echo json_encode($section_options); ?>;
    var initialFilters = <?php echo json_encode($initial_filters); ?>;
    var gamesUrl = '<?php echo site_url('report/gamesreportgames'); ?>';
    var dataUrl = '<?php echo site_url('report/gamesreportdata'); ?>';
    var resultUrl = '<?php echo site_url('report/gamestudentresult'); ?>';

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

    function refreshSections(selectedSectionId) {
        var classId = $('#report_class_id').val();
        var $section = $('#report_section_id');
        $section.empty().append($('<option>', {value: '', text: 'Select Section'}));
        $.each(sectionOptions, function (_, item) {
            if (String(item.class_id) === String(classId)) {
                var option = $('<option>', {value: item.section_id, text: item.section});
                if (String(selectedSectionId) === String(item.section_id)) {
                    option.prop('selected', true);
                }
                $section.append(option);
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

    function refreshGames(selectedGameId, onComplete) {
        var f = filters();
        resetGames();
        if (!f.class_id || !f.section_id || !f.game_type_id) {
            if ($.isFunction(onComplete)) {
                onComplete();
            }
            return;
        }
        $.getJSON(gamesUrl, f, function (response) {
            var $game = $('#report_game_id');
            $.each(response.data || [], function (_, game) {
                var option = $('<option>', {value: game.id, text: game.title});
                if (String(selectedGameId) === String(game.id)) {
                    option.prop('selected', true);
                }
                $game.append(option);
            });
            $game.prop('disabled', false);
            if ($.isFunction(onComplete)) {
                onComplete();
            }
        });
    }

    function renderLevel(row) {
        var tier = row.level_tier || 'basic';
        var labelClass = tier === 'advanced' ? 'label-success' : (tier === 'intermediate' ? 'label-info' : 'label-default');
        return '<div class="level-cell"><span class="label ' + labelClass + '">' + escapeHtml(row.level_label || '') + '</span></div>';
    }

    function renderProgress(row) {
        var percent = parseInt(row.progress_percent || 0, 10);
        return '<div class="progress-wrap"><div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:' + percent + '%"></div></div><span class="small text-muted">' + escapeHtml(row.progress_label || '') + '</span></div>';
    }

    function reportTitle(label) {
        var game = $('#report_game_id option:selected').text() || 'Quiz';
        return label + ' - ' + game;
    }

    function reportContext() {
        return 'Quiz: ' + ($('#report_game_id option:selected').text() || '') +
            ' | Class: ' + ($('#report_class_id option:selected').text() || '') +
            ' | Section: ' + ($('#report_section_id option:selected').text() || '');
    }

    function renderStatus(data) {
        var status = data || '';
        var statusClass = 'status-' + status;
        return '<span class="' + statusClass + '">' + escapeHtml(status.replace('_', ' ')) + '</span>';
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

    function renderAssignment(data) {
        var labelClass = data === 'assigned' ? 'label-success' : 'label-default';
        return '<span class="label datatable-badge ' + labelClass + '">' + escapeHtml(data.replace('_', ' ')) + '</span>';
    }

    function renderNumeric(data) {
        if (data === null || data === undefined || data === '') {
            return '';
        }
        return '<span class="text-right">' + escapeHtml(data) + '</span>';
    }

    function renderRank(data) {
        if (data === null || data === undefined || data === '') {
            return '';
        }
        return '<span class="rank-pill">' + escapeHtml(data) + '</span>';
    }

    function renderParticipantAction(data, type, row) {
        if (!row.attempts_count || String(row.attempts_count) === '0') {
            return '';
        }
        return '<button type="button" class="btn btn-primary btn-xs game-student-result" data-game-id="' + escapeHtml(filters().game_id) + '" data-student-session-id="' + escapeHtml(row.student_session_id) + '"><i class="fa fa-eye"></i> View</button>';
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
            {data: 'student_name', defaultContent: '', className: 'student-cell'},
            {data: null, defaultContent: '', render: renderClassSection},
            {data: 'assignment_status', defaultContent: '', render: renderAssignment, className: 'text-center'},
            {data: 'points', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: 'score', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: 'percentage', defaultContent: '', render: renderPercent, className: 'text-right'},
            {data: 'rank', defaultContent: '', render: renderRank, className: 'text-center'},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderLevel(row); }, className: 'text-center'},
            {data: 'attempts_count', defaultContent: '', render: renderNumeric, className: 'text-center'},
            {data: 'status', defaultContent: '', render: renderStatus},
            {data: null, defaultContent: '', orderable: false, render: renderParticipantAction}
        ],
        leaderboard: [
            {data: 'rank_position', defaultContent: '', render: renderRank, className: 'text-center'},
            {data: 'student_name', defaultContent: '', className: 'student-cell'},
            {data: 'points', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: 'total_points', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderLevel(row); }, className: 'text-center'},
            {data: null, defaultContent: '', render: function (data, type, row) { return renderProgress(row); }, className: 'progress-cell'}
        ],
        achievements: [
            {data: 'student_name', defaultContent: '', className: 'student-cell'},
            {data: 'title', defaultContent: ''},
            {data: 'points', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: null, defaultContent: '', render: function (data, type, row) { return escapeHtml(row.rank || row.rank_title || row.badge_icon || row.achievement_type || ''); }},
            {data: 'awarded_at', defaultContent: ''}
        ],
        attempts: [
            {data: 'student_name', defaultContent: '', className: 'student-cell'},
            {data: 'attempt_no', defaultContent: '', className: 'text-center'},
            {data: 'duration_seconds', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: 'score', defaultContent: '', render: renderNumeric, className: 'text-right'},
            {data: 'percentage', defaultContent: '', render: renderPercent, className: 'text-right'},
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
            var participants = data.participants || [];
            resetReportTables();
            $('#sumParticipants').text(summary.participants || 0);
            $('#sumCompleted').text(summary.completed || 0);
            $('#sumPending').text(summary.pending || 0);
            $('#sumUnassigned').text(participants.filter(function (row) { return row.assignment_status === 'not_assigned'; }).length);
            $('#sumLeaderboard').text(summary.leaderboard || 0);
            $('#sumAttempts').text(summary.attempts || 0);

            $('#reportEmpty').addClass('hidden');
            $('#reportContent').removeClass('hidden');
            initReportTables(data);
        });
    }

    function popupPrint(data) {
        var frame = $('<iframe />');
        frame[0].name = 'frame1';
        frame.css({'position': 'absolute', 'top': '-1000000px'});
        $('body').append(frame);
        var frameDoc = frame[0].contentWindow ? frame[0].contentWindow : frame[0].contentDocument.document ? frame[0].contentDocument.document : frame[0].contentDocument;
        frameDoc.document.open();
        frameDoc.document.write('<html><head><title></title>');
        frameDoc.document.write('<link rel="stylesheet" href="<?php echo base_url('backend/dist/css/font-awesome.min.css'); ?>" type="text/css" media="all" />');
        frameDoc.document.write('</head><body>');
        frameDoc.document.write(data);
        frameDoc.document.write('</body></html>');
        frameDoc.document.close();
        setTimeout(function () {
            window.frames.frame1.focus();
            window.frames.frame1.print();
            frame.remove();
        }, 500);
    }

    $(document).on('click', '.game-student-result', function () {
        var $button = $(this);
        $.ajax({
            type: 'POST',
            url: resultUrl,
            dataType: 'json',
            data: {
                game_id: $button.data('game-id'),
                student_session_id: $button.data('student-session-id')
            },
            beforeSend: function () {
                $button.button('loading');
            },
            success: function (response) {
                if (response.status) {
                    $('.game-result-body').html(response.result);
                    $('#gameResultModal').modal('show');
                }
            },
            complete: function () {
                $button.button('reset');
            }
        });
    });

    $(document).on('click', '.print-game-result', function () {
        var $button = $(this);
        $.ajax({
            type: 'POST',
            url: resultUrl,
            dataType: 'json',
            data: {
                game_id: $button.data('game-id'),
                student_session_id: $button.data('student-session-id'),
                print: 'print'
            },
            beforeSend: function () {
                $button.button('loading');
            },
            success: function (response) {
                if (response.status) {
                    popupPrint(response.result);
                }
            },
            complete: function () {
                $button.button('reset');
            }
        });
    });

        $(document).ready(function () {
            $('#report_class_id').on('change', function () {
                refreshSections(0);
            });
            $('#report_section_id, #report_game_type_id').on('change', function () {
            refreshGames(initialFilters.game_id);
        });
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

        refreshSections(initialFilters.section_id || 0);
        if (initialFilters.game_type_id) {
            refreshGames(initialFilters.game_id || 0, function () {
                if (initialFilters.class_id && initialFilters.section_id && initialFilters.game_type_id && initialFilters.game_id) {
                    loadReport();
                }
            });
        }
    });
})(jQuery);
</script>
