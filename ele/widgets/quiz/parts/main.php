<?php

/**
 * Template for displaying the 'reading-practice' taxonomy archive page.
 * 
 * @package Wiz Quiz
 * @ All $posts 
 */

$slide = isset($_GET['slide']) ? $_GET['slide'] : false;
if ($slide) {
    $style = 'style="display: none;"';
} else {
    $style = '';
}
?>

<main>
    <div class="information scrollbar" <?php echo $style; ?>>
        <!-- Information Area - Should Came From Practice Description -->
        <?php require_once WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/info.php'; ?>
    </div>

    <!-- Slides -->
    <?php
    // error_lg post for each 
    $post_slide = 0;

    foreach ($posts as $index => $post) {
        $post_slide++;
        $post_id = get_the_ID();
        $post_title = get_the_title($post_id);
        // Get all meta data for the post
        $post_meta = get_post_meta($post_id);
        foreach ($post_meta as $meta_key => $meta_values) {
            // error_log('Meta Key: ' . $meta_key . ' | Meta Value: ' . implode(', ', $meta_values));
        }
        $question_type = get_post_meta($post_id, 'question_type', true);
        $total_extract = get_post_meta($post_id, 'add_extracts', true);
        $total_option = get_post_meta($post_id, 'mcq_options_', true);
        if ($slide == $post_slide) {
            $actiavtion_class_slider = 'active';
        } else {
            $actiavtion_class_slider = '';
        }


        ?>
        <div class="slides slide-<?php echo $post_slide ?> <?php echo $actiavtion_class_slider; ?>"
            data-que-type="<?php echo $question_type; ?>" data-slide="<?php echo $post_slide; ?>"
            data-que="<?php echo $post_id; ?>">
            <?php
            $question_type = get_post_meta($post_id, 'question_type', true);
            if ($question_type != 'Cloze Passage') {
                ?>
                <div class="contents" tabindex="0">

                    
                    <div class="left" tabindex="1">
                        <div class="extracts" tabindex="2">
                            <?php
                            if ($total_extract > 1) {
                                ?>

                                <div class="extract-heads">
                                    <?php
                                    for ($i = 0; $i < $total_extract; $i++) {
                                        $ext_key = 'add_extracts_' . $i . '_extract_name';
                                        $ext_name = get_post_meta($post_id, $ext_key, true);
                                        ?>
                                        <div class="heads<?php echo ($i == 0) ? ' active' : ''; ?>"
                                            data-extract="add_extracts_<?php echo $i; ?>"><?php echo $ext_name; ?></div>
                                        <?php
                                    }

                                    ?>
                                </div>
                                <?php
                            }
                            ?>
                            <div class="extract-bodys scrollbar">
                                <?php
                                for ($i = 0; $i < $total_extract; $i++) {
                                    $extb_key = 'add_extracts_' . $i . '_extract_details';
                                    $extb_name = get_post_meta($post_id, $extb_key, true);
                                    ?>
                                    <div class="bodys<?php echo ($i == 0) ? ' active' : ''; ?>"
                                        data-extract="add_extracts_<?php echo $i; ?>">
                                        <?php echo $extb_name; ?>
                                    </div>
                                    <?php
                                }
                                ?>

                            </div>
                        </div>
                    </div>

                    <div class="middle">
                        <div class="close-icon">
                            <i class="fas fa-caret-right"></i>
                        </div>
                        <div class="open-icon">
                            <i class="fas fa-caret-left"></i>
                        </div>
                    </div>
                    <div class="right">

                        <div class="question">
                            <p><?php echo get_post_meta($post_id, 'question_texts', true); ?></p>
                        </div>
                        <div class="q-options">
                            <?php
                            if ('MCQ' === $question_type) {
                                include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/mcq.php';
                            } else if ('Drag & Drop' === $question_type) {
                                include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/drag.php';
                            } else if ('Multiple Drop Down' === $question_type) {
                                include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/multiple.php';
                            } else if ('Writings' === $question_type) {
                                include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/writting.php';
                            }
                            ?>
                        </div>
                    </div>
                </div>
                <?php
            } else {
                ?>
                <div class="contents scrollbar flex-row" tabindex="0">
                    
                    <div class="question">
                        <p><?php echo get_post_meta($post_id, 'question_texts', true); ?></p>
                    </div>
                    <?php
                    $cloze_passage = get_post_meta($post_id, 'cloze_passage', true);
                    // Wrapped so the passage can be given its own line spacing without
                    // affecting the other question types (see .cloze-passage in style.css).
                    echo '<div class="cloze-passage">' . do_shortcode(wp_kses_post(wpautop($cloze_passage))) . '</div>';

                    ?>
                    <br>
                    <br>
                    <?php 
                    if($slide ){ 
                        include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/explaination.php';
                    }
                    ?>
                </div>
            <?php
            }
            ?>
        </div>

        <?php

    }
    ?>
