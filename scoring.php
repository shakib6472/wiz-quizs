<?php

/*
 * Scoring.
 *
 * One place that decides what an attempt scored, so the dashboard, the results
 * page and anything added later can never disagree with each other.
 *
 * @package Wiz Quiz
 */

defined('ABSPATH') or exit;

/**
 * The subjects a test can belong to, in the order a student sees them on the
 * dashboard. Keyed by taxonomy - those slugs are misspelled in the database,
 * which is how they were registered, so they are used verbatim.
 */
function wiz_quiz_subjects()
{
    return array(
        'thinking-skll-practice' => 'Thinking Skills',
        'mathenatical-practice'  => 'Mathematical Reasoning',
        'reading-practice'       => 'Reading',
        'writtings-practice'     => 'Writing',
    );
}

/**
 * Human name for the subject a taxonomy represents. Anything not in the list
 * falls back to the taxonomy's own label, so a subject added later still appears
 * with a sensible name instead of being dropped.
 */
function wiz_quiz_subject_label($taxonomy)
{
    $subjects = wiz_quiz_subjects();

    if (isset($subjects[$taxonomy])) {
        return $subjects[$taxonomy];
    }

    $object = get_taxonomy($taxonomy);

    if ($object && !empty($object->labels->singular_name)) {
        return $object->labels->singular_name;
    }

    return 'Other';
}

/**
 * Has a teacher marked this answer by hand?
 *
 * Only writing answers are marked, and marking is what fills in updated_answer
 * and comment. Nothing else in the plugin ever writes those keys.
 */
function wiz_quiz_answer_is_marked($entry)
{
    if (!is_array($entry)) {
        return false;
    }

    if (isset($entry['updated_answer']) && trim(strip_tags((string) $entry['updated_answer'])) !== '') {
        return true;
    }

    return isset($entry['comment']) && trim((string) $entry['comment']) !== '';
}

/**
 * Collapse an attempt's stored answers to one entry per question.
 *
 * The result JSON can hold the same question more than once, and the duplicates
 * mean two different things depending on where they came from:
 *
 *  - On a quiz, they are the student answering the same question again. Adding
 *    every copy together is what produced scores like 105%, and 176% at worst.
 *    The last entry is the answer the student finished with.
 *  - On a writing task, one copy carries the teacher's mark and comment while the
 *    others are blank saves worth zero. Taking the last one there throws the mark
 *    away and shows the student 0%.
 *
 * So: a teacher-marked entry always wins, and otherwise the latest save wins.
 * Measured against the whole database this reproduces the admin result sheet
 * exactly on all 650 writing attempts, and removes every score above 100%.
 *
 * Returns an array keyed by question id.
 */
function wiz_quiz_dedupe_answers($results)
{
    if (!is_array($results)) {
        return array();
    }

    $unique = array();

    foreach ($results as $entry) {
        if (!is_array($entry) || !isset($entry['question_id'])) {
            continue;
        }

        $key = (string) $entry['question_id'];

        if (!isset($unique[$key])) {
            $unique[$key] = $entry;
            continue;
        }

        if (wiz_quiz_answer_is_marked($entry) || !wiz_quiz_answer_is_marked($unique[$key])) {
            $unique[$key] = $entry;
        }
    }

    return $unique;
}

/**
 * What one question is worth. Mirrors how ajax.php awards points, so the
 * denominator and the numerator are always measured on the same scale.
 */
function wiz_quiz_question_points($post_id)
{
    $question_type = get_post_meta($post_id, 'question_type', true);

    if ($question_type === 'MCQ') {
        return 1;
    }

    if ($question_type === 'Drag & Drop') {
        return (int) get_post_meta($post_id, 'drag_&_drop', true);
    }

    if ($question_type === 'Multiple Drop Down') {
        return (int) get_post_meta($post_id, 'drop_down_options', true);
    }

    if ($question_type === 'Writings') {
        $max_point = get_post_meta($post_id, 'max_point', true);

        return (int) ($max_point ? $max_point : 50);
    }

    if ($question_type === 'Cloze Passage') {
        return substr_count((string) get_post_meta($post_id, 'cloze_passage', true), 'wiz_gap');
    }

    return 0;
}

/**
 * Every question in a test, in question order.
 *
 * Cached for the request. The dashboard renders one row per attempt and a student
 * often has several attempts at the same test, so without this the same posts and
 * post meta are fetched over and over on a single page load.
 */
function wiz_quiz_term_questions($term)
{
    static $cache = array();

    if (!$term || is_wp_error($term)) {
        return array();
    }

    $key = $term->taxonomy . ':' . $term->term_id;

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $cache[$key] = get_posts(array(
        'post_type'      => array('mathematical-reasoni', 'reading', 'thinking-skill', 'writing'),
        'tax_query'      => array(
            array(
                'taxonomy' => $term->taxonomy,
                'field'    => 'term_id',
                'terms'    => $term->term_id,
            ),
        ),
        'meta_key'       => 'the_question_number',
        'orderby'        => 'meta_value_num',
        'order'          => 'ASC',
        'posts_per_page' => -1,
    ));

    return $cache[$key];
}

/**
 * Marks available for a whole test. Unanswered questions still count towards it,
 * which is what makes a half finished attempt score correctly.
 */
function wiz_quiz_term_total_points($term)
{
    static $cache = array();

    if (!$term || is_wp_error($term)) {
        return 0;
    }

    $key = $term->taxonomy . ':' . $term->term_id;

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $total = 0;

    foreach (wiz_quiz_term_questions($term) as $question) {
        $total += wiz_quiz_question_points($question->ID);
    }

    $cache[$key] = $total;

    return $total;
}

/**
 * Is this a writing task the teacher has not marked yet?
 *
 * Writing is scored by hand, so until someone marks it the attempt genuinely
 * holds zero points. Showing that as "0%" reads as if the student failed, which
 * is why it kept being reported as a bug. Everything else is marked
 * automatically, so this only ever applies to writing.
 */
function wiz_quiz_attempt_awaits_marking($result, $term)
{
    if (!$term || is_wp_error($term) || $term->taxonomy !== 'writtings-practice') {
        return false;
    }

    $results = is_array($result) ? $result : json_decode((string) $result, true);

    foreach (wiz_quiz_dedupe_answers($results) as $entry) {
        if (wiz_quiz_answer_is_marked($entry)) {
            return false;
        }
    }

    return true;
}

/**
 * Which band a score falls in. Used only to colour it on the dashboard.
 */
function wiz_quiz_score_band($percent)
{
    if ($percent >= 75) {
        return 'high';
    }

    if ($percent >= 50) {
        return 'mid';
    }

    return 'low';
}

/**
 * Score one attempt.
 *
 * @param string|array $result   The attempt's stored result, JSON or decoded.
 * @param WP_Term      $term     The test the attempt belongs to.
 * @return array{gain:float,total:int,percent:float}
 */
function wiz_quiz_score_attempt($result, $term)
{
    $results = is_array($result) ? $result : json_decode((string) $result, true);
    $answers = wiz_quiz_dedupe_answers($results);

    $gain = 0;

    foreach ($answers as $answer) {
        if (isset($answer['gain_point']) && is_numeric($answer['gain_point'])) {
            $gain += $answer['gain_point'];
        }
    }

    $total = wiz_quiz_term_total_points($term);

    return array(
        'gain'    => $gain,
        'total'   => $total,
        'percent' => $total > 0 ? ($gain / $total) * 100 : 0,
    );
}
