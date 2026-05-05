<?php
$edit_id       = !empty($edit_question['id']) ? (int) $edit_question['id'] : 0;
$question_type = !empty($edit_question['question_type']) ? $edit_question['question_type'] : 'mcq';
$interaction   = !empty($edit_question['interaction_json']) ? json_decode($edit_question['interaction_json'], true) : array();
$interaction   = is_array($interaction) ? $interaction : array();
$match_pairs   = array();
if (!empty($interaction['pairs']) && is_array($interaction['pairs'])) {
    $match_pairs = $interaction['pairs'];
} elseif (!empty($edit_question['correct_json'])) {
    $decoded = json_decode($edit_question['correct_json'], true);
    $match_pairs = !empty($decoded['pairs']) && is_array($decoded['pairs']) ? $decoded['pairs'] : array();
}
for ($i = count($match_pairs); $i < 3; $i++) {
    $match_pairs[] = array('left' => '', 'right' => '', 'right_media' => '');
}
$order_items = !empty($interaction['correct_order']) && is_array($interaction['correct_order']) ? $interaction['correct_order'] : array();
if (empty($order_items) && !empty($edit_question['correct_answer'])) {
    if (in_array($question_type, array('drag_drop', 'sentence_ordering', 'sequencing'), true)) {
        $raw_order = preg_split('/\r\n|\r|\n/', $edit_question['correct_answer']);
        $order_items = array_values(array_filter(array_map('trim', $raw_order)));
        if (empty($order_items)) {
            $single_item = trim((string) $edit_question['correct_answer']);
            $order_items = $single_item === '' ? array() : array($single_item);
        }
    } elseif ($question_type === 'word_arrangement') {
        $raw_order = preg_split('/\r\n|\r|\n/', $edit_question['correct_answer']);
        $order_items = array_values(array_filter(array_map('trim', $raw_order)));
        if (count($order_items) <= 1) {
            $letters = preg_split('//u', (string) $edit_question['correct_answer'], -1, PREG_SPLIT_NO_EMPTY);
            $order_items = is_array($letters) ? array_values(array_filter(array_map('trim', $letters), 'strlen')) : array();
        }
    }
}
$option_bank = !empty($interaction['options']) && is_array($interaction['options']) ? $interaction['options'] : array();
$selected_correct_options = array();
if (!empty($interaction['correct']) && is_array($interaction['correct'])) {
    $selected_correct_options = array_values(array_filter(array_map('strtoupper', $interaction['correct'])));
} elseif (!empty($edit_question['correct_answer'])) {
    $selected_correct_options = preg_split('/[\|,\n]+/', strtoupper((string) $edit_question['correct_answer']));
    $selected_correct_options = array_values(array_filter(array_map('trim', $selected_correct_options)));
}
$flashcard_pairs = array();
if (!empty($interaction['pairs']) && is_array($interaction['pairs'])) {
    $flashcard_pairs = $interaction['pairs'];
} elseif (!empty($edit_question['correct_json'])) {
    $decoded = json_decode($edit_question['correct_json'], true);
    $flashcard_pairs = !empty($decoded['pairs']) && is_array($decoded['pairs']) ? $decoded['pairs'] : array();
}
if (empty($flashcard_pairs) && !empty($edit_question['correct_answer']) && $question_type === 'flashcard') {
    $flashcard_pairs[] = array(
        'left'        => isset($edit_question['question_text']) ? $edit_question['question_text'] : '',
        'right'       => (string) $edit_question['correct_answer'],
        'right_media' => '',
    );
}
for ($i = count($flashcard_pairs); $i < 3; $i++) {
    $flashcard_pairs[] = array('left' => '', 'right' => '', 'right_media' => '');
}
$flashcard_preview_seconds = !empty($interaction['preview_seconds']) ? (int) $interaction['preview_seconds'] : 3;
$descriptive_word_limit = !empty($interaction['word_limit']) ? (int) $interaction['word_limit'] : 0;
$descriptive_guidance = !empty($interaction['answer_guidance']) ? $interaction['answer_guidance'] : '';
$descriptive_placeholder = !empty($interaction['placeholder']) ? $interaction['placeholder'] : '';
$descriptive_allow_attachment = !empty($interaction['allow_attachment']) ? 1 : 0;
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content-header">
        <h1><i class="fa fa-question-circle"></i> Manage Quiz Questions</h1>
    </section>
    <section class="content">
        <?php echo $this->session->flashdata('msg'); ?>
        <?php if (!empty($errors)) { ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error) { ?>
                    <div><?php echo html_escape($error); ?></div>
                <?php } ?>
            </div>
        <?php } ?>
        <div class="row">
            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo $edit_id ? 'Edit Interaction' : 'Add Interaction'; ?></h3>
                    </div>
                    <form method="post" action="<?php echo site_url('admin/games/questions/' . (int) $game['id'] . ($edit_id ? '/' . $edit_id : '')); ?>">
                        <div class="box-body">
                            <div class="form-group">
                                <label><?php echo $this->lang->line('interaction_type'); ?></label><small class="req"> *</small>
                                <select name="question_type" id="questionType" class="form-control">
                                    <option value="mcq" <?php echo $question_type === 'mcq' ? 'selected' : ''; ?>>Multiple Choice</option>
                                    <option value="image_choice" <?php echo $question_type === 'image_choice' ? 'selected' : ''; ?>>Image Choice</option>
                                    <option value="true_false" <?php echo $question_type === 'true_false' ? 'selected' : ''; ?>>True / False</option>
                                    <option value="fill_blank" <?php echo $question_type === 'fill_blank' ? 'selected' : ''; ?>>Fill in the Blank</option>
                                    <option value="fill_blank_drag" <?php echo $question_type === 'fill_blank_drag' ? 'selected' : ''; ?>>Fill Blank by Drag</option>
                                    <option value="drag_drop" <?php echo $question_type === 'drag_drop' ? 'selected' : ''; ?>>Drag & Drop Ordering</option>
                                    <option value="word_arrangement" <?php echo $question_type === 'word_arrangement' ? 'selected' : ''; ?>>Letter / Word Arrangement</option>
                                    <option value="sentence_ordering" <?php echo $question_type === 'sentence_ordering' ? 'selected' : ''; ?>>Sentence Ordering</option>
                                    <option value="sequencing" <?php echo $question_type === 'sequencing' ? 'selected' : ''; ?>>Sequencing / Timeline</option>
                                    <option value="matching" <?php echo $question_type === 'matching' ? 'selected' : ''; ?>>Matching</option>
                                    <option value="flashcard" <?php echo $question_type === 'flashcard' ? 'selected' : ''; ?>>Flashcard</option>
                                    <option value="descriptive" <?php echo $question_type === 'descriptive' ? 'selected' : ''; ?>>Descriptive</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label><?php echo $this->lang->line('prompt_front_side'); ?></label><small class="req"> *</small>
                                <textarea name="question_text" class="form-control" rows="3"><?php echo html_escape(isset($edit_question['question_text']) ? $edit_question['question_text'] : ''); ?></textarea>
                                <p class="text-muted small">This is the student-facing instruction, question, or front side of the flashcard.</p>
                            </div>
                            <div class="form-group">
                                <label><?php echo $this->lang->line('question_media_url'); ?></label>
                                <input type="text" name="media_url" class="form-control" value="<?php echo html_escape(isset($edit_question['media_url']) ? $edit_question['media_url'] : ''); ?>" placeholder="Optional image URL or uploads path">
                                <p class="text-muted small"><?php echo $this->lang->line('field_help_question_media'); ?></p>
                            </div>

                            <div class="question-panel" data-type="mcq image_choice">
                                <?php foreach (array('a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D') as $suffix => $label) { ?>
                                    <div class="form-group">
                                    <label>Option <?php echo $label; ?></label>
                                    <input type="text" name="option_<?php echo $suffix; ?>" class="form-control" value="<?php echo html_escape(isset($edit_question['option_' . $suffix]) ? $edit_question['option_' . $suffix] : ''); ?>">
                                    <input type="text" name="option_image_<?php echo $suffix; ?>" class="form-control option-image-input" value="<?php echo html_escape(isset($edit_question['option_image_' . $suffix]) ? $edit_question['option_image_' . $suffix] : ''); ?>" placeholder="Optional image URL">
                                    <p class="text-muted small">Use text, image, or both. Image choice cards use the optional image URL.</p>
                                    </div>
                                <?php } ?>
                                <div class="form-group">
                                    <label>Correct Option(s)</label>
                                    <div class="correct-options-list">
                                        <?php foreach (array('A', 'B', 'C', 'D') as $option) { ?>
                                            <label class="checkbox-inline">
                                                <input type="checkbox" name="correct_option[]" value="<?php echo $option; ?>" <?php echo in_array($option, $selected_correct_options, true) ? 'checked' : ''; ?>>
                                                <?php echo $option; ?>
                                            </label>
                                        <?php } ?>
                                    </div>
                                    <p class="text-muted small">Select all answers that should be counted as correct.</p>
                                </div>
                            </div>

                            <div class="question-panel" data-type="true_false">
                                <div class="form-group">
                                    <label>Correct Answer</label>
                                    <select name="true_false_answer" class="form-control">
                                        <option value="true" <?php echo (isset($edit_question['correct_answer']) && $edit_question['correct_answer'] === 'true') ? 'selected' : ''; ?>>True</option>
                                        <option value="false" <?php echo (isset($edit_question['correct_answer']) && $edit_question['correct_answer'] === 'false') ? 'selected' : ''; ?>>False</option>
                                    </select>
                                </div>
                            </div>

                            <div class="question-panel" data-type="fill_blank">
                                <div class="form-group">
                                    <label>Correct Answer</label>
                                    <input type="text" name="fill_blank_answer" class="form-control" value="<?php echo $question_type === 'fill_blank' && isset($edit_question['correct_answer']) ? html_escape($edit_question['correct_answer']) : ''; ?>">
                                </div>
                            </div>

                            <div class="question-panel" data-type="fill_blank_drag">
                                <div class="form-group">
                                    <label>Correct Missing Word</label>
                                    <input type="text" name="fill_blank_drag_answer" class="form-control" value="<?php echo $question_type === 'fill_blank_drag' && isset($edit_question['correct_answer']) ? html_escape($edit_question['correct_answer']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <label><?php echo $this->lang->line('draggable_choices'); ?></label>
                                    <textarea name="option_bank" class="form-control" rows="4" placeholder="One choice per line"><?php echo html_escape(implode("\n", $option_bank)); ?></textarea>
                                    <p class="text-muted small">Students drag one of these choices into the blank.</p>
                                </div>
                            </div>

                            <div class="question-panel" data-type="drag_drop sentence_ordering sequencing">
                                <div class="form-group">
                                    <div class="ordering-panel-header">
                                        <label><?php echo $this->lang->line('correct_order_items'); ?></label>
                                        <button type="button" class="btn btn-default btn-xs add-order-row" data-target="#orderingSequenceRows"><i class="fa fa-plus"></i> Add Row</button>
                                    </div>
                                    <div id="orderingSequenceRows" class="ordering-rows" data-name="order_sequence_items[]">
                                        <?php
                                        $sequence_rows = !empty($order_items) ? $order_items : array('', '', '');
                                        foreach ($sequence_rows as $item) {
                                        ?>
                                            <div class="ordering-row">
                                                <span class="ordering-row-index"></span>
                                                <input type="text" name="order_sequence_items[]" class="form-control" value="<?php echo html_escape($item); ?>" placeholder="Enter one word, sentence, step, or image URL">
                                                <button type="button" class="btn btn-default btn-sm remove-order-row"><i class="fa fa-trash"></i></button>
                                            </div>
                                        <?php } ?>
                                    </div>
                                    <p class="text-muted small">Each row is one item in the correct sequence. Students will receive the same items shuffled.</p>
                                </div>
                            </div>

                            <div class="question-panel" data-type="word_arrangement">
                                <div class="form-group">
                                    <label>Correct Word / Phrase</label>
                                    <input type="text" name="word_answer" class="form-control" value="<?php echo $question_type === 'word_arrangement' && isset($edit_question['correct_answer']) ? html_escape($edit_question['correct_answer']) : ''; ?>">
                                </div>
                                <div class="form-group">
                                    <div class="ordering-panel-header">
                                        <label>Optional Custom Blocks</label>
                                        <button type="button" class="btn btn-default btn-xs add-order-row" data-target="#wordArrangementRows"><i class="fa fa-plus"></i> Add Row</button>
                                    </div>
                                    <div id="wordArrangementRows" class="ordering-rows" data-name="word_arrangement_items[]">
                                        <?php
                                        $word_rows = $question_type === 'word_arrangement' ? $order_items : array();
                                        if (empty($word_rows)) {
                                            $word_rows = array('', '');
                                        }
                                        foreach ($word_rows as $item) {
                                        ?>
                                            <div class="ordering-row">
                                                <span class="ordering-row-index"></span>
                                                <input type="text" name="word_arrangement_items[]" class="form-control" value="<?php echo html_escape($item); ?>" placeholder="Leave empty to split the answer into letters automatically">
                                                <button type="button" class="btn btn-default btn-sm remove-order-row"><i class="fa fa-trash"></i></button>
                                            </div>
                                        <?php } ?>
                                    </div>
                                    <p class="text-muted small">Use one row per block only when you want custom draggable units. Leave the rows empty to split the answer into letters automatically.</p>
                                </div>
                            </div>

                            <div class="question-panel" data-type="matching">
                                <?php foreach ($match_pairs as $index => $pair) { ?>
                                    <div class="row">
                                        <div class="form-group col-md-4"><label>Left <?php echo $index + 1; ?></label><input type="text" name="match_left[]" class="form-control" value="<?php echo html_escape(isset($pair['left']) ? $pair['left'] : ''); ?>"></div>
                                        <div class="form-group col-md-4"><label>Right <?php echo $index + 1; ?></label><input type="text" name="match_right[]" class="form-control" value="<?php echo html_escape(isset($pair['right']) ? $pair['right'] : ''); ?>"></div>
                                        <div class="form-group col-md-4"><label>Right Image</label><input type="text" name="match_right_media[]" class="form-control" value="<?php echo html_escape(isset($pair['right_media']) ? $pair['right_media'] : ''); ?>" placeholder="Optional image URL"></div>
                                    </div>
                                <?php } ?>
                            </div>

                            <div class="question-panel" data-type="flashcard">
                                <div class="form-group">
                                    <label>Reveal Duration (Seconds)</label>
                                    <input type="number" min="1" max="60" name="flashcard_preview_seconds" class="form-control" value="<?php echo html_escape($flashcard_preview_seconds); ?>">
                                    <p class="text-muted small">How long the cards stay visible after the student presses Reveal Cards.</p>
                                </div>
                                <div class="form-group">
                                    <div class="ordering-panel-header">
                                        <label>Memory Card Pairs</label>
                                        <button type="button" class="btn btn-default btn-xs add-flashcard-row"><i class="fa fa-plus"></i> Add Card Pair</button>
                                    </div>
                                    <div id="flashcardPairRows" class="flashcard-pair-rows">
                                        <?php foreach ($flashcard_pairs as $index => $pair) { ?>
                                            <div class="flashcard-pair-row">
                                                <span class="ordering-row-index"></span>
                                                <div class="flashcard-pair-fields">
                                                    <input type="text" name="flashcard_left[]" class="form-control" value="<?php echo html_escape(isset($pair['left']) ? $pair['left'] : ''); ?>" placeholder="Card A text / concept / prompt">
                                                    <input type="text" name="flashcard_right[]" class="form-control" value="<?php echo html_escape(isset($pair['right']) ? $pair['right'] : ''); ?>" placeholder="Matching card text / answer / concept">
                                                    <input type="text" name="flashcard_right_media[]" class="form-control" value="<?php echo html_escape(isset($pair['right_media']) ? $pair['right_media'] : ''); ?>" placeholder="Optional matching card image URL">
                                                </div>
                                                <button type="button" class="btn btn-default btn-sm remove-flashcard-row"><i class="fa fa-trash"></i></button>
                                            </div>
                                        <?php } ?>
                                    </div>
                                    <p class="text-muted small">Students briefly preview the cards, then match each pair. Correctly matched cards stay revealed.</p>
                                </div>
                            </div>

                            <div class="question-panel" data-type="descriptive">
                                <div class="form-group">
                                    <label>Answer Guidance</label>
                                    <textarea name="descriptive_guidance" class="form-control" rows="2" placeholder="Optional answer guidance for students"><?php echo html_escape($descriptive_guidance); ?></textarea>
                                    <p class="text-muted small">Add writing expectations, answer structure hints, or academic instructions.</p>
                                </div>
                                <div class="row">
                                    <div class="form-group col-md-6">
                                        <label>Word Limit</label>
                                        <input type="number" min="0" name="descriptive_word_limit" class="form-control" value="<?php echo html_escape($descriptive_word_limit); ?>">
                                        <p class="text-muted small">Optional. Set 0 to allow any length.</p>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Answer Box Placeholder</label>
                                        <input type="text" name="descriptive_placeholder" class="form-control" value="<?php echo html_escape($descriptive_placeholder); ?>" placeholder="Write your answer here">
                                    </div>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="descriptive_allow_attachment" value="1" <?php echo !empty($descriptive_allow_attachment) ? 'checked' : ''; ?>>
                                        Allow students to upload one supporting file for this answer
                                    </label>
                                </div>
                                <p class="text-muted small">When enabled, student uploads follow the platform file type and size rules from File Settings.</p>
                                <p class="text-muted small">Descriptive answers are saved with the quiz attempt and reviewed manually by the teacher before final publishing.</p>
                            </div>

                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label>Points</label>
                                    <input type="number" min="1" step="0.5" name="points" class="form-control" value="<?php echo html_escape(isset($edit_question['points']) ? $edit_question['points'] : '1'); ?>">
                                </div>
                                <div class="form-group col-md-6">
                                    <label>Order</label>
                                    <input type="number" min="1" name="sort_order" class="form-control" value="<?php echo html_escape(isset($edit_question['sort_order']) ? $edit_question['sort_order'] : ''); ?>" placeholder="Auto">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Explanation</label>
                                <textarea name="explanation" class="form-control" rows="2"><?php echo html_escape(isset($edit_question['explanation']) ? $edit_question['explanation'] : ''); ?></textarea>
                            </div>
                        </div>
                        <div class="box-footer">
                            <button type="submit" class="btn btn-primary"><?php echo $edit_id ? 'Update Interaction' : 'Add Interaction'; ?></button>
                            <?php if ($edit_id) { ?>
                                <a href="<?php echo site_url('admin/games/questions/' . (int) $game['id']); ?>" class="btn btn-default">Cancel</a>
                            <?php } ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><?php echo html_escape($game['title']); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('admin/games/view/' . (int) $game['id']); ?>" class="btn btn-default btn-sm">Quiz Details</a>
                        </div>
                    </div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Prompt</th>
                                    <th>Interaction</th>
                                    <th>Points</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questions as $question) { ?>
                                    <tr>
                                        <td><?php echo html_escape($question['sort_order']); ?></td>
                                        <td><?php echo html_escape($question['question_text']); ?></td>
                                        <td><?php echo html_escape(ucwords(str_replace('_', ' ', $question['question_type']))); ?></td>
                                        <td><?php echo html_escape($question['points']); ?></td>
                                        <td><span class="label <?php echo (int) $question['is_active'] === 1 ? 'label-success' : 'label-default'; ?>"><?php echo (int) $question['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                                        <td class="text-right white-space-nowrap">
                                            <?php if (!empty($can_edit)) { ?>
                                                <a href="<?php echo site_url('admin/games/move_question/' . (int) $question['id'] . '/up'); ?>" class="btn btn-default btn-xs"><i class="fa fa-arrow-up"></i></a>
                                                <a href="<?php echo site_url('admin/games/move_question/' . (int) $question['id'] . '/down'); ?>" class="btn btn-default btn-xs"><i class="fa fa-arrow-down"></i></a>
                                                <a href="<?php echo site_url('admin/games/questions/' . (int) $game['id'] . '/' . (int) $question['id']); ?>" class="btn btn-primary btn-xs"><i class="fa fa-pencil"></i></a>
                                            <?php } ?>
                                            <?php if (!empty($can_delete)) { ?>
                                                <form method="post" action="<?php echo site_url('admin/games/delete_question/' . (int) $question['id']); ?>" class="inline-delete-form" onsubmit="return confirm('Delete this question?');">
                                                    <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                                </form>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php if (empty($questions)) { ?>
                            <p class="text-muted">No interactions yet. Add the first interaction to make this game playable.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.question-panel { display: none; }
.option-image-input { margin-top: 5px; }
.white-space-nowrap { white-space: nowrap; }
.inline-delete-form { display: inline-block; margin: 0; }
.ordering-panel-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; }
.ordering-rows { display: flex; flex-direction: column; gap: 8px; }
.ordering-row { display: grid; grid-template-columns: 36px minmax(0, 1fr) 42px; gap: 8px; align-items: center; }
.ordering-row-index { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 34px; border: 1px solid var(--games-border-color); border-radius: 4px; background: var(--games-soft-bg); color: var(--games-body-color); font-weight: 600; }
.correct-options-list { display: flex; flex-wrap: wrap; gap: 12px; }
.flashcard-pair-rows { display: flex; flex-direction: column; gap: 8px; }
.flashcard-pair-row { display: grid; grid-template-columns: 36px minmax(0, 1fr) 42px; gap: 8px; align-items: start; }
.flashcard-pair-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
@media (max-width: 767px) {
    .ordering-panel-header { display: block; }
    .ordering-panel-header .btn { margin-top: 6px; }
    .ordering-row { grid-template-columns: 30px minmax(0, 1fr) 38px; }
    .flashcard-pair-row { grid-template-columns: 30px minmax(0, 1fr) 38px; }
    .flashcard-pair-fields { grid-template-columns: 1fr; }
}
</style>
<script>
(function ($) {
    'use strict';
    function refreshOrderingRows($container) {
        $container.find('.ordering-row').each(function (index) {
            $(this).find('.ordering-row-index').text(index + 1);
            var $remove = $(this).find('.remove-order-row');
            $remove.prop('disabled', $container.find('.ordering-row').length <= 1);
        });
    }

    function createOrderingRow(name, value) {
        value = value || '';
        return $(
            '<div class="ordering-row">' +
                '<span class="ordering-row-index"></span>' +
                '<input type="text" class="form-control" />' +
                '<button type="button" class="btn btn-default btn-sm remove-order-row"><i class="fa fa-trash"></i></button>' +
            '</div>'
        ).find('input').attr('name', name).val(value).end();
    }

    function refreshFlashcardRows() {
        $('#flashcardPairRows').find('.flashcard-pair-row').each(function (index) {
            $(this).find('.ordering-row-index').text(index + 1);
            $(this).find('.remove-flashcard-row').prop('disabled', $('#flashcardPairRows .flashcard-pair-row').length <= 1);
        });
    }

    function createFlashcardRow() {
        return $(
            '<div class="flashcard-pair-row">' +
                '<span class="ordering-row-index"></span>' +
                '<div class="flashcard-pair-fields">' +
                    '<input type="text" name="flashcard_left[]" class="form-control" placeholder="Card A text / concept / prompt">' +
                    '<input type="text" name="flashcard_right[]" class="form-control" placeholder="Matching card text / answer / concept">' +
                    '<input type="text" name="flashcard_right_media[]" class="form-control" placeholder="Optional matching card image URL">' +
                '</div>' +
                '<button type="button" class="btn btn-default btn-sm remove-flashcard-row"><i class="fa fa-trash"></i></button>' +
            '</div>'
        );
    }

    function showQuestionPanel() {
        var type = $('#questionType').val();
        $('.question-panel').hide();
        $('.question-panel').each(function () {
            var types = ($(this).data('type') || '').split(' ');
            if ($.inArray(type, types) !== -1) {
                $(this).show();
            }
        });
    }
    $(document).ready(function () {
        $('.ordering-rows').each(function () {
            refreshOrderingRows($(this));
        });
        refreshFlashcardRows();

        $(document).on('click', '.add-order-row', function () {
            var target = $(this).data('target');
            var $container = $(target);
            if (!$container.length) {
                return;
            }
            var name = $container.data('name');
            $container.append(createOrderingRow(name, ''));
            refreshOrderingRows($container);
        });

        $(document).on('click', '.remove-order-row', function () {
            var $container = $(this).closest('.ordering-rows');
            if ($container.find('.ordering-row').length <= 1) {
                $(this).closest('.ordering-row').find('input').val('');
                refreshOrderingRows($container);
                return;
            }
            $(this).closest('.ordering-row').remove();
            refreshOrderingRows($container);
        });

        $(document).on('click', '.add-flashcard-row', function () {
            $('#flashcardPairRows').append(createFlashcardRow());
            refreshFlashcardRows();
        });

        $(document).on('click', '.remove-flashcard-row', function () {
            var $rows = $('#flashcardPairRows .flashcard-pair-row');
            if ($rows.length <= 1) {
                $(this).closest('.flashcard-pair-row').find('input').val('');
                refreshFlashcardRows();
                return;
            }
            $(this).closest('.flashcard-pair-row').remove();
            refreshFlashcardRows();
        });

        $('#questionType').on('change', showQuestionPanel);
        showQuestionPanel();
    });
})(jQuery);
</script>
