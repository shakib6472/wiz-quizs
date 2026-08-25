<?php

/*
 * Publish Date / Result Open Date columns on the practice term list tables.
 *
 * Replaces the Description column with the two dates, editable straight from the
 * list instead of opening each term one at a time.
 *
 * @package Wiz Quiz
 * @subpackage admin/term-columns.php
 */

defined('ABSPATH') or exit;

/* The four practice taxonomies. The slugs are misspelled in the database, that is
   how they were registered, so they are kept verbatim. */
function wiz_quiz_date_taxonomies()
{
    return array(
        'reading-practice',
        'mathenatical-practice',
        'thinking-skll-practice',
        'writtings-practice',
    );
}

/* The two term meta keys, and the column each one gets. */
function wiz_quiz_date_columns()
{
    return array(
        'wiz_publish_time'      => array(
            'meta_key' => 'publish_time',
            'label'    => 'Publish Date',
        ),
        'wiz_result_open_time'  => array(
            'meta_key' => 'result_open_time',
            'label'    => 'Result Open Date',
        ),
    );
}

/* Capability used for both rendering the editable field and saving it. */
function wiz_quiz_term_date_capability()
{
    return 'manage_categories';
}

/**
 * Swap the Description column out for the two date columns, in the same position,
 * so the list reads Name | Publish Date | Result Open Date | Slug | Count.
 */
function wiz_quiz_term_date_columns($columns)
{
    $new = array();

    foreach ($columns as $key => $label) {
        if ($key === 'description') {
            foreach (wiz_quiz_date_columns() as $col_key => $col) {
                $new[$col_key] = $col['label'];
            }
            continue;
        }
        $new[$key] = $label;
    }

    /* If a future WordPress drops the description column, still show the dates
       rather than silently losing the feature. */
    foreach (wiz_quiz_date_columns() as $col_key => $col) {
        if (!isset($new[$col_key])) {
            $new[$col_key] = $col['label'];
        }
    }

    return $new;
}

/**
 * Render one date cell.
 *
 * A plain date input, deliberately with no time part. Every stored value is
 * midnight, and the countdown on the quiz page parses the raw string in the
 * browser, where "Y-m-d" is read as UTC but "Y-m-d H:i:s" is read as local time.
 * Offering only a date keeps every saved value midnight and stops an admin from
 * silently changing which of those two the countdown uses.
 */
function wiz_quiz_term_date_column_content($content, $column_name, $term_id)
{
    $columns = wiz_quiz_date_columns();

    if (!isset($columns[$column_name])) {
        return $content;
    }

    $meta_key = $columns[$column_name]['meta_key'];
    $stored   = (string) get_term_meta($term_id, $meta_key, true);
    $date     = wiz_quiz_term_date_only($stored);

    if (!current_user_can(wiz_quiz_term_date_capability())) {
        return $date ? esc_html(wiz_quiz_term_date_display($date)) : '—';
    }

    return sprintf(
        '<span class="wiz-term-date-field">
            <input type="date" class="wiz-term-date" value="%1$s" data-term="%2$d" data-key="%3$s" data-original="%1$s" />
            <span class="wiz-term-date-status" aria-live="polite"></span>
        </span>',
        esc_attr($date),
        (int) $term_id,
        esc_attr($meta_key)
    );
}

/**
 * Pull the Y-m-d part out of whatever shape the value is stored in.
 * Both "2026-12-01" and "2026-12-31 00:00:00" exist in the data.
 */
function wiz_quiz_term_date_only($stored)
{
    if ($stored === '') {
        return '';
    }

    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $stored, $m)) {
        return $m[1];
    }

    return '';
}

/** Human readable form of a Y-m-d date, for users who cannot edit. */
function wiz_quiz_term_date_display($date)
{
    $ts = strtotime($date . ' 00:00:00');

    return $ts ? gmdate('D, d M Y', $ts) : $date;
}

