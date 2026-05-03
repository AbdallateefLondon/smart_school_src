<?php
$status_class = $game['status'] === 'published' ? 'label-success' : ($game['status'] === 'draft' ? 'label-warning' : 'label-default');
$active_class = (int) $game['is_active'] === 1 ? 'label-success' : 'label-default';
$game_image = !empty($game['image']) ? $game['image'] : 'backend/images/default.jpg';
if (!preg_match('/^https?:\/\//i', $game_image)) {
    $game_image = base_url($game_image);
}
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-gamepad"></i> <?php echo html_escape($game['title']); ?></h1>
    </section>
    <section class="content">
        <?php echo $this->session->flashdata('msg'); ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix">Game Details</h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/games'); ?>" class="btn btn-default btn-sm">Back</a>
                            <?php if (!empty($can_edit)) { ?>
                                <a href="<?php echo site_url('admin/games/edit/' . (int) $game['id']); ?>" class="btn btn-primary btn-sm"><i class="fa fa-pencil"></i> Edit</a>
                                <a href="<?php echo site_url('admin/games/questions/' . (int) $game['id']); ?>" class="btn btn-info btn-sm"><i class="fa fa-question-circle"></i> Manage Questions</a>
                            <?php } ?>
                            <?php if (!empty($can_delete)) { ?>
                                <form method="post" action="<?php echo site_url('admin/games/delete/' . (int) $game['id']); ?>" class="inline-delete-form" onsubmit="return confirm('Delete this game?');">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Delete</button>
                                </form>
                            <?php } ?>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-8">
                                <table class="table table-striped">
                                    <tbody>
                                        <tr><th>Title</th><td><?php echo html_escape($game['title']); ?></td></tr>
                                        <tr><th>Type</th><td><?php echo html_escape($game['game_type_name']); ?></td></tr>
                                        <tr><th>Difficulty</th><td><?php echo html_escape(ucfirst(!empty($game['difficulty']) ? $game['difficulty'] : 'easy')); ?></td></tr>
                                        <tr><th>Status</th><td><span class="label <?php echo $status_class; ?>"><?php echo html_escape(ucfirst($game['status'])); ?></span></td></tr>
                                        <tr><th>Active</th><td><span class="label <?php echo $active_class; ?>"><?php echo (int) $game['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td></tr>
                                        <tr><th>Start Date</th><td><?php echo html_escape($game['start_date']); ?></td></tr>
                                        <tr><th>End Date</th><td><?php echo html_escape($game['end_date']); ?></td></tr>
                                        <tr><th>Instructions</th><td><?php echo nl2br(html_escape($game['instructions'])); ?></td></tr>
                                        <tr><th>Description</th><td><?php echo nl2br(html_escape($game['description'])); ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-4">
                                <img src="<?php echo html_escape($game_image); ?>" alt="<?php echo html_escape($game['title']); ?>" class="img-responsive game-detail-image">
                                <div class="small-box bg-aqua">
                                    <div class="inner"><h3><?php echo (int) $participant_count; ?></h3><p>Participants</p></div>
                                    <div class="icon"><i class="fa fa-users"></i></div>
                                </div>
                                <div class="small-box bg-green">
                                    <div class="inner"><h3><?php echo html_escape($score_summary['total_points']); ?></h3><p>Total Points</p></div>
                                    <div class="icon"><i class="fa fa-star"></i></div>
                                </div>
                                <div class="small-box bg-yellow">
                                    <div class="inner"><h3><?php echo html_escape($score_summary['published_count']); ?></h3><p>Published Scores</p></div>
                                    <div class="icon"><i class="fa fa-line-chart"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Assigned Classes / Sections</h3></div>
                    <div class="box-body">
                        <?php if (!empty($class_sections)) { ?>
                            <?php foreach ($class_sections as $section) { ?>
                                <span class="label label-info game-label"><?php echo html_escape($section['class'] . ' - ' . $section['section']); ?></span>
                            <?php } ?>
                        <?php } else { ?>
                            <p class="text-muted">No class sections assigned.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Score Summary</h3></div>
                    <div class="box-body">
                        <table class="table table-bordered">
                            <tr><th>Total Scores</th><td><?php echo html_escape($score_summary['score_count']); ?></td></tr>
                            <tr><th>Published Scores</th><td><?php echo html_escape($score_summary['published_count']); ?></td></tr>
                            <tr><th>Average Percentage</th><td><?php echo html_escape($score_summary['avg_percentage']); ?>%</td></tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Challenges</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Title</th><th>Type</th><th>Max Attempts</th><th>Time Limit</th><th>Status</th><th>Start</th><th>End</th></tr></thead>
                            <tbody>
                                <?php foreach ($challenges as $challenge) { ?>
                                    <tr>
                                        <td><?php echo html_escape($challenge['title']); ?></td>
                                        <td><?php echo html_escape($challenge['challenge_type']); ?></td>
                                        <td><?php echo html_escape($challenge['max_attempts']); ?></td>
                                        <td><?php echo html_escape($challenge['time_limit_seconds']); ?></td>
                                        <td><span class="label <?php echo $challenge['status'] === 'published' ? 'label-success' : 'label-warning'; ?>"><?php echo html_escape(ucfirst($challenge['status'])); ?></span></td>
                                        <td><?php echo html_escape($challenge['start_at']); ?></td>
                                        <td><?php echo html_escape($challenge['end_at']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix">Questions</h3>
                        <?php if (!empty($can_edit)) { ?>
                            <div class="box-tools pull-right">
                                <a href="<?php echo site_url('admin/games/questions/' . (int) $game['id']); ?>" class="btn btn-primary btn-sm">Manage Questions</a>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Order</th><th>Question</th><th>Type</th><th>Points</th></tr></thead>
                            <tbody>
                                <?php foreach ($questions as $question) { ?>
                                    <tr>
                                        <td><?php echo html_escape($question['sort_order']); ?></td>
                                        <td><?php echo html_escape($question['question_text']); ?></td>
                                        <td><?php echo html_escape(str_replace('_', ' ', ucfirst($question['question_type']))); ?></td>
                                        <td><?php echo html_escape($question['points']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if (empty($questions)) { ?>
                            <p class="text-muted">No questions have been added yet.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Recent Achievements</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Student</th><th>Title</th><th>Type</th><th>Points</th><th>Awarded</th></tr></thead>
                            <tbody>
                                <?php foreach ($achievements as $achievement) { ?>
                                    <tr>
                                        <td><?php echo html_escape(trim($achievement['firstname'] . ' ' . $achievement['middlename'] . ' ' . $achievement['lastname'])); ?></td>
                                        <td><?php echo html_escape($achievement['title']); ?></td>
                                        <td><?php echo html_escape($achievement['achievement_type']); ?></td>
                                        <td><?php echo html_escape($achievement['points']); ?></td>
                                        <td><?php echo html_escape($achievement['awarded_at']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.game-label { display: inline-block; margin: 0 6px 6px 0; padding: 6px 10px; }
.inline-delete-form { display: inline-block; margin: 0; }
.game-detail-image { width: 100%; height: 170px; object-fit: cover; border-radius: 4px; margin-bottom: 12px; border: 1px solid var(--games-border-color); }
</style>
