<script src="<?php echo base_url(); ?>backend/plugins/ckeditor/ckeditor.js"></script>
<script src="<?php echo base_url(); ?>backend/js/ckeditor_config.js"></script>
<script src="<?php echo base_url(); ?>backend/plugins/ckeditor/adapters/jquery.js"></script>
<?php
$timer_seconds = isset($remaining_seconds) ? (int) $remaining_seconds : (!empty($challenge['time_limit_seconds']) ? (int) $challenge['time_limit_seconds'] : 0);
$upload_settings = !empty($descriptive_upload_settings) && is_array($descriptive_upload_settings) ? $descriptive_upload_settings : array(
    'allowed_extensions' => array(),
    'allowed_mime_types' => array(),
    'max_size'           => 0,
    'accept'             => '',
);
$asset_url = function ($path) {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    return preg_match('/^https?:\/\//i', $path) ? $path : base_url($path);
};
$looks_like_image = function ($path) {
    return (bool) preg_match('/\.(png|jpe?g|gif|webp|svg)(\?.*)?$/i', (string) $path);
};
$decode_interaction = function ($question) {
    $decoded = !empty($question['interaction_json']) ? json_decode($question['interaction_json'], true) : array();
    return is_array($decoded) ? $decoded : array();
};
$challenge_score_settings = !empty($challenge['score_policy_json']) ? json_decode($challenge['score_policy_json'], true) : array();
$submit_popup_mode = !empty($challenge_score_settings['submit_popup_mode']) ? $challenge_score_settings['submit_popup_mode'] : 'show_score';
$choice_answers_from_question = function ($question, $interaction) {
    if (!empty($interaction['correct']) && is_array($interaction['correct'])) {
        return array_values(array_unique(array_filter(array_map('strtoupper', $interaction['correct']))));
    }

    if (!empty($question['correct_json'])) {
        $decoded = json_decode($question['correct_json'], true);
        if (!empty($decoded['correct']) && is_array($decoded['correct'])) {
            return array_values(array_unique(array_filter(array_map('strtoupper', $decoded['correct']))));
        }
    }

    $parts = preg_split('/[\|,\n]+/', strtoupper((string) $question['correct_answer']));
    return array_values(array_filter(array_map('trim', $parts)));
};
$order_items_from_legacy = function ($question_type, $correct_answer) {
    $correct_answer = trim((string) $correct_answer);
    if ($correct_answer === '') {
        return array();
    }

    if (preg_match('/\r\n|\r|\n/', $correct_answer)) {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $correct_answer))));
    }

    if ($question_type === 'word_arrangement') {
        $letters = preg_split('//u', $correct_answer, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($letters) ? array_values(array_filter(array_map('trim', $letters), 'strlen')) : array();
    }

    return array($correct_answer);
};
?>
<div class="content-wrapper games-theme">
<?php $this->load->view('games/theme_css'); ?>
    <section class="content">
        <?php echo $this->session->flashdata('msg'); ?>
        <div class="row">
            <div class="col-md-12">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-play"></i> <?php echo html_escape($challenge['title']); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('user/games/view/' . (int) $challenge['game_id']); ?>" class="btn btn-default btn-sm">Back</a>
                        </div>
                    </div>
                    <div class="box-body">
                        <?php if (empty($questions)) { ?>
                            <div class="alert alert-info">This quiz does not have interactions yet.</div>
                        <?php } else { ?>
                            <div class="game-play-topbar">
                                <span class="label label-primary" id="questionProgress">Interaction 1 of <?php echo count($questions); ?></span>
                                <?php if ($timer_seconds > 0) { ?>
                                    <span class="timer-box pull-right"><i class="fa fa-clock-o"></i> <span id="countdownTimer"></span></span>
                                <?php } ?>
                            </div>
                            <form method="post" action="<?php echo site_url('user/games/submit/' . (int) $challenge['id']); ?>" id="gamePlayForm" enctype="multipart/form-data">
                                <input type="hidden" name="attempt_id" id="attemptId" value="<?php echo !empty($attempt['id']) ? (int) $attempt['id'] : 0; ?>">
                                <input type="hidden" name="raw_result" id="rawResult">
                                <input type="hidden" name="duration_seconds" id="durationSeconds">

                                <?php foreach ($questions as $index => $question) { ?>
                                    <?php
                                    $interaction = $decode_interaction($question);
                                    $type = $question['question_type'];
                                    $question_id = (int) $question['id'];
                                    $media = $asset_url(isset($question['media_url']) ? $question['media_url'] : '');
                                    ?>
                                    <div class="question-step" data-index="<?php echo $index; ?>" data-id="<?php echo $question_id; ?>" data-type="<?php echo html_escape($type); ?>">
                                        <div class="question-card">
                                            <div class="interaction-heading">
                                                <span class="label label-default"><?php echo html_escape(ucwords(str_replace('_', ' ', $type))); ?></span>
                                            </div>
                                            <h4><?php echo html_escape($question['question_text']); ?></h4>
                                            <?php if ($media !== '') { ?>
                                                <img src="<?php echo html_escape($media); ?>" class="question-media" alt="">
                                            <?php } ?>

                                            <?php if ($type === 'mcq' || $type === 'image_choice') { ?>
                                                <?php $expected_choices = $choice_answers_from_question($question, $interaction); ?>
                                                <?php foreach (array('A' => array('option_a', 'option_image_a'), 'B' => array('option_b', 'option_image_b'), 'C' => array('option_c', 'option_image_c'), 'D' => array('option_d', 'option_image_d')) as $key => $fields) { ?>
                                                    <?php if (!empty($question[$fields[0]]) || !empty($question[$fields[1]])) { ?>
                                                        <label class="answer-option image-choice-option">
                                                            <input type="checkbox" name="answer_<?php echo $question_id; ?>[]" value="<?php echo $key; ?>">
                                                            <?php if (!empty($question[$fields[1]])) { ?><img src="<?php echo html_escape($asset_url($question[$fields[1]])); ?>" alt=""><?php } ?>
                                                            <span><?php echo html_escape($key . '. ' . $question[$fields[0]]); ?></span>
                                                        </label>
                                                    <?php } ?>
                                                <?php } ?>
                                                <p class="text-muted">Select all correct answers.</p>
                                            <?php } elseif ($type === 'true_false') { ?>
                                                <label class="answer-option"><input type="radio" name="answer_<?php echo $question_id; ?>" value="true"> True</label>
                                                <label class="answer-option"><input type="radio" name="answer_<?php echo $question_id; ?>" value="false"> False</label>
                                            <?php } elseif ($type === 'fill_blank') { ?>
                                                <input type="text" class="form-control text-answer" name="answer_<?php echo $question_id; ?>" placeholder="Type your answer">
                                            <?php } elseif ($type === 'descriptive') { ?>
                                                <?php
                                                $word_limit = !empty($interaction['word_limit']) ? (int) $interaction['word_limit'] : 0;
                                                $guidance = !empty($interaction['answer_guidance']) ? $interaction['answer_guidance'] : '';
                                                $placeholder = !empty($interaction['placeholder']) ? $interaction['placeholder'] : 'Write your answer here';
                                                $allow_attachment = !empty($interaction['allow_attachment']);
                                                ?>
                                                <?php if ($guidance !== '') { ?>
                                                    <div class="alert alert-info descriptive-guidance"><?php echo nl2br(html_escape($guidance)); ?></div>
                                                <?php } ?>
                                                <textarea class="form-control descriptive-answer" rows="6" id="descriptive_answer_<?php echo $question_id; ?>" name="answer_<?php echo $question_id; ?>" data-question-id="<?php echo $question_id; ?>" data-word-limit="<?php echo $word_limit; ?>" placeholder="<?php echo html_escape($placeholder); ?>"></textarea>
                                                <div class="descriptive-meta text-muted">
                                                    <?php if ($word_limit > 0) { ?>
                                                        <span class="descriptive-word-count" data-question="<?php echo $question_id; ?>">0 / <?php echo $word_limit; ?> words</span>
                                                    <?php } else { ?>
                                                        <span>Answer in your own words. The teacher will review this response manually.</span>
                                                    <?php } ?>
                                                </div>
                                                <?php if ($allow_attachment) { ?>
                                                    <div class="descriptive-attachment">
                                                        <label>Supporting Attachment</label>
                                                        <div class="descriptive-upload-control">
                                                            <label class="btn btn-default btn-sm descriptive-upload-button" for="attachment_<?php echo $question_id; ?>">
                                                                <i class="fa fa-upload"></i> Upload Attachment
                                                            </label>
                                                            <input type="file" class="descriptive-upload-input" id="attachment_<?php echo $question_id; ?>" name="attachment_<?php echo $question_id; ?>" accept="<?php echo html_escape($upload_settings['accept']); ?>">
                                                            <span class="descriptive-upload-name text-muted" data-question="<?php echo $question_id; ?>">No file selected</span>
                                                        </div>
                                                        <p class="text-muted small">
                                                            Allowed file types: <?php echo html_escape(implode(', ', $upload_settings['allowed_extensions'])); ?><br>
                                                            Maximum size: <?php echo !empty($upload_settings['max_size']) ? html_escape(number_format($upload_settings['max_size'] / 1048576, 2)) . ' MB' : 'Platform default'; ?>
                                                        </p>
                                                    </div>
                                                <?php } ?>
                                            <?php } elseif ($type === 'fill_blank_drag') { ?>
                                                <?php $options = !empty($interaction['options']) && is_array($interaction['options']) ? $interaction['options'] : array($question['correct_answer']); shuffle($options); ?>
                                                <div class="blank-drop drop-zone" data-question="<?php echo $question_id; ?>"><span class="drop-placeholder">Drop the missing word here</span></div>
                                                <div class="drag-pool">
                                                    <?php foreach ($options as $option) { ?>
                                                        <span class="drag-token" draggable="true" data-value="<?php echo html_escape($option); ?>"><?php echo html_escape($option); ?></span>
                                                    <?php } ?>
                                                </div>
                                            <?php } elseif (in_array($type, array('drag_drop', 'word_arrangement', 'sentence_ordering', 'sequencing'), true)) { ?>
                                                <?php
                                                $items = !empty($interaction['items']) && is_array($interaction['items'])
                                                    ? $interaction['items']
                                                    : (!empty($interaction['correct_order']) && is_array($interaction['correct_order'])
                                                        ? $interaction['correct_order']
                                                        : $order_items_from_legacy($type, isset($question['correct_answer']) ? $question['correct_answer'] : ''));
                                                $pool_items = array_values(array_filter($items));
                                                shuffle($pool_items);
                                                ?>
                                                <p class="text-muted">Drag the blocks into the correct order.</p>
                                                <div class="order-drop drop-zone" data-question="<?php echo $question_id; ?>"><span class="drop-placeholder">Build the answer here</span></div>
                                                <div class="drag-pool">
                                                    <?php foreach ($pool_items as $item) { ?>
                                                        <span class="drag-token <?php echo $looks_like_image($item) ? 'image-token' : ''; ?>" draggable="true" data-value="<?php echo html_escape($item); ?>">
                                                            <?php if ($looks_like_image($item)) { ?><img src="<?php echo html_escape($asset_url($item)); ?>" alt=""><?php } else { ?><?php echo html_escape($item); ?><?php } ?>
                                                        </span>
                                                    <?php } ?>
                                                </div>
                                            <?php } elseif ($type === 'matching') { ?>
                                                <?php
                                                if (!empty($interaction['pairs']) && is_array($interaction['pairs'])) {
                                                    $pairs = $interaction['pairs'];
                                                } else {
                                                    $decoded_pairs = !empty($question['correct_json']) ? json_decode($question['correct_json'], true) : array();
                                                    $pairs = !empty($decoded_pairs['pairs']) && is_array($decoded_pairs['pairs']) ? $decoded_pairs['pairs'] : array();
                                                }
                                                $right_items = $pairs;
                                                shuffle($right_items);
                                                ?>
                                                <div class="row matching-board">
                                                    <div class="col-sm-6">
                                                        <?php foreach ($pairs as $pair) { ?>
                                                            <div class="match-row">
                                                                <div class="match-left"><?php echo html_escape($pair['left']); ?></div>
                                                                <div class="match-slot drop-zone" data-question="<?php echo $question_id; ?>" data-left="<?php echo html_escape($pair['left']); ?>"><span class="drop-placeholder">Drop match</span></div>
                                                            </div>
                                                        <?php } ?>
                                                    </div>
                                                    <div class="col-sm-6">
                                                        <div class="drag-pool match-pool">
                                                            <?php foreach ($right_items as $pair) { ?>
                                                                <span class="drag-token match-token" draggable="true" data-value="<?php echo html_escape($pair['right']); ?>">
                                                                    <?php if (!empty($pair['right_media'])) { ?><img src="<?php echo html_escape($asset_url($pair['right_media'])); ?>" alt=""><?php } ?>
                                                                    <?php echo html_escape($pair['right']); ?>
                                                                </span>
                                                            <?php } ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php } elseif ($type === 'flashcard') { ?>
                                                <?php
                                                $flashcard_pairs = !empty($interaction['pairs']) && is_array($interaction['pairs']) ? $interaction['pairs'] : array();
                                                if (empty($flashcard_pairs) && !empty($question['correct_json'])) {
                                                    $decoded_pairs = json_decode($question['correct_json'], true);
                                                    $flashcard_pairs = !empty($decoded_pairs['pairs']) && is_array($decoded_pairs['pairs']) ? $decoded_pairs['pairs'] : array();
                                                }
                                                if (empty($flashcard_pairs) && !empty($question['correct_answer'])) {
                                                    $flashcard_pairs[] = array(
                                                        'left' => $question['question_text'],
                                                        'right' => $question['correct_answer'],
                                                        'right_media' => '',
                                                    );
                                                }
                                                $memory_cards = array();
                                                foreach ($flashcard_pairs as $pair_index => $pair) {
                                                    $pair_id = 'pair_' . $question_id . '_' . $pair_index;
                                                    $memory_cards[] = array(
                                                        'pair_id' => $pair_id,
                                                        'side'    => 'left',
                                                        'text'    => isset($pair['left']) ? $pair['left'] : '',
                                                        'image'   => '',
                                                    );
                                                    $memory_cards[] = array(
                                                        'pair_id' => $pair_id,
                                                        'side'    => 'right',
                                                        'text'    => isset($pair['right']) ? $pair['right'] : '',
                                                        'image'   => isset($pair['right_media']) ? $pair['right_media'] : '',
                                                    );
                                                }
                                                if (!empty($memory_cards)) {
                                                    shuffle($memory_cards);
                                                }
                                                $preview_seconds = !empty($interaction['preview_seconds']) ? (int) $interaction['preview_seconds'] : 3;
                                                ?>
                                                <div class="memory-intro text-muted">
                                                    Memorize the open cards, then match the related pairs. Correct matches stay open.
                                                </div>
                                                <div class="memory-controls">
                                                    <button type="button" class="btn btn-primary btn-sm reveal-memory-cards" data-question="<?php echo $question_id; ?>">
                                                        <i class="fa fa-eye"></i> Reveal Cards
                                                    </button>
                                                </div>
                                                <div class="memory-board" data-question="<?php echo $question_id; ?>" data-preview-seconds="<?php echo max(1, $preview_seconds); ?>" data-total-pairs="<?php echo count($flashcard_pairs); ?>">
                                                    <?php foreach ($memory_cards as $card_index => $card) { ?>
                                                        <button type="button" class="memory-card" data-pair="<?php echo html_escape($card['pair_id']); ?>" data-card-index="<?php echo $card_index; ?>">
                                                            <span class="memory-card-face memory-card-back">?</span>
                                                            <span class="memory-card-face memory-card-front">
                                                                <?php if (!empty($card['image'])) { ?>
                                                                    <img src="<?php echo html_escape($asset_url($card['image'])); ?>" alt="">
                                                                <?php } ?>
                                                                <?php if (!empty($card['text'])) { ?>
                                                                    <span><?php echo html_escape($card['text']); ?></span>
                                                                <?php } ?>
                                                            </span>
                                                        </button>
                                                    <?php } ?>
                                                </div>
                                                <div class="memory-status text-muted" data-question="<?php echo $question_id; ?>">Previewing cards...</div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                <?php } ?>

                                <div class="game-nav">
                                    <button type="button" class="btn btn-default" id="prevQuestion"><i class="fa fa-chevron-left"></i> Previous</button>
                                    <button type="button" class="btn btn-primary" id="nextQuestion">Next <i class="fa fa-chevron-right"></i></button>
                                    <button type="submit" class="btn btn-success hidden" id="submitGame"><i class="fa fa-check"></i> Submit</button>
                                </div>
                            </form>

                            <div class="modal fade" id="resultModal" tabindex="-1" role="dialog">
                                <div class="modal-dialog" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header"><h4 class="modal-title">Final Result</h4></div>
                                        <div class="modal-body" id="resultSummary"></div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-primary" id="confirmSubmit">Save Result</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<style>
.game-play-topbar { margin-bottom: 12px; min-height: 26px; }
.timer-box { font-weight: 600; color: var(--games-warning); }
.question-step { display: none; }
.question-card { border: 1px solid var(--games-border-color); border-radius: 4px; padding: 16px; background: var(--games-card-bg); color: var(--games-body-color); min-height: 280px; }
.interaction-heading { margin-bottom: 8px; }
.question-media { display: block; max-width: 100%; max-height: 240px; border-radius: 4px; border: 1px solid var(--games-border-color); margin: 10px 0; }
.answer-option { display: block; border: 1px solid var(--games-border-color); border-radius: 4px; padding: 8px 10px; margin-bottom: 8px; cursor: pointer; font-weight: 400; background: var(--games-card-bg); color: var(--games-body-color); }
.answer-option input { margin-right: 8px; }
.image-choice-option img { width: 72px; height: 72px; object-fit: cover; margin-right: 8px; border-radius: 4px; border: 1px solid var(--games-border-color); }
.drag-pool, .drop-zone { border: 1px dashed var(--games-border-color); border-radius: 4px; padding: 10px; min-height: 54px; margin-bottom: 12px; background: var(--games-soft-bg); }
.drag-token { display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--games-primary); background: var(--games-card-bg); color: var(--games-body-color); border-radius: 4px; padding: 8px 10px; margin: 4px; cursor: move; min-height: 36px; }
.drag-token.selected { background: var(--games-primary); color: var(--games-primary-contrast); }
.drag-token img { max-width: 90px; max-height: 70px; object-fit: cover; border-radius: 4px; margin-right: 6px; }
.image-token img { margin-right: 0; }
.drop-zone.drag-over { background: var(--games-soft-bg); border-color: var(--games-primary); }
.drop-placeholder { color: var(--games-muted-color); }
.match-row { display: grid; grid-template-columns: 1fr 1fr; grid-gap: 8px; align-items: center; margin-bottom: 8px; }
.match-left { border: 1px solid var(--games-border-color); border-radius: 4px; padding: 9px; background: var(--games-card-bg); color: var(--games-body-color); }
.memory-intro { margin-bottom: 8px; }
.memory-controls { margin-bottom: 10px; }
.memory-board { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 12px; margin-bottom: 12px; }
.memory-card { position: relative; min-height: 140px; border: 1px solid var(--games-border-color); border-radius: 6px; background: transparent; color: var(--games-body-color); padding: 0; overflow: hidden; transform-style: preserve-3d; transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
.memory-card.previewing,
.memory-card.revealed,
.memory-card.matched { box-shadow: 0 4px 14px rgba(0,0,0,.08); }
.memory-card:not(.revealed):not(.previewing):not(.matched) .memory-card-front { opacity: 0; pointer-events: none; }
.memory-card:not(.revealed):not(.previewing):not(.matched) .memory-card-back { opacity: 1; }
.memory-card.previewing .memory-card-front,
.memory-card.revealed .memory-card-front,
.memory-card.matched .memory-card-front { opacity: 1; }
.memory-card.previewing .memory-card-back,
.memory-card.revealed .memory-card-back,
.memory-card.matched .memory-card-back { opacity: 0; }
.memory-card.matched { border-color: var(--games-success); }
.memory-card.matched .memory-card-front { background: rgba(92, 184, 92, 0.12); }
.memory-card-face { display: flex; align-items: center; justify-content: center; text-align: center; padding: 14px; min-height: 140px; transition: opacity .2s ease; }
.memory-card-front { flex-direction: column; gap: 8px; background: var(--games-card-bg); color: var(--games-body-color); }
.memory-card-front img { max-width: 88px; max-height: 72px; object-fit: cover; border-radius: 4px; border: 1px solid var(--games-border-color); }
.memory-card-back { position: absolute; inset: 0; background: var(--games-soft-bg); color: var(--games-muted-color); font-size: 30px; font-weight: 700; }
.memory-status { min-height: 20px; font-weight: 500; }
.descriptive-guidance { margin-bottom: 10px; }
.descriptive-meta { margin-top: 8px; }
.descriptive-attachment { margin-top: 12px; }
.descriptive-upload-control { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.descriptive-upload-input { position: absolute; left: -9999px; width: 1px; height: 1px; opacity: 0; }
.descriptive-upload-name { font-size: 12px; }
.descriptive-word-count.limit-warning { color: #c7254e; font-weight: 600; }
.game-nav { margin-top: 12px; }
@media (max-width: 767px) {
    .match-row { grid-template-columns: 1fr; }
}
</style>
<script>
(function ($) {
    'use strict';
    var questions = <?php echo json_encode($questions); ?>;
    var timerSeconds = <?php echo (int) $timer_seconds; ?>;
    var submitPopupMode = '<?php echo html_escape($submit_popup_mode); ?>';
    var currentIndex = 0;
    var startedAt = new Date().getTime();
    var submitting = false;
    var selectedToken = null;

    function normalize(value) {
        return $.trim(String(value || '').replace(/\s+/g, ' ')).toLowerCase();
    }

    function interaction(question) {
        try {
            return question.interaction_json ? JSON.parse(question.interaction_json) : {};
        } catch (e) {
            return {};
        }
    }

    function showQuestion(index) {
        $('.question-step').hide();
        $('.question-step[data-index="' + index + '"]').show();
        $('#questionProgress').text('Interaction ' + (index + 1) + ' of ' + questions.length);
        $('#prevQuestion').prop('disabled', index === 0);
        $('#nextQuestion').toggleClass('hidden', index === questions.length - 1);
        $('#submitGame').toggleClass('hidden', index !== questions.length - 1);
    }

    function moveToken($token, $target) {
        if (!$token || !$token.length || !$target || !$target.length) {
            return;
        }
        if ($target.hasClass('blank-drop') || $target.hasClass('match-slot')) {
            $target.find('.drag-token').appendTo($token.closest('.question-card').find('.drag-pool').first());
        }
        $target.find('.drop-placeholder').hide();
        $token.removeClass('selected').appendTo($target);
        selectedToken = null;
    }

    function initDragDrop() {
        $(document).on('dragstart', '.drag-token', function (event) {
            event.originalEvent.dataTransfer.setData('text/plain', $(this).attr('data-value'));
            $('.drag-token').removeAttr('data-dragging');
            $(this).attr('data-dragging', '1');
        });
        $(document).on('dragover', '.drop-zone, .drag-pool', function (event) {
            event.preventDefault();
            $(this).addClass('drag-over');
        });
        $(document).on('dragleave', '.drop-zone, .drag-pool', function () {
            $(this).removeClass('drag-over');
        });
        $(document).on('drop', '.drop-zone, .drag-pool', function (event) {
            event.preventDefault();
            $(this).removeClass('drag-over');
            moveToken($('.drag-token[data-dragging="1"]').removeAttr('data-dragging'), $(this));
        });
        $(document).on('click', '.drag-token', function () {
            $('.drag-token').removeClass('selected');
            selectedToken = $(this).addClass('selected');
        });
        $(document).on('click', '.drop-zone, .drag-pool', function (event) {
            if ($(event.target).closest('.drag-token').length) {
                return;
            }
            if (selectedToken) {
                moveToken(selectedToken, $(this));
            }
        });
    }

    function collectAnswers() {
        if (typeof CKEDITOR !== 'undefined') {
            for (var instance in CKEDITOR.instances) {
                if (CKEDITOR.instances.hasOwnProperty(instance)) {
                    CKEDITOR.instances[instance].updateElement();
                }
            }
        }
        var answers = {};
        $.each(questions, function (_, question) {
            var id = question.id;
            var type = question.question_type;
            if (type === 'mcq' || type === 'image_choice') {
                answers[id] = $('input[name="answer_' + id + '[]"]:checked').map(function () {
                    return $(this).val();
                }).get();
            } else if (type === 'true_false') {
                answers[id] = $('input[name="answer_' + id + '"]:checked').val() || '';
            } else if (type === 'matching') {
                answers[id] = [];
                $('.match-slot[data-question="' + id + '"]').each(function () {
                    answers[id].push({left: $(this).data('left'), right: $(this).find('.drag-token').data('value') || ''});
                });
            } else if (type === 'fill_blank_drag') {
                answers[id] = $('.blank-drop[data-question="' + id + '"] .drag-token').data('value') || '';
            } else if (type === 'drag_drop' || type === 'word_arrangement' || type === 'sentence_ordering' || type === 'sequencing') {
                answers[id] = [];
                $('.order-drop[data-question="' + id + '"] .drag-token').each(function () {
                    answers[id].push($(this).data('value'));
                });
            } else if (type === 'flashcard') {
                var matchedPairs = [];
                $('.memory-board[data-question="' + id + '"] .memory-card.matched').each(function () {
                    var pairId = String($(this).data('pair') || '');
                    if (pairId && $.inArray(pairId, matchedPairs) === -1) {
                        matchedPairs.push(pairId);
                    }
                });
                answers[id] = {
                    completed: $('.memory-board[data-question="' + id + '"]').find('.memory-card').length > 0 && $('.memory-board[data-question="' + id + '"] .memory-card:not(.matched)').length === 0,
                    matched_pairs: matchedPairs,
                    matched_count: matchedPairs.length,
                    total_pairs: parseInt($('.memory-board[data-question="' + id + '"]').data('total-pairs'), 10) || 0
                };
            } else if (type === 'descriptive') {
                var textValue = $('[name="answer_' + id + '"]').val() || '';
                var attachmentField = document.getElementById('attachment_' + id);
                var attachmentName = attachmentField && attachmentField.files && attachmentField.files.length ? attachmentField.files[0].name : '';
                answers[id] = {
                    text: textValue,
                    attachment_name: attachmentName
                };
            } else {
                answers[id] = $('[name="answer_' + id + '"]').val() || '';
            }
        });
        return answers;
    }

    function calculatePreview(answers) {
        var correct = 0;
        var manualCount = 0;
        $.each(questions, function (_, question) {
            if (question.question_type === 'descriptive') {
                if (wasAnswered(question, answers[question.id])) {
                    manualCount++;
                }
                return;
            }
            if (isCorrect(question, answers[question.id])) {
                correct++;
            }
        });
        return {correct: correct, manualCount: manualCount};
    }

    function isCorrect(question, answer) {
        var type = question.question_type;
        var config = interaction(question);
        if (type === 'mcq' || type === 'image_choice') {
            return JSON.stringify(normalizeChoiceAnswers(answer)) === JSON.stringify(normalizeChoiceAnswers(config.correct || extractCorrectChoices(question.correct_answer)));
        }
        if (type === 'true_false') {
            return normalize(answer) === normalize(question.correct_answer);
        }
        if (type === 'fill_blank' || type === 'fill_blank_drag') {
            return normalize(answer) === normalize(question.correct_answer);
        }
        if (type === 'drag_drop' || type === 'word_arrangement' || type === 'sentence_ordering' || type === 'sequencing') {
            return JSON.stringify(normalizeList(answer)) === JSON.stringify(normalizeList(config.correct_order || splitLegacyOrder(question.correct_answer, type)));
        }
        if (type === 'matching') {
            return JSON.stringify(normalizePairs(answer)) === JSON.stringify(normalizePairs(config.pairs || []));
        }
        if (type === 'flashcard') {
            return !!(answer && answer.completed && parseInt(answer.matched_count || 0, 10) >= parseInt(answer.total_pairs || 0, 10));
        }
        return false;
    }

    function normalizeChoiceAnswers(items) {
        var out = [];
        $.each($.isArray(items) ? items : [items], function (_, item) {
            var value = $.trim(String(item || '')).toUpperCase();
            if (value) {
                out.push(value);
            }
        });
        out = $.grep(out, function (value, index) {
            return $.inArray(value, out) === index;
        });
        out.sort();
        return out;
    }

    function extractCorrectChoices(correctAnswer) {
        return String(correctAnswer || '').split(/[\|,\n]+/);
    }

    function normalizeList(items) {
        var out = [];
        $.each(items || [], function (_, item) {
            out.push(normalize(item));
        });
        return out;
    }

    function splitLegacyOrder(correctAnswer, type) {
        var value = $.trim(String(correctAnswer || ''));
        if (!value) {
            return [];
        }

        if (/\r\n|\r|\n/.test(value)) {
            return normalizeList(value.split(/\r\n|\r|\n/));
        }

        if (type === 'word_arrangement') {
            return normalizeList(Array.from(value));
        }

        return normalizeList([value]);
    }

    function normalizePairs(pairs) {
        var out = [];
        $.each(pairs || [], function (_, pair) {
            out.push(normalize(pair.left) + ':' + normalize(pair.right));
        });
        out.sort();
        return out;
    }

    function prepareSubmit(showModal) {
        var answers = collectAnswers();
        var duration = Math.max(1, Math.round((new Date().getTime() - startedAt) / 1000));
        var preview = calculatePreview(answers);
        var correct = preview.correct;
        var manualCount = preview.manualCount;
        var answeredCount = 0;
        $.each(questions, function (_, question) {
            if (wasAnswered(question, answers[question.id])) {
                answeredCount++;
            }
        });
        var unansweredCount = Math.max(0, questions.length - answeredCount);
        $('#durationSeconds').val(duration);
        $('#rawResult').val(JSON.stringify({answers: answers, correct: correct, total: questions.length, duration_seconds: duration, manual_pending: manualCount}));
        if (showModal) {
            if (submitPopupMode === 'confirm_only') {
                $('#resultSummary').html(
                    '<p>Are you sure you want to submit your answers now?</p>' +
                    '<p><strong>Total Interactions:</strong> ' + questions.length + '</p>' +
                    '<p><strong>Answered:</strong> ' + answeredCount + '</p>' +
                    '<p><strong>Unanswered:</strong> ' + unansweredCount + '</p>' +
                    (manualCount > 0 ? '<p><strong>Descriptive Answers Pending Teacher Review:</strong> ' + manualCount + '</p>' : '') +
                    '<p><strong>Time Taken:</strong> ' + duration + ' seconds</p>'
                );
            } else {
                $('#resultSummary').html(
                    '<p><strong>Score:</strong> ' + correct + ' / ' + questions.length + '</p>' +
                    '<p><strong>Correct Interactions:</strong> ' + correct + '</p>' +
                    '<p><strong>Total Interactions:</strong> ' + questions.length + '</p>' +
                    '<p><strong>Answered:</strong> ' + answeredCount + '</p>' +
                    '<p><strong>Unanswered:</strong> ' + unansweredCount + '</p>' +
                    (manualCount > 0 ? '<p><strong>Descriptive Answers Pending Teacher Review:</strong> ' + manualCount + '</p>' : '') +
                    '<p><strong>Time Taken:</strong> ' + duration + ' seconds</p>'
                );
            }
            $('#resultModal').modal({backdrop: 'static', keyboard: false});
        }
    }

    function wasAnswered(question, answer) {
        var type = question.question_type;
        if (type === 'descriptive') {
            var textValue = '';
            var attachmentName = '';
            if (answer && typeof answer === 'object') {
                textValue = $.trim(String(answer.text || answer.value || ''));
                attachmentName = $.trim(String(answer.attachment_name || ''));
            } else {
                textValue = $.trim(String(answer || ''));
            }
            return textValue !== '' || attachmentName !== '';
        }
        if (type === 'mcq' || type === 'image_choice') {
            return $.isArray(answer) && answer.length > 0;
        }
        if (type === 'matching') {
            var matched = false;
            $.each(answer || [], function (_, pair) {
                if ($.trim(String(pair.right || '')) !== '') {
                    matched = true;
                    return false;
                }
            });
            return matched;
        }
        if (type === 'drag_drop' || type === 'word_arrangement' || type === 'sentence_ordering' || type === 'sequencing') {
            return $.isArray(answer) && answer.length > 0;
        }
        if (type === 'flashcard') {
            return !!(answer && parseInt(answer.matched_count || 0, 10) > 0);
        }
        return $.trim(String(answer || '')) !== '';
    }

    function submitNow() {
        if (submitting) {
            return;
        }
        submitting = true;
        prepareSubmit(false);
        $('#gamePlayForm')[0].submit();
    }

    function startTimer() {
        if (!timerSeconds) {
            return;
        }
        var remaining = timerSeconds;
        var interval = window.setInterval(function () {
            var minutes = Math.floor(remaining / 60);
            var seconds = remaining % 60;
            $('#countdownTimer').text(minutes + ':' + (seconds < 10 ? '0' : '') + seconds);
            if (remaining <= 0) {
                window.clearInterval(interval);
                submitNow();
            }
            remaining--;
        }, 1000);
    }

    function descriptiveTextFromHtml(html) {
        return $.trim($('<div>').html(html || '').text().replace(/\s+/g, ' '));
    }

    function updateDescriptiveCounter($field, htmlValue) {
        var limit = parseInt($field.data('word-limit'), 10) || 0;
        if (!limit) {
            return;
        }
        var questionId = String($field.data('question-id') || '');
        var text = descriptiveTextFromHtml(typeof htmlValue === 'string' ? htmlValue : $field.val());
        var words = text.length ? text.split(/\s+/).length : 0;
        var $counter = $('.descriptive-word-count[data-question="' + questionId + '"]');
        $counter.text(words + ' / ' + limit + ' words');
        $counter.toggleClass('limit-warning', words > limit);
    }

    function bindEditorCounter($field, editor) {
        if (!editor) {
            return;
        }
        var refresh = function () {
            editor.updateElement();
            updateDescriptiveCounter($field, editor.getData());
        };
        editor.on('change', refresh);
        editor.on('blur', refresh);
        refresh();
    }

    function initDescriptiveEditors() {
        if (typeof CKEDITOR === 'undefined') {
            return;
        }

        CKEDITOR.env.isCompatible = true;
        $('.descriptive-answer').each(function () {
            var $field = $(this);
            var fieldId = $field.attr('id');
            if (!fieldId) {
                return;
            }

            if (CKEDITOR.instances[fieldId]) {
                bindEditorCounter($field, CKEDITOR.instances[fieldId]);
                return;
            }

            $field.ckeditor({
                allowedContent: true,
                enterMode: CKEDITOR.ENTER_BR,
                shiftEnterMode: CKEDITOR.ENTER_P,
                customConfig: baseurl + '/backend/js/ckeditor_config.js',
                height: 180
            });

            var editor = CKEDITOR.instances[fieldId];
            if (editor && editor.status === 'ready') {
                bindEditorCounter($field, editor);
            } else {
                CKEDITOR.on('instanceReady', function (event) {
                    if (event.editor.name === fieldId) {
                        bindEditorCounter($field, event.editor);
                    }
                });
            }
        });
    }

    function updateMemoryStatus($board, message) {
        $('.memory-status[data-question="' + $board.data('question') + '"]').text(message);
    }

    function finishMemoryPreview($board) {
        $board.removeClass('memory-previewing');
        $board.find('.memory-card.previewing').removeClass('previewing');
        updateMemoryStatus($board, 'Find the matching pairs.');
    }

    function initializeMemoryBoards() {
        $('.memory-board').each(function () {
            var $board = $(this);
            $board.data('can-play', false);
            updateMemoryStatus($board, 'Press Reveal Cards to preview the cards once before matching.');
        });

        $(document).on('click', '.reveal-memory-cards', function () {
            var $button = $(this);
            var questionId = $button.data('question');
            var $board = $('.memory-board[data-question="' + questionId + '"]');
            var previewSeconds = parseInt($board.data('preview-seconds'), 10) || 3;
            var previewDelay = Math.max(1, previewSeconds) * 1000;

            if ($button.prop('disabled')) {
                return;
            }

            $button.prop('disabled', true).text('Cards Revealed');
            $board.find('.memory-card').addClass('previewing');
            updateMemoryStatus($board, 'Previewing cards for ' + previewSeconds + ' seconds...');

            window.setTimeout(function () {
                finishMemoryPreview($board);
                $board.data('can-play', true);
            }, previewDelay);
        });

        $(document).on('click', '.memory-card', function () {
            var $card = $(this);
            var $board = $card.closest('.memory-board');

            if (!$board.data('can-play') || $card.hasClass('matched') || $card.hasClass('previewing') || $card.hasClass('revealed') || $board.data('locked')) {
                return;
            }

            $card.addClass('revealed');
            var $revealed = $board.find('.memory-card.revealed').not('.matched');

            if ($revealed.length < 2) {
                updateMemoryStatus($board, 'Select the matching card.');
                return;
            }

            $board.data('locked', true);
            var $first = $revealed.eq(0);
            var $second = $revealed.eq(1);

            if (String($first.data('pair')) === String($second.data('pair'))) {
                $first.removeClass('revealed').addClass('matched');
                $second.removeClass('revealed').addClass('matched');
                $board.data('locked', false);

                var remaining = $board.find('.memory-card').not('.matched').length;
                if (remaining === 0) {
                    updateMemoryStatus($board, 'Great job. All pairs matched.');
                } else {
                    updateMemoryStatus($board, 'Correct match. Keep going.');
                }
            } else {
                updateMemoryStatus($board, 'Not a match. Try again.');
                window.setTimeout(function () {
                    $first.removeClass('revealed');
                    $second.removeClass('revealed');
                    $board.data('locked', false);
                    updateMemoryStatus($board, 'Find the matching pairs.');
                }, 900);
            }
        });
    }

        $(document).ready(function () {
            if (!questions.length) {
                return;
            }
            initDragDrop();
            initializeMemoryBoards();
            initDescriptiveEditors();
            $(document).on('change', '.descriptive-upload-input', function () {
                var questionId = String(this.id || '').replace('attachment_', '');
                var fileName = this.files && this.files.length ? this.files[0].name : 'No file selected';
                $('.descriptive-upload-name[data-question="' + questionId + '"]').text(fileName);
            });
            $(document).on('input', '.descriptive-answer', function () {
                updateDescriptiveCounter($(this));
            });
            $('.descriptive-answer').trigger('input');
            showQuestion(0);
            startTimer();
        $('#nextQuestion').on('click', function () {
            if (currentIndex < questions.length - 1) {
                currentIndex++;
                showQuestion(currentIndex);
            }
        });
        $('#prevQuestion').on('click', function () {
            if (currentIndex > 0) {
                currentIndex--;
                showQuestion(currentIndex);
            }
        });
        $('#gamePlayForm').on('submit', function (event) {
            if (submitting) {
                return true;
            }
            event.preventDefault();
            prepareSubmit(true);
        });
        $('#confirmSubmit').on('click', submitNow);
    });
})(jQuery);
</script>
