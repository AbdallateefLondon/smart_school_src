<?php
$image_url = function ($path) {
    $path = trim((string) $path);
    if ($path === '') {
        $path = 'backend/images/default.jpg';
    }
    return preg_match('/^https?:\/\//i', $path) ? $path : base_url($path);
};
$status = !empty($game['library_status']) ? $game['library_status'] : 'active';
$status_class = $status === 'active' ? 'label-success' : ($status === 'upcoming' ? 'label-info' : 'label-default');
$difficulty = !empty($game['difficulty']) ? $game['difficulty'] : 'easy';
$difficulty_class = $difficulty === 'hard' ? 'label-danger' : ($difficulty === 'medium' ? 'label-warning' : 'label-success');
$primary_challenge = !empty($game['featured_challenge']) ? $game['featured_challenge'] : (!empty($game['challenges']) ? $game['challenges'][0] : array());
$access_state = isset($access_state) && is_array($access_state) ? $access_state : array('allowed' => false, 'status' => 'inactive', 'message' => '');
$my_scores = !empty($game['my_scores']) && is_array($game['my_scores']) ? $game['my_scores'] : array();
$leaderboard_rows = !empty($game['leaderboard']) && is_array($game['leaderboard']) ? $game['leaderboard'] : array();
$published_attempt_reviews = !empty($game['published_attempt_reviews']) && is_array($game['published_attempt_reviews']) ? $game['published_attempt_reviews'] : array();
$attempt_summary = !empty($game['attempt_summary']) && is_array($game['attempt_summary']) ? $game['attempt_summary'] : array(
    'attempts_count' => 0,
    'submitted_count' => 0,
    'pending_evaluation' => 0,
    'has_submitted_attempt' => false,
);
$level_summary = isset($level_summary) && is_array($level_summary) ? $level_summary : array(
    'level_tier' => 'basic',
    'level_label' => 'Level 1 - Explorer',
    'total_points' => 0,
    'progress_percent' => 0,
);
$descriptive_attachment = function ($detail) {
    return !empty($detail['student_answer_attachment']) && is_array($detail['student_answer_attachment']) ? $detail['student_answer_attachment'] : array();
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="row">
            <div class="col-md-8">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-gamepad"></i> <?php echo html_escape($game['title']); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('user/games'); ?>" class="btn btn-default btn-sm">Back to Quiz Library</a>
                        </div>
                    </div>
                    <div class="box-body">
                        <img src="<?php echo html_escape($image_url($game['image'])); ?>" alt="<?php echo html_escape($game['title']); ?>" class="game-hero-image">
                        <div class="game-detail-badges">
                            <span class="label <?php echo $status_class; ?>"><?php echo html_escape(ucfirst($status)); ?></span>
                            <span class="label <?php echo $difficulty_class; ?>"><?php echo html_escape(ucfirst($difficulty)); ?></span>
                            <span class="label label-primary"><?php echo html_escape($game['game_type_name']); ?></span>
                        </div>
                        <h4>Description</h4>
                        <div><?php echo !empty($game['description']) ? $game['description'] : '<p class="text-muted">No description has been added.</p>'; ?></div>
                        <h4>Instructions</h4>
                        <div><?php echo !empty($game['instructions']) ? $game['instructions'] : '<p class="text-muted">Open the challenge and answer each question carefully.</p>'; ?></div>
                        <div class="row game-detail-stats">
                            <div class="col-sm-3"><strong><?php echo (int) $game['questions_count']; ?></strong><span>Questions</span></div>
                            <div class="col-sm-3"><strong><?php echo (int) $game['participants_count']; ?></strong><span>Participants</span></div>
                            <div class="col-sm-3"><strong><?php echo !empty($primary_challenge['time_limit_seconds']) ? (int) $primary_challenge['time_limit_seconds'] : 'No'; ?></strong><span>Time Limit</span></div>
                            <div class="col-sm-3"><strong><?php echo html_escape(!empty($game['teacher_name']) ? $game['teacher_name'] : 'Teacher'); ?></strong><span>Teacher</span></div>
                        </div>
                        <?php if (!empty($primary_challenge['start_at']) || !empty($primary_challenge['end_at'])) { ?>
                            <p class="text-muted"><i class="fa fa-calendar"></i> Available: <?php echo html_escape(!empty($primary_challenge['start_at']) ? $primary_challenge['start_at'] : 'Now'); ?><?php echo !empty($primary_challenge['end_at']) ? ' to ' . html_escape($primary_challenge['end_at']) : ''; ?></p>
                        <?php } ?>
                        <?php if (!empty($primary_challenge['time_limit_seconds'])) { ?>
                            <p class="text-muted"><i class="fa fa-clock-o"></i> A countdown timer will appear when you start the quiz.</p>
                        <?php } ?>
                        <?php if (!empty($access_state['message']) && empty($access_state['allowed'])) { ?>
                            <div class="alert alert-info"><?php echo html_escape($access_state['message']); ?></div>
                        <?php } ?>
                        <?php if (!empty($access_state['attempts_allowed'])) { ?>
                            <p class="text-muted"><i class="fa fa-repeat"></i> Attempts: <?php echo (int) $access_state['attempts_used']; ?> used / <?php echo (int) $access_state['attempts_allowed']; ?> allowed</p>
                        <?php } ?>
                    </div>
                    <div class="box-footer">
                        <?php if (!empty($primary_challenge) && !empty($access_state['allowed'])) { ?>
                            <a href="<?php echo site_url('user/games/play/' . (int) $primary_challenge['id']); ?>" class="btn btn-success"><i class="fa fa-play"></i> Start Quiz</a>
                        <?php } elseif (!empty($access_state['status']) && $access_state['status'] === 'not_assigned') { ?>
                            <button type="button" class="btn btn-default" disabled>Not Assigned</button>
                        <?php } elseif (!empty($access_state['status']) && $access_state['status'] === 'attempts_exhausted') { ?>
                            <button type="button" class="btn btn-default" disabled>Attempts Used</button>
                        <?php } elseif ($status === 'upcoming' || (!empty($access_state['status']) && $access_state['status'] === 'upcoming')) { ?>
                            <button type="button" class="btn btn-default" disabled>Coming Soon</button>
                        <?php } elseif ($status === 'ended' || (!empty($access_state['status']) && $access_state['status'] === 'ended')) { ?>
                            <button type="button" class="btn btn-default" disabled>Quiz Closed</button>
                        <?php } else { ?>
                            <button type="button" class="btn btn-default" disabled>No Published Quiz Activity</button>
                        <?php } ?>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">My Scores</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Challenge</th><th>Score</th><th>Points</th><th>Percentage</th><th>Published</th></tr></thead>
                            <tbody>
                                <?php foreach ($my_scores as $score) { ?>
                                    <tr>
                                        <td><?php echo html_escape($score['challenge_title']); ?></td>
                                        <td><?php echo html_escape($score['score']); ?></td>
                                        <td><?php echo html_escape($score['points']); ?></td>
                                        <td><?php echo html_escape($score['percentage']); ?>%</td>
                                        <td><?php echo html_escape($score['published_at']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if (empty($my_scores)) { ?>
                            <p class="text-muted">
                                <?php
                                if (!empty($attempt_summary['pending_evaluation'])) {
                                    echo 'Your submission has been saved and is waiting for teacher evaluation.';
                                } elseif (!empty($game['has_hidden_scores'])) {
                                    echo 'Your results have been saved and will appear here after your teacher publishes them.';
                                } elseif (!empty($attempt_summary['has_submitted_attempt'])) {
                                    echo 'Your submission has been saved. Published results will appear here when they are available.';
                                } else {
                                    echo 'You have not submitted this quiz yet.';
                                }
                                ?>
                            </p>
                        <?php } ?>
                    </div>
                </div>

                <?php if (!empty($published_attempt_reviews)) { ?>
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Teacher Feedback</h3>
                            <div class="box-tools pull-right">
                                <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#teacherFeedbackPanel" aria-expanded="false" aria-controls="teacherFeedbackPanel">
                                    <i class="fa fa-comments-o"></i> View Feedback
                                </button>
                            </div>
                        </div>
                        <div class="box-body">
                            <p class="text-muted">Open the feedback panel to review your descriptive answers and your teacher's comments.</p>
                            <div class="collapse" id="teacherFeedbackPanel">
                                <?php foreach ($published_attempt_reviews as $attempt) { ?>
                                    <?php
                                    $attempt_status = !empty($attempt['score_row']['result_status']) ? $attempt['score_row']['result_status'] : (!empty($attempt['status']) ? $attempt['status'] : 'submitted');
                                    $attempt_status_class = $attempt_status === 'published' ? 'label-success' : ($attempt_status === 'pending_evaluation' ? 'label-warning' : 'label-info');
                                    ?>
                                    <div class="published-review">
                                        <h4>
                                            Attempt <?php echo (int) $attempt['attempt_no']; ?>
                                            <small><?php echo html_escape($attempt['percentage']); ?>%</small>
                                            <span class="label <?php echo $attempt_status_class; ?>"><?php echo html_escape(ucwords(str_replace('_', ' ', $attempt_status))); ?></span>
                                        </h4>
                                        <div class="review-answer-block">
                                            <span class="text-muted">Submitted</span>
                                            <div><?php echo html_escape($attempt['submitted_at']); ?></div>
                                        </div>
                                        <div class="review-answer-block">
                                            <span class="text-muted">Attempt Score</span>
                                            <div><?php echo html_escape($attempt['score']); ?> / <?php echo html_escape($attempt['max_score']); ?> (<?php echo html_escape($attempt['percentage']); ?>%)</div>
                                        </div>
                                        <?php foreach ((array) $attempt['review']['details'] as $detail) { ?>
                                            <?php if ($detail['question_type'] !== 'descriptive') { continue; } ?>
                                            <div class="review-answer-card">
                                                <strong><?php echo html_escape($detail['question_text']); ?></strong>
                                                <div class="review-answer-block">
                                                    <span class="text-muted">Your Answer</span>
                                                    <div><?php echo trim((string) $detail['student_answer']) !== '' ? $detail['student_answer'] : '<span class="text-muted">No answer</span>'; ?></div>
                                                </div>
                                                <?php $attachment = $descriptive_attachment($detail); ?>
                                                <?php if (!empty($attachment['path'])) { ?>
                                                    <div class="review-answer-block">
                                                        <span class="text-muted">Attachment</span>
                                                        <div><a href="<?php echo base_url($attachment['path']); ?>" target="_blank" rel="noopener"><?php echo html_escape(!empty($attachment['name']) ? $attachment['name'] : basename($attachment['path'])); ?></a></div>
                                                    </div>
                                                <?php } ?>
                                                <div class="review-answer-block">
                                                    <span class="text-muted">Marks Awarded</span>
                                                    <div>
                                                        <?php if (!empty($detail['evaluation_status']) && $detail['evaluation_status'] !== 'evaluated') { ?>
                                                            <span class="label label-warning"><?php echo html_escape(ucwords(str_replace('_', ' ', $detail['evaluation_status']))); ?></span>
                                                        <?php } else { ?>
                                                            <?php echo html_escape($detail['earned_points']); ?> / <?php echo html_escape($detail['points']); ?>
                                                        <?php } ?>
                                                    </div>
                                                </div>
                                                <?php if (!empty($detail['teacher_remark'])) { ?>
                                                    <div class="review-answer-block">
                                                        <span class="text-muted">Teacher Remark</span>
                                                        <div><?php echo nl2br(html_escape($detail['teacher_remark'])); ?></div>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">My Level</h3></div>
                    <div class="box-body">
                        <p><span class="label <?php echo $level_summary['level_tier'] === 'advanced' ? 'label-success' : ($level_summary['level_tier'] === 'intermediate' ? 'label-info' : 'label-default'); ?>"><?php echo html_escape($level_summary['level_label']); ?></span></p>
                        <p>Total Points: <strong><?php echo html_escape($level_summary['total_points']); ?></strong></p>
                        <div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:<?php echo (int) $level_summary['progress_percent']; ?>%"></div></div>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Leaderboard Preview</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Rank</th><th>Student</th><th>Points</th><th>Level</th></tr></thead>
                            <tbody>
                                <?php foreach (array_slice($leaderboard_rows, 0, 10) as $row) { ?>
                                    <tr>
                                        <td><?php echo html_escape($row['rank_position']); ?></td>
                                        <td><?php echo html_escape($row['student_name']); ?></td>
                                        <td><?php echo html_escape($row['points']); ?></td>
                                        <td><?php echo html_escape($row['level_label']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if (empty($leaderboard_rows)) { ?>
                            <p class="text-muted">The leaderboard will appear after students submit attempts.</p>
                        <?php } ?>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">How It Works</h3></div>
                    <div class="box-body">
                        <p class="text-muted">Questions stay hidden until you enter the quiz. Review the instructions above, then start when you are ready.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.game-hero-image { width: 100%; height: 260px; object-fit: cover; border-radius: 4px; border: 1px solid var(--games-border-color); margin-bottom: 12px; }
.game-detail-badges .label { display: inline-block; margin: 0 5px 10px 0; }
.game-detail-stats { margin: 15px 0; }
.game-detail-stats .col-sm-3 { border-right: 1px solid var(--games-border-color); min-height: 62px; }
.game-detail-stats .col-sm-3:last-child { border-right: 0; }
.game-detail-stats strong { display: block; font-size: 18px; }
.game-detail-stats span { display: block; color: var(--games-muted-color); }
.published-review { border-top: 1px solid var(--games-border-color); padding-top: 12px; margin-top: 12px; }
.published-review:first-child { border-top: 0; padding-top: 0; margin-top: 0; }
.review-answer-card { border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-soft-bg); padding: 12px; margin-bottom: 12px; }
.review-answer-block { margin-top: 8px; }
@media (max-width: 767px) {
    .game-detail-stats .col-sm-3 { border-right: 0; margin-bottom: 10px; }
    .game-hero-image { height: 180px; }
}
</style>
