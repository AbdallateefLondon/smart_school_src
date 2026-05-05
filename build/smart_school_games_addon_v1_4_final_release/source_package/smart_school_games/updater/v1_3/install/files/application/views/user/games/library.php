<?php
$image_url = function ($path) {
    $path = trim((string) $path);
    if ($path === '') {
        $path = 'backend/images/default.jpg';
    }
    return preg_match('/^https?:\/\//i', $path) ? $path : base_url($path);
};
$level_class = !empty($level_summary['level_tier']) && $level_summary['level_tier'] === 'advanced' ? 'label-success' : ((!empty($level_summary['level_tier']) && $level_summary['level_tier'] === 'intermediate') ? 'label-info' : 'label-default');
$difficulty_labels = array('easy' => $this->lang->line('easy') ?: 'Easy', 'medium' => $this->lang->line('medium') ?: 'Medium', 'hard' => $this->lang->line('hard') ?: 'Hard');
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-3 col-sm-6">
                                <strong><?php echo $this->lang->line('my_level'); ?></strong>
                                <div><span class="label <?php echo $level_class; ?>"><?php echo html_escape($level_summary['level_label']); ?></span></div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <strong><?php echo $this->lang->line('total_points'); ?></strong>
                                <div><?php echo html_escape($level_summary['total_points']); ?></div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <strong><?php echo $this->lang->line('class_rank'); ?></strong>
                                <div><?php echo !empty($level_summary['class_rank']) ? html_escape($level_summary['class_rank'] . ' / ' . $level_summary['class_size']) : 'N/A'; ?></div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <strong><?php echo $this->lang->line('progress'); ?></strong>
                                <div class="progress progress-xs">
                                    <div class="progress-bar progress-bar-primary" style="width:<?php echo (int) $level_summary['progress_percent']; ?>%"></div>
                                </div>
                                <span class="small text-muted">
                                    <?php echo empty($level_summary['next_level']) ? html_escape($level_summary['progress_label']) : html_escape($level_summary['progress_percent'] . '% to ' . $level_summary['next_rank_title']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="box box-info">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-gamepad"></i> <?php echo $this->lang->line('game_library'); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('user/simulations'); ?>" class="btn btn-default btn-sm"><i class="fa fa-flask"></i> <?php echo ($this->lang->line('simulation_library') ? $this->lang->line('simulation_library') : 'Simulation Library'); ?></a>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="library-intro">
                            <strong><?php echo $this->lang->line('game_library'); ?></strong>
                            <span>Filter assigned quizzes by title, quiz type, difficulty, or availability. Open the Simulation Library for fixed virtual labs.</span>
                        </div>
                        <form method="get" action="<?php echo site_url('user/games'); ?>" class="game-library-filter">
                            <div class="row">
                                <div class="form-group col-md-3">
                                    <label>Search Quiz Name</label>
                                    <input type="text" name="search" class="form-control" value="<?php echo html_escape(isset($filters['search']) ? $filters['search'] : ''); ?>" placeholder="Type a quiz title">
                                </div>
                                <div class="form-group col-md-2">
                                    <label>Quiz Type</label>
                                    <select name="game_type_id" class="form-control">
                                        <option value=""><?php echo $this->lang->line('all') ?: 'All'; ?></option>
                                        <?php foreach ($game_types as $type) { ?>
                                            <option value="<?php echo (int) $type['id']; ?>" <?php echo (string) $filters['game_type_id'] === (string) $type['id'] ? 'selected' : ''; ?>><?php echo html_escape($type['name']); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label>Availability</label>
                                    <select name="availability" class="form-control">
                                        <option value="">All Quizzes</option>
                                        <option value="available" <?php echo (isset($filters['availability']) && $filters['availability'] === 'available') ? 'selected' : ''; ?>>Available Now</option>
                                        <option value="upcoming" <?php echo (isset($filters['availability']) && $filters['availability'] === 'upcoming') ? 'selected' : ''; ?>>Upcoming Quizzes</option>
                                        <option value="closed" <?php echo (isset($filters['availability']) && $filters['availability'] === 'closed') ? 'selected' : ''; ?>>Closed Quizzes</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label><?php echo $this->lang->line('difficulty'); ?></label>
                                    <select name="difficulty" class="form-control">
                                        <option value=""><?php echo $this->lang->line('all') ?: 'All'; ?></option>
                                        <?php foreach ($difficulty_labels as $value => $label) { ?>
                                            <option value="<?php echo $value; ?>" <?php echo (string) $filters['difficulty'] === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label><?php echo $this->lang->line('sort_by'); ?></label>
                                    <select name="sort" class="form-control">
                                        <option value="newest" <?php echo $filters['sort'] !== 'most_played' ? 'selected' : ''; ?>><?php echo $this->lang->line('newest'); ?></option>
                                        <option value="most_played" <?php echo $filters['sort'] === 'most_played' ? 'selected' : ''; ?>><?php echo $this->lang->line('most_played'); ?></option>
                                    </select>
                                </div>
                                <div class="form-group col-md-1 library-filter-action">
                                    <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> <?php echo $this->lang->line('filter'); ?></button>
                                </div>
                            </div>
                        </form>

                        <?php if (empty($games)) { ?>
                            <div class="alert alert-info"><?php echo $this->lang->line('no_record_found') ?: 'No records found.'; ?></div>
                        <?php } else { ?>
                            <div class="game-library-grid">
                                <?php foreach ($games as $game) { ?>
                                    <?php
                                    $status = !empty($game['library_status']) ? $game['library_status'] : 'active';
                                    $status_class = $status === 'active' ? 'label-success' : ($status === 'upcoming' ? 'label-info' : 'label-default');
                                    $difficulty = !empty($game['difficulty']) ? $game['difficulty'] : 'easy';
                                    $difficulty_class = $difficulty === 'hard' ? 'label-danger' : ($difficulty === 'medium' ? 'label-warning' : 'label-success');
                                    $access = !empty($game['access_state']) && is_array($game['access_state']) ? $game['access_state'] : array('allowed' => false, 'status' => 'inactive', 'message' => '');
                                    ?>
                                    <div class="game-library-col">
                                        <div class="game-card" data-href="<?php echo site_url('user/games/view/' . (int) $game['id']); ?>">
                                            <div class="game-card-image" style="background-image:url('<?php echo html_escape($image_url($game['image'])); ?>')">
                                                <span class="label <?php echo $status_class; ?>"><?php echo html_escape(ucfirst($status)); ?></span>
                                            </div>
                                            <div class="game-card-body">
                                                <div class="game-card-badges">
                                                    <?php if (!empty($game['is_most_played'])) { ?><span class="label label-danger"><?php echo $this->lang->line('most_played'); ?></span><?php } ?>
                                                    <?php if (!empty($game['is_new'])) { ?><span class="label label-primary"><?php echo $this->lang->line('new') ?: 'New'; ?></span><?php } ?>
                                                    <span class="label <?php echo $difficulty_class; ?>"><?php echo html_escape(ucfirst($difficulty)); ?></span>
                                                </div>
                                                <h4><?php echo html_escape($game['title']); ?></h4>
                                                <p class="text-muted"><?php echo html_escape($game['game_type_name']); ?></p>
                                                <div class="game-card-meta">
                                                    <span><i class="fa fa-user"></i> <?php echo html_escape(!empty($game['teacher_name']) ? $game['teacher_name'] : $this->lang->line('teacher')); ?></span>
                                                    <span><i class="fa fa-users"></i> <?php echo (int) $game['participants_count']; ?> <?php echo $this->lang->line('participants'); ?></span>
                                                    <span><i class="fa fa-question-circle"></i> <?php echo (int) $game['questions_count']; ?> <?php echo $this->lang->line('questions'); ?></span>
                                                </div>
                                                <?php if (!empty($game['top_students'])) { ?>
                                                    <div class="top-preview">
                                                        <strong><?php echo $this->lang->line('leaderboard'); ?></strong>
                                                        <?php foreach ($game['top_students'] as $top) { ?>
                                                            <div><span class="badge"><?php echo (int) $top['rank_position']; ?></span> <?php echo html_escape($top['student_name']); ?> <span class="pull-right"><?php echo html_escape($top['points']); ?> pts</span></div>
                                                        <?php } ?>
                                                    </div>
                                                <?php } ?>
                                                <?php if (!empty($access['message']) && empty($access['allowed'])) { ?>
                                                    <div class="game-access-note"><?php echo html_escape($access['message']); ?></div>
                                                <?php } ?>
                                            </div>
                                            <div class="game-card-footer">
                                                <?php if (!empty($access['allowed']) && !empty($game['challenge_id'])) { ?>
                                                    <a href="<?php echo site_url('user/games/play/' . (int) $game['challenge_id']); ?>" class="btn btn-success btn-block"><?php echo $this->lang->line('start_game') ?: 'Start Quiz'; ?></a>
                                                <?php } else { ?>
                                                    <a href="<?php echo site_url('user/games/view/' . (int) $game['id']); ?>" class="btn btn-primary btn-block"><?php echo $this->lang->line('view_game'); ?></a>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.game-library-filter { margin-bottom: 10px; }
.library-intro { border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-soft-bg); color: var(--games-body-color); padding: 10px 12px; margin-bottom: 12px; }
.library-intro strong { display: block; margin-bottom: 3px; }
.library-intro span { color: var(--games-muted-color); }
.library-filter-action { padding-top: 25px; }
.game-library-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.game-library-col { display: flex; min-width: 0; }
.game-card { border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); color: var(--games-body-color); margin-bottom: 20px; overflow: hidden; cursor: pointer; height: 420px; width: 100%; display: flex; flex-direction: column; transition: box-shadow .15s ease, transform .15s ease; }
.game-card:hover { box-shadow: var(--games-shadow); transform: translateY(-1px); }
.game-card-image { height: 140px; aspect-ratio: 16 / 9; background-size: cover; background-position: center; padding: 10px; flex: 0 0 140px; }
.game-card-body { padding: 12px; flex: 1; overflow: hidden; }
.game-card-body h4 { margin-top: 8px; min-height: 40px; max-height: 40px; line-height: 1.35; overflow: hidden; }
.game-card-body p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.game-card-badges .label { display: inline-block; margin: 0 4px 5px 0; }
.game-card-meta { min-height: 72px; }
.game-card-meta span { display: block; color: var(--games-muted-color); margin-bottom: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.top-preview { border-top: 1px solid var(--games-border-color); margin-top: 8px; padding-top: 8px; font-size: 12px; max-height: 75px; overflow: hidden; }
.top-preview div { margin-top: 5px; }
.game-access-note { margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--games-border-color); color: var(--games-muted-color); font-size: 12px; line-height: 1.4; min-height: 42px; }
.game-card-footer { padding: 0 12px 12px; flex: 0 0 auto; }
[dir="rtl"] .game-card-meta span, [dir="rtl"] .top-preview { text-align: right; }
@media (max-width: 767px) {
    .library-filter-action { padding-top: 0; }
    .game-card { height: auto; min-height: 390px; }
    .game-library-col { display: block; }
    .game-library-grid { grid-template-columns: 1fr; }
}
@media (min-width: 768px) and (max-width: 991px) {
    .game-library-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (min-width: 992px) and (max-width: 1199px) {
    .game-library-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
</style>
<script>
(function ($) {
    'use strict';
    $(document).on('click', '.game-card', function (event) {
        if ($(event.target).closest('a, button, input, select').length) {
            return;
        }
        window.location.href = $(this).data('href');
    });
})(jQuery);
</script>
