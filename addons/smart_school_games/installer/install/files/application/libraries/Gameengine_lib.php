<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Gameengine_lib
{
    public function decodeRules($rules_json)
    {
        if (empty($rules_json)) {
            return array();
        }

        $rules = json_decode($rules_json, true);
        return is_array($rules) ? $rules : array();
    }

    public function calculateAttemptScore($challenge, $raw_result)
    {
        if (is_string($raw_result)) {
            $raw_result = json_decode($raw_result, true);
        }

        if (!is_array($raw_result)) {
            $raw_result = array();
        }

        $rules      = $this->decodeRules(isset($challenge['rules_json']) ? $challenge['rules_json'] : null);
        if (!empty($challenge['questions']) && is_array($challenge['questions'])) {
            return $this->calculateQuestionScore($challenge['questions'], $raw_result);
        }

        $max_score  = $this->valueFrom($raw_result, $rules, 'max_score', 100);
        $score      = $this->valueFrom($raw_result, $rules, 'score', null);
        $points     = $this->valueFrom($raw_result, $rules, 'points', null);
        $percentage = isset($raw_result['percentage']) ? (float) $raw_result['percentage'] : null;

        if ($score === null && isset($raw_result['correct'], $raw_result['total']) && (float) $raw_result['total'] > 0) {
            $score      = (float) $raw_result['correct'];
            $max_score  = (float) $raw_result['total'];
            $percentage = round(($score / $max_score) * 100, 2);
        }

        if ($score === null && isset($raw_result['completed'])) {
            $score = $raw_result['completed'] ? $max_score : 0;
        }

        if ($score === null) {
            $score = 0;
        }

        if ($percentage === null && (float) $max_score > 0) {
            $percentage = round(((float) $score / (float) $max_score) * 100, 2);
        }

        if ($points === null) {
            $points = $score;
        }

        return array(
            'score'      => round((float) $score, 2),
            'max_score'  => round((float) $max_score, 2),
            'percentage' => $percentage === null ? null : round((float) $percentage, 2),
            'points'     => round((float) $points, 2),
        );
    }

    public function buildAttemptReview($challenge, $raw_result, $answer_rows = array())
    {
        if (is_string($raw_result)) {
            $raw_result = json_decode($raw_result, true);
        }

        if (!is_array($raw_result)) {
            $raw_result = array();
        }

        if (empty($challenge['questions']) || !is_array($challenge['questions'])) {
            return array(
                'score'         => isset($raw_result['score']) ? (float) $raw_result['score'] : 0,
                'max_score'     => isset($raw_result['max_score']) ? (float) $raw_result['max_score'] : 0,
                'percentage'    => isset($raw_result['percentage']) ? (float) $raw_result['percentage'] : 0,
                'points'        => isset($raw_result['points']) ? (float) $raw_result['points'] : 0,
                'correct_count' => isset($raw_result['correct']) ? (int) $raw_result['correct'] : 0,
                'total_count'   => isset($raw_result['total']) ? (int) $raw_result['total'] : 0,
                'details'       => array(),
            );
        }

        return $this->calculateQuestionScore($challenge['questions'], $raw_result, $answer_rows);
    }

    private function calculateQuestionScore($questions, $raw_result, $answer_rows = array())
    {
        $answers       = isset($raw_result['answers']) && is_array($raw_result['answers']) ? $raw_result['answers'] : array();
        $correct_count = 0;
        $total_count   = 0;
        $points        = 0;
        $max_points    = 0;
        $details       = array();
        $pending_manual_count = 0;
        $answer_row_map = $this->answerRowsByQuestion($answer_rows);

        foreach ($questions as $question) {
            if ((int) $question['is_active'] !== 1) {
                continue;
            }

            $total_count++;
            $question_points = isset($question['points']) ? (float) $question['points'] : 1;
            $max_points += $question_points;
            $answer = isset($answers[$question['id']]) ? $answers[$question['id']] : null;
            $earned_points = 0;
            $question_type = isset($question['question_type']) ? $question['question_type'] : 'mcq';
            $answer_row = isset($answer_row_map[(int) $question['id']]) ? $answer_row_map[(int) $question['id']] : array();
            $is_correct = $this->isQuestionAnswerCorrect($question, $answer);
            $evaluation_status = !empty($answer_row['evaluation_status']) ? $answer_row['evaluation_status'] : ($question_type === 'descriptive' ? 'pending' : 'auto_scored');
            $teacher_remark = !empty($answer_row['teacher_remark']) ? $answer_row['teacher_remark'] : '';
            $descriptive_payload = $question_type === 'descriptive' ? $this->extractDescriptiveAnswerPayload($answer, $answer_row) : array('text' => '', 'attachment' => array());

            if ($question_type === 'descriptive') {
                $is_correct = null;
                if (isset($answer_row['awarded_points']) && $answer_row['awarded_points'] !== null && $answer_row['awarded_points'] !== '') {
                    $earned_points = round((float) $answer_row['awarded_points'], 2);
                    $points += $earned_points;
                    $evaluation_status = 'evaluated';
                } else {
                    $pending_manual_count++;
                }
            } elseif ($is_correct) {
                $correct_count++;
                $points += $question_points;
                $earned_points = $question_points;
            }

            $details[] = array(
                'question_id'      => (int) $question['id'],
                'question_text'    => isset($question['question_text']) ? $question['question_text'] : '',
                'question_type'    => $question_type,
                'points'           => round($question_points, 2),
                'earned_points'    => round($earned_points, 2),
                'is_correct'       => $is_correct === null ? null : ($is_correct ? 1 : 0),
                'student_answer'   => $this->reviewAnswerValue($question, $answer, $answer_row),
                'correct_answer'   => $this->reviewExpectedValue($question),
                'explanation'      => isset($question['explanation']) ? $question['explanation'] : '',
                'was_answered'     => $this->wasAnswerProvided($answer) ? 1 : 0,
                'evaluation_status'=> $evaluation_status,
                'teacher_remark'   => $teacher_remark,
                'answer_row_id'    => !empty($answer_row['id']) ? (int) $answer_row['id'] : 0,
                'student_answer_attachment' => !empty($descriptive_payload['attachment']) ? $descriptive_payload['attachment'] : array(),
                'student_answer_is_html'    => $question_type === 'descriptive',
            );
        }

        $percentage = $max_points > 0 ? round(($points / $max_points) * 100, 2) : 0;

        return array(
            'score'      => round($points, 2),
            'max_score'  => round($max_points, 2),
            'percentage' => $percentage,
            'points'     => round($points, 2),
            'correct_count' => $correct_count,
            'total_count'   => $total_count,
            'pending_manual_count' => $pending_manual_count,
            'details'       => $details,
        );
    }

    private function isQuestionAnswerCorrect($question, $answer)
    {
        $type = isset($question['question_type']) ? $question['question_type'] : 'mcq';
        $interaction = $this->decodeInteraction($question);

        if ($type === 'mcq' || $type === 'image_choice') {
            return $this->normalizeChoiceAnswers($answer) === $this->normalizeChoiceAnswers($this->expectedChoiceAnswers($question, $interaction));
        }

        if ($type === 'true_false') {
            return strtolower(trim((string) $answer)) === strtolower(trim((string) $question['correct_answer']));
        }

        if ($type === 'fill_blank' || $type === 'fill_blank_drag') {
            return $this->normalizeText($answer) === $this->normalizeText($question['correct_answer']);
        }

        if ($type === 'drag_drop' || $type === 'word_arrangement' || $type === 'sentence_ordering' || $type === 'sequencing') {
            $expected_order = !empty($interaction['correct_order']) && is_array($interaction['correct_order'])
                ? $interaction['correct_order']
                : $this->splitOrderAnswer(isset($question['correct_answer']) ? $question['correct_answer'] : '', $type);
            return $this->normalizeOrder($answer) === $this->normalizeOrder($expected_order);
        }

        if ($type === 'matching') {
            $expected = !empty($interaction) ? $interaction : json_decode(isset($question['correct_json']) ? $question['correct_json'] : '', true);
            $expected_pairs = isset($expected['pairs']) && is_array($expected['pairs']) ? $expected['pairs'] : array();
            $answer_pairs   = is_array($answer) ? $answer : array();
            return $this->normalizePairs($answer_pairs) === $this->normalizePairs($expected_pairs);
        }

        if ($type === 'flashcard') {
            $expected_pairs = !empty($interaction['pairs']) && is_array($interaction['pairs']) ? $interaction['pairs'] : $this->expectedFlashcardPairs($question);
            $required_count = count($expected_pairs);
            $matched_count = 0;

            if (is_array($answer)) {
                if (isset($answer['matched_count'])) {
                    $matched_count = (int) $answer['matched_count'];
                } elseif (!empty($answer['matched_pairs']) && is_array($answer['matched_pairs'])) {
                    $matched_count = count($answer['matched_pairs']);
                } elseif (!empty($answer['completed'])) {
                    $matched_count = $required_count;
                }
            } elseif (!empty($answer) && ($answer === 'completed' || $answer === true || $answer === '1')) {
                $matched_count = $required_count;
            }

            return $required_count > 0 && $matched_count >= $required_count;
        }

        if ($type === 'descriptive') {
            return false;
        }

        return false;
    }

    private function wasAnswerProvided($answer)
    {
        if (is_array($answer)) {
            foreach ($answer as $value) {
                if ($this->wasAnswerProvided($value)) {
                    return true;
                }
            }
            return false;
        }

        if (is_bool($answer)) {
            return true;
        }

        return trim((string) $answer) !== '';
    }

    private function reviewAnswerValue($question, $answer, $answer_row = array())
    {
        $type = isset($question['question_type']) ? $question['question_type'] : 'mcq';
        $interaction = $this->decodeInteraction($question);

        if ($type === 'matching') {
            return is_array($answer) ? array_values($answer) : array();
        }

        if ($type === 'mcq' || $type === 'image_choice') {
            return $this->normalizeChoiceAnswers($answer);
        }

        if ($type === 'drag_drop' || $type === 'word_arrangement' || $type === 'sentence_ordering' || $type === 'sequencing') {
            return is_array($answer) ? array_values($answer) : $this->splitOrderAnswer((string) $answer, $type);
        }

        if ($type === 'flashcard') {
            if (!is_array($answer)) {
                return !empty($answer) ? array('Completed all pairs') : array();
            }

            $matched_count = isset($answer['matched_count']) ? (int) $answer['matched_count'] : (!empty($answer['matched_pairs']) && is_array($answer['matched_pairs']) ? count($answer['matched_pairs']) : 0);
            $total_pairs   = isset($answer['total_pairs']) ? (int) $answer['total_pairs'] : 0;
            $summary       = array();
            if ($total_pairs > 0) {
                $summary[] = 'Matched pairs: ' . $matched_count . ' / ' . $total_pairs;
            }
            if (!empty($answer['completed'])) {
                $summary[] = 'Completed all pairs';
            }

            if (empty($summary) && $matched_count > 0) {
                $summary[] = 'Matched pairs: ' . $matched_count;
            }

            return !empty($summary) ? $summary : array();
        }

        if ($type === 'fill_blank_drag') {
            return is_array($answer) ? implode(', ', $answer) : (string) $answer;
        }

        if ($type === 'descriptive') {
            $payload = $this->extractDescriptiveAnswerPayload($answer, $answer_row);
            return trim((string) $payload['text']);
        }

        return is_array($answer) ? json_encode($answer) : (string) $answer;
    }

    private function extractDescriptiveAnswerPayload($answer, $answer_row = array())
    {
        $payload = array(
            'text'       => '',
            'attachment' => array(),
        );

        if (!empty($answer_row['answer_json'])) {
            $decoded = json_decode($answer_row['answer_json'], true);
            if (is_array($decoded)) {
                $payload['text'] = isset($decoded['text']) ? trim((string) $decoded['text']) : (isset($decoded['value']) ? trim((string) $decoded['value']) : '');
                $payload['attachment'] = !empty($decoded['attachment']) && is_array($decoded['attachment']) ? $decoded['attachment'] : array();
            }
        }

        if ($payload['text'] === '' || empty($payload['attachment'])) {
            if (is_array($answer)) {
                if ($payload['text'] === '' && isset($answer['text'])) {
                    $payload['text'] = trim((string) $answer['text']);
                }
                if (empty($payload['attachment']) && !empty($answer['attachment']) && is_array($answer['attachment'])) {
                    $payload['attachment'] = $answer['attachment'];
                }
                if ($payload['text'] === '' && isset($answer['value'])) {
                    $payload['text'] = trim((string) $answer['value']);
                }
            } elseif ($payload['text'] === '') {
                $payload['text'] = trim((string) $answer);
            }
        }

        return $payload;
    }

    private function reviewExpectedValue($question)
    {
        $type = isset($question['question_type']) ? $question['question_type'] : 'mcq';
        $interaction = $this->decodeInteraction($question);

        if ($type === 'matching') {
            if (!empty($interaction['pairs']) && is_array($interaction['pairs'])) {
                return array_values($interaction['pairs']);
            }

            $expected = !empty($question['correct_json']) ? json_decode($question['correct_json'], true) : array();
            return !empty($expected['pairs']) && is_array($expected['pairs']) ? array_values($expected['pairs']) : array();
        }

        if ($type === 'mcq' || $type === 'image_choice') {
            return $this->expectedChoiceAnswers($question, $interaction);
        }

        if ($type === 'drag_drop' || $type === 'word_arrangement' || $type === 'sentence_ordering' || $type === 'sequencing') {
            if (!empty($interaction['correct_order']) && is_array($interaction['correct_order'])) {
                return array_values($interaction['correct_order']);
            }

            return $this->splitOrderAnswer(isset($question['correct_answer']) ? $question['correct_answer'] : '', $type);
        }

        if ($type === 'flashcard') {
            return $this->expectedFlashcardPairs($question);
        }

        return isset($question['correct_answer']) ? $question['correct_answer'] : '';
    }

    private function decodeInteraction($question)
    {
        if (empty($question['interaction_json'])) {
            return array();
        }

        $decoded = json_decode($question['interaction_json'], true);
        return is_array($decoded) ? $decoded : array();
    }

    private function normalizeText($value)
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $value)));
    }

    private function normalizePairs($pairs)
    {
        $out = array();
        foreach ($pairs as $pair) {
            if (!isset($pair['left'], $pair['right'])) {
                continue;
            }
            $out[] = $this->normalizeText($pair['left']) . ':' . $this->normalizeText($pair['right']);
        }
        sort($out);
        return $out;
    }

    private function splitOrderAnswer($value, $type = null)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }

        if (strpos($value, "\n") !== false) {
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $value))));
        }

        if ($type === 'word_arrangement') {
            $letters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
            return is_array($letters) ? array_values(array_filter(array_map('trim', $letters), 'strlen')) : array();
        }

        return array($value);
    }

    private function normalizeOrder($items)
    {
        if (!is_array($items)) {
            $items = $this->splitOrderAnswer($items);
        }

        $out = array();
        foreach ($items as $item) {
            if (is_array($item)) {
                $item = isset($item['value']) ? $item['value'] : (isset($item['text']) ? $item['text'] : '');
            }
            $out[] = $this->normalizeText($item);
        }

        return $out;
    }

    private function expectedChoiceAnswers($question, $interaction = array())
    {
        if (!empty($interaction['correct']) && is_array($interaction['correct'])) {
            return $this->normalizeChoiceAnswers($interaction['correct']);
        }

        if (!empty($question['correct_json'])) {
            $decoded = json_decode($question['correct_json'], true);
            if (!empty($decoded['correct']) && is_array($decoded['correct'])) {
                return $this->normalizeChoiceAnswers($decoded['correct']);
            }
        }

        return $this->normalizeChoiceAnswers(isset($question['correct_answer']) ? preg_split('/[\|,\n]+/', (string) $question['correct_answer']) : array());
    }

    private function normalizeChoiceAnswers($answers)
    {
        if (!is_array($answers)) {
            $answers = trim((string) $answers) === '' ? array() : preg_split('/[\|,\n]+/', (string) $answers);
        }

        $normalized = array();
        foreach ((array) $answers as $answer) {
            $answer = strtoupper(trim((string) $answer));
            if ($answer !== '') {
                $normalized[] = $answer;
            }
        }

        $normalized = array_values(array_unique($normalized));
        sort($normalized);
        return $normalized;
    }

    private function expectedFlashcardPairs($question)
    {
        $interaction = $this->decodeInteraction($question);
        if (!empty($interaction['pairs']) && is_array($interaction['pairs'])) {
            return array_values($interaction['pairs']);
        }

        if (!empty($question['correct_json'])) {
            $decoded = json_decode($question['correct_json'], true);
            if (!empty($decoded['pairs']) && is_array($decoded['pairs'])) {
                return array_values($decoded['pairs']);
            }
        }

        $legacy_answer = isset($question['correct_answer']) ? trim((string) $question['correct_answer']) : '';
        if ($legacy_answer !== '') {
            return array(
                array(
                    'left'        => isset($question['question_text']) ? $question['question_text'] : '',
                    'right'       => $legacy_answer,
                    'right_media' => '',
                ),
            );
        }

        return array();
    }

    private function answerRowsByQuestion($answer_rows)
    {
        $map = array();
        foreach ((array) $answer_rows as $row) {
            if (!isset($row['question_id'])) {
                continue;
            }
            $map[(int) $row['question_id']] = $row;
        }
        return $map;
    }

    public function validateAttempt($challenge, $attempt_count, $started_at = null, $submitted_at = null, $duration_seconds = null)
    {
        if ((int) $challenge['max_attempts'] > 0 && (int) $attempt_count >= (int) $challenge['max_attempts']) {
            return array('valid' => false, 'message' => 'Maximum attempts reached.');
        }

        if (!empty($challenge['time_limit_seconds'])) {
            $limit = (int) $challenge['time_limit_seconds'];

            if ($duration_seconds !== null && (int) $duration_seconds > $limit) {
                return array('valid' => false, 'message' => 'Time limit exceeded.');
            }

            if (!empty($started_at)) {
                $submitted_at = $submitted_at ?: date('Y-m-d H:i:s');
                $elapsed      = strtotime($submitted_at) - strtotime($started_at);
                if ($elapsed > $limit) {
                    return array('valid' => false, 'message' => 'Time limit exceeded.');
                }
            }
        }

        return array('valid' => true, 'message' => '');
    }

    public function selectCanonicalScore($challenge, $attempts)
    {
        if (empty($attempts)) {
            return null;
        }

        $policy = isset($challenge['score_policy']) ? $challenge['score_policy'] : 'best_attempt';

        if ($policy === 'latest_attempt') {
            return end($attempts);
        }

        if ($policy === 'sum_attempts' || $policy === 'average_attempts') {
            $total_score      = 0;
            $total_max_score  = 0;
            $total_points     = 0;
            $total_percentage = 0;
            $count            = 0;

            foreach ($attempts as $attempt) {
                $total_score += (float) $attempt['score'];
                $total_max_score += (float) $attempt['max_score'];
                $total_points += (float) $attempt['points'];
                $total_percentage += (float) $attempt['percentage'];
                $count++;
            }

            if ($policy === 'average_attempts' && $count > 0) {
                $total_score      = $total_score / $count;
                $total_max_score  = $total_max_score / $count;
                $total_points     = $total_points / $count;
                $total_percentage = $total_percentage / $count;
            }

            return array(
                'score'      => round($total_score, 2),
                'max_score'  => round($total_max_score, 2),
                'percentage' => round($total_percentage, 2),
                'points'     => round($total_points, 2),
            );
        }

        $best = null;
        foreach ($attempts as $attempt) {
            if ($best === null || (float) $attempt['points'] > (float) $best['points']) {
                $best = $attempt;
            }
        }

        return $best;
    }

    private function valueFrom($raw_result, $rules, $key, $default)
    {
        if (array_key_exists($key, $raw_result)) {
            return $raw_result[$key];
        }

        if (array_key_exists($key, $rules)) {
            return $rules[$key];
        }

        return $default;
    }
}