/* Register the columns on all four taxonomies. */
foreach (wiz_quiz_date_taxonomies() as $wiz_quiz_tax) {
    add_filter("manage_edit-{$wiz_quiz_tax}_columns", 'wiz_quiz_term_date_columns');
    add_filter("manage_{$wiz_quiz_tax}_custom_column", 'wiz_quiz_term_date_column_content', 10, 3);
}
unset($wiz_quiz_tax);

/**
 * Assets, only on the term list screens for these taxonomies.
 */
function wiz_quiz_term_date_assets($hook)
{
    if ($hook !== 'edit-tags.php') {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || !in_array($screen->taxonomy, wiz_quiz_date_taxonomies(), true)) {
        return;
    }

    if (!current_user_can(wiz_quiz_term_date_capability())) {
        return;
    }

    wp_register_script('wiz-quiz-term-dates', false, array('jquery'), '1.0.0', true);
    wp_enqueue_script('wiz-quiz-term-dates');

    wp_localize_script('wiz-quiz-term-dates', 'wizTermDates', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('wiz_quiz_save_term_date'),
    ));

    wp_add_inline_script('wiz-quiz-term-dates', wiz_quiz_term_date_inline_script());
    wp_add_inline_style('common', wiz_quiz_term_date_inline_style());
}
add_action('admin_enqueue_scripts', 'wiz_quiz_term_date_assets');

