<?php
/* 
 * This is the MCQ part of the reading practice quiz
 * 
 * @package WizIQ Quiz / Admin / Reading
 * @subpackage MCQ
 * @since 1.0
 */
?>
<div class="question">
    <h3><?php echo ($index + 1) . '. ' . $question_title; ?></h3>
</div>
<div class="q-options">

    <?php
    $GLOBALS['wiz_quiz_current_post_id'] = $post_id;
    $cloze_passage = get_post_meta($post_id, 'cloze_passage', true);
    $each_p = substr_count($cloze_passage, 'wiz_gap');
    echo do_shortcode($cloze_passage); 
    unset($GLOBALS['wiz_quiz_current_post_id']);
    ?>

</div>
<div class="savethis">
    <div class="wiz-btn">
        <div class="btn update_cloze_answer" data-quiz_id="<?php echo $_GET['quiz_id']; ?>"
            data-que="<?php echo $post_id; ?>">Update This Answer</div>
    </div>
</div>