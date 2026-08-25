<?php

/**
 * Template Dashboard Page
 *
 * The student's own results, split into one section per subject.
 *
 * @package Dashboard
 */

// Get Header (this will include the <head> section and wp_head())
get_header();

/* Nothing here is safe to show while the student has a test running - the tables
   list every attempt with its score. */
if (wiz_quiz_get_active_attempt()) {
    wiz_quiz_exam_lock_notice(
        'You are in an exam',
        'Finish the exam first. Your dashboard is unavailable while a test is in progress.'
    );
    get_footer();
    return;
}

global $wpdb;

$quiz_results_table          = $wpdb->prefix . 'wiz_results';
$quiz_wrttings_results_table = $wpdb->prefix . 'wiz_writting_results';

/* Deliberately NOT called $current_user: this template is included at global
   scope, and $current_user is one of WordPress's own globals holding the WP_User
   object. Assigning to it here replaces that object and makes every later call to
   wp_get_current_user() - including ones inside the theme footer - re-resolve the
   user from cookies. */
$prname      = 'Guest';
$wiz_user_id = 0;

if (is_user_logged_in()) {
    $wiz_user_id = get_current_user_id();
    $wiz_user    = get_user_by('id', $wiz_user_id);

    if ($wiz_user) {
        $prname = trim($wiz_user->user_firstname . ' ' . $wiz_user->user_lastname);
    }

    if ($prname === '' && isset($_COOKIE['user_name'])) {
        $prname = $_COOKIE['user_name'];
    }
}

$quiz_results = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $quiz_results_table WHERE user_id = %d ORDER BY id DESC",
    $wiz_user_id
));

$writting_result = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $quiz_wrttings_results_table WHERE user_id = %d ORDER BY id DESC",
    $wiz_user_id
));

$all_results = array_merge(
    array_filter($quiz_results, function ($result) {
        return $result->result !== '';
    }),
    array_filter($writting_result, function ($result) {
        return $result->result !== '';
    })
);

usort($all_results, function ($a, $b) {
    return strtotime($a->date) - strtotime($b->date);
});

/* Sort the attempts into sections.
   Tests in the default group are split by subject, exactly as before. A test put
   into any other group - Homework, say - comes out of the subject tables and sits
   in a section of its own, which is what was asked for. Both the subject and the
   group come from the test's own settings, so nothing here needs editing when a
   subject or a group is added. */
$attempts_by_subject = array();
$section_labels      = array();
$wiz_default_group   = function_exists('wiz_quiz_default_group_id') ? wiz_quiz_default_group_id() : '';

foreach ($all_results as $result) {
    $term = get_term((int) $result->quiz_type_id);

    if (!$term || is_wp_error($term)) {
        continue;
    }

    $score   = wiz_quiz_score_attempt($result->result, $term);
    $pending = wiz_quiz_attempt_awaits_marking($result->result, $term);

    $total_time = (int) $result->total_time;
    $hours      = floor($total_time / 3600);
    $minutes    = floor(($total_time % 3600) / 60);
    $seconds    = $total_time % 60;

    if ($hours > 0) {
        $formatted_time = sprintf('%d hr %02d min %02d sec', $hours, $minutes, $seconds);
    } elseif ($minutes > 0) {
        $formatted_time = sprintf('%d min %02d sec', $minutes, $seconds);
    } else {
        $formatted_time = sprintf('%d sec', $seconds);
    }

    $date_obj = date_create($result->date);

    $group_id = function_exists('wiz_quiz_term_group_id')
        ? wiz_quiz_term_group_id($term->term_id)
        : $wiz_default_group;

    if ($group_id !== $wiz_default_group) {
        $section_key = 'group:' . $group_id;
        $section_labels[$section_key] = wiz_quiz_group_name($group_id);
    } else {
        $section_key = 'subject:' . $term->taxonomy;
        $section_labels[$section_key] = wiz_quiz_subject_label($term->taxonomy);
    }

    $attempts_by_subject[$section_key][] = array(
        'quiz_id'  => $result->quiz_id,
        'date'     => $date_obj ? $date_obj->format('D, d M Y \@ g:ia') : $result->date,
        'duration' => $formatted_time,
        'type'     => wiz_quiz_subject_label($term->taxonomy),
        'practice' => $term->name,
        'percent'  => $score['percent'],
        'gain'     => $score['gain'],
        'total'    => $score['total'],
        'pending'  => $pending,
        'link'     => add_query_arg(
            array('quiz_id' => rawurlencode($result->quiz_id), 'term' => (int) $term->term_id),
            home_url('/results/')
        ),
    );
}

/* Subjects first, in reading order, then the other groups in the order the site
   owner arranged them, then anything unrecognised. */
$subject_order = array();

foreach (array_keys(wiz_quiz_subjects()) as $taxonomy) {
    $subject_order[] = 'subject:' . $taxonomy;
}

