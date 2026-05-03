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

    private function calculateQuestionScore($questions, $raw_result)
    {
        $answers       = isset($raw_result['answers']) && is_array($raw_result['answers']) ? $raw_result['answers'] : array();
        $correct_count = 0;
        $total_count   = 0;
        $points        = 0;
        $max_points    = 0;

        foreach ($questions as $question) {
            if ((int) $question['is_active'] !== 1) {
                continue;
            }

            $total_count++;
            $question_points = isset($question['points']) ? (float) $question['points'] : 1;
            $max_points += $question_points;
            $answer = isset($answers[$question['id']]) ? $answers[$question['id']] : null;

            if ($this->isQuestionAnswerCorrect($question, $answer)) {
                $correct_count++;
                $points += $question_points;
            }
        }

        $percentage = $max_points > 0 ? round(($points / $max_points) * 100, 2) : 0;

        return array(
            'score'      => $correct_count,
            'max_score'  => $total_count,
            'percentage' => $percentage,
            'points'     => round($points, 2),
        );
    }

    private function isQuestionAnswerCorrect($question, $answer)
    {
        $type = isset($question['question_type']) ? $question['question_type'] : 'mcq';
        $interaction = $this->decodeInteraction($question);

        if ($type === 'mcq' || $type === 'image_choice' || $type === 'true_false') {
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
            return !empty($answer['completed']) || $answer === 'completed' || $answer === true || $answer === '1';
        }

        return false;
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
