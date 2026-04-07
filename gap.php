<?php

add_action('init', 'wiz_quiz_register_shortcodes');

function wiz_quiz_register_shortcodes()
{
    add_shortcode('wiz_gap', 'wiz_quiz_shortcode_gap');
}

function wiz_quiz_shortcode_gap($atts)
{
    $atts = shortcode_atts(
        [
            'options' => '',
            'ans' => '',
            'id' => '',
        ],
        $atts,
        'wiz_gap'
    );

    if (empty($atts['id'])) {
        // You can also return a warning text if you want.
        return '<span class="wiz-quiz-error">[wiz_gap: id is required]</span>';
    }
    $slide = isset($_GET['slide']) ? $_GET['slide'] : false;
    // Make options array.
    $options_raw = array_filter(array_map('trim', explode(',', $atts['options'])));

    if (empty($options_raw)) {
        return '';
    }

    // Use the given ID (no auto uniqid).
    $id = sanitize_key($atts['id']);

    // Correct answer index (1-based).
    $correct_index = absint($atts['ans']);
    $post_id = get_the_ID();

    ob_start();
    if (!$slide && !is_admin()) {
        ?>
        <span class="wiz-quiz-gap-wrap">
            <select name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>" class="wiz-quiz-gap"
                data-gap-id="<?php echo esc_attr($id); ?>">
                <option value=""><?php esc_html_e('Select an answer', 'wiz-quiz'); ?></option>
                <?php
                $index = 1;
                foreach ($options_raw as $option):
                    ?>
                    <option value="<?php echo esc_attr($index); ?>">
                        <?php echo esc_html($option); ?>
                    </option>
                    <?php
                    $index++;
                endforeach;
                ?>
            </select>
        </span>
        <?php
    } else if (is_admin()) {
        error_log('Admin Preview for gap ID: ' . $id);
        $post_id = $GLOBALS['wiz_quiz_current_post_id'];
        global $wpdb;

        $quiz_id = isset($_GET['quiz_id']) ? $_GET['quiz_id'] : false; 
        $existing_result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}wiz_results WHERE quiz_id = %d",
            $quiz_id
        ));
        $results = json_decode($existing_result->result, true);
        // error_log(print_r($results, true));

        foreach ($results as $key => $value) {
            if ($value['question_id'] == $post_id) {
                $given_answer = $value['answer_given'];
                foreach ($given_answer as $k => $v) {
                    // error_log(print_r($v, true));
                    if ($v['gap_id'] == $id) {
                        $given_index = $v['given_index'];
                        error_log('Given Index for gap ID ' . $id . ': ' . $given_index);
                        $is_correct = $v['is_correct'];
                        $correct_index = $v['correct_index'];
                        if ($is_correct) {
                            $class = 'correct-answer';
                        } else {
                            $correct_text = ' (Correct Answer: ' . $options_raw[$correct_index] . ')';
                            $class = 'incorrect-answer';
                        }
                        ?>
                            <span class="wiz-quiz-gap-wrap <?php echo esc_attr($class); ?>">
                                <select name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>" class="wiz-quiz-gap"
                                    data-gap-id="<?php echo esc_attr($id); ?>">
                                    <option value=""><?php esc_html_e('Select an answer', 'wiz-quiz'); ?></option>
                                    <?php
                                    $index = 0;
                                    foreach ($options_raw as $option):
                                        ?>
                                        <option value="<?php echo esc_attr($index); ?>" <?php if ($index == $given_index)
                                               echo 'selected'; ?>>
                                        <?php echo esc_html($option); ?>
                                        </option>
                                        <?php
                                        $index++;
                                    endforeach;
                                    ?>
                                </select>
                                <span class="wiz-quiz-gap-feedback">
                                    <?php
                                    if (!$is_correct) {
                                        echo esc_html($correct_text);
                                    }
                                    ?>
                                </span>
                            </span>
                            <?php
                            break;
                    }
                }
                break;
            } else {
                $index = '';
                
            }
        }


    } else {
        // error_log('Front-end Review for gap ID: ' . $id);
        global $wpdb;
        $term_id = isset($_GET['term']) ? $_GET['term'] : false;
        $quiz_id = isset($_GET['quizid']) ? $_GET['quizid'] : false;
        if (!$term_id || !$quiz_id) {
            return '<strong>Term ID or Quiz ID missing.</strong>';
        }
        $term = get_term($term_id);
        $tax = $term->taxonomy;
        $existing_result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}wiz_results WHERE quiz_id = %d",
            $quiz_id
        ));
        $results = json_decode($existing_result->result, true);
        error_log(print_r($results, true));

        foreach ($results as $key => $value) {
            if ($value['question_id'] == $post_id) {
                $given_answer = $value['answer_given'];
                
                foreach ($given_answer as $k => $v) {
                    if ($v['gap_id'] == $id) { 
                         error_log('Given Answer . ' . $v['given_answer']);
                        if($v['given_answer'] != 'Empty') {
                            $given_index = $v['given_index'];
                            $is_correct = $v['is_correct'];
                        }else {
                            $given_index = -1; 
                            $is_correct = false;
                        }
                        $correct_index = $v['correct_index'];
                        if ($is_correct) {
                            $class = 'correct-answer';
                        } else {
                            $correct_text = ' (Correct Answer: ' . $options_raw[$correct_index] . ')';
                            $class = 'incorrect-answer';
                        }
                        ?>
                            <span class="wiz-quiz-gap-wrap <?php echo esc_attr($class); ?>">
                                <select name="<?php echo esc_attr($id); ?>" id="<?php echo esc_attr($id); ?>" class="wiz-quiz-gap"
                                    data-gap-id="<?php echo esc_attr($id); ?>">
                                    <option value=""><?php esc_html_e('Select an answer', 'wiz-quiz'); ?></option>
                                    <?php
                                    $index = 0;
                                    foreach ($options_raw as $option):
                                        ?>
                                        <option value="<?php echo esc_attr($index); ?>" <?php if ($index == $given_index)
                                               echo 'selected'; ?>>
                                        <?php echo esc_html($option); ?>
                                        </option>
                                        <?php
                                        $index++;
                                    endforeach;
                                    ?>
                                </select>
                                <span class="wiz-quiz-gap-feedback">
                                    <?php
                                    if (!$is_correct) {
                                        echo esc_html($correct_text);
                                    }
                                    ?>
                                </span>
                            </span>
                            <?php
                            break;
                    }
                }
                break;
            } else {
                $index = '';
                // error_log('Index not found for post ID: ' . $post_id);
            }
        }

    }

    return ob_get_clean();
}


// ===== TinyMCE button for classic editor =====

add_action('admin_init', 'wiz_quiz_register_mce_button');

function wiz_quiz_register_mce_button()
{
    // Permission check.
    if (!current_user_can('edit_posts') && !current_user_can('edit_pages')) {
        return;
    }

    // WYSIWYG enabled?
    if ('true' !== get_user_option('rich_editing')) {
        return;
    }

    add_filter('mce_external_plugins', 'wiz_quiz_add_mce_plugin');
    add_filter('mce_buttons', 'wiz_quiz_add_mce_button_to_toolbar');
}

/**
 * Add TinyMCE plugin script.
 */
function wiz_quiz_add_mce_plugin($plugin_array)
{
    // Adjust path if you put JS elsewhere.
    $plugin_array['wiz_quiz_gap'] = plugin_dir_url(__FILE__) . 'assets/js/wiz-quiz-mce.js';
    return $plugin_array;
}

/**
 * Add button to TinyMCE toolbar.
 */
function wiz_quiz_add_mce_button_to_toolbar($buttons)
{
    $buttons[] = 'wiz_quiz_gap'; // Must match JS plugin button name.
    return $buttons;
}