</main>


<div class="wiz_modal">
    <div class="modal-box">
        <h1>
            Selective High School Placement Test - <?php echo $term_name; ?>
        </h1>

        <h3>Are you sure you want to finish the test?</h3>
        <div class="paragaphs">
            <p>Have you completed all questions?</p>
            <p>Have you reviewed all your answers?</p>
        </div>
        <div class="buttons">
            <div class="wiz-btn close_modal">
                <a href="#">No</a>
            </div>
            <div class="wiz-btn view_results_on_page">
                <a href="<?php echo esc_url(wiz_quiz_finish_url($quiz_id, $term_id)); ?>">Yes</a>
            </div>
        </div>
    </div>
</div>
<!-- Show a modal that, Please submit Your entry, Otherwise it will be failed. -->
<div class="wiz_submission_warning">
    <div class="modal-box">
        <h1>
            Selective High School Placement Test - <?php echo $term_name; ?>
        </h1>

        <h3>Your time is up!</h3>
        <div class="paragaphs">
            <p>You have only 1 min to submit the entries</p>
        </div>

        <!-- Do a count Down -->
        <div class="warning-timer">
            <div class="timer-icon">
                <i class="fas fa-stopwatch"></i>
                <div class="times" id="warning_timer"><?php echo $remaining_time_formatted; ?> </div> Minutes
            </div>
        </div>

        <?php /* The overlay tells the student to submit, so it has to give them a way
                 to do it. Without this the only route was a sliver of the footer left
                 uncovered below the overlay, which is what students were hunting for. */ ?>
        <div class="buttons">
            <div class="wiz-btn finish-now">
                <a href="<?php echo esc_url(wiz_quiz_finish_url($quiz_id, $term_id)); ?>">Submit my test now</a>
            </div>
        </div>
    </div>
</div>

<?php
if (!$slide) {
    ?>
    <script>
        const wizFinishUrl = '<?php echo esc_url_raw(wiz_quiz_finish_url($quiz_id, $term_id)); ?>';

        /* When the clock runs out the answer on screen has to be saved before we
           leave, otherwise it is lost. That matters most on writing tasks: every
           writing test is a single question, so nothing at all is stored until
           this runs. wizQuizFinishNow lives in scripts.js, which owns the save
           routines; if it has not loaded we still leave rather than trap them. */
        function wizFinish() {
            if (typeof window.wizQuizFinishNow === 'function') {
                window.wizQuizFinishNow(wizFinishUrl);
            } else {
                window.location.href = wizFinishUrl;
            }
        }

        document.addEventListener('click', function (e) {
            var link = e.target.closest ? e.target.closest('.finish-now a') : null;
            if (!link) { return; }
            e.preventDefault();
            wizFinish();
        });

        const newtimerElement = document.getElementById('warning_timer');
        let warningtime = <?php echo $remaining_time; ?>;
        const timerIntervals = setInterval(function updateTimers() {
            console.log(warningtime);
            if (warningtime <= 0) {
                clearInterval(timerIntervals);
                wizFinish();
            } else if (warningtime <= 60) {
                document.querySelector('.wiz_submission_warning').style.display = 'flex';
            }
            const minutes = Math.floor(warningtime / 60);
            const seconds = warningtime % 60;
            newtimerElement.innerHTML = `${formatTime(minutes)}:${formatTime(seconds)}`;
            warningtime--;
        }, 1000);
    </script>

    <?php
}
