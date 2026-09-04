<?php

/* 
Template Name: Admin Result Sheet Page
plugin name: Wiz Quiz
Package: Wiz Quiz
Version: 1.0
subpackage: admin/result-sheet.php
*/
?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.5/css/dataTables.dataTables.min.css">
<style>
    .wiz_container {
        width: 100%;
        max-width: 1200px;
        margin: 20px auto 0 auto;

    }

    .wiz_header {
        text-align: center;
        margin-bottom: 20px;
    }

    .wiz_sub_header {
        text-align: center;
        margin-bottom: 20px;
    }

    .filter-bar {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .selcte_post_type {
        width: 45%;
    }

    .seletec_test {
        width: 45%;
    }

    .result_sheet .result {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 5px;
    }

    .result_sheet .result h3 {
        margin-bottom: 10px;
    }

    .result_sheet .result p {
        margin-bottom: 10px;
    }

    .get_result {
        display: inline-block;
    }

    .get_result button {
        background: #0073aa;
        color: #fff;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .get_csv {
        display: inline-block;
    }

    .get_csv button {
        margin-top: 40px;
        background: #0073aa;
        color: #fff;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    /* Style for table border 1px solid black */
    table {
        border-collapse: collapse;
        width: 100%;
    }

    table tr {
        border: 1px solid black;
    }

    table th,
    table td {
        border: 1px solid black;
        padding: 8px;
        text-align: left;
    }

    select#dt-length-0 {
        width: 62px;
        margin-right: 17px;
    }
</style>

<div class="wiz_container header_container">
    <div class="wiz_header">
        <h1>Result Sheet</h1>
    </div>
    <div class="wiz_sub_header">
        <p>View and manage all the results of the quiz</p>
    </div>
</div>
<div class="wiz_container">
    <?php

    $action = isset($_GET['action']) ? $_GET['action'] : '';
    if ($action != 'result_view') {


        ?>
        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="selcte_post_type">
                <select name="post_type" id="post_type">
                    <option value="all">All</option>
                    <option value="writtings-practice">Writing</option>
                    <option value="reading-practice">Reading</option>
                    <option value="thinking-skll-practice">Thinking Skill</option>
                    <option value="mathenatical-practice">Mathematical Resoaning</option>
                </select>
            </div>
            <div class="seletec_test">
                <select name="test-name" id="test-name">
                    <!-- Option will get dynamicly -->
                </select>
            </div>
        </div>

        <!-- Get Result button -->
        <div class="get_result">
            <button>Get Result</button>
        </div>

    <?php } else { ?>
        <div class="result_sheet">
            <?php

            $quiz_type = $_GET['quiz_type'];
            $term_id = $_GET['quiz_id'];
            $term = get_term($term_id);

            global $wpdb;
            if ($quiz_type !== 'writtings-practice') {
                $table_name = $wpdb->prefix . "wiz_results";


                if ($quiz_type == 'all') {
                    $args = array(
                        'post_type' => array('mathematical-reasoni', 'reading', 'thinking-skill', 'writing'),
                        'orderby' => 'date', // Sort by date
                        'order' => 'ASC',  // Oldest posts first
                        'posts_per_page' => -1, // Get all posts, adjust the number if you want pagination
                    );
                    $results = $wpdb->get_results("SELECT * FROM $table_name");
                } else {
                    $args = array(
                        'post_type' => array('mathematical-reasoni', 'reading', 'thinking-skill', 'writing'), // Include the post types
                        'tax_query' => array(
                            array(
                                'taxonomy' => $quiz_type, // Use the current taxonomy of the term
                                'field' => 'term_id', // You can also use 'slug' or 'name'
                                'terms' => $term_id,
                            ),
                        ),
                        'meta_key' => 'the_question_number',
                        'orderby' => 'meta_value_num', // Sort by date
                        'order' => 'ASC',  // Oldest posts first
                        'posts_per_page' => -1, // Get all posts, adjust the number if you want pagination
                    );
                    $results = $wpdb->get_results("SELECT * FROM $table_name WHERE quiz_type_id = '$term_id'");
                }

                $results = array_filter($results, function ($result) {
                    return $result->result !== '';
                });
                $posts = get_posts($args);
                if ($results) {
                    ?>
                    <table id="result-sheet-table" class="display" style="width:100%">
                        <tr>
                            <td></td>
                            <?php
                            // Create totals array for each user column
                            $user_totals = [];

                            foreach ($results as $index => $result) {
                                echo '<td>' . $result->user_name . '</td>';
                                $user_totals[$index] = 0;
                            }
                            ?>
                            <td>Category</td>
                            <td>Question Category</td>
                            <td>Total Correct</td>
                        </tr>

                        <?php
                        foreach ($posts as $post) {
                            $post_id = $post->ID;
                            $total_correct = 0;
                            $question_category = get_post_meta($post_id, 'question_type', true);

                            if (!$question_category) {
                                $question_category = 'Normal';
                            }

                            // The "Question Category" taxonomy the client added to classify
                            // questions for reporting. A question can sit in more than one,
                            // so join them. Empty when the question has not been tagged yet.
                            $question_taxonomy_names = '';
                            $question_taxonomy_terms = get_the_terms($post_id, 'question-category');

                            if ($question_taxonomy_terms && !is_wp_error($question_taxonomy_terms)) {
                                $question_taxonomy_names = implode(', ', wp_list_pluck($question_taxonomy_terms, 'name'));
                            }

                            echo '<tr>';
                            echo '<td>' . $post->post_title . '</td>';

                            foreach ($results as $index => $result) {
                                $result_array = json_decode($result->result, true);
                                $found = false;
                                $gain_point_for_this_user = 0;

                                if (!empty($result_array) && is_array($result_array)) {
                                    foreach ($result_array as $single_result) {
                                        if ($single_result['question_id'] == $post_id) {
                                            error_log(print_r($single_result, true));

                                            $correct = $single_result['correct'];
                                            $gain_point_for_this_user = isset($single_result['gain_point']) ? (int) $single_result['gain_point'] : 0;

                                            $total_correct += $gain_point_for_this_user;
                                            $user_totals[$index] += $gain_point_for_this_user;

                                            if ($correct == 'correct') {
                                                echo '<td><span style="color:green">' . $gain_point_for_this_user . '</span></td>';
                                            } else {
                                                echo '<td><span style="color:red">' . $gain_point_for_this_user . '</span></td>';
                                            }

                                            $found = true;
                                            break;
                                        }
                                    }
                                }

                                if (!$found) {
                                    echo '<td><span style="color:red">0</span></td>';
                                }
                            }

                            echo '<td>' . $question_category . '</td>';
                            echo '<td>' . esc_html($question_taxonomy_names) . '</td>';
                            echo '<td>' . $total_correct . '</td>';
                            echo '</tr>';
                        }

                        /* Each student is a column here, so their attempt date belongs in a
                           row of its own rather than a column. It sits directly above the
                           totals, in the same order the student columns were written. */
                        echo '<tr>';
                        echo '<td>Date of attempt</td>';

                        foreach ($results as $result) {
                            $attempt_date = date_create($result->date);
                            echo '<td>' . esc_html($attempt_date ? $attempt_date->format('d/m/Y') : $result->date) . '</td>';
                        }

                        echo '<td></td>'; // Category
                        echo '<td></td>'; // Question Category
                        echo '<td></td>'; // Total Correct
                        echo '</tr>';

                        // Final total row
                        echo '<tr style="font-weight:bold;">';
                        echo '<td>TOTAL</td>';

                        $grand_total = 0;
                        foreach ($user_totals as $total) {
                            echo '<td>' . $total . '</td>';
                            $grand_total += $total;
                        }

                        echo '<td></td>'; // Category column blank
                        echo '<td></td>'; // Question Category column blank
                        echo '<td>' . $grand_total . '</td>';
                        echo '</tr>';
                        ?>
                    </table>

                    <div class="get_csv">
                        <button>Export CSV</button>
                    </div>

                    <?php
                } else {
                    echo '<h3>No Results Found</h3>';
                }
            } else {
                global $wpdb;
                $table_name = $wpdb->prefix . "wiz_writting_results";
                $term = get_term($term_id);

                echo '<h2>Result Sheet for: ' . esc_html($term->name) . '</h2>';

                $args = array(
                    'post_type' => 'writing',
                    'orderby' => 'date',
                    'order' => 'ASC',
                    'posts_per_page' => -1,
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'writtings-practice',
                            'field' => 'term_id',
                            'terms' => array((int) $term_id),
                        ),
                    ),
                );

                $results = $wpdb->get_results("SELECT * FROM {$table_name} WHERE quiz_type_id = '$term_id'");
                $results = array_filter($results, function ($result) {
                    return !empty($result->result);
                });

                $posts = get_posts($args);

                if ($results && $posts) {

                    $allowed_post_ids = wp_list_pluck($posts, 'ID');

                    // Keep only best result per student
                    $best_rows = array();

                    foreach ($results as $result) {
                        $student_name = trim($result->user_name);

                        if ($student_name === '') {
                            continue;
                        }

                        $result_array = json_decode($result->result, true);

                        if (empty($result_array) || !is_array($result_array)) {
                            continue;
                        }

                        foreach ($result_array as $single_result) {
                            if (empty($single_result['question_id'])) {
                                continue;
                            }

                            $post_id = (int) $single_result['question_id'];

                            // Only include posts from selected term
                            if (!in_array($post_id, $allowed_post_ids, true)) {
                                continue;
                            }

                            $max_point = get_post_meta($post_id, 'max_point', true);
                            $max_point = $max_point ? (float) $max_point : 50;

                            $gain_point = isset($single_result['gain_point']) ? (float) $single_result['gain_point'] : 0;
                            $percentage = ($max_point > 0) ? (($gain_point / $max_point) * 100) : 0;

                            // If student not exists yet, save it
                            if (!isset($best_rows[$student_name])) {
                                $best_rows[$student_name] = array(
                                    'student' => $student_name,
                                    'date' => $result->date,
                                    'mark' => $gain_point,
                                    'percent' => $percentage,
                                    'report_result' => $percentage,
                                    'post_id' => $post_id,
                                );
                            } else {
                                // Replace only if current result is better
                                if ($percentage > $best_rows[$student_name]['percent']) {
                                    $best_rows[$student_name] = array(
                                        'student' => $student_name,
                                        'date' => $result->date,
                                        'mark' => $gain_point,
                                        'percent' => $percentage,
                                        'report_result' => $percentage,
                                        'post_id' => $post_id,
                                    );
                                }
                            }
                        }
                    }

                    if (!empty($best_rows)) {

                        // // Optional: sort by student name
                        // uasort($best_rows, function ($a, $b) {
                        //     return strcasecmp($a['student'], $b['student']);
                        // });
                        ?>
                            <table id="result-sheet-table" class="display" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Date of attempt</th>
                                        <th>Mark</th>
                                        <th>Percent</th>
                                        <th>Report result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($best_rows as $row): ?>
                                            <tr>
                                                <td><?php echo esc_html($row['student']); ?></td>

                                                <td><?php
                                                    $attempt_date = isset($row['date']) ? date_create($row['date']) : false;
                                                    echo esc_html($attempt_date ? $attempt_date->format('d/m/Y') : '');
                                                ?></td>

                                                <td><?php echo esc_html(number_format($row['mark'], 0)); ?></td>

                                                <td>
                                                    <span style="color: <?php echo ($row['percent'] >= 50) ? 'green' : 'red'; ?>;">
                                                        <?php echo esc_html(number_format($row['percent'], 0) . '%'); ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span style="color: <?php echo ($row['report_result'] >= 50) ? 'green' : 'red'; ?>;">
                                                        <?php echo esc_html(number_format($row['report_result'], 0) . '%'); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div class="get_csv">
                                <button>Export CSV</button>
                            </div>
                            <?php
                    } else {
                        echo '<h3>No Results Found</h3>';
                    }

                } else {
                    echo '<h3>No Results Found</h3>';
                }
            }
            ?>
        </div>
    </div>
