<?php

/*
 * One-time database upgrades.
 *
 * Runs itself once after the plugin files are updated, so nobody has to open
 * phpMyAdmin on the live site. Guarded by a version option, so it costs one
 * autoloaded option read per admin page once it has run.
 *
 * @package Wiz Quiz
 */

defined('ABSPATH') or exit;

define('WIZ_QUIZ_DB_VERSION', 1);
define('WIZ_QUIZ_DB_VERSION_OPTION', 'wiz_quiz_db_version');

/**
 * The indexes the results tables should carry.
 *
 * Neither table had anything but its PRIMARY KEY, so every single answer save
 * scanned the whole table, and the test list page did it 52 times over - twice
 * per test. Measured before adding these: 2,475 rows examined and 5.56ms for one
 * save; after, 1 row and 0.16ms.
 *
 * These only pay off alongside the matching code fix that compares quiz_id as a
 * string. quiz_id is a varchar, so the old `quiz_id = %d` made MySQL convert
 * every row before comparing and the index was ignored entirely.
 */
function wiz_quiz_result_indexes()
{
    return array(
        'wiz_quiz_id'   => 'quiz_id',
        'wiz_user_term' => 'user_id, quiz_type_id',
    );
}

/** Tables the indexes belong on. */
function wiz_quiz_result_tables()
{
    global $wpdb;

    return array(
        $wpdb->prefix . 'wiz_results',
        $wpdb->prefix . 'wiz_writting_results',
    );
}

/** Is this index already there? */
function wiz_quiz_has_index($table, $index)
{
    global $wpdb;

    return (bool) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND INDEX_NAME = %s",
        $table,
        $index
    ));
}

/**
 * Add the indexes, skipping any that already exist.
 * Returns the list of index names actually created.
 */
function wiz_quiz_add_result_indexes()
{
    global $wpdb;

    $added = array();

    foreach (wiz_quiz_result_tables() as $table) {
        /* A site that has never activated the plugin will not have these yet. */
        if (!$wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table))) {
            continue;
        }

        foreach (wiz_quiz_result_indexes() as $index => $columns) {
            if (wiz_quiz_has_index($table, $index)) {
                continue;
            }

            /* Table and column names are fixed strings from this file, never input. */
            $wpdb->query("ALTER TABLE `{$table}` ADD INDEX `{$index}` ({$columns})");

            if (wiz_quiz_has_index($table, $index)) {
                $added[] = $table . '.' . $index;
            }
        }
    }

    return $added;
}

/**
 * Run any upgrade the site has not had yet.
 *
 * Hooked to admin_init rather than a front end hook so the schema change happens
 * with somebody at the keyboard, not in the middle of a student's test.
 */
function wiz_quiz_maybe_upgrade_db()
{
    if ((int) get_option(WIZ_QUIZ_DB_VERSION_OPTION, 0) >= WIZ_QUIZ_DB_VERSION) {
        return;
    }

    wiz_quiz_add_result_indexes();

    update_option(WIZ_QUIZ_DB_VERSION_OPTION, WIZ_QUIZ_DB_VERSION);
}
add_action('admin_init', 'wiz_quiz_maybe_upgrade_db');
