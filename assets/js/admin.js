jQuery(document).ready(function ($) {
    console.log('init');

    // Toast Notification Function
    function showToastPlugin(heading, message, icon = 'success') {
        $.toast({
            heading: heading,
            text: message,
            showHideTransition: 'slide',
            icon: icon,
            position: 'bottom-right',
            hideAfter: 5000,
            stack: 5,
            loaderBg: '#002664'
        });
    }

    // 1. View Result Click & Redirect
    // Action is now a real <a href> so the browser handles the navigation itself
    // (that is what makes right click > open in new tab work). Only fall back to
    // a scripted redirect for any legacy markup that is still not a link.
    $('.view_result').on('click', function () {
        if (this.tagName === 'A' && $(this).attr('href')) {
            return;
        }
        var quizId = $(this).data('quiz_id');
        window.location.href = window.location.href + '&quiz_id=' + quizId;
    });

    // NOTE: Agar yeh Edit ke liye tha, toh button ki class '.edit_result' karke isko use karein
    $('.edit_result').on('click', function () {
        var quizId = $(this).data('edit_result');
        console.log("Edit Quiz ID:", quizId);
    });

    // 2. Delete Result AJAX
    $('.del_result').on('click', function (e) {
        e.preventDefault();
        var result = confirm("Are you sure you want to delete this result?");
        if (result) {
            var $this = $(this); // Fixed: added 'var' to prevent global leak
            $this.text('Deleting...');
            var quizId = $this.data('quiz_id');
            
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, 
                data: {
                    action: 'delete_quiz_admin_area', 
                    quiz_id: quizId 
                },
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $this.text('Deleted');
                        $this.parent().parent().parent().hide(500);
                        showToastPlugin('Deleted', 'Quiz Deleted Successfully', 'success'); // Fixed: changed icon to success
                    } else {
                        $this.text('Delete');
                        showToastPlugin('Error', 'Something went wrong', 'error'); // Fixed: changed icon to error
                    }
                },
                error: function (xhr, textStatus, errorThrown) {
                    console.error('Error:', errorThrown);
                }
            });
        } else {
            console.log('Cancelled');
        }
    });

    // 3. Update Writing Result AJAX
    $(".btn-update_result").on("click", function () {
        var score = $("#score").val();
        var quiz_id = $(this).data('quiz_id');
        var question_id = $(this).data('que');
        var updated_answer = quill.root.innerHTML; // Make sure 'quill' variable is globally available
        var comment = $("#comment").val();
        
        var $btn = $(this);
        $btn.text("Updating...");

        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_wittings_result',
                score: score,
                quiz_id: quiz_id,
                question_id: question_id,
                updated_answer: updated_answer,
                comment: comment
            },
            success: function (response) {
                if (response.data == "success") {
                    $btn.text("Updated");
                    showToastPlugin("Success", "Everything Updated Successfully", "success");
                    setTimeout(function () {
                        $btn.text("Update");
                    }, 2000);
                }
            }
        });
    });

    // 4. Update MCQ Answer AJAX
    $(".update_mcq_answer").on("click", function () {
        var quiz_id = $(this).data('quiz_id');
        var question_id = $(this).data('que');
        var updated_answer = $('input[name="q' + question_id + '-ans"]:checked').val();
        
        var $btn = $(this);
        $btn.text("Updating...");

        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_mcq_result',
                quiz_id: quiz_id,
                question_id: question_id,
                updated_answer: updated_answer
            },
            success: function (response) {
                if (response.data == "success") {
                    $btn.text("Updated");
                    showToastPlugin("Success", "Updated Successfully", "success");
                    setTimeout(function () {
                        $btn.text("Update");
                    }, 2000);
                }
            }
        });
    });

    // 5. Update Multiple Answer AJAX
    $(".update_multiple_answer").on("click", function () {
        var quiz_id = $(this).data('quiz_id');
        var question_id = $(this).data('que');
        var parentofmltpls = $(this).parent().parent().parent();
        const answers = [];
        
        var select_answers = parentofmltpls.find('select');
        select_answers.each(function () {
            var dropdownid = $(this).data('index');
            var selected = $(this).val();
            answers.push({
                'dropdown_id': dropdownid,
                'answer': selected
            });
        });

        var $btn = $(this);
        $btn.text("Updating...");

        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_multiple_result',
                quiz_id: quiz_id,
                question_id: question_id,
                updated_answer: answers
            },
            success: function (response) {
                if (response.data == "success") {
                    $btn.text("Updated");
                    showToastPlugin("Success", "Updated Successfully", "success");
                    setTimeout(function () {
                        $btn.text("Update");
                    }, 2000);
                }
            }
        });
    });

    // 6. Update Drag Answer AJAX
    $(".update_drag_answer").on("click", function () {
        var quiz_id = $(this).data('quiz_id');
        var question_id = $(this).data('que');
        var parentofmltpls = $(this).parent().parent().parent();
        const results = [];
        
        var dropAnswerboxes = parentofmltpls.find('.answer-box');
        dropAnswerboxes.each(function () {
            const boxId = $(this).data("que-id");
            const option = $(this).find(".drag_option").text() || "Empty";
            results.push({ boxId, option });
        });

        var $btn = $(this);
        $btn.text("Updating...");

        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_drag_result',
                quiz_id: quiz_id,
                question_id: question_id,
                updated_answer: results
            },
            success: function (response) {
                if (response.data == "success") {
                    $btn.text("Updated");
                    showToastPlugin("Success", "Updated Successfully", "success");
                    setTimeout(function () {
                        $btn.text("Update");
                    }, 2000);
                }
            }
        });
    });

    // 7. Update Cloze (Fill in the blanks) Answer AJAX
    $(".update_cloze_answer").on("click", function () {
        var quiz_id = $(this).data('quiz_id');
        var question_id = $(this).data('que');
        var parentofmltpls = $(this).parent().parent().parent();
        const results = [];
        
        var selectboxes = parentofmltpls.find('select');
        selectboxes.each(function () {
            const gap_id = $(this).data("gap-id");
            const given_ans = $(this).val() || "Empty";
            results.push({ gap_id, given_ans });
        });

        var $btn = $(this);
        $btn.text("Updating...");

        $.ajax({
            url: ajax_object.ajax_url,
            type: 'POST',
            data: {
                action: 'update_cloze_result',
                quiz_id: quiz_id,
                question_id: question_id,
                updated_answer: results
            },
            success: function (response) {
                if (response.data == "success") {
                    $btn.text("Updated");
                    showToastPlugin("Success", "Updated Successfully", "success");
                    setTimeout(function () {
                        $btn.text("Update");
                    }, 2000);
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                console.log('Error:', errorThrown);
            }
        });
    });

    // --- DRAG AND DROP JQUERY UI FUNCTIONS ---
    function makeDraggable($elements) {
        $elements.draggable({
            revert: "invalid",
            stack: ".drag_option",
            cursor: "move",
            containment: "window"
        });
    }

    makeDraggable($(".drag_option"));

    $(".answer-box").droppable({
        accept: ".drag_option",
        drop: function (event, ui) {
            const $box = $(this);
            const $option = $(ui.draggable);

            if ($box.hasClass("filled")) {
                const $existingOption = $box.find(".drag_option").detach();
                $("#options").append($existingOption);
                $existingOption.css({ top: "0px", left: "0px" });
                makeDraggable($existingOption);
            }

            $box.empty().append($option).addClass("filled");
            $option.css({ top: "0px", left: "0px" });
        }
    });

    $("#options").droppable({
        accept: ".drag_option",
        drop: function (event, ui) {
            const $option = $(ui.draggable);
            const $box = $option.closest(".answer-box");

            if ($box.length) {
                $box.removeClass("filled").html('<span class="placeholder">Drop here</span>');
            }

            const $clonedOption = $option.clone().css({ top: "0px", left: "0px" });
            $(this).append($clonedOption);
            $option.remove();

            makeDraggable($clonedOption);
        }
    });

    // 8. Safe DataTables Initialization with Descending Order on Column Index 3 (Date)
    $('.result-table').DataTable({
        "order": [[3, "desc"]],
        "pageLength": 25,
        "lengthMenu": [10, 25, 50, 100]
    });

});