<?php } ?>
<script src='https://cdn.datatables.net/2.0.5/js/dataTables.min.js'></script>
<!-- PLease use This to Integrate
// let table = new DataTable('#my-boooks-table')
// CSS- https://cdn.datatables.net/2.0.5/css/dataTables.dataTables.min.css
//custom Css
select#dt-length-0 {
width: 62px;
margin-right: 17px;
} -->
<script>
    jQuery(document).ready(function ($) {
        // let table = new DataTable('#result-sheet-table');
        $('#post_type').change(function () {
            var post_type = $(this).val();
            console.log(post_type);
            $.ajax({
                type: 'POST',
                url: '<?php echo admin_url('admin-ajax.php'); ?>', // WordPress AJAX URL provided via wp_localize_script
                data: {
                    action: 'get_practice_test_names', // Action hook to handle the AJAX request in your functions.php
                    post_type: post_type
                },
                dataType: 'json',
                success: function (response) {
                    // Handle success response

                    console.log(response);
                    if (post_type != 'writtings-practice') {
                        var options = '<option value="all">All</option>';
                    }
                    $.each(response.data, function (index, value) {
                        options += '<option data-id="' + value.id + '" value="' + value.tax + '">' + value.name + '</option>';
                    });
                    $('#test-name').html(options);

                },
                error: function (xhr, textStatus, errorThrown) {
                    // Handle error
                    console.error('Error:', errorThrown);
                }
            });
        });

        $('.get_result button').click(function () {
            var post_type = $('#post_type').val();
            var test_name = $('#test-name').val();
            var test_id = $('#test-name option:selected').attr('data-id');
            if (post_type != null) {
                if (test_name != null) {
                    console.log(post_type);
                    console.log(test_name);
                    //reload this urlwith query string
                    window.location.href = '<?php echo admin_url('admin.php?page=wiz-quiz-result-sheet'); ?>&action=result_view&post_type=' + post_type + '&quiz_type=' + test_name + '&quiz_id=' + test_id;
                } else {
                    alert('Please select test name');
                }

            } else {
                alert('Please select post type');
            }
        });

        $('.get_csv button').click(function () {
            // export the table to csv
            var csv = [];
            var rows = document.querySelectorAll("table tr");
            for (var i = 0; i < rows.length; i++) {
                var row = [],
                    cols = rows[i].querySelectorAll("td, th");
                for (var j = 0; j < cols.length; j++) {
                    var cellText = cols[j].innerText;
                    // Escape double quotes and wrap text in double quotes if it contains a comma
                    if (cellText.includes(',')) {
                        cellText = '"' + cellText.replace(/"/g, '""') + '"';
                    }
                    row.push(cellText);
                }
                csv.push(row.join(","));
            }
            // Download CSV file
            downloadCSV(csv.join("\n"), 'result-sheet.csv');
        });

        function downloadCSV(csv, filename) {
            var csvFile;
            var downloadLink;
            // CSV file
            csvFile = new Blob(["\uFEFF" + csv], {
                type: "text/csv;charset=utf-8;"
            });
            // Download link
            downloadLink = document.createElement("a");
            // File name
            downloadLink.download = filename;
            // Create a link to the file
            downloadLink.href = window.URL.createObjectURL(csvFile);
            // Hide download link
            downloadLink.style.display = "none";
            // Add the link to DOM
            document.body.appendChild(downloadLink);
            // Click download link
            downloadLink.click();
        }

    });
</script>