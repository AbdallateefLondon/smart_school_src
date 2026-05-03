<?php
$level_class = !empty($level_summary['level_tier']) && $level_summary['level_tier'] === 'advanced' ? 'label-success' : ((!empty($level_summary['level_tier']) && $level_summary['level_tier'] === 'intermediate') ? 'label-info' : 'label-default');
$timer_seconds = isset($remaining_seconds) ? (int) $remaining_seconds : (!empty($challenge['time_limit_seconds']) ? (int) $challenge['time_limit_seconds'] : 0);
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
            <div class="col-md-8">
                <div class="box box-primary">
                    <div class="box-header ptbnull">
                        <h3 class="box-title titlefix"><i class="fa fa-play"></i> <?php echo html_escape($challenge['title']); ?></h3>
                        <div class="box-tools pull-right">
                            <a href="<?php echo site_url('user/games/view/' . (int) $challenge['game_id']); ?>" class="btn btn-default btn-sm">Back</a>
                        </div>
                    </div>
                    <div class="box-body">
                        <?php if (empty($questions)) { ?>
                            <div class="alert alert-info">This game does not have interactions yet.</div>
                        <?php } else { ?>
                            <div class="game-play-topbar">
                                <span class="label label-primary" id="questionProgress">Interaction 1 of <?php echo count($questions); ?></span>
                                <?php if ($timer_seconds > 0) { ?>
                                    <span class="timer-box pull-right"><i class="fa fa-clock-o"></i> <span id="countdownTimer"></span></span>
                                <?php } ?>
                            </div>
                            <form method="post" action="<?php echo site_url('user/games/submit/' . (int) $challenge['id']); ?>" id="gamePlayForm">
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
                                                <?php foreach (array('A' => array('option_a', 'option_image_a'), 'B' => array('option_b', 'option_image_b'), 'C' => array('option_c', 'option_image_c'), 'D' => array('option_d', 'option_image_d')) as $key => $fields) { ?>
                                                    <?php if (!empty($question[$fields[0]]) || !empty($question[$fields[1]])) { ?>
                                                        <label class="answer-option image-choice-option">
                                                            <input type="radio" name="answer_<?php echo $question_id; ?>" value="<?php echo $key; ?>">
                                                            <?php if (!empty($question[$fields[1]])) { ?><img src="<?php echo html_escape($asset_url($question[$fields[1]])); ?>" alt=""><?php } ?>
                                                            <span><?php echo html_escape($key . '. ' . $question[$fields[0]]); ?></span>
                                                        </label>
                                                    <?php } ?>
                                                <?php } ?>
                                            <?php } elseif ($type === 'true_false') { ?>
                                                <label class="answer-option"><input type="radio" name="answer_<?php echo $question_id; ?>" value="true"> True</label>
                                                <label class="answer-option"><input type="radio" name="answer_<?php echo $question_id; ?>" value="false"> False</label>
                                            <?php } elseif ($type === 'fill_blank') { ?>
                                                <input type="text" class="form-control text-answer" name="answer_<?php echo $question_id; ?>" placeholder="Type your answer">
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
                                                <div class="flashcard" data-question="<?php echo $question_id; ?>">
                                                    <div class="flashcard-inner">
                                                        <div class="flashcard-face flashcard-front">
                                                            <strong>Front</strong>
                                                            <p><?php echo nl2br(html_escape($question['question_text'])); ?></p>
                                                        </div>
                                                        <div class="flashcard-face flashcard-back">
                                                            <strong>Back</strong>
                                                            <p><?php echo nl2br(html_escape(!empty($interaction['back']) ? $interaction['back'] : $question['correct_answer'])); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <button type="button" class="btn btn-primary btn-sm flashcard-complete" data-question="<?php echo $question_id; ?>">I studied this card</button>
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

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">My Scores</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Score</th><th>Points</th><th>Percentage</th><th>Status</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php foreach ($scores as $score) { ?>
                                    <tr>
                                        <td><?php echo html_escape($score['score']); ?></td>
                                        <td><?php echo html_escape($score['points']); ?></td>
                                        <td><?php echo html_escape($score['percentage']); ?></td>
                                        <td><?php echo html_escape($score['result_status']); ?></td>
                                        <td><?php echo html_escape($score['created_at']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">My Progress</h3></div>
                    <div class="box-body">
                        <p><span class="label <?php echo $level_class; ?>"><?php echo html_escape($level_summary['level_label']); ?></span></p>
                        <p>Total Points: <strong><?php echo html_escape($level_summary['total_points']); ?></strong></p>
                        <p>Class Rank: <strong><?php echo !empty($level_summary['class_rank']) ? html_escape($level_summary['class_rank'] . ' / ' . $level_summary['class_size']) : 'N/A'; ?></strong></p>
                        <div class="progress progress-xs"><div class="progress-bar progress-bar-primary" style="width:<?php echo (int) $level_summary['progress_percent']; ?>%"></div></div>
                    </div>
                </div>

                <div class="box box-primary">
                    <div class="box-header ptbnull"><h3 class="box-title titlefix">Leaderboard</h3></div>
                    <div class="box-body table-responsive">
                        <table class="table table-striped table-bordered">
                            <thead><tr><th>Rank</th><th>Student</th><th>Points</th><th>Level</th></tr></thead>
                            <tbody>
                                <?php foreach ($leaderboard as $row) { ?>
                                    <tr>
                                        <td><?php echo html_escape($row['rank_position']); ?></td>
                                        <td><?php echo html_escape($row['student_name']); ?></td>
                                        <td><?php echo html_escape($row['points']); ?></td>
                                        <td><?php echo html_escape($row['level_label']); ?></td>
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
.flashcard { height: 220px; perspective: 900px; margin-bottom: 12px; cursor: pointer; }
.flashcard-inner { position: relative; width: 100%; height: 100%; transition: transform .4s; transform-style: preserve-3d; }
.flashcard.flipped .flashcard-inner { transform: rotateY(180deg); }
.flashcard-face { position: absolute; width: 100%; height: 100%; backface-visibility: hidden; border: 1px solid var(--games-border-color); border-radius: 4px; padding: 20px; background: var(--games-card-bg); color: var(--games-body-color); overflow: auto; }
.flashcard-back { transform: rotateY(180deg); background: var(--games-soft-bg); }
.flashcard-complete.completed { background-color: var(--games-success); border-color: var(--games-success); }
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
        var answers = {};
        $.each(questions, function (_, question) {
            var id = question.id;
            var type = question.question_type;
            if (type === 'mcq' || type === 'image_choice' || type === 'true_false') {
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
                answers[id] = {completed: $('.flashcard-complete[data-question="' + id + '"]').hasClass('completed')};
            } else {
                answers[id] = $('[name="answer_' + id + '"]').val() || '';
            }
        });
        return answers;
    }

    function calculatePreview(answers) {
        var correct = 0;
        $.each(questions, function (_, question) {
            if (isCorrect(question, answers[question.id])) {
                correct++;
            }
        });
        return correct;
    }

    function isCorrect(question, answer) {
        var type = question.question_type;
        var config = interaction(question);
        if (type === 'mcq' || type === 'image_choice' || type === 'true_false') {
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
            return !!(answer && answer.completed);
        }
        return false;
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
        var correct = calculatePreview(answers);
        $('#durationSeconds').val(duration);
        $('#rawResult').val(JSON.stringify({answers: answers, correct: correct, total: questions.length, duration_seconds: duration}));
        if (showModal) {
            $('#resultSummary').html(
                '<p><strong>Score:</strong> ' + correct + ' / ' + questions.length + '</p>' +
                '<p><strong>Correct Interactions:</strong> ' + correct + '</p>' +
                '<p><strong>Total Interactions:</strong> ' + questions.length + '</p>' +
                '<p><strong>Time Taken:</strong> ' + duration + ' seconds</p>'
            );
            $('#resultModal').modal({backdrop: 'static', keyboard: false});
        }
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

    $(document).ready(function () {
        if (!questions.length) {
            return;
        }
        initDragDrop();
        showQuestion(0);
        startTimer();
        $('.flashcard').on('click', function () {
            $(this).toggleClass('flipped');
        });
        $('.flashcard-complete').on('click', function () {
            $(this).toggleClass('completed').text($(this).hasClass('completed') ? 'Card completed' : 'I studied this card');
        });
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
