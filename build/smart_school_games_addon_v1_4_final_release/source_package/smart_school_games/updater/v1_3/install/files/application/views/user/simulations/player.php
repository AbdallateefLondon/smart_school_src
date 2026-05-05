<?php
function sim_player_text($key, $fallback)
{
    $CI = &get_instance();
    $line = $CI->lang->line($key);

    return $line ? $line : $fallback;
}
$library_url = isset($library_url) ? $library_url : site_url('user/simulations');
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <div class="sim-player-shell">
            <div class="sim-player-header">
                <div>
                    <a href="<?php echo $library_url; ?>" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> <?php echo sim_player_text('simulation_library', 'Simulation Library'); ?></a>
                    <span class="sim-player-pill"><?php echo html_escape($simulation['category']); ?></span>
                    <span class="sim-player-pill muted"><?php echo sim_player_text('level', 'Level'); ?> <?php echo (int) $simulation['difficulty']; ?></span>
                    <h2><?php echo html_escape($simulation['title']); ?></h2>
                    <p><?php echo html_escape($simulation['summary']); ?></p>
                </div>
                <div class="sim-player-actions">
                    <button type="button" class="btn btn-default" id="reloadSimulation"><i class="fa fa-refresh"></i> <?php echo sim_player_text('reset_simulation', 'Reset Simulation'); ?></button>
                    <button type="button" class="btn btn-primary" id="fullscreenSimulation"><i class="fa fa-expand"></i> <?php echo sim_player_text('fullscreen', 'Fullscreen'); ?></button>
                </div>
            </div>

            <div class="row">
                <div class="col-md-9">
                    <div class="sim-frame-wrap" id="simulationWrap">
                        <iframe
                            id="simulationFrame"
                            src="<?php echo html_escape($simulation['embed_url']); ?>"
                            title="<?php echo html_escape($simulation['title']); ?>"
                            allowfullscreen
                            loading="lazy">
                        </iframe>
                    </div>
                    <div class="sim-attribution">
                        <?php echo sim_player_text('simulation_powered_by', 'Simulation powered by'); ?>
                        <a href="<?php echo html_escape($simulation['page_url']); ?>" target="_blank" rel="noopener"><?php echo html_escape($simulation['source']); ?></a>.
                        <?php echo sim_player_text('open_official_source_hint', 'If the lab does not load inside the page, open the official simulation page.'); ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="sim-side-panel">
                        <h4><?php echo sim_player_text('learning_goal', 'Learning Goal'); ?></h4>
                        <p><?php echo html_escape($simulation['concept']); ?></p>
                    </div>
                    <div class="sim-side-panel">
                        <h4><?php echo sim_player_text('what_to_try', 'What to Try'); ?></h4>
                        <ul>
                            <?php foreach ($simulation['interactions'] as $interaction) { ?>
                                <li><?php echo html_escape(ucfirst($interaction)); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                    <div class="sim-side-panel">
                        <h4><?php echo sim_player_text('lab_tools', 'Lab Tools'); ?></h4>
                        <a href="<?php echo html_escape($simulation['page_url']); ?>" target="_blank" rel="noopener" class="btn btn-default btn-block"><i class="fa fa-external-link"></i> <?php echo sim_player_text('open_official_lab', 'Open Official Lab'); ?></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<style>
.sim-player-shell { background: var(--games-card-bg); color: var(--games-body-color); border: 1px solid var(--games-border-color); border-radius: 4px; padding: 16px; }
.sim-player-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; border-bottom: 1px solid var(--games-border-color); padding-bottom: 14px; margin-bottom: 16px; }
.sim-player-header h2 { margin: 10px 0 6px; font-weight: 600; }
.sim-player-header p { margin: 0; color: var(--games-muted-color); line-height: 1.5; max-width: 850px; }
.sim-player-pill { display: inline-block; margin-left: 7px; border-radius: 4px; background: var(--games-primary); color: var(--games-primary-contrast); padding: 4px 8px; font-size: 12px; font-weight: 700; }
.sim-player-pill.muted { background: var(--games-soft-bg); color: var(--games-body-color); border: 1px solid var(--games-border-color); }
.sim-player-actions { white-space: nowrap; padding-top: 2px; }
.sim-frame-wrap { position: relative; width: 100%; min-height: 720px; background: var(--games-soft-bg); border: 1px solid var(--games-border-color); border-radius: 4px; overflow: hidden; }
.sim-frame-wrap iframe { display: block; width: 100%; height: 720px; border: 0; background: #fff; }
.sim-attribution { margin: 10px 0 0; color: var(--games-muted-color); font-size: 12px; line-height: 1.5; }
.sim-side-panel { border: 1px solid var(--games-border-color); border-radius: 4px; padding: 12px; margin-bottom: 14px; background: var(--games-card-bg); color: var(--games-body-color); }
.sim-side-panel h4 { margin: 0 0 10px; font-weight: 600; }
.sim-side-panel p { margin: 0; color: var(--games-muted-color); line-height: 1.5; }
.sim-side-panel ul { margin: 0; padding-left: 18px; color: var(--games-muted-color); }
.sim-side-panel li { margin-bottom: 6px; }
[dir="rtl"] .sim-player-pill { margin-left: 0; margin-right: 7px; }
[dir="rtl"] .sim-side-panel ul { padding-left: 0; padding-right: 18px; }
@media (max-width: 991px) {
    .sim-player-header { display: block; }
    .sim-player-actions { margin-top: 12px; }
    .sim-frame-wrap { min-height: 560px; }
    .sim-frame-wrap iframe { height: 560px; }
}
@media (max-width: 767px) {
    .sim-player-shell { padding: 10px; }
    .sim-frame-wrap { min-height: 500px; }
    .sim-frame-wrap iframe { height: 500px; }
    .sim-player-actions .btn { display: block; width: 100%; margin-bottom: 8px; }
}
</style>

<script>
(function () {
    'use strict';

    var frame = document.getElementById('simulationFrame');
    var wrap = document.getElementById('simulationWrap');
    var reload = document.getElementById('reloadSimulation');
    var fullscreen = document.getElementById('fullscreenSimulation');

    reload.addEventListener('click', function () {
        frame.src = frame.src;
    });

    fullscreen.addEventListener('click', function () {
        if (wrap.requestFullscreen) {
            wrap.requestFullscreen();
        } else if (wrap.webkitRequestFullscreen) {
            wrap.webkitRequestFullscreen();
        } else if (wrap.msRequestFullscreen) {
            wrap.msRequestFullscreen();
        }
    });
})();
</script>
