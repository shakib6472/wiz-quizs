<?php

/*
 * Exam lock.
 *
 * While a student has a test running, the pages that would show them their score
 * are closed off, so they cannot check how they are doing and then go back and
 * change answers. Answers stay editable right up until they submit - the lock is
 * on seeing the score, not on answering.
 *
 * The state lives in a single user meta row rather than a new column on the
 * results tables, so nothing about the existing schema or data changes.
 *
 * @package Wiz Quiz
 */

defined('ABSPATH') or exit;

define('WIZ_QUIZ_ACTIVE_ATTEMPT_META', 'wiz_quiz_active_attempt');

/* A little slack past the official end so the lock cannot lift in the seconds
   between the timer running out and the browser being redirected to submit. */
define('WIZ_QUIZ_EXAM_GRACE', 60);

/**
 * How long this test runs, in seconds. Mirrors parts/header.php, which is what
 * drives the on screen timer, including its 40 minute default.
 */
function wiz_quiz_exam_duration($term_id)
{
    $minutes = get_term_meta($term_id, 'add_time_munites', true);

    if (!$minutes) {
        $minutes = 40;
    }

    return ((int) $minutes) * 60;
}

/**
 * Remember that this student has a test running.
 *
 * $started must be the attempt row's own start time, never "now", otherwise
 * reloading the test page would keep pushing the end of the exam further out.
 */
function wiz_quiz_mark_attempt_active($user_id, $quiz_id, $term_id, $started)
{
    if (!$user_id) {
        return; // Guests have no user meta to hang this on.
    }

    update_user_meta($user_id, WIZ_QUIZ_ACTIVE_ATTEMPT_META, array(
        'quiz_id' => (string) $quiz_id,
        'term_id' => (int) $term_id,
        'started' => (int) $started,
        'expires' => (int) $started + wiz_quiz_exam_duration($term_id) + WIZ_QUIZ_EXAM_GRACE,
    ));
}

/**
 * The test this student currently has running, or false.
 *
 * A stale record - someone who closed the browser mid test - is cleaned up and
 * treated as no exam, so an abandoned attempt can never lock someone out for good.
 */
function wiz_quiz_get_active_attempt()
{
    $user_id = get_current_user_id();

    if (!$user_id) {
        return false;
    }

    $attempt = get_user_meta($user_id, WIZ_QUIZ_ACTIVE_ATTEMPT_META, true);

    if (!is_array($attempt) || empty($attempt['quiz_id']) || empty($attempt['expires'])) {
        return false;
    }

    if (time() >= (int) $attempt['expires']) {
        delete_user_meta($user_id, WIZ_QUIZ_ACTIVE_ATTEMPT_META);
        return false;
    }

    return $attempt;
}

/** Called when the student actually submits. */
function wiz_quiz_clear_active_attempt()
{
    $user_id = get_current_user_id();

    if ($user_id) {
        delete_user_meta($user_id, WIZ_QUIZ_ACTIVE_ATTEMPT_META);
    }
}

/**
 * Token that tells a real submission apart from a student simply typing the
 * results URL into another tab to peek. Both are plain GET requests to the same
 * address, so only the presence of this token distinguishes them.
 */
function wiz_quiz_finish_token($quiz_id)
{
    return wp_create_nonce('wiz_quiz_finish_' . $quiz_id);
}

/** The results URL a finished test should land on, token included. */
function wiz_quiz_finish_url($quiz_id, $term_id)
{
    return add_query_arg(
        array(
            'quiz_id' => rawurlencode($quiz_id),
            'term'    => rawurlencode($term_id),
            'finish'  => wiz_quiz_finish_token($quiz_id),
        ),
        home_url('/results/')
    );
}

/**
 * Is this request the student submitting the test they currently have running?
 * If so the exam is over, so the lock is released here.
 */
function wiz_quiz_handle_finish_request($quiz_id)
{
    $attempt = wiz_quiz_get_active_attempt();

    if (!$attempt) {
        return true; // No exam running, nothing to release.
    }

    if ((string) $attempt['quiz_id'] !== (string) $quiz_id) {
        return false; // A different test - this is a peek at an earlier result.
    }

    if (empty($_GET['finish']) || !wp_verify_nonce($_GET['finish'], 'wiz_quiz_finish_' . $quiz_id)) {
        return false; // Same test, but not reached through the submit button.
    }

    wiz_quiz_clear_active_attempt();

    return true;
}

/**
 * The current student's own answers for one attempt, as an array.
 *
 * Scoped to the logged in user. The review templates used to look an attempt up by
 * quiz_id alone, and the quiz id travels in the URL, so knowing someone else's id
 * was enough to read their answer sheet.
 *
 * Always returns an array. The callers run foreach() and count() straight over
 * this, and on PHP 8 count(null) is a fatal error, so a missing or half written
 * row must come back as an empty array rather than null.
 */
function wiz_quiz_get_own_attempt_results($quiz_id, $taxonomy = '')
{
    global $wpdb;

    $table = ($taxonomy === 'writtings-practice')
        ? $wpdb->prefix . 'wiz_writting_results'
        : $wpdb->prefix . 'wiz_results';

    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$table} WHERE quiz_id = %s AND user_id = %d",
        $quiz_id,
        get_current_user_id()
    ));

    if (!$row || empty($row->result)) {
        return array();
    }

    $results = json_decode($row->result, true);

    return is_array($results) ? $results : array();
}

/**
 * Where the student should be sent back to - the test they are in the middle of.
 * Returns '' if the term has gone missing, in which case no button is shown.
 */
function wiz_quiz_active_attempt_url()
{
    $attempt = wiz_quiz_get_active_attempt();

    if (!$attempt) {
        return '';
    }

    $term_link = get_term_link((int) $attempt['term_id']);

    if (is_wp_error($term_link) || !$term_link) {
        return '';
    }

    return add_query_arg('quizid', rawurlencode($attempt['quiz_id']), $term_link);
}

/**
 * The screen shown in place of anything that would reveal a score mid test.
 *
 * It also offers a way back into the test, since a student who lands here is
 * mid exam and the useful next action is to go finish it.
 */
function wiz_quiz_exam_lock_notice($heading, $message)
{
    $back_url = wiz_quiz_active_attempt_url();
    ?>
    <div class="wiz_container wiz-exam-lock">
        <div class="wiz-exam-lock__card">
            <?php /* Inline rather than a Font Awesome glyph: the icon fonts load from a
                     CDN, and on a school network that blocks it the student would be left
                     looking at an empty circle. */ ?>
            <span class="wiz-exam-lock__icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="38" height="38" fill="none"
                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3.5" y="10.5" width="17" height="11" rx="2.5"></rect>
                    <path d="M7.5 10.5V7a4.5 4.5 0 0 1 9 0v3.5"></path>
                    <circle cx="12" cy="16" r="1.4" fill="currentColor" stroke="none"></circle>
                </svg>
            </span>

            <h1 class="wiz-exam-lock__title"><?php echo esc_html($heading); ?></h1>
            <p class="wiz-exam-lock__text"><?php echo esc_html($message); ?></p>

            <?php if ($back_url) { ?>
                <a class="wiz-exam-lock__btn" href="<?php echo esc_url($back_url); ?>">
                    Return to my test
                </a>
            <?php } ?>

            <p class="wiz-exam-lock__note">
                Your answers are saved as you go, so nothing has been lost.
            </p>
        </div>
    </div>
    <?php
}
