<?php
$format_answer = function ($value) use (&$format_answer) {
    if (is_array($value)) {
        $is_pair_list = !empty($value) && is_array(reset($value)) && array_key_exists('left', reset($value)) && array_key_exists('right', reset($value));
        if ($is_pair_list) {
            $html = '<ul class="list-unstyled mb-0">';
            foreach ($value as $pair) {
                $html .= '<li><strong>' . html_escape(isset($pair['left']) ? $pair['left'] : '') . '</strong> → ' . html_escape(isset($pair['right']) ? $pair['right'] : '') . '</li>';
            }
            $html .= '</ul>';
            return $html;
        }

        $html = '<ol class="pl-20">';
        foreach ($value as $item) {
            $html .= '<li>' . $format_answer($item) . '</li>';
        }
        $html .= '</ol>';
        return $html;
    }

    $value = trim((string) $value);
    return $value === '' ? '<span class="text-muted">No answer</span>' : nl2br(html_escape($value));
};
$render_descriptive_answer = function ($detail) {
    $html = trim((string) (isset($detail['student_answer']) ? $detail['student_answer'] : ''));
    if ($html === '') {
        $html = '<span class="text-muted">No answer</span>';
    }
    if (!empty($detail['student_answer_attachment']) && is_array($detail['student_answer_attachment']) && !empty($detail['student_answer_attachment']['path'])) {
        $label = !empty($detail['student_answer_attachment']['name']) ? $detail['student_answer_attachment']['name'] : basename($detail['student_answer_attachment']['path']);
        $html .= '<div class="small text-muted mt-5"><strong>Attachment:</strong> <a href="' . html_escape(base_url($detail['student_answer_attachment']['path'])) . '" target="_blank" rel="noopener">' . html_escape($label) . '</a></div>';
    }
    return $html;
};
?>
<div class="game-result-review">
    <div class="row">
        <div class="col-md-8">
            <h4><?php echo html_escape($game['title']); ?></h4>
            <p class="text-muted mb-0"><?php echo html_escape(trim($student['firstname'] . ' ' . $student['middlename'] . ' ' . $student['lastname'])); ?><?php echo !empty($student['admission_no']) ? ' (' . html_escape($student['admission_no']) . ')' : ''; ?></p>
            <p class="text-muted"><?php echo html_escape($student['class'] . ' - ' . $student['section']); ?></p>
        </div>
        <div class="col-md-4 text-right">
            <button type="button" class="btn btn-primary btn-sm print-game-result" data-game-id="<?php echo (int) $game['id']; ?>" data-student-session-id="<?php echo (int) $student['student_session_id']; ?>">
                <i class="fa fa-print"></i> Print
            </button>
        </div>
    </div>

    <?php if (empty($attempts)) { ?>
            <div class="alert alert-info">This student has not submitted any attempt for this quiz.</div>
    <?php } else { ?>
        <div class="row game-result-summary">
            <div class="col-sm-3">
                <div class="summary-box">
                    <span class="summary-label">Attempts</span>
                    <strong><?php echo (int) $overall_summary['attempts_count']; ?></strong>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="summary-box">
                    <span class="summary-label">Best Percentage</span>
                    <strong><?php echo $overall_summary['best_percentage'] === null ? '--' : html_escape($overall_summary['best_percentage']) . '%'; ?></strong>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="summary-box">
                    <span class="summary-label">Average Percentage</span>
                    <strong><?php echo $overall_summary['average_percentage'] === null ? '--' : html_escape($overall_summary['average_percentage']) . '%'; ?></strong>
                </div>
            </div>
            <div class="col-sm-3">
                <div class="summary-box">
                    <span class="summary-label">Best Score / Points</span>
                    <strong><?php echo $overall_summary['best_score'] === null ? '--' : html_escape($overall_summary['best_score']); ?> / <?php echo $overall_summary['best_points'] === null ? '--' : html_escape($overall_summary['best_points']); ?></strong>
                </div>
            </div>
        </div>
        <?php foreach ($attempts as $attempt) { ?>
            <div class="panel panel-default">
                <div class="panel-heading">
                    <strong>Attempt <?php echo html_escape($attempt['attempt_no']); ?></strong>
                    <span class="pull-right">
                        Score: <?php echo html_escape($attempt['score']); ?>/<?php echo html_escape($attempt['max_score']); ?>
                        |
                        Points: <?php echo html_escape(isset($attempt['review']['points']) ? $attempt['review']['points'] : $attempt['score']); ?>
                        |
                        <?php echo html_escape($attempt['percentage']); ?>%
                    </span>
                </div>
                <div class="panel-body">
                    <div class="row mb-10">
                        <div class="col-sm-3"><strong>Started:</strong> <?php echo html_escape($attempt['started_at']); ?></div>
                        <div class="col-sm-3"><strong>Submitted:</strong> <?php echo html_escape($attempt['submitted_at']); ?></div>
                        <div class="col-sm-3"><strong>Duration:</strong> <?php echo html_escape($attempt['duration_seconds']); ?> sec</div>
                        <div class="col-sm-3"><strong>Status:</strong> <?php echo html_escape($attempt['status']); ?><br><strong>Percentage:</strong> <?php echo html_escape($attempt['percentage']); ?>%</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Question</th>
                                    <th>Student Answer</th>
                                    <th>Correct Answer</th>
                                    <th>Points</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ((array) $attempt['review']['details'] as $index => $detail) { ?>
                                    <tr>
                                        <td><?php echo (int) $index + 1; ?></td>
                                        <td>
                                            <strong><?php echo html_escape($detail['question_text']); ?></strong><br>
                                            <span class="text-muted small"><?php echo html_escape(ucwords(str_replace('_', ' ', $detail['question_type']))); ?></span>
                                            <?php if (!empty($detail['explanation'])) { ?>
                                                <div class="small text-muted mt-5"><?php echo nl2br(html_escape($detail['explanation'])); ?></div>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($detail['question_type'] === 'descriptive') { ?>
                                                <?php echo $render_descriptive_answer($detail); ?>
                                            <?php } else { ?>
                                                <?php echo $format_answer($detail['student_answer']); ?>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($detail['question_type'] === 'descriptive') { ?>
                                                <span class="text-muted">Teacher evaluation</span>
                                            <?php } else { ?>
                                                <?php echo $format_answer($detail['correct_answer']); ?>
                                            <?php } ?>
                                        </td>
                                        <td><?php echo html_escape($detail['earned_points']); ?> / <?php echo html_escape($detail['points']); ?></td>
                                        <td>
                                            <?php if ($detail['question_type'] === 'descriptive') { ?>
                                                <?php
                                                $eval_status = !empty($detail['evaluation_status']) ? $detail['evaluation_status'] : 'pending';
                                                $eval_class = $eval_status === 'evaluated' ? 'label-success' : 'label-warning';
                                                ?>
                                                <span class="label <?php echo $eval_class; ?>">
                                                    <?php echo html_escape(ucwords(str_replace('_', ' ', $eval_status))); ?>
                                                </span>
                                                <?php if (!empty($detail['teacher_remark'])) { ?>
                                                    <div class="small text-muted mt-5"><strong>Teacher Remark:</strong> <?php echo nl2br(html_escape($detail['teacher_remark'])); ?></div>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <span class="label <?php echo !empty($detail['is_correct']) ? 'label-success' : (!empty($detail['was_answered']) ? 'label-danger' : 'label-default'); ?>">
                                                    <?php echo !empty($detail['is_correct']) ? 'Correct' : (!empty($detail['was_answered']) ? 'Wrong' : 'Missed'); ?>
                                                </span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } ?>
</div>
<style>
.game-result-review .mb-0 { margin-bottom: 0; }
.game-result-review .mb-10 { margin-bottom: 10px; }
.game-result-review .mt-5 { margin-top: 5px; }
.game-result-review .pl-20 { padding-left: 20px; margin-bottom: 0; }
.game-result-review .game-result-summary { margin-bottom: 15px; }
.game-result-review .summary-box {
    background: #f7f7f7;
    border: 1px solid #e3e3e3;
    border-radius: 4px;
    min-height: 82px;
    padding: 12px;
}
.game-result-review .summary-label {
    color: #777;
    display: block;
    font-size: 12px;
    margin-bottom: 5px;
    text-transform: uppercase;
}
.game-result-review .summary-box strong {
    font-size: 18px;
}
</style>
