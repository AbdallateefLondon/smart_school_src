<?php
$old_game_type_id = isset($old['game_type_id']) ? $old['game_type_id'] : '';
$old_sections     = isset($old['class_section_ids']) && is_array($old['class_section_ids']) ? $old['class_section_ids'] : array();
$form_action      = isset($form_action) ? $form_action : site_url('admin/games/create');
$submit_label     = isset($submit_label) ? $submit_label : 'Create Game';
$is_edit          = !empty($is_edit);
$class_options    = array();
$section_options  = array();
$selected_class_section_id = !empty($old_sections) ? (string) reset($old_sections) : '';
$selected_class_id = '';
foreach ($class_sections as $class_section) {
    $class_id = (string) $class_section['class_id'];
    if (!isset($class_options[$class_id])) {
        $class_options[$class_id] = isset($class_section['class']) ? $class_section['class'] : 'Class';
    }
    if ((string) $class_section['id'] === $selected_class_section_id) {
        $selected_class_id = $class_id;
    }
    $section_options[] = array(
        'id'         => (int) $class_section['id'],
        'class_id'   => (int) $class_section['class_id'],
        'section_id' => (int) $class_section['section_id'],
        'class'      => isset($class_section['class']) ? $class_section['class'] : '',
        'section'    => isset($class_section['section']) ? $class_section['section'] : '',
    );
}
$selected_engine  = '';
foreach ($templates as $template) {
    if ((string) $template['id'] === (string) $old_game_type_id) {
        $selected_engine = $template['engine_key'];
        break;
    }
}
$templates_by_category = array();
foreach ($templates as $template) {
    $category = isset($template['category']) && $template['category'] !== '' ? $template['category'] : 'Learning Activity';
    if (!isset($templates_by_category[$category])) {
        $templates_by_category[$category] = array();
    }
    $templates_by_category[$category][] = $template;
}
$template_icons = array(
    'mcq_engine'        => 'fa-check-square-o',
    'sentence_builder'  => 'fa-align-left',
    'flashcard_engine'  => 'fa-clone',
    'matching_engine'   => 'fa-exchange',
    'cloze_engine'      => 'fa-pencil-square-o',
    'timed_quiz_engine' => 'fa-clock-o',
    'ordering_engine'   => 'fa-sort-numeric-asc',
);
$template_count = count($templates);
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-gamepad"></i> <?php echo html_escape($title); ?></h1>
    </section>
    <section class="content">
        <form method="post" action="<?php echo $form_action; ?>">
            <div class="row">
                <?php if (!$is_edit) { ?>
                <div class="col-md-12">
                    <?php if (!empty($errors)) { ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error) { ?>
                                <div><?php echo html_escape($error); ?></div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Step 1: Select Game Template</h3>
                            <div class="box-tools pull-right">
                                <a href="<?php echo site_url('admin/games'); ?>" class="btn btn-default btn-sm">Back</a>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="template-selector-shell">
                                <div class="builder-intro">
                                    <div class="builder-intro-main">
                                        <span class="builder-step-badge">1</span>
                                        <div>
                                            <strong>Choose a guided activity template</strong>
                                            <span>Start from a supported classroom interaction, then add your questions, timing, class, and section. Simulation labs are kept separate in the Simulation Library.</span>
                                        </div>
                                    </div>
                                    <div class="builder-template-count">
                                        <strong><?php echo (int) $template_count; ?></strong>
                                        <span>creatable templates</span>
                                    </div>
                                </div>
                                <div class="template-quick-guide">
                                    <span><i class="fa fa-mouse-pointer"></i> Select one template</span>
                                    <span><i class="fa fa-edit"></i> Customize content next</span>
                                    <span><i class="fa fa-users"></i> Assign to class and section</span>
                                </div>
                            </div>
                            <?php if (empty($templates_by_category)) { ?>
                                <div class="alert alert-warning">No creatable game templates are active.</div>
                            <?php } ?>
                            <?php foreach ($templates_by_category as $category => $category_templates) { ?>
                                <div class="template-group">
                                    <div class="template-group-title">
                                        <h4><?php echo html_escape($category); ?></h4>
                                        <span><?php echo count($category_templates); ?> template<?php echo count($category_templates) === 1 ? '' : 's'; ?></span>
                                    </div>
                                    <div class="row template-grid">
                                        <?php foreach ($category_templates as $template) { ?>
                                            <?php $checked = (string) $template['id'] === (string) $old_game_type_id; ?>
                                            <?php $icon = isset($template_icons[$template['engine_key']]) ? $template_icons[$template['engine_key']] : 'fa-gamepad'; ?>
                                            <div class="col-md-4 col-sm-6 template-grid-col">
                                                <label class="game-template-option">
                                                    <input type="radio" name="game_type_id" value="<?php echo (int) $template['id']; ?>" data-engine="<?php echo html_escape($template['engine_key']); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                                    <span class="template-card">
                                                        <span class="template-selected-mark"><i class="fa fa-check"></i></span>
                                                        <span class="template-card-header">
                                                            <span class="template-icon"><i class="fa <?php echo $icon; ?>"></i></span>
                                                            <span class="template-title-wrap">
                                                                <strong><?php echo html_escape($template['name']); ?></strong>
                                                                <small><?php echo html_escape(isset($template['category']) ? $template['category'] : 'Learning Activity'); ?></small>
                                                            </span>
                                                        </span>
                                                        <em><?php echo html_escape(isset($template['use_case']) ? $template['use_case'] : $template['description']); ?></em>
                                                        <span class="template-engine">
                                                            <i class="fa fa-cogs"></i>
                                                            <?php echo html_escape(str_replace('_', ' ', $template['engine_key'])); ?>
                                                        </span>
                                                    </span>
                                                </label>
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>
                            <?php } ?>
                            <?php if (!empty($templates_by_category)) { ?>
                                <div class="template-helper">
                                    <i class="fa fa-lightbulb-o"></i>
                                    Choose the interaction model first, then configure class, section, timing, and questions.
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <?php } else if (!empty($errors)) { ?>
                    <div class="col-md-12">
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error) { ?>
                                <div><?php echo html_escape($error); ?></div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>

                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Step 2: Configure Game</h3>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Title</label><small class="req"> *</small>
                                    <input type="text" name="title" class="form-control" value="<?php echo html_escape(isset($old['title']) ? $old['title'] : ''); ?>" placeholder="Example: Grade 1 Science Quiz">
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_title'); ?> Example: Grade 1 Science Quiz</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label><?php echo $this->lang->line('difficulty'); ?></label>
                                    <select name="difficulty" class="form-control">
                                        <?php foreach (array('easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard') as $value => $label) { ?>
                                            <option value="<?php echo $value; ?>" <?php echo (isset($old['difficulty']) && $old['difficulty'] === $value) ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php } ?>
                                    </select>
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_difficulty'); ?></p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label><?php echo $this->lang->line('game_image'); ?></label>
                                    <input type="text" name="image" class="form-control" value="<?php echo html_escape(isset($old['image']) ? $old['image'] : ''); ?>" placeholder="Image URL or uploads path">
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_game_image'); ?></p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Start Date</label>
                                    <input type="date" name="start_date" class="form-control" value="<?php echo html_escape(isset($old['start_date']) ? $old['start_date'] : ''); ?>">
                                    <p class="text-muted small">When students can begin seeing or playing the game.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>End Date</label>
                                    <input type="date" name="end_date" class="form-control" value="<?php echo html_escape(isset($old['end_date']) ? $old['end_date'] : ''); ?>">
                                    <p class="text-muted small">After this date the game is marked as ended.</p>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Class</label><small class="req"> *</small>
                                    <select id="game_class_id" class="form-control">
                                        <option value="">Select Class</option>
                                        <?php foreach ($class_options as $class_id => $class_name) { ?>
                                            <option value="<?php echo (int) $class_id; ?>" <?php echo (string) $class_id === (string) $selected_class_id ? 'selected' : ''; ?>>
                                                <?php echo html_escape($class_name); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                    <?php if (empty($class_sections)) { ?>
                                        <p class="text-danger small">No class sections are available for this staff account.</p>
                                    <?php } ?>
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Section</label><small class="req"> *</small>
                                    <select id="game_class_section_id" name="class_section_ids[]" class="form-control" <?php echo empty($class_sections) ? 'disabled' : ''; ?>>
                                        <option value="">Select Section</option>
                                    </select>
                                    <p class="text-muted small">Select a class first, then choose one of its sections.</p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Max Attempts</label>
                                    <input type="number" min="1" name="max_attempts" class="form-control" value="<?php echo html_escape(isset($old['max_attempts']) ? $old['max_attempts'] : '1'); ?>">
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_max_attempts'); ?></p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label><?php echo $this->lang->line('time_limit_seconds'); ?></label>
                                    <input type="number" min="0" name="time_limit_seconds" class="form-control" value="<?php echo html_escape(isset($old['time_limit_seconds']) ? $old['time_limit_seconds'] : ''); ?>" placeholder="Optional">
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_time_limit'); ?> Example: 300 = 5 minutes.</p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="draft" <?php echo (!isset($old['status']) || $old['status'] !== 'published') ? 'selected' : ''; ?>>Save Draft</option>
                                        <option value="published" <?php echo (isset($old['status']) && $old['status'] === 'published') ? 'selected' : ''; ?>>Publish</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-12">
                                    <label>Instructions</label>
                                    <textarea name="instructions" class="form-control" rows="3" placeholder="Tell students what to do."><?php echo html_escape(isset($old['instructions']) ? $old['instructions'] : ''); ?></textarea>
                                    <p class="text-muted small"><?php echo $this->lang->line('field_help_instructions'); ?></p>
                                </div>
                                <div class="form-group col-md-12">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="2" placeholder="Optional internal description."><?php echo html_escape(isset($old['description']) ? $old['description'] : ''); ?></textarea>
                                    <p class="text-muted small">Short summary shown on the game details page and useful for reports.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$is_edit) { ?>
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Step 3: Manage Questions</h3>
                        </div>
                        <div class="box-body">
                            <p class="text-muted">
                                After saving the game, you will add multiple questions in the guided question manager.
                                Students will then play those questions step by step with the countdown timer.
                            </p>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary"><?php echo html_escape($submit_label); ?></button>
                            <a href="<?php echo site_url('admin/games'); ?>" class="btn btn-default">Cancel</a>
                        </div>
                    </div>
                </div>
                <?php } else { ?>
                    <div class="col-md-12">
                        <div class="box box-primary">
                            <div class="box-footer">
                                <button type="submit" class="btn btn-primary"><?php echo html_escape($submit_label); ?></button>
                                <a href="<?php echo site_url('admin/games/view/' . (int) $game['id']); ?>" class="btn btn-default">Cancel</a>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </form>
    </section>
</div>

<style>
.template-selector-shell { border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); margin-bottom: 18px; overflow: hidden; }
.builder-intro { display: flex; justify-content: space-between; align-items: center; gap: 16px; border-bottom: 1px solid var(--games-border-color); background: var(--games-soft-bg); padding: 14px 16px; }
.builder-intro-main { display: flex; align-items: flex-start; gap: 12px; }
.builder-step-badge { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 32px; width: 32px; height: 32px; border-radius: 4px; background: var(--games-primary); color: var(--games-primary-contrast); font-weight: 700; }
.builder-intro strong { display: block; margin-bottom: 4px; color: var(--games-body-color); font-size: 15px; }
.builder-intro span { color: var(--games-muted-color); line-height: 1.45; }
.builder-template-count { min-width: 130px; text-align: center; border-left: 1px solid var(--games-border-color); padding-left: 16px; }
.builder-template-count strong { display: block; font-size: 28px; line-height: 1; color: var(--games-primary); }
.builder-template-count span { display: block; margin-top: 3px; font-size: 12px; color: var(--games-muted-color); }
.template-quick-guide { display: flex; flex-wrap: wrap; gap: 8px; padding: 10px 16px; }
.template-quick-guide span { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); color: var(--games-body-color); padding: 6px 9px; font-size: 12px; }
.template-quick-guide i { color: var(--games-primary); }
.game-template-option { display: block; width: 100%; cursor: pointer; }
.game-template-option input { position: absolute; opacity: 0; }
.template-group { margin-bottom: 18px; }
.template-group-title { display: flex; justify-content: space-between; align-items: center; gap: 12px; border-bottom: 1px solid var(--games-border-color); margin-bottom: 12px; padding-bottom: 8px; }
.template-group-title h4 { margin: 0; font-weight: 600; color: var(--games-body-color); }
.template-group-title span { color: var(--games-muted-color); font-size: 12px; }
.template-grid { display: flex; flex-wrap: wrap; }
.template-grid-col { display: flex; }
.template-card { position: relative; display: flex; flex-direction: column; min-height: 172px; width: 100%; border: 1px solid var(--games-border-color); border-radius: 4px; padding: 14px; margin-bottom: 16px; background: var(--games-card-bg); color: var(--games-body-color); transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease, background-color .15s ease; }
.template-card:hover { transform: translateY(-1px); border-color: var(--games-primary); box-shadow: var(--games-shadow); }
.template-card-header { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; padding-right: 28px; }
.template-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 42px; width: 42px; height: 42px; border-radius: 4px; background: var(--games-primary); color: var(--games-primary-contrast); font-size: 18px; }
.template-title-wrap { display: block; min-width: 0; }
.template-card strong { display: block; font-size: 15px; color: var(--games-body-color); margin-bottom: 6px; line-height: 1.3; }
.template-card small { display: inline-block; color: var(--games-primary); background: var(--games-soft-bg); border: 1px solid var(--games-border-color); border-radius: 4px; padding: 3px 7px; margin-bottom: 2px; font-weight: 600; }
.template-card em { display: block; color: var(--games-muted-color); font-style: normal; line-height: 1.45; margin-bottom: 12px; flex: 1; }
.template-engine { display: inline-flex; align-items: center; gap: 6px; color: var(--games-muted-color); border-top: 1px solid var(--games-border-color); padding-top: 10px; font-size: 12px; text-transform: capitalize; }
.template-engine i { color: var(--games-primary); }
.template-selected-mark { position: absolute; top: 10px; right: 10px; display: none; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 4px; background: var(--games-primary); color: var(--games-primary-contrast); }
.game-template-option input:checked + .template-card { border-color: var(--games-primary); box-shadow: inset 0 0 0 2px var(--games-primary), var(--games-shadow); }
.game-template-option input:checked + .template-card .template-selected-mark { display: inline-flex; }
.template-helper { border-top: 1px solid var(--games-border-color); padding-top: 10px; color: var(--games-muted-color); }
.template-content { display: none; }
[dir="rtl"] .builder-template-count { border-left: 0; border-right: 1px solid var(--games-border-color); padding-left: 0; padding-right: 16px; }
[dir="rtl"] .template-card-header { padding-right: 0; padding-left: 28px; }
[dir="rtl"] .template-selected-mark { right: auto; left: 10px; }
@media (max-width: 767px) {
    .builder-intro { display: block; }
    .builder-template-count { border-left: 0; border-top: 1px solid var(--games-border-color); margin-top: 12px; padding: 12px 0 0; }
    [dir="rtl"] .builder-template-count { border-right: 0; padding-right: 0; }
    .template-quick-guide { display: block; }
    .template-quick-guide span { display: flex; margin-bottom: 7px; }
    .template-card { min-height: 0; }
}
</style>

<script>
(function ($) {
    'use strict';
    var classSections = <?php echo json_encode($section_options); ?>;
    var selectedClassSectionId = '<?php echo html_escape($selected_class_section_id); ?>';

    function showEngine(engine) {
        $('.template-content').hide();
        if (!engine) {
            $('.empty-template').show();
            return;
        }
        $('.engine-panel').each(function () {
            var engines = ($(this).data('engine') || '').split(' ');
            if ($.inArray(engine, engines) !== -1) {
                $(this).show();
            }
        });
    }

    function refreshSections() {
        var classId = $('#game_class_id').val();
        var $section = $('#game_class_section_id');
        $section.empty().append($('<option>', {value: '', text: 'Select Section'}));

        $.each(classSections, function (_, item) {
            if (String(item.class_id) === String(classId)) {
                $section.append($('<option>', {
                    value: item.id,
                    text: item.section
                }));
            }
        });

        $section.prop('disabled', !classId);
        if (selectedClassSectionId) {
            $section.val(selectedClassSectionId);
            selectedClassSectionId = '';
        }
    }

    $(document).ready(function () {
        var initialEngine = '<?php echo html_escape($selected_engine); ?>';
        showEngine(initialEngine);
        $('input[name="game_type_id"]').on('change', function () {
            showEngine($(this).data('engine'));
        });
        $('#game_class_id').on('change', refreshSections);
        refreshSections();
    });
})(jQuery);
</script>
