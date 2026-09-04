jQuery(document).ready(function ($) {
    console.log('Connected 3.1.3');
    setInterval(function () {
        $('grammarly-desktop-integration').remove();
        $('[data-grammarly-shadow-root]').remove();
        $('grammarly-extension').remove();

        // Disable Grammarly on all text inputs
        $('textarea, input[type="text"], input[type="search"]').attr('data-grammarly', 'false');
    }, 2000);

    // Desable Right Click
    $(document).on('contextmenu', function (e) {
        showToastPlugin('Sorry', 'Right Click is Disabled');
        e.preventDefault(); // Prevent the default right-click behavior
    });

    // Check if the cookie 'user_gmt_offset' exists
    if (document.cookie.indexOf('user_gmt_offset=') === -1) {
        const offsetMinutes = new Date().getTimezoneOffset();
        const offsetHours = -offsetMinutes / 60;
        const gmtOffset = `GMT${offsetHours >= 0 ? '+' : ''}${offsetHours}`;
        document.cookie = `user_gmt_offset=${encodeURIComponent(gmtOffset)}; path=/;`;

    }
    function showLoader() {
        $('.preloader').css('display', 'flex')
    }
    function hideLoader() {
        setTimeout(() => {
            $('.preloader').css('display', 'none')
        }, 500);
    }

    function wiz_update_counting() {
        $('.pagination-category .answer p').text($('.m-page.answered').length);
        $('.pagination-category .notAns p').text($('.m-page.not-answered').length);
        $('.pagination-category .not-read p').text($('.m-page.not-read').length);
        $('.pagination-category .flagged p').text($('.m-page.flagged').length);
    }

    function updateFlagging(question) {
        var is_flagged = $('.m-page[data-que="' + question + '"]').hasClass('flagged');
        if (is_flagged) {
            $('.btn-flag span').text('De-Flag');
            $('.btn-flag').addClass('deflag');
        } else {
            ;
            $('.btn-flag span').text('Flag');
            $('.btn-flag').removeClass('deflag');
        }
    }

    function wiz_pagination_update(question) {
        $('.m-page[data-que="' + question + '"]').removeClass('not-read');
        $('.m-page[data-que="' + question + '"]').removeClass('not-answered');
        $('.m-page[data-que="' + question + '"]').addClass('answered');
        wiz_update_counting();
        updateFlagging(question)
    }
    function wiz_pagination_update_not_answred(question) {
        var is_answered = $('.m-page[data-que="' + question + '"]').hasClass('answered');
        if (!is_answered) {

            $('.m-page[data-que="' + question + '"]').removeClass('not-read');
            $('.m-page[data-que="' + question + '"]').addClass('not-answered');
            wiz_update_counting();
        }
        updateFlagging(question);
    }

    function showToastPlugin(heading, message) {
        $.toast({
            heading: heading,
            text: message,
            showHideTransition: 'slide',
            icon: 'error',
            position: 'bottom-right',
            hideAfter: 5000,
            stack: 5,
            loaderBg: '#002664'
        });
    }

    /* Set while the test is finishing itself because the clock ran out. The save
       functions below all end by moving the student to the next slide, and on the
       last one that raises the "are you sure" modal - neither of which should
       happen when we are already on our way to the results page. */
    var wizAutoFinishing = false;

    /**
     * Save whatever is on the slide the student is looking at, then go to `url`.
     *
     * The clock has to be able to do this without the student pressing anything.
     * Writing tasks are the reason this matters most: every writing test is a
     * single question, so until this runs there is nothing saved at all and the
     * student's whole piece exists only in the browser.
     */
    window.wizQuizFinishNow = function (url) {
        if (wizAutoFinishing) {
            return;
        }
        wizAutoFinishing = true;

        var left = false;
        var leave = function () {
            if (left) { return; }
            left = true;
            window.location.href = url;
        };

        var $active = $('.slides.active');
        var handlers = {
            'MCQ': wiz_proccess_mcq_question,
            'Writings': wiz_proccess_writting_question,
            'Drag & Drop': wiz_proccess_drag_question,
            'Multiple Drop Down': wiz_proccess_multiple_question,
            'Cloze Passage': wiz_proccess_cloze_passage_question
        };
        var handler = $active.length ? handlers[$active.data('que-type')] : null;

        if (!handler) {
            leave();   // still on the instructions page, or a type we cannot save
            return;
        }

        // Leave as soon as the save has gone through. ajaxStop only fires if a
        // request actually started - a blank answer saves nothing - so the timer
        // below is what guarantees the student is never stranded here.
        $(document).one('ajaxStop', leave);
        setTimeout(leave, 5000);

        try {
            handler($active);
        } catch (e) {
            leave();
        }
    };


    /* Saving an answer must never cost a student their test.
       Each handler used to answer a failed save with
           confirm('Something went wrong. Would you like to start again?')
       and, on OK, send them to the home page - so one dropped request in a forty
       question test ended the whole attempt. That is what students were reporting
       as "the test exits by itself".
       Retry quietly a couple of times first; only if it still will not go through,
       say so plainly and let them carry on with the test. */
    function wizAnswerSaveFailed(nextSlide, maxSlide, isLast) {
        return function () {
            var settings = this;
            var attempt = (settings.wizRetry || 0) + 1;

            if (attempt <= 2) {
                settings.wizRetry = attempt;
                setTimeout(function () { $.ajax(settings); }, attempt * 1200);
                return;
            }

            showToastPlugin('Not saved', 'That answer did not save. Check your connection, then use Prev to go back and answer it again.');
            hideLoader();

            if (isLast) {
                wiz_moving_sliders(nextSlide, maxSlide);
            }
        };
    }

    /* Show the next question straight away instead of after the round trip - that
       wait is what felt like several seconds per question. The last question is the
       exception: the "are you sure you want to finish" modal must not appear until
       the final answer is actually stored. */
    function wizAdvanceEarly(nextSlide, maxSlide) {
        var isLast = nextSlide > maxSlide;

        if (!isLast) {
            wiz_moving_sliders(nextSlide, maxSlide);
        }

        return isLast;
    }

    function wiz_moving_sliders(nextSlide, maxSlide) {
        if (wizAutoFinishing) {
            hideLoader();
            return;
        }
        if (nextSlide > maxSlide) {
            // redirect to Result Page 
            $('.wiz_modal').css('display', 'flex');
            hideLoader();
        } else {
            if (nextSlide == maxSlide) {
                $('.next-quiz').text('Submit');
                $('.next-quiz').addClass('sub-quiz').removeClass('next-quiz');
            }
            // Remove active class from all slides and add it to the next slide
            $('.title-area .instruction').text('Question No. ' + nextSlide + ' of ' + maxSlide);
            hideLoader();
            $('.slides').removeClass('active');
            $('.slides[data-slide="' + nextSlide + '"]').addClass('active');
        }
    }

    function wiz_proccess_mcq_question(isActiveSlide) {
        var radioInput = isActiveSlide.find('input[type="radio"]');
        // Check if the radio input is checked
        let currentSlide = isActiveSlide.data('slide'); // Get the current slide number
        let question_id = isActiveSlide.data('que'); // Get the current slide number
        let nextSlide = currentSlide + 1; // Calculate the next slide number
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number
        var checkedRadio = radioInput.filter(':checked');
        var answer = checkedRadio.val();
        if (checkedRadio.length > 0) {
            wiz_pagination_update(currentSlide);
            wiz_pagination_update_not_answred(nextSlide);
            var wizIsLast = wizAdvanceEarly(nextSlide, maxSlide);
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'wiz_update_result_database_mcq', // Action hook to handle the AJAX request in your functions.php
                    type: 'MCQ',
                    answer: answer,
                    question_id: question_id,
                    wizQuizData: wizQuizData
                },
                dataType: 'json',
                success: function () {
                    if (wizIsLast) {
                        wiz_moving_sliders(nextSlide, maxSlide);
                    }
                },
                error: wizAnswerSaveFailed(nextSlide, maxSlide, wizIsLast)
            });
        } else {
            // wiz_pagination_update_not_answred(currentSlide);
            wiz_pagination_update_not_answred(nextSlide);
            wiz_moving_sliders(nextSlide, maxSlide);
            // showToastPlugin('Error', 'Please Select a Answer First');
            hideLoader();
        }
    }

    function wiz_proccess_writting_question(isActiveSlide) {
        let currentSlide = isActiveSlide.data('slide');
        let question_id = isActiveSlide.data('que');
        let nextSlide = currentSlide + 1;
        let maxSlide = wizQuizData.post_count;
        var answer = quill.root.innerHTML; // Get the text from the Quill editor
        var isBlank = isActiveSlide.find('.ql-editor').hasClass('ql-blank');
        if (isBlank) {
            wiz_pagination_update_not_answred(currentSlide)
            wiz_moving_sliders(nextSlide, maxSlide);
            // showToastPlugin('Blank', 'You Must need to put something in writting');
            hideLoader();
        } else {
            wiz_pagination_update(currentSlide);
            wiz_pagination_update_not_answred(nextSlide)
            var wizIsLast = wizAdvanceEarly(nextSlide, maxSlide);
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'wiz_update_result_database_writting', // Action hook to handle the AJAX request in your functions.php
                    type: 'Writtings',
                    answer: answer,
                    question_id: question_id,
                    wizQuizData: wizQuizData
                },
                dataType: 'json',
                success: function () {
                    if (wizIsLast) {
                        wiz_moving_sliders(nextSlide, maxSlide);
                    }
                },
                error: wizAnswerSaveFailed(nextSlide, maxSlide, wizIsLast)
            });

            hideLoader();
        }
    }

    function wiz_proccess_drag_question(isActiveSlide) {
        let currentSlide = isActiveSlide.data('slide'); // Get the current slide number
        let question_id = isActiveSlide.data('que'); // Get the current slide number
        let nextSlide = currentSlide + 1; // Calculate the next slide number
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number

        const results = [];
        var dropAnswerboxes = isActiveSlide.find('.answer-box');
        dropAnswerboxes.each(function () {
            const boxId = $(this).data("que-id");
            const option = $(this).find(".drag_option").text() || "Empty";
            results.push({ boxId, option });
        });

        if (!results.some(result => result.option === "Empty")) {
            wiz_pagination_update(currentSlide);
            wiz_pagination_update_not_answred(nextSlide)
            var wizIsLast = wizAdvanceEarly(nextSlide, maxSlide);
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'wiz_update_result_database_drag', // Action hook to handle the AJAX request in your functions.php
                    type: 'MCQ',
                    results: results,
                    question_id: question_id,
                    wizQuizData: wizQuizData
                },
                dataType: 'json',
                success: function () {
                    if (wizIsLast) {
                        wiz_moving_sliders(nextSlide, maxSlide);
                    }
                },
                error: wizAnswerSaveFailed(nextSlide, maxSlide, wizIsLast)
            });
        } else {
            //if any option empty, then 
            wiz_moving_sliders(nextSlide, maxSlide);
            wiz_pagination_update_not_answred(currentSlide)
            // showToastPlugin('Error', 'Please drop all answer first');
            hideLoader();
        }
        hideLoader();
    }

    function wiz_proccess_multiple_question(isActiveSlide) {
        let currentSlide = isActiveSlide.data('slide'); // Get the current slide number
        let question_id = isActiveSlide.data('que'); // Get the current slide number
        let nextSlide = currentSlide + 1; // Calculate the next slide number
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number

        const answers = [];
        var select_answers = isActiveSlide.find('select');
        select_answers.each(function (e) {
            var dropdownid = $(this).data('index');
            var selected = $(this).val();
            answers.push(
                {
                    'dropdown_id': dropdownid,
                    'answer': selected
                })
        });
        if (!answers.some(answers => answers.answer === null)) {
            wiz_pagination_update(currentSlide);
            wiz_pagination_update_not_answred(nextSlide)
            var wizIsLast = wizAdvanceEarly(nextSlide, maxSlide);
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'wiz_update_result_database_multiple', // Action hook to handle the AJAX request in your functions.php
                    type: 'Multiple',
                    answers: answers,
                    question_id: question_id,
                    wizQuizData: wizQuizData
                },
                dataType: 'json',
                success: function () {
                    if (wizIsLast) {
                        wiz_moving_sliders(nextSlide, maxSlide);
                    }
                },
                error: wizAnswerSaveFailed(nextSlide, maxSlide, wizIsLast)
            });
        } else {
            wiz_moving_sliders(nextSlide, maxSlide);
            wiz_pagination_update_not_answred(currentSlide)
            // showToastPlugin('Error', 'Please Select all answer first');
            hideLoader();
        }
    }

    function wiz_proccess_cloze_passage_question(isActiveSlide) {
        let currentSlide = isActiveSlide.data('slide'); // Get the current slide number
        let question_id = isActiveSlide.data('que'); // Get the current slide number
        let nextSlide = currentSlide + 1; // Calculate the next slide number
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number

        const results = [];
        var selectboxes = isActiveSlide.find('select');
        selectboxes.each(function () {
            const gap_id = $(this).data("gap-id");
            const given_ans = $(this).val() || "Empty";
            results.push({ gap_id, given_ans });
        });

        /*
        * Value is storing the sequence of answers in the results array
        * Example: [{gapId: 1, given_ans: "1"}, {gapId: 2, given_ans: "2"}, ...]
        */
        console.log(results);

        // if (!results.some(result => result.given_ans === "Empty")) {
            wiz_pagination_update(currentSlide);
            wiz_pagination_update_not_answred(nextSlide)
            var wizIsLast = wizAdvanceEarly(nextSlide, maxSlide);
            $.ajax({
                type: 'POST',
                url: ajax_object.ajax_url, // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'wiz_update_result_database_cloze', // Action hook to handle the AJAX request in your functions.php
                    type: 'MCQ',
                    results: results,
                    question_id: question_id,
                    wizQuizData: wizQuizData
                },
                dataType: 'json',
                success: function () {
                    if (wizIsLast) {
                        wiz_moving_sliders(nextSlide, maxSlide);
                    }
                },
                error: wizAnswerSaveFailed(nextSlide, maxSlide, wizIsLast)
            });
        // } else {
        //     //if any option empty, then 
        //     wiz_moving_sliders(nextSlide, maxSlide);
        //     console.log('Not Answered Fully');
        //     wiz_pagination_update_not_answred(currentSlide)
        //     // showToastPlugin('Error', 'Please drop all answer first');
        //     hideLoader();
        // }
        hideLoader();
    }

    $('.extract-heads .heads').click(function (e) {
        e.preventDefault();
        var extract = $(this).data('extract');
        // Scope to the extract box that was clicked. Doing this globally used to
        // strip .active from every slide's passage while only restoring it on the
        // slides that happen to have a matching data-extract, so any slide without
        // that extract was left with a blank passage area.
        var $extracts = $(this).closest('.extracts');

        $extracts.find('.extract-heads .heads').removeClass('active');
        $(this).addClass('active');

        var $bodys = $extracts.find('.bodys');
        $bodys.removeClass('active');

        var $target = $bodys.filter('[data-extract="' + extract + '"]');
        if (!$target.length) {
            // Nothing matches (bad or missing meta) - fall back to the first
            // passage rather than showing the student an empty panel.
            $target = $bodys.first();
        }
        $target.addClass('active');
    });

    $('.close-icon').click(function (e) {
        e.preventDefault();
        $('.close-icon').fadeOut(500);
        $('.open-icon').fadeIn(500);
        $('.slides .contents .left').animate({ width: '100%' }, 300)
        $('.slides .contents .middle').animate({ width: '0%' }, 300)
        $('.slides .contents .right').animate({ width: '0%' }, 300)
    });

    $('.open-icon').click(function (e) {
        e.preventDefault();
        $('.open-icon').fadeOut(500);
        $('.close-icon').fadeIn(500);
        $('.slides .contents .left').animate({ width: '50%' }, 300)
        $('.slides .contents .middle').animate({ width: '1%' }, 300)
        $('.slides .contents .right').animate({ width: '49%' }, 300)
    });

    $('.btn-flag').click(function (e) {
        e.preventDefault();
        var is_not_flagged = $(this).hasClass('flag-quiz');
        if (is_not_flagged) {
            let isActiveSlide = $('.slides.active');
            if (isActiveSlide.length > 0) {
                let currentSlide = isActiveSlide.data('slide');
                $('.m-page[data-que="' + currentSlide + '"]').addClass('flagged');
            } else {
                $('.m-page[data-que="i"]').addClass('flagged'); // Fixed the selector
                $('.btn-flag').attr('data-que', 1);
            }
            $(this).addClass('deflag');
            $(this).find('span').text('De-Flag');
            $(this).removeClass('flag-quiz');
            wiz_update_counting();
        } else {
            var alreadyflagged = $(this).hasClass('deflag');
            let isActiveSlide = $('.slides.active');
            if (isActiveSlide.length > 0) {
                let currentSlide = isActiveSlide.data('slide');
                $('.m-page[data-que="' + currentSlide + '"]').removeClass('flagged'); // Fixed the selector 
            } else {
                $('.btn-flag').attr('data-que', 1);
                $('.m-page[data-que="i"]').removeClass('flagged'); // Fixed the selector

            }
            if (!alreadyflagged) {
                $(this).addClass('deflag');
                $(this).removeClass('flag-quiz');
                $(this).find('span').text('De-Flag');
            } else {
                $(this).removeClass('deflag');
                $(this).addClass('flag-quiz');
                $(this).find('span').text('Flag');
            }
            wiz_update_counting();
        }

    });

    $('.next-quiz').click(function (e) {
        console.log('Next Quiz Clicked');
        showLoader();
        // Get the active slide
        let isActiveSlide = $('.slides.active');
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number
        var is_flagged = $('.btn-flag').hasClass('deflag');

        if (isActiveSlide.length > 0) {
            $('.information').hide();
            var questionType = isActiveSlide.data('que-type');
            if ('MCQ' === questionType) {
                wiz_proccess_mcq_question(isActiveSlide);
            } else if ('Writings' === questionType) {
                wiz_proccess_writting_question(isActiveSlide);
            } else if ('Drag & Drop' === questionType) {
                wiz_proccess_drag_question(isActiveSlide);
            } else if ('Multiple Drop Down' === questionType) {
                wiz_proccess_multiple_question(isActiveSlide);
            } else if ('Cloze Passage' === questionType) {
                wiz_proccess_cloze_passage_question(isActiveSlide);
            }
            if (is_flagged) {
                $('.m-page[data-que="' + isActiveSlide.data('slide') + '"]').addClass('flagged');
            } else {
                $('.m-page[data-que="' + isActiveSlide.data('slide') + '"]').removeClass('flagged');

            }

        } else {
            $('.title-area .instruction').text('Question No. 1 of ' + maxSlide);
            if (1 == maxSlide) {
                $('.next-quiz').text('Submit');
                $('.next-quiz').addClass('sub-quiz').removeClass('next-quiz');
            }
            $('.information').hide();
            if (is_flagged) {
                $('.m-page[data-que="i"]').addClass('flagged');
            } else {
                $('.m-page[data-que="' + isActiveSlide.data('slide') + '"]').removeClass('flagged');

            }
            // If no active slide is found, set the first slide as active
            $('.slides').removeClass('active');
            $('.slides[data-slide="1"]').addClass('active');
            wiz_pagination_update('i');
            wiz_pagination_update_not_answred(1);
            hideLoader();
        }
    });



    $('.next-quiz-non-update').click(function (e) {
        showLoader();
        // Get the active slide
        let isActiveSlide = $('.slides.active');
        // Check if the radio input is checked
        let currentSlide = isActiveSlide.data('slide'); // Get the current slide number 
        let nextSlide = currentSlide + 1; // Calculate the next slide number
        let maxSlide = wizQuizData.post_count;
        if (isActiveSlide.length > 0) {
            $('.information').hide();
            var questionType = isActiveSlide.data('que-type');
            wiz_moving_sliders(nextSlide, maxSlide);
        } else {
            $('.title-area .instruction').text('Question No. 1 of ' + maxSlide);
            if (1 == maxSlide) {
                $('.next-quiz').text('Submit');
                $('.next-quiz').addClass('sub-quiz').removeClass('next-quiz');
            }
            $('.information').hide();
            $('.slides').removeClass('active');
            // $('.slides[data-slide="1"]').addClass('active');
            // wiz_pagination_update('i');
            // wiz_pagination_update_not_answred(1);
            hideLoader();
        }
    });

    $('.prev-quiz').click(function (e) {
        showLoader();
        // Get the active slide
        let isActiveSlide = $('.slides.active');
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number
        if (isActiveSlide.length > 0) {
            let currentSlide = isActiveSlide.data('slide'); // Get the current slide number
            let prevSlide = currentSlide - 1;
            // Check if the next slide exceeds maxSlide
            if (prevSlide < 1) {
                $('.slides').removeClass('active');
                $('.information').show();
                $('.title-area .instruction').text('Instruction');
            } else {
                $('.information').hide();
                // Remove active class from all slides and add it to the next slide
                $('.slides').removeClass('active');
                $('.slides[data-slide="' + prevSlide + '"]').addClass('active');
                $('.title-area .instruction').text('Question No. ' + prevSlide + ' of ' + maxSlide);
            }
        } else {
            $('.information').show();
            $('.title-area .instruction').text('Instruction');
            // If no active slide is found, set the first slide as active
            $('.slides').removeClass('active');
        }
        hideLoader();


    });

    $('.pagination-page').click(function (e) {
        let top = $('.wiz-container.pagination').css('top');
        if ('0px' == top) {
            $('.wiz-container.pagination').css('top', '-800%');
        } else {
            $('.wiz-container.pagination').css('top', '0%');
        }
    });

    $('.finsishbutton').click(function (e) {
        $('.wiz-container.pagination').css('top', '-800%');
    });
    $(".pagination-category-containar-child").click(function () {
        item = $(this).data('quetions');
        $(".pagination-category-containar-child").removeClass('active');
        $(this).addClass('active');
        $(".m-page").addClass('desable');
        $(".m-page." + item).removeClass('desable');


    });
    // Pagination Page, Question Number click
    $('.m-page').click(function (e) {
        desabled = $(this).hasClass('desable');
        let maxSlide = wizQuizData.post_count; // Define the maximum slide number
        slide = $(this).data('que');
        if (!desabled) {
            if ('i' == slide) {
                $('.title-area .instruction').text('Instructions');
                $('.slides').removeClass('active');
                $('.wiz-container.pagination').css('top', '-800%');
                $('.information').show();
                $('.btn-flag').data('que', 'i');
                updateFlagging(slide)
            } else {
                $('.information').hide();
                $('.title-area .instruction').text('Question No. ' + slide + ' of ' + maxSlide);
                $('.slides').removeClass('active');
                $('.slides[data-slide="' + slide + '"]').addClass('active');
                $('.wiz-container.pagination').css('top', '-800%');
                wiz_pagination_update_not_answred(slide);
            }
        }
    });

    $('.wiz_container .header .zoom i').click(function (e) {
        e.preventDefault();
        $('.wiz_container .header .zoom .zoom-options').toggle();
    });

 


    // Remember every element's original font size ONCE, at page load, while nothing
    // has been scaled yet.
    // This has to happen up front rather than lazily inside the zoom handler:
    // .each() walks parents before children, so if the base were captured during a
    // zoom, an element that has no font-size of its own - <strong>, <span>, <em> -
    // would be measured AFTER its parent had already been enlarged, and that inflated
    // value would be stored as its "original" permanently. That is what left bold and
    // highlighted text at double size once the first zoom had been used.
    // The base lives in an attribute rather than jQuery .data() so that elements
    // cloned at runtime (the drag and drop options) carry their base with them.
    function wiz_capture_zoom_base_sizes() {
        $('.wiz_container main, .wiz_container main *').each(function () {
            var $el = $(this);

            if (typeof $el.attr('data-wiz-base-font') !== 'undefined') {
                return;
            }

            var size = parseFloat($el.css('font-size'));

            if (!isNaN(size) && size) {
                $el.attr('data-wiz-base-font', size);
            }
        });
    }

    wiz_capture_zoom_base_sizes();

 $('.wiz_container .header .zoom .option').click(function (e) {
    e.preventDefault();

    var percent = $(this).data('per');
    var scale = percent / 100;

    $('.wiz_container main, .wiz_container main *').each(function () {
        var $el = $(this);
        var base = parseFloat($el.attr('data-wiz-base-font'));

        // No stored original means the element was created after load. Leaving it
        // alone is the correct thing to do: having no font-size of its own, it
        // simply inherits from its parent, which has already been scaled.
        if (isNaN(base)) {
            return;
        }

        $el.css('font-size', (base * scale) + 'px');
    });

    $('.wiz_container .header .zoom .option').removeClass('active');
    $(this).addClass('active');
    $('.wiz_container .header .zoom .zoom-options').hide();
});



    // Drag & Drop
    $(".drag_option").draggable({
        revert: "invalid",
        stack: ".option",
        cursor: "move",
        containment: "body",
    });


    // Initialize draggable options
    function makeDraggable($elements) {
        $elements.draggable({
            revert: "invalid",
            stack: ".option",
            cursor: "move",
            containment: "body",
        });
    }

    // Initial call to make all drag options draggable
    makeDraggable($(".drag_option"));

    // Make answer boxes droppable
    $(".answer-box").droppable({
        accept: ".drag_option",
        drop: function (event, ui) {
            const $box = $(this);
            const $option = $(ui.draggable);

            // If the box is already filled, move the existing option back to #options
            if ($box.hasClass("filled")) {
                const $existingOption = $box.find(".drag_option").detach();
                $("#options").append($existingOption);
                $existingOption.css({ top: "0px", left: "0px" });
                makeDraggable($existingOption); // Reapply draggable
            }

            // Move the dropped option into the answer box
            $box.empty().append($option).addClass("filled");
            $option.css({ top: "0px", left: "0px" });
        }
    });

    // Make the options pool droppable
    $("#options").droppable({
        accept: ".drag_option",
        drop: function (event, ui) {
            const $option = $(ui.draggable);
            const $box = $option.closest(".answer-box");

            // If it was in an answer box, reset the box
            if ($box.length) {
                $box.removeClass("filled").html('<span class="placeholder">Drop here</span>');
            }

            // Clone the dragged item to avoid losing draggable state
            const $clonedOption = $option.clone().css({ top: "0px", left: "0px" });
            $(this).append($clonedOption);
            $option.remove(); // Remove the original to prevent duplicates

            // Reapply draggable to the cloned item
            makeDraggable($clonedOption);
        }
    });


    $('.set-cockies').click(function (e) {
        e.preventDefault();
        var user_name = $('.name-box input').val();
        if (user_name) {
            document.cookie = "user_name=" + encodeURIComponent(user_name) + "; path=/; max-age=" + 30 * 24 * 60 * 60;
            $('.wiz-popup').fadeOut(500);
            $('.wiz-tax-hidden').fadeIn(500);
        } else {
            alert('Put Your Name Please');
        }
    });
    $('.view_results_on_page').click(function (e) {
        e.preventDefault();

        // Follow the link's own href. It carries the finish token that tells the
        // results page this is a genuine submission and not the student opening
        // their results in another tab while the test is still running. Rebuilding
        // the URL here by hand would drop that token and leave them locked out of
        // their own results.
        var href = $(this).find('a').attr('href');

        window.location = href
            ? href
            : ajax_object.result_url + '?quiz_id=' + wizQuizData.quiz_id + '&term=' + wizQuizData.term_id;
    });

    $('.close_modal').click(function (e) {
        $('.wiz_modal').css('display', 'none');
    });
});





