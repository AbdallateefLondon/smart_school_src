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
?>
<div class="content-wrapper">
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
                            <div class="row">
                                <?php foreach ($templates as $template) { ?>
                                    <?php $checked = (string) $template['id'] === (string) $old_game_type_id; ?>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="game-template-option">
                                            <input type="radio" name="game_type_id" value="<?php echo (int) $template['id']; ?>" data-engine="<?php echo html_escape($template['engine_key']); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                            <span class="template-card">
                                                <strong><?php echo html_escape($template['name']); ?></strong>
                                                <small><?php echo html_escape(isset($template['category']) ? $template['category'] : $template['engine_key']); ?></small>
                                                <em><?php echo html_escape(isset($template['use_case']) ? $template['use_case'] : $template['description']); ?></em>
                                            </span>
                                        </label>
                                    </div>
                                <?php } ?>
                            </div>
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
.game-template-option { display: block; cursor: pointer; }
.game-template-option input { position: absolute; opacity: 0; }
.template-card { display: block; min-height: 130px; border: 1px solid #ddd; border-radius: 4px; padding: 12px; margin-bottom: 15px; background: #fff; }
.template-card strong { display: block; font-size: 15px; color: #333; margin-bottom: 6px; }
.template-card small { display: inline-block; color: #fff; background: #3c8dbc; border-radius: 4px; padding: 2px 6px; margin-bottom: 8px; }
.template-card em { display: block; color: #666; font-style: normal; line-height: 1.4; }
.game-template-option input:checked + .template-card { border-color: #3c8dbc; box-shadow: inset 0 0 0 2px #3c8dbc; }
.template-content { display: none; }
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
