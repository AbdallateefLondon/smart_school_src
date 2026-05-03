<?php
function sim_text($key, $fallback)
{
    $CI = &get_instance();
    $line = $CI->lang->line($key);

    return $line ? $line : $fallback;
}

$category_class = array(
    'Mathematics'     => 'subject-math',
    'Physics'         => 'subject-physics',
    'Chemistry'       => 'subject-chemistry',
    'Biology'         => 'subject-biology',
    'General Science' => 'subject-science',
);
$library_url = isset($library_url) ? $library_url : site_url('user/simulations');
$play_url    = isset($play_url) ? $play_url : site_url('user/simulations/play/');
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="sim-lab-hero">
            <div>
                <span class="sim-eyebrow"><?php echo sim_text('virtual_lab', 'Virtual Lab'); ?></span>
                <h2><?php echo sim_text('simulation_library', 'Simulation Library'); ?></h2>
                <p><?php echo sim_text('simulation_library_intro', 'Open real interactive labs for atoms, circuits, gases, light, graphs, waves, cells, and ecosystems. Change variables, drag objects, run experiments, and watch the model respond.'); ?></p>
            </div>
            <div class="sim-lab-count">
                <strong><?php echo count($simulations); ?></strong>
                <span><?php echo sim_text('labs_available', 'labs available'); ?></span>
            </div>
        </div>

        <div class="box box-primary">
            <div class="box-body">
                <form method="get" action="<?php echo $library_url; ?>" class="sim-filter-form">
                    <div class="row">
                        <div class="form-group col-md-4">
                            <label><?php echo sim_text('search', 'Search'); ?></label>
                            <input type="text" name="search" class="form-control" value="<?php echo html_escape($filters['search']); ?>" placeholder="<?php echo sim_text('simulation_search_placeholder', 'atom, gravity, circuit, graph...'); ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label><?php echo sim_text('subject', 'Subject'); ?></label>
                            <select name="category" class="form-control">
                                <option value=""><?php echo sim_text('all_subjects', 'All Subjects'); ?></option>
                                <?php foreach ($categories as $category) { ?>
                                    <option value="<?php echo html_escape($category); ?>" <?php echo $filters['category'] === $category ? 'selected' : ''; ?>><?php echo html_escape($category); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label><?php echo sim_text('difficulty_level', 'Difficulty Level'); ?></label>
                            <select name="difficulty" class="form-control">
                                <option value=""><?php echo sim_text('all_levels', 'All Levels'); ?></option>
                                <?php for ($level = 1; $level <= 10; $level++) { ?>
                                    <option value="<?php echo $level; ?>" <?php echo (string) $filters['difficulty'] === (string) $level ? 'selected' : ''; ?>><?php echo sim_text('level', 'Level'); ?> <?php echo $level; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="form-group col-md-2 sim-filter-action">
                            <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-search"></i> <?php echo sim_text('filter', 'Filter'); ?></button>
                        </div>
                    </div>
                </form>

                <?php if (empty($simulations)) { ?>
                    <div class="alert alert-info"><?php echo sim_text('no_simulations_found', 'No simulations match the selected filters.'); ?></div>
                <?php } else { ?>
                    <div class="sim-grid">
                        <?php foreach ($simulations as $simulation) { ?>
                            <?php $subject_class = isset($category_class[$simulation['category']]) ? $category_class[$simulation['category']] : 'subject-science'; ?>
                            <a class="sim-card <?php echo $subject_class; ?>" href="<?php echo $play_url . $simulation['slug']; ?>">
                                <div class="sim-thumb">
                                    <img src="<?php echo html_escape($simulation['thumbnail']); ?>" alt="<?php echo html_escape($simulation['title']); ?>" loading="lazy">
                                    <span class="sim-subject"><?php echo html_escape($simulation['category']); ?></span>
                                </div>
                                <div class="sim-card-body">
                                    <div class="sim-meta">
                                        <span><?php echo sim_text('level', 'Level'); ?> <?php echo (int) $simulation['difficulty']; ?></span>
                                        <span><?php echo html_escape($simulation['concept']); ?></span>
                                    </div>
                                    <h4><?php echo html_escape($simulation['title']); ?></h4>
                                    <p><?php echo html_escape($simulation['summary']); ?></p>
                                    <div class="sim-interactions">
                                        <?php foreach (array_slice($simulation['interactions'], 0, 3) as $interaction) { ?>
                                            <span><?php echo html_escape($interaction); ?></span>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="sim-card-footer">
                                    <span><?php echo sim_text('open_lab', 'Open Lab'); ?></span>
                                    <i class="fa fa-flask"></i>
                                </div>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </section>
</div>

<style>
.sim-lab-hero { display: flex; justify-content: space-between; align-items: center; gap: 18px; border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); color: var(--games-body-color); padding: 20px; margin-bottom: 15px; }
.sim-lab-hero h2 { margin: 4px 0 7px; font-weight: 600; }
.sim-lab-hero p { margin: 0; color: var(--games-muted-color); max-width: 860px; line-height: 1.5; }
.sim-eyebrow { display: inline-block; color: var(--games-primary); font-weight: 700; text-transform: uppercase; font-size: 11px; letter-spacing: 0; }
.sim-lab-count { min-width: 130px; text-align: center; border-left: 1px solid var(--games-border-color); padding-left: 18px; }
.sim-lab-count strong { display: block; font-size: 34px; line-height: 1; color: var(--games-primary); }
.sim-lab-count span { color: var(--games-muted-color); }
.sim-filter-form { margin-bottom: 16px; }
.sim-filter-action { padding-top: 25px; }
.sim-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.sim-card { display: flex; flex-direction: column; min-height: 386px; border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); color: var(--games-body-color); overflow: hidden; transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
.sim-card:hover, .sim-card:focus { color: var(--games-body-color); text-decoration: none; transform: translateY(-2px); border-color: var(--games-primary); box-shadow: var(--games-shadow); }
.sim-thumb { position: relative; height: 150px; background: var(--games-soft-bg); overflow: hidden; border-bottom: 1px solid var(--games-border-color); }
.sim-thumb img { width: 100%; height: 100%; object-fit: contain; display: block; padding: 8px; }
.sim-subject { position: absolute; left: 10px; top: 10px; border-radius: 4px; color: var(--games-primary-contrast); padding: 4px 8px; font-size: 11px; font-weight: 700; background: var(--games-primary); }
.subject-math .sim-subject,
.subject-physics .sim-subject,
.subject-chemistry .sim-subject,
.subject-biology .sim-subject,
.subject-science .sim-subject { background: var(--games-primary); }
.sim-card-body { flex: 1; padding: 12px; display: flex; flex-direction: column; }
.sim-meta { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px; }
.sim-meta span { border-radius: 4px; background: var(--games-soft-bg); color: var(--games-body-color); border: 1px solid var(--games-border-color); padding: 3px 7px; font-size: 11px; }
.sim-card h4 { margin: 0 0 8px; font-weight: 600; line-height: 1.32; min-height: 38px; max-height: 38px; overflow: hidden; }
.sim-card p { margin: 0 0 10px; color: var(--games-muted-color); line-height: 1.45; min-height: 60px; max-height: 60px; overflow: hidden; }
.sim-interactions { margin-top: auto; display: flex; flex-wrap: wrap; gap: 5px; }
.sim-interactions span { border: 1px solid var(--games-border-color); border-radius: 4px; padding: 3px 6px; color: var(--games-muted-color); background: var(--games-soft-bg); font-size: 11px; }
.sim-card-footer { display: flex; justify-content: space-between; align-items: center; min-height: 44px; border-top: 1px solid var(--games-border-color); padding: 10px 12px; color: var(--games-primary); font-weight: 700; }
[dir="rtl"] .sim-lab-count { border-left: 0; border-right: 1px solid var(--games-border-color); padding-left: 0; padding-right: 18px; }
[dir="rtl"] .sim-subject { left: auto; right: 10px; }
@media (max-width: 1199px) {
    .sim-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 991px) {
    .sim-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 767px) {
    .sim-lab-hero { display: block; }
    .sim-lab-count { border-left: 0; border-top: 1px solid var(--games-border-color); margin-top: 14px; padding: 14px 0 0; }
    [dir="rtl"] .sim-lab-count { border-right: 0; padding-right: 0; }
    .sim-filter-action { padding-top: 0; }
    .sim-grid { grid-template-columns: 1fr; }
    .sim-card { min-height: 0; }
}
</style>