function wiz_quiz_term_date_inline_style()
{
    return '
    .column-wiz_publish_time, .column-wiz_result_open_time { width: 12em; }
    .wiz-term-date-field { display: flex; align-items: center; gap: 6px; }
    .wiz-term-date { max-width: 10.5em; }
    .wiz-term-date.is-saving { opacity: .6; }
    .wiz-term-date.is-saved { border-color: #46b450; box-shadow: 0 0 0 1px #46b450; }
    .wiz-term-date.is-error { border-color: #dc3232; box-shadow: 0 0 0 1px #dc3232; }
    .wiz-term-date-status { font-size: 12px; line-height: 1; }
    .wiz-term-date-status.is-saved { color: #46804a; }
    .wiz-term-date-status.is-error { color: #dc3232; }
    .column-wiz_group { width: 11em; }
    .wiz-term-group-field { display: flex; align-items: center; gap: 6px; }
    .wiz-term-group { max-width: 10em; }
    .wiz-term-group.is-saving { opacity: .6; }
    .wiz-term-group.is-saved { border-color: #46b450; box-shadow: 0 0 0 1px #46b450; }
    .wiz-term-group.is-error { border-color: #dc3232; box-shadow: 0 0 0 1px #dc3232; }
    ';
}

function wiz_quiz_term_date_inline_script()
{
    return <<<'JS'
jQuery(function ($) {
    var TIMERS = {};

    $(document).on('change', '.wiz-term-group', function () {
        var $select = $(this);
        var $status = $select.siblings('.wiz-term-date-status');

        $select.removeClass('is-saved is-error').addClass('is-saving');
        $status.text('Saving...').attr('class', 'wiz-term-date-status');

        $.post(wizTermDates.ajax_url, {
            action: 'wiz_quiz_save_term_group',
            nonce: wizTermDates.nonce,
            term_id: $select.attr('data-term'),
            group_id: $select.val()
        }).done(function (response) {
            if (response && response.success) {
                $select.removeClass('is-saving is-error').addClass('is-saved');
                $status.text('Saved').attr('class', 'wiz-term-date-status is-saved');
            } else {
                var message = (response && response.data && response.data.message) ? response.data.message : 'Could not save';
                $select.removeClass('is-saving is-saved').addClass('is-error');
                $status.text(message).attr('class', 'wiz-term-date-status is-error');
            }
        }).fail(function () {
            $select.removeClass('is-saving is-saved').addClass('is-error');
            $status.text('Could not save').attr('class', 'wiz-term-date-status is-error');
        }).always(function () {
            var id = 'group-' + $select.attr('data-term');
            clearTimeout(TIMERS[id]);
            TIMERS[id] = setTimeout(function () {
                $select.removeClass('is-saved is-error');
                $status.text('').attr('class', 'wiz-term-date-status');
            }, 4000);
        });
    });

    $(document).on('change', '.wiz-term-date', function () {
        var $input = $(this);
        var $status = $input.siblings('.wiz-term-date-status');
        var value = $input.val();
        var original = $input.attr('data-original');

        if (value === original) {
            return;
        }

        // Blanking a date is refused on purpose. An empty publish_time makes the
        // server side comparison fall through and opens the test to everyone, so
        // there is no safe "no date" state here.
        if (!value) {
            $input.val(original).addClass('is-error');
            $status.text('A date is required').attr('class', 'wiz-term-date-status is-error');
            return;
        }

        $input.removeClass('is-saved is-error').addClass('is-saving');
        $status.text('Saving...').attr('class', 'wiz-term-date-status');

        $.post(wizTermDates.ajax_url, {
            action: 'wiz_quiz_save_term_date',
            nonce: wizTermDates.nonce,
            term_id: $input.attr('data-term'),
            meta_key: $input.attr('data-key'),
            date: value
        }).done(function (response) {
            if (response && response.success) {
                $input.attr('data-original', response.data.date).val(response.data.date);
                $input.removeClass('is-saving is-error').addClass('is-saved');
                $status.text('Saved').attr('class', 'wiz-term-date-status is-saved');
            } else {
                var message = (response && response.data && response.data.message) ? response.data.message : 'Could not save';
                $input.val(original).removeClass('is-saving is-saved').addClass('is-error');
                $status.text(message).attr('class', 'wiz-term-date-status is-error');
            }
        }).fail(function () {
            $input.val(original).removeClass('is-saving is-saved').addClass('is-error');
            $status.text('Could not save').attr('class', 'wiz-term-date-status is-error');
        }).always(function () {
            var id = $input.attr('data-term') + '-' + $input.attr('data-key');
            clearTimeout(TIMERS[id]);
            TIMERS[id] = setTimeout(function () {
                $input.removeClass('is-saved is-error');
                $status.text('').attr('class', 'wiz-term-date-status');
            }, 4000);
        });
    });
});
JS;
}

/**
 * Save one date.
 *
 * Writes back in the SAME shape the value is already stored in - "Y-m-d" stays
 * "Y-m-d", "Y-m-d H:i:s" stays "Y-m-d 00:00:00" - because the quiz countdown
 * parses the raw string in the browser and the two shapes are parsed differently
 * there. Keeping the shape means editing a date cannot change how that term's
 * countdown behaves.
 */
function wiz_quiz_save_term_date()
{
    check_ajax_referer('wiz_quiz_save_term_date', 'nonce');

    if (!current_user_can(wiz_quiz_term_date_capability())) {
        wp_send_json_error(array('message' => 'Not allowed'), 403);
    }

    $term_id  = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;
    $meta_key = isset($_POST['meta_key']) ? sanitize_key(wp_unslash($_POST['meta_key'])) : '';
    $date     = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';

    $allowed_keys = wp_list_pluck(wiz_quiz_date_columns(), 'meta_key');

    if (!in_array($meta_key, $allowed_keys, true)) {
        wp_send_json_error(array('message' => 'Unknown field'), 400);
    }

    $term = get_term($term_id);

    if (!$term || is_wp_error($term) || !in_array($term->taxonomy, wiz_quiz_date_taxonomies(), true)) {
        wp_send_json_error(array('message' => 'Unknown test'), 400);
    }

    if (!wiz_quiz_is_valid_date($date)) {
        wp_send_json_error(array('message' => 'Use a real date'), 400);
    }

    $stored = (string) get_term_meta($term_id, $meta_key, true);
    $value  = (strpos($stored, ' ') !== false || $stored === '') ? $date . ' 00:00:00' : $date;

    update_term_meta($term_id, $meta_key, $value);

    wp_send_json_success(array(
        'date'   => $date,
        'stored' => $value,
    ));
}
add_action('wp_ajax_wiz_quiz_save_term_date', 'wiz_quiz_save_term_date');

/** Strict Y-m-d check - rejects 2026-02-31 and anything that is not a real day. */
function wiz_quiz_is_valid_date($date)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }

    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}
