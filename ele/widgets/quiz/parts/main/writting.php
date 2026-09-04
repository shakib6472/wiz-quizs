<?php

/**
 * Template 
 * 
 * @package Wiz Quiz
 * @ All $posts 
 */
$slide = isset($_GET['slide']) ? $_GET['slide'] : false;
?>
<?php
if (!$slide) {
?>


    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <div class="option-container scrollbar">
        <div id="editor"></div>
    </div>

<?php
} else {
    $tax = $term->taxonomy;
    $results = wiz_quiz_get_own_attempt_results($quiz_id, $tax);

    /* An attempt that was never marked, or one with nothing saved, must still
       render rather than throw undefined index warnings across the page. */
    $answer = isset($results[0]) ? $results[0] : array();

    /* Unslashed on the way out for the same reason as the two fields below: every
       answer saved before wp_unslash was added to the save side is stored with
       WordPress's POST slashes still in it, so a student who typed "newspaper"
       reads back \"newspaper\". Without this the panels disagree - the teacher's
       version rendered clean while the student's own words did not. */
    $given_answer    = isset($answer['answer_given']) ? stripslashes($answer['answer_given']) : '';
    $updated_answer  = isset($answer['updated_answer']) ? stripslashes($answer['updated_answer']) : '';
    /* The comment is plain text the teacher typed, so its line breaks have to be
       turned into markup or the whole thing collapses into one paragraph. It is
       also unslashed on the way out, so comments saved before wp_unslash was added
       to the save side stop showing their backslashes. */
    $answer_comment  = isset($answer['comment'])
        ? nl2br(esc_html(stripslashes($answer['comment'])))
        : '';
    $answer_gain     = isset($answer['gain_point']) ? $answer['gain_point'] : 0;
    $answer_total    = isset($answer['total_point']) ? $answer['total_point'] : 0;
?>
    <div class="option-container scrollbar desable">
        <h4 id="feedback_answer_u">Your Answer</h4>
        <div id="youranswer"><?php echo $given_answer; ?></div>
        <hr class="divider">
        <h4 id="feedback_answer_h">Feedback on Your Answer</h4>
        <div id="feedback_answer"><?php echo $updated_answer; ?></div>
        <hr class="divider">
        <div class="points">
            <div class="comments">
                <h4>Comment</h4>
                <hr class="divider">
                <div class="comment"> <?php echo $answer_comment; ?></div>
            </div>
            <div class="point">
                <h4 style="font-size:16px">Your Point</h4>
                <hr class="divider">
                <h3 class="point"><?php echo $answer_gain . '/' . $answer_total; ?></h3>

            </div>
        </div>

        <?php //include answer explanatoion file
        include WIZ_QUIZ_PLUGIN_DIR . 'ele/widgets/quiz/parts/main/explaination.php';
        ?>

    </div>
<?php
}
?>
<style>
    .ql-editor .ql-size-small { font-size: 12px !important; }
    .ql-editor .ql-size-normal { font-size: 14px !important; }
    .ql-editor .ql-size-large { font-size: 18px !important; }
    .ql-editor .ql-size-huge { font-size: 24px !important; }
</style>
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
    var Size = Quill.import('attributors/style/size');
    Size.whitelist = ['14px', '16px', '18px'];
    Quill.register(Size, true);


    var quill = new Quill("#editor", {
    theme: "snow",
    modules: {
        toolbar: [
            [
                { header: "1" },
                { header: "2" },
                { font: [] },
                { size: ["small", "normal", "large", "huge"] },  // Ensure this is inside the toolbar module
            ],
            [{ list: "ordered" }, { list: "bullet" }],
            ["bold", "italic", "underline", "strike"],
            [{ align: [] }],
            ["link"],
            ["blockquote", "code-block"],
            [{ script: "sub" }, { script: "super" }],
            ["clean"],
            [{ color: [] }, { background: [] }],
        ],
    },
    placeholder: "Type your text here...",
    formats: [
        "bold", "italic", "underline", "strike", "list", "header", "link", 
        "blockquote", "code-block", "color", "background", "size"
    ], 
});


    document.head.appendChild(styleSheet);
    // Disable spellcheck to prevent Grammarly interference
    document.getElementById('editor').setAttribute('spellcheck', 'false');
</script>


<?php