if (function_exists('wiz_quiz_get_groups')) {
    foreach (wiz_quiz_get_groups() as $group) {
        if ($group['id'] !== $wiz_default_group) {
            $subject_order[] = 'group:' . $group['id'];
        }
    }
}

foreach (array_keys($attempts_by_subject) as $section_key) {
    if (!in_array($section_key, $subject_order, true)) {
        $subject_order[] = $section_key;
    }
}

?>

<?php /* Deliberately not .wiz_container: that class is built for the quiz screen
   and carries max-height:100vh with overflow:hidden, which would clip a long
   results list to one screenful with no way to scroll. */ ?>
<div class="wiz-dash">

    <header class="wiz-dash__header">
        <h1 class="wiz-dash__title">Your results</h1>
        <?php if ($prname !== '') { ?>
            <p class="wiz-dash__name"><?php echo esc_html($prname); ?></p>
        <?php } ?>
    </header>

    <?php
    if (!$attempts_by_subject) {
        ?>
        <div class="wiz-dash__empty">
            <h2>No results yet</h2>
            <p>Once you finish a test it will appear here, grouped by subject.</p>
        </div>
        <?php
        get_footer();
        return;
    }

    foreach ($subject_order as $taxonomy) {
        if (empty($attempts_by_subject[$taxonomy])) {
            continue; // A subject the student has never sat is left out entirely.
        }

        $attempts = $attempts_by_subject[$taxonomy];
        $count    = count($attempts);

        /* Averaged over marked attempts only - counting an unmarked writing task as
           zero would understate the student's real average. */
        $average = 0;
        $marked_count = 0;
        foreach ($attempts as $attempt) {
            if ($attempt['pending']) {
                continue;
            }
            $average += $attempt['percent'];
            $marked_count++;
        }
        $average = $marked_count > 0 ? $average / $marked_count : 0;
        ?>

        <section class="wiz-dash__subject">

            <div class="wiz-dash__subject-head">
                <h2 class="wiz-dash__subject-name"><?php
                    echo esc_html(isset($section_labels[$taxonomy]) ? $section_labels[$taxonomy] : $taxonomy);
                ?></h2>
                <p class="wiz-dash__subject-meta">
                    <?php echo (int) $count; ?> <?php echo $count === 1 ? 'attempt' : 'attempts'; ?>
                    <?php if ($marked_count > 0) { ?>
                        <span class="wiz-dash__dot" aria-hidden="true">&middot;</span>
                        Average <strong><?php echo number_format($average, 0); ?>%</strong>
                    <?php } ?>
                </p>
            </div>

            <div class="wiz-dash__scroll">
                <table class="wiz-dash__table">
                    <thead>
                        <tr>
                            <th scope="col">Quiz ID</th>
                            <th scope="col">Date</th>
                            <th scope="col">Total Time</th>
                            <th scope="col">Quiz Type</th>
                            <th scope="col">Practice Name</th>
                            <th scope="col">Score</th>
                            <th scope="col"><span class="wiz-dash__sr">Results</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attempts as $attempt) { ?>
                            <tr>
                                <td data-label="Quiz ID" class="wiz-dash__id">#<?php echo esc_html($attempt['quiz_id']); ?></td>
                                <td data-label="Date" class="wiz-dash__date"><?php echo esc_html($attempt['date']); ?></td>
                                <td data-label="Total Time"><?php echo esc_html($attempt['duration']); ?></td>
                                <td data-label="Quiz Type"><span class="wiz-dash__type"><?php echo esc_html($attempt['type']); ?></span></td>
                                <td data-label="Practice Name" class="wiz-dash__practice"><?php echo esc_html($attempt['practice']); ?></td>
                                <td data-label="Score">
                                    <?php if ($attempt['pending']) { ?>
                                        <span class="wiz-dash__pending">Awaiting marking</span>
                                    <?php } else { ?>
                                        <span class="wiz-dash__score wiz-dash__score--<?php echo esc_attr(wiz_quiz_score_band($attempt['percent'])); ?>">
                                            <?php echo number_format($attempt['percent'], 0); ?><span class="wiz-dash__pc">%</span>
                                        </span>
                                        <span class="wiz-dash__bar" role="img"
                                            aria-label="<?php echo esc_attr($attempt['gain'] . ' out of ' . $attempt['total'] . ' marks'); ?>">
                                            <span class="wiz-dash__bar-fill" style="width: <?php echo esc_attr(min(100, max(0, round($attempt['percent'])))); ?>%"></span>
                                        </span>
                                    <?php } ?>
                                </td>
                                <td data-label="Results">
                                    <a class="wiz-dash__btn" href="<?php echo esc_url($attempt['link']); ?>">
                                        <span>View Result<span class="wiz-dash__sr"> for quiz <?php echo esc_html($attempt['quiz_id']); ?></span></span>
                                        <svg class="wiz-dash__chev" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"
                                            fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        </section>

        <?php
    }
    ?>

</div>

<?php
// Get Footer ( this will include wp_footer() and closing tags )
get_footer();
