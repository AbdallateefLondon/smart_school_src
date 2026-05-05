<?php
$selected_question_id = isset($selected_question_id) ? (int) $selected_question_id : 0;
$selected_class_id = isset($selected_class_id) ? (int) $selected_class_id : 0;
$selected_section_id = isset($selected_section_id) ? (int) $selected_section_id : 0;
$selected_evaluation_status = isset($selected_evaluation_status) ? (string) $selected_evaluation_status : '';
$selected_per_page = isset($selected_per_page) ? (string) $selected_per_page : '10';
$current_page = isset($current_page) ? (int) $current_page : 1;
$total_pages = isset($total_pages) ? (int) $total_pages : 1;
$total_rows = isset($total_rows) ? (int) $total_rows : 0;
$page_start = isset($page_start) ? (int) $page_start : 0;
$page_end = isset($page_end) ? (int) $page_end : 0;
$descriptive_attachment = function ($row) {
    if (empty($row['answer_json'])) {
        return array();
    }
    $decoded = json_decode($row['answer_json'], true);
    if (!is_array($decoded) || empty($decoded['attachment']) || !is_array($decoded['attachment'])) {
        return array();
    }
    return $decoded['attachment'];
};
$query_builder = function ($target_page = 1) use ($game, $selected_question_id, $selected_class_id, $selected_section_id, $selected_evaluation_status, $selected_per_page) {
    $params = array(
        'question_id'        => $selected_question_id ?: '',
        'class_id'           => $selected_class_id ?: '',
        'section_id'         => $selected_section_id ?: '',
        'evaluation_status'  => $selected_evaluation_status,
        'per_page'           => $selected_per_page,
    );
    if ($selected_per_page !== 'all') {
        $params['page'] = max(1, (int) $target_page);
    }
    return site_url('admin/games/evaluation/' . (int) $game['id']) . '?' . http_build_query($params);
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-pencil-square-o"></i> Descriptive Evaluation</h1>
    </section>
    <section class="content">
        <?php echo $this->session->flashdata('msg'); ?>
        <div class="box box-primary">
            <div class="box-header ptbnull">
                <h3 class="box-title titlefix"><?php echo html_escape($game['title']); ?></h3>
                <div class="box-tools pull-right">
                    <a href="<?php echo site_url('admin/games/view/' . (int) $game['id']); ?>" class="btn btn-default btn-sm">Back</a>
                    <a href="<?php echo site_url('report/games?game_id=' . (int) $game['id']); ?>" class="btn btn-primary btn-sm"><i class="fa fa-bar-chart"></i> Reports</a>
                </div>
            </div>
            <div class="box-body">
                <form method="get" class="row">
                    <div class="form-group col-md-3">
                        <label>Question</label>
                        <select name="question_id" class="form-control">
                            <option value="">All Descriptive Questions</option>
                            <?php foreach ((array) $questions as $question) { ?>
                                <option value="<?php echo (int) $question['id']; ?>" <?php echo $selected_question_id === (int) $question['id'] ? 'selected' : ''; ?>>
                                    <?php echo html_escape($question['question_text']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Class</label>
                        <select name="class_id" id="evaluationClassId" class="form-control">
                            <option value="">All Classes</option>
                            <?php foreach ((array) $classlist as $class) { ?>
                                <option value="<?php echo (int) $class['id']; ?>" <?php echo $selected_class_id === (int) $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo html_escape($class['class']); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Section</label>
                        <select name="section_id" id="evaluationSectionId" class="form-control">
                            <option value="">All Sections</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label>Status</label>
                        <select name="evaluation_status" class="form-control">
                            <option value="" <?php echo $selected_evaluation_status === '' ? 'selected' : ''; ?>>All</option>
                            <option value="pending" <?php echo $selected_evaluation_status === 'pending' ? 'selected' : ''; ?>>Pending Evaluation</option>
                            <option value="evaluated" <?php echo $selected_evaluation_status === 'evaluated' ? 'selected' : ''; ?>>Evaluated</option>
                        </select>
                    </div>
                    <div class="form-group col-md-1">
                        <label>Per Page</label>
                        <select name="per_page" class="form-control">
                            <?php foreach (array('10', '20', '50', 'all') as $per_page_option) { ?>
                                <option value="<?php echo $per_page_option; ?>" <?php echo $selected_per_page === $per_page_option ? 'selected' : ''; ?>>
                                    <?php echo $per_page_option === 'all' ? 'All' : $per_page_option; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
                            <a href="<?php echo site_url('admin/games/evaluation/' . (int) $game['id']); ?>" class="btn btn-default">Reset</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-header ptbnull">
                <h3 class="box-title titlefix">Submitted Descriptive Answers</h3>
                <div class="box-tools pull-right">
                    <span class="text-muted small">
                        <?php if ($total_rows > 0) { ?>
                            Showing <?php echo (int) $page_start; ?>-<?php echo (int) $page_end; ?> of <?php echo (int) $total_rows; ?>
                        <?php } else { ?>
                            0 answers
                        <?php } ?>
                    </span>
                </div>
            </div>
            <div class="box-body">
                <?php if (empty($evaluation_rows)) { ?>
                    <div class="alert alert-info">No descriptive answers match the selected criteria yet.</div>
                <?php } else { ?>
                    <?php foreach ((array) $evaluation_rows as $row) { ?>
                        <div class="evaluation-card">
                            <div class="evaluation-card-head">
                                <div>
                                    <strong><?php echo html_escape($this->customlib->getFullName($row['firstname'], $row['middlename'], $row['lastname'], $sch_setting->middlename, $sch_setting->lastname)); ?></strong>
                                    <span class="text-muted small"><?php echo html_escape($row['admission_no']); ?></span><br>
                                    <span class="text-muted"><?php echo html_escape($row['class'] . ' - ' . $row['section']); ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="label <?php echo $row['evaluation_status'] === 'evaluated' ? 'label-success' : 'label-warning'; ?>">
                                        <?php echo html_escape(ucwords(str_replace('_', ' ', $row['evaluation_status']))); ?>
                                    </span><br>
                                    <span class="text-muted small">Attempt <?php echo (int) $row['attempt_no']; ?></span><br>
                                    <span class="text-muted small">Submitted: <?php echo html_escape($row['submitted_at']); ?></span>
                                </div>
                            </div>
                            <div class="evaluation-question">
                                <strong>Question</strong>
                                <div><?php echo nl2br(html_escape($row['question_text'])); ?></div>
                            </div>
                            <div class="evaluation-answer">
                                <strong>Student Answer</strong>
                                <div class="descriptive-answer-render"><?php echo trim((string) $row['answer_text']) !== '' ? $row['answer_text'] : '<span class="text-muted">No written answer submitted.</span>'; ?></div>
                                <?php $attachment = $descriptive_attachment($row); ?>
                                <?php if (!empty($attachment['path'])) { ?>
                                    <div class="evaluation-attachment">
                                        <div class="small text-muted mb5"><strong>Attachment:</strong> <?php echo html_escape(!empty($attachment['name']) ? $attachment['name'] : basename($attachment['path'])); ?></div>
                                        <div class="evaluation-attachment-actions">
                                            <a href="<?php echo base_url($attachment['path']); ?>" target="_blank" rel="noopener" class="btn btn-default btn-xs">
                                                <i class="fa fa-eye"></i> View Attachment
                                            </a>
                                            <a href="<?php echo base_url($attachment['path']); ?>" download class="btn btn-primary btn-xs">
                                                <i class="fa fa-download"></i> Download Attachment
                                            </a>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                            <form method="post" action="<?php echo site_url('admin/games/save_evaluation'); ?>" class="evaluation-form">
                                <input type="hidden" name="answer_id" value="<?php echo (int) $row['id']; ?>">
                                <div class="row">
                                    <div class="form-group col-md-3">
                                        <label>Marks</label>
                                        <input type="number" min="0" max="<?php echo html_escape($row['max_points']); ?>" step="0.5" name="marks" class="form-control" value="<?php echo $row['awarded_points'] !== null ? html_escape($row['awarded_points']) : ''; ?>">
                                        <p class="text-muted small">Maximum: <?php echo html_escape($row['max_points']); ?></p>
                                    </div>
                                    <div class="form-group col-md-9">
                                        <label>Teacher Remark / Feedback</label>
                                        <textarea name="remark" class="form-control" rows="3" placeholder="Add feedback for the student"><?php echo html_escape($row['teacher_remark']); ?></textarea>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="submit" class="btn btn-primary" data-loading-text="<i class='fa fa-spinner fa-spin'></i> Saving">Save Evaluation</button>
                                </div>
                            </form>
                        </div>
                    <?php } ?>
                    <?php if ($selected_per_page !== 'all' && $total_pages > 1) { ?>
                        <?php
                        $window_start = max(1, $current_page - 3);
                        $window_end = min($total_pages, $current_page + 3);
                        if ($window_end - $window_start < 6) {
                            $window_start = max(1, min($window_start, $total_pages - 6));
                            $window_end = min($total_pages, max($window_end, $window_start + 6));
                        }
                        ?>
                        <nav class="evaluation-pagination-wrapper text-center" aria-label="Evaluation pagination">
                            <ul class="pagination evaluation-pagination">
                                <li class="<?php echo $current_page <= 1 ? 'disabled' : ''; ?>">
                                    <a href="<?php echo $current_page <= 1 ? '#' : $query_builder($current_page - 1); ?>" <?php echo $current_page <= 1 ? 'tabindex="-1"' : ''; ?>>Previous</a>
                                </li>
                                <?php for ($page_no = $window_start; $page_no <= $window_end; $page_no++) { ?>
                                    <li class="<?php echo $page_no === $current_page ? 'active' : ''; ?>">
                                        <a href="<?php echo $query_builder($page_no); ?>"><?php echo $page_no; ?></a>
                                    </li>
                                <?php } ?>
                                <li class="<?php echo $current_page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a href="<?php echo $current_page >= $total_pages ? '#' : $query_builder($current_page + 1); ?>" <?php echo $current_page >= $total_pages ? 'tabindex="-1"' : ''; ?>>Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </section>
</div>
<style>
.evaluation-card { border: 1px solid var(--games-border-color); border-radius: 6px; background: var(--games-card-bg); color: var(--games-body-color); padding: 15px; margin-bottom: 15px; }
.evaluation-card-head { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.evaluation-question,
.evaluation-answer { margin-bottom: 12px; padding: 10px 12px; border-radius: 4px; background: var(--games-soft-bg); border: 1px solid var(--games-border-color); }
.descriptive-answer-render p:last-child { margin-bottom: 0; }
.evaluation-attachment { margin-top: 8px; }
.evaluation-attachment-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px; }
.evaluation-pagination-wrapper { margin-top: 20px; }
.evaluation-pagination { margin: 0; }
.mb5 { margin-bottom: 5px; }
@media (max-width: 767px) {
    .evaluation-card-head { display: block; }
}
</style>
<script>
(function ($) {
    'use strict';

    function loadSections(classId, selectedSectionId) {
        var $section = $('#evaluationSectionId');
        $section.empty().append($('<option>', {value: '', text: 'All Sections'}));
        if (!classId) {
            return;
        }
        $.ajax({
            type: 'GET',
            url: '<?php echo base_url(); ?>sections/getByClass',
            data: {class_id: classId},
            dataType: 'json',
            success: function (data) {
                $.each(data || [], function (_, row) {
                    var option = $('<option>', {value: row.section_id, text: row.section});
                    if (String(selectedSectionId) === String(row.section_id)) {
                        option.prop('selected', true);
                    }
                    $section.append(option);
                });
            }
        });
    }

    $(document).on('change', '#evaluationClassId', function () {
        loadSections($(this).val(), 0);
    });

    $(document).on('submit', '.evaluation-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        var $button = $form.find('button[type="submit"]');
        $.ajax({
            type: 'POST',
            url: $form.attr('action'),
            data: $form.serialize(),
            dataType: 'json',
            beforeSend: function () {
                $button.button('loading');
            },
            success: function (response) {
                if (response && response.status) {
                    successMsg(response.message || 'Saved successfully.');
                } else {
                    errorMsg(response && response.message ? response.message : 'Could not save evaluation.');
                }
            },
            error: function () {
                errorMsg('Could not save evaluation.');
            },
            complete: function () {
                $button.button('reset');
            }
        });
    });

    $(document).ready(function () {
        loadSections($('#evaluationClassId').val(), '<?php echo (int) $selected_section_id; ?>');
    });
})(jQuery);
</script>
