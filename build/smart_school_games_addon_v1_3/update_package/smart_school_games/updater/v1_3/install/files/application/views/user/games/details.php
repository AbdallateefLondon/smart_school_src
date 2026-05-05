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
                            <a href="<?php echo site_url('user/games'); ?>" class="btn btn-default btn-sm">Back to Library</a>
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
                            <p class="text-muted"><i class="fa fa-clock-o"></i> A countdown timer will appear when you start playing.</p>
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
                            <a href="<?php echo site_url('user/games/play/' . (int) $primary_challenge['id']); ?>" class="btn btn-success"><i class="fa fa-play"></i> Enter Game</a>
                        <?php } elseif (!empty($access_state['status']) && $access_state['status'] === 'not_assigned') { ?>
                            <button type="button" class="btn btn-default" disabled>Not Assigned</button>
                        <?php } elseif (!empty($access_state['status']) && $access_state['status'] === 'attempts_exhausted') { ?>
                            <button type="button" class="btn btn-default" disabled>Attempts Used</button>
                        <?php } elseif ($status === 'upcoming' || (!empty($access_state['status']) && $access_state['status'] === 'upcoming')) { ?>
                            <button type="button" class="btn btn-default" disabled>Coming Soon</button>
                        <?php } elseif ($status === 'ended' || (!empty($access_state['status']) && $access_state['status'] === 'ended')) { ?>
                            <button type="button" class="btn btn-default" disabled>Game Ended</button>
                        <?php } else { ?>
                            <button type="button" class="btn btn-default" disabled>No Published Challenge</button>
                        <?php } ?>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">My Scores</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Challenge</th><th>Score</th><th>Points</th><th>Percentage</th><th>Published</th></tr></thead>
                            <tbody>
                                <?php foreach ($game['my_scores'] as $score) { ?>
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
                        <?php if (empty($game['my_scores'])) { ?>
                            <p class="text-muted">
                                <?php echo !empty($game['has_hidden_scores']) ? 'Your results will appear here after your teacher publishes them.' : 'You have not submitted this game yet.'; ?>
                            </p>
                        <?php } ?>
                    </div>
                </div>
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
                                <?php foreach (array_slice($game['leaderboard'], 0, 10) as $row) { ?>
                                    <tr>
                                        <td><?php echo html_escape($row['rank_position']); ?></td>
                                        <td><?php echo html_escape($row['student_name']); ?></td>
                                        <td><?php echo html_escape($row['points']); ?></td>
                                        <td><?php echo html_escape($row['level_label']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if (empty($game['leaderboard'])) { ?>
                            <p class="text-muted">The leaderboard will appear after students submit attempts.</p>
                        <?php } ?>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">How It Works</h3></div>
                    <div class="box-body">
                        <p class="text-muted">Questions stay hidden until you enter the game. Review the instructions above, then start when you are ready.</p>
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
@media (max-width: 767px) {
    .game-detail-stats .col-sm-3 { border-right: 0; margin-bottom: 10px; }
    .game-hero-image { height: 180px; }
}
</style>
