<script src="<?php echo base_url(); ?>backend/plugins/ckeditor/ckeditor.js"></script>
<script src="<?php echo base_url(); ?>backend/js/ckeditor_config.js"></script>
<script src="<?php echo base_url(); ?>backend/plugins/ckeditor/adapters/jquery.js"></script>
<?php
$old_game_type_id = isset($old['game_type_id']) ? $old['game_type_id'] : '';
$old_sections     = isset($old['class_section_ids']) && is_array($old['class_section_ids']) ? $old['class_section_ids'] : array();
$form_action      = isset($form_action) ? $form_action : site_url('admin/games/create');
$submit_label     = isset($submit_label) ? $submit_label : 'Create Quiz';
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
$template_lookup = array();
foreach ($templates as $template) {
    $category = isset($template['category']) && $template['category'] !== '' ? $template['category'] : 'Learning Activity';
    if (!isset($templates_by_category[$category])) {
        $templates_by_category[$category] = array();
    }
    $templates_by_category[$category][] = $template;
    $template_lookup[(string) $template['id']] = array(
        'id'          => (int) $template['id'],
        'name'        => $template['name'],
        'category'    => isset($template['category']) ? $template['category'] : 'Learning Activity',
        'use_case'    => isset($template['use_case']) ? $template['use_case'] : $template['description'],
        'description' => $template['description'],
        'engine_key'  => $template['engine_key'],
    );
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
$available_from = isset($old['available_from']) ? $old['available_from'] : '';
$available_to = isset($old['available_to']) ? $old['available_to'] : '';
$selected_score_policy = isset($old['score_policy']) ? $old['score_policy'] : 'best_attempt';
$submit_popup_mode = isset($old['submit_popup_mode']) ? $old['submit_popup_mode'] : 'show_score';
$publish_result = !empty($old['publish_result']);
$is_active = !array_key_exists('is_active', (array) $old) || (int) $old['is_active'] === 1;
$can_publish_result = !empty($can_publish_result);
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-gamepad"></i> <?php echo html_escape($title); ?></h1>
    </section>
    <section class="content">
        <form method="post" action="<?php echo $form_action; ?>">
            <?php echo $this->customlib->getCSRF(); ?>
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
                            <h3 class="box-title titlefix">Step 1: Select Quiz Template</h3>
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
                                            <strong>Choose a guided quiz template</strong>
                                            <span>Select one supported template, then configure scheduling, assignment, questions, and results behavior.</span>
                                        </div>
                                    </div>
                                    <div class="builder-template-count">
                                        <strong><?php echo (int) $template_count; ?></strong>
                                        <span>creatable templates</span>
                                    </div>
                                </div>
                                <div class="template-quick-guide">
                                    <span><i class="fa fa-list"></i> Select one template</span>
                                    <span><i class="fa fa-calendar"></i> Schedule availability</span>
                                    <span><i class="fa fa-users"></i> Assign students next</span>
                                </div>
                            </div>
                            <?php if (empty($templates_by_category)) { ?>
                                <div class="alert alert-warning">No creatable quiz templates are active.</div>
                            <?php } else { ?>
                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="form-group">
                                            <label>Quiz Template</label><small class="req"> *</small>
                                            <select name="game_type_id" id="game_template_select" class="form-control">
                                                <option value="">Select Template</option>
                                                <?php foreach ($templates as $template) { ?>
                                                    <option value="<?php echo (int) $template['id']; ?>" data-engine="<?php echo html_escape($template['engine_key']); ?>" <?php echo (string) $template['id'] === (string) $old_game_type_id ? 'selected' : ''; ?>>
                                                        <?php echo html_escape($template['name']); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                            <p class="text-muted small">The dropdown shows only quiz template names. Details appear in the preview panel after selection.</p>
                                        </div>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="template-preview-card" id="templatePreviewCard">
                                            <div class="template-preview-empty" id="templatePreviewEmpty">
                                                Choose a template to see its activity type, learning use case, and engine behavior.
                                            </div>
                                            <div class="template-preview-content hidden" id="templatePreviewContent">
                                                <div class="template-preview-header">
                                                    <span class="template-icon" id="templatePreviewIcon"><i class="fa fa-gamepad"></i></span>
                                                    <div class="template-preview-titles">
                                                        <strong id="templatePreviewName"></strong>
                                                        <small id="templatePreviewCategory"></small>
                                                    </div>
                                                </div>
                                                <p id="templatePreviewUseCase"></p>
                                                <div class="template-engine">
                                                    <i class="fa fa-cogs"></i>
                                                    <span id="templatePreviewEngine"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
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
                            <h3 class="box-title titlefix">Step 2: Configure Quiz</h3>
                        </div>
                        <div class="box-body">
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Title</label><small class="req"> *</small>
                                    <input type="text" name="title" class="form-control" value="<?php echo html_escape(isset($old['title']) ? $old['title'] : ''); ?>" placeholder="Example: Grade 1 Science Quiz">
                                    <p class="text-muted small">The student-facing title used in the Quiz library and reports.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Difficulty</label>
                                    <select name="difficulty" class="form-control">
                                        <?php foreach (array('easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard') as $value => $label) { ?>
                                            <option value="<?php echo $value; ?>" <?php echo (isset($old['difficulty']) && $old['difficulty'] === $value) ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php } ?>
                                    </select>
                                    <p class="text-muted small">A simple label shown in the library and details pages.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Quiz Cover Image</label>
                                    <input type="text" name="image" class="form-control" value="<?php echo html_escape(isset($old['image']) ? $old['image'] : ''); ?>" placeholder="Image URL or uploads path">
                                    <p class="text-muted small">Optional preview image shown in the student quiz library.</p>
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
                                    <p class="text-muted small">The quiz is published to this class/section, then students are assigned individually in the next step.</p>
                                </div>

                                <div class="form-group col-md-3">
                                    <label>Available From</label>
                                    <div class="input-group">
                                        <input type="text" name="available_from" id="available_from" class="form-control datetime_twelve_hour" value="<?php echo html_escape($available_from); ?>" placeholder="Select start date and time">
                                        <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                                    </div>
                                    <p class="text-muted small">Students can start once this time is reached.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Available To</label>
                                    <div class="input-group">
                                        <input type="text" name="available_to" id="available_to" class="form-control datetime_twelve_hour" value="<?php echo html_escape($available_to); ?>" placeholder="Select end date and time">
                                        <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                                    </div>
                                <p class="text-muted small">After this time, the quiz moves to the closed state.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Max Attempts</label>
                                    <input type="number" min="1" name="max_attempts" class="form-control" value="<?php echo html_escape(isset($old['max_attempts']) ? $old['max_attempts'] : '1'); ?>">
                                    <p class="text-muted small">How many times a student can submit this quiz.</p>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Time Limit (Seconds)</label>
                                    <input type="number" min="0" name="time_limit_seconds" class="form-control" value="<?php echo html_escape(isset($old['time_limit_seconds']) ? $old['time_limit_seconds'] : ''); ?>" placeholder="Optional">
                                    <p class="text-muted small">Example: 300 = 5 minutes. Leave blank for no timer.</p>
                                </div>

                                <div class="form-group col-md-4">
                                    <label>Score Policy</label>
                                    <select name="score_policy" class="form-control">
                                        <?php foreach ((array) $score_policies as $value => $label) { ?>
                                            <option value="<?php echo html_escape($value); ?>" <?php echo $selected_score_policy === $value ? 'selected' : ''; ?>><?php echo html_escape($label); ?></option>
                                        <?php } ?>
                                    </select>
                                    <p class="text-muted small">Controls which attempt becomes the official result in reports and rankings.</p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="draft" <?php echo (!isset($old['status']) || $old['status'] !== 'published') ? 'selected' : ''; ?>>Save Draft</option>
                                        <option value="published" <?php echo (isset($old['status']) && $old['status'] === 'published') ? 'selected' : ''; ?>>Publish</option>
                                    </select>
                                    <p class="text-muted small">Published quizzes can appear to assigned students during the availability window.</p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Finish Popup</label>
                                    <select name="submit_popup_mode" class="form-control">
                                        <option value="show_score" <?php echo $submit_popup_mode === 'show_score' ? 'selected' : ''; ?>>Show score before submit</option>
                                        <option value="confirm_only" <?php echo $submit_popup_mode === 'confirm_only' ? 'selected' : ''; ?>>Confirmation only</option>
                                    </select>
                                    <p class="text-muted small">Choose whether students see their score in the finish popup or only a submit confirmation message.</p>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Active</label>
                                    <select name="is_active" class="form-control">
                                        <option value="1" <?php echo $is_active ? 'selected' : ''; ?>>Yes</option>
                                        <option value="0" <?php echo !$is_active ? 'selected' : ''; ?>>No</option>
                                    </select>
                                    <p class="text-muted small">Inactive quizzes remain hidden even if they are published.</p>
                                </div>

                                <div class="form-group col-md-12">
                                    <?php if ($can_publish_result) { ?>
                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" name="publish_result" value="1" <?php echo $publish_result ? 'checked' : ''; ?>>
                                                Publish results to students automatically
                                            </label>
                                        </div>
                                        <p class="text-muted small">If disabled, scores are stored for reports and rankings, but student-facing result pages stay unpublished.</p>
                                    <?php } else { ?>
                                        <div class="alert alert-info mb0">
                                            Result publishing is controlled by a role-based permission. This quiz will keep student-facing results hidden until an authorized staff member publishes them.
                                        </div>
                                    <?php } ?>
                                </div>

                                <div class="form-group col-md-12">
                                    <label>Instructions</label>
                                    <textarea name="instructions" id="instructions" class="form-control" rows="5" placeholder="Tell students what to do."><?php echo html_escape(isset($old['instructions']) ? $old['instructions'] : ''); ?></textarea>
                                    <p class="text-muted small">Use the rich editor for formatted guidance, lists, notes, or inline images.</p>
                                </div>
                                <div class="form-group col-md-12">
                                    <label>Description</label>
                                <textarea name="description" id="description" class="form-control" rows="4" placeholder="Optional quiz summary."><?php echo html_escape(isset($old['description']) ? $old['description'] : ''); ?></textarea>
                                    <p class="text-muted small">A short summary for the Quiz library, details page, and print/report output.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!$is_edit) { ?>
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header ptbnull">
                            <h3 class="box-title titlefix">Step 3: Questions and Student Assignment</h3>
                        </div>
                        <div class="box-body">
                            <p class="text-muted">
                                After saving the quiz, continue to the question manager to build the activity content.
                                Then open the student assignment page to choose exactly who should see the quiz, just like Online Exams.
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
.template-preview-card { min-height: 170px; border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-card-bg); color: var(--games-body-color); padding: 14px; }
.template-preview-empty { color: var(--games-muted-color); line-height: 1.5; padding-top: 26px; }
.template-preview-content p { margin: 0 0 12px; color: var(--games-muted-color); line-height: 1.5; }
.template-preview-header { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
.template-icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 42px; width: 42px; height: 42px; border-radius: 4px; background: var(--games-primary); color: var(--games-primary-contrast); font-size: 18px; }
.template-preview-titles strong { display: block; font-size: 15px; color: var(--games-body-color); margin-bottom: 6px; line-height: 1.3; }
.template-preview-titles small { display: inline-block; color: var(--games-primary); background: var(--games-soft-bg); border: 1px solid var(--games-border-color); border-radius: 4px; padding: 3px 7px; margin-bottom: 2px; font-weight: 600; }
.template-engine { display: inline-flex; align-items: center; gap: 6px; color: var(--games-muted-color); border-top: 1px solid var(--games-border-color); padding-top: 10px; font-size: 12px; text-transform: capitalize; }
.template-engine i { color: var(--games-primary); }
[dir="rtl"] .builder-template-count { border-left: 0; border-right: 1px solid var(--games-border-color); padding-left: 0; padding-right: 16px; }
@media (max-width: 767px) {
    .builder-intro { display: block; }
    .builder-template-count { border-left: 0; border-top: 1px solid var(--games-border-color); margin-top: 12px; padding: 12px 0 0; }
    [dir="rtl"] .builder-template-count { border-right: 0; padding-right: 0; }
    .template-quick-guide { display: block; }
    .template-quick-guide span { display: flex; margin-bottom: 7px; }
    .template-preview-card { min-height: 0; }
}
</style>

<script>
(function ($) {
    'use strict';
    var classSections = <?php echo json_encode($section_options); ?>;
    var selectedClassSectionId = '<?php echo html_escape($selected_class_section_id); ?>';
    var templateLookup = <?php echo json_encode($template_lookup); ?>;
    var templateIcons = <?php echo json_encode($template_icons); ?>;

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

    function initEditor(selector) {
        if (typeof CKEDITOR === 'undefined') {
            return;
        }

        if (CKEDITOR.instances[$(selector).attr('id')]) {
            return;
        }

        $(selector).ckeditor({
            allowedContent: true,
            enterMode: CKEDITOR.ENTER_BR,
            shiftEnterMode: CKEDITOR.ENTER_P,
            customConfig: baseurl + '/backend/js/ckeditor_config.js',
            toolbar: [
                {name: 'document', items: ['Source', 'Preview', 'Print']},
                {name: 'clipboard', items: ['Undo', 'Redo']},
                {name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'RemoveFormat']},
                {name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight']},
                {name: 'links', items: ['Link', 'Unlink']},
                {name: 'colors', items: ['TextColor', 'BGColor']},
                {name: 'insert', items: ['Image', 'Table']},
                {name: 'styles', items: ['Format', 'Font', 'FontSize']}
            ]
        });
    }

    function refreshTemplatePreview() {
        var selectedId = $('#game_template_select').val();
        var template = selectedId && templateLookup[selectedId] ? templateLookup[selectedId] : null;
        if (!template) {
            $('#templatePreviewEmpty').removeClass('hidden');
            $('#templatePreviewContent').addClass('hidden');
            return;
        }

        var icon = templateIcons[template.engine_key] || 'fa-gamepad';
        $('#templatePreviewIcon').html('<i class="fa ' + icon + '"></i>');
        $('#templatePreviewName').text(template.name || '');
        $('#templatePreviewCategory').text(template.category || '');
        $('#templatePreviewUseCase').text(template.use_case || template.description || '');
        $('#templatePreviewEngine').text(String(template.engine_key || '').replace(/_/g, ' '));
        $('#templatePreviewEmpty').addClass('hidden');
        $('#templatePreviewContent').removeClass('hidden');
    }

    $(document).ready(function () {
        $('#game_class_id').on('change', refreshSections);
        refreshSections();
        $('#game_template_select').on('change', refreshTemplatePreview);
        refreshTemplatePreview();
        CKEDITOR.env.isCompatible = true;
        initEditor('#instructions');
        initEditor('#description');
        $('form').on('submit', function () {
            for (var instance in CKEDITOR.instances) {
                if (CKEDITOR.instances.hasOwnProperty(instance)) {
                    CKEDITOR.instances[instance].updateElement();
                }
            }
        });
    });
})(jQuery);
</script>
