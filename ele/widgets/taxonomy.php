<?php
class Elementor_wiz_taxonomy extends \Elementor\Widget_Base
{
    public function get_name()
    {
        return 'wiz_taxonomy';
    }

    public function get_title()
    {
        return esc_html__('Taxonomy Loop', 'wiz-quiz');
    }

    public function get_icon()
    {
        return 'fas fa-sitemap';
    }

    protected function _register_controls()
    {
        $this->start_controls_section(
            'content_section',
            [
                'label' => esc_html__('Content', 'wiz-quiz'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        // Select only the specific taxonomies
        $this->add_control(
            'taxonomy',
            [
                'label' => esc_html__('Select Taxonomy', 'wiz-quiz'),
                'type' => \Elementor\Controls_Manager::SELECT2,
                'options' => [
                    'reading-practice' => esc_html__('Reading Practice', 'wiz-quiz'),
                    'mathenatical-practice' => esc_html__('Mathematical Practice', 'wiz-quiz'),
                    'thinking-skll-practice' => esc_html__('Thinking Skills Practice', 'wiz-quiz'),
                    'writtings-practice' => esc_html__('Writings Practice', 'wiz-quiz'),
                ],
                'default' => 'reading-practice',
            ]
        );

        $this->end_controls_section();
    }

    public function get_categories()
    {
        return ['basic'];
    }

    public function get_keywords()
    {
        return ['taxonomy', 'categories', 'terms'];
    }

    protected function render()
    {
        $settings = $this->get_settings_for_display();
        $taxonomy = isset($settings['taxonomy']) ? $settings['taxonomy'] : 'reading-practice';
        // Get terms of the selected taxonomy
        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'orderby' => 'name',
            'order' => 'ASC',
            'hide_empty' => false,
        ]);
        usort($terms, function($a, $b) {
    return strnatcmp($a->name, $b->name); // Natural order comparison
});

        if (is_user_logged_in() ) {

                $current_user = wp_get_current_user();
                // Display first and last name of the logged-in user
                echo '<h4 class="wel-name">Welcome, ' . esc_html($current_user->user_firstname) . ' ' . esc_html($current_user->user_lastname) . '</h4>';
            

            $this->render_grouped_terms($terms);
        } else {

            ?>
            <div class="wiz-popup">
                <div class="name-popup">
                    <div class="login-link">
                        Already Have an Account? <a href="<?php echo home_url('/login') ?>" class="login-link">Login Here</a>
                    </div>
                    
                </div>

            </div>
            <div class="wiz-tax-hidden">
                <?php $this->render_grouped_terms($terms); ?>
            </div>
            <?php
        }
    }

    /**
     * Print the tests, split under their group headings.
     *
     * The two branches of render() - signed in and signed out - used to carry
     * byte-identical copies of this loop, so a change had to be made twice or the
     * two would drift apart.
     */
    protected function render_grouped_terms($terms)
    {
        if (empty($terms) || is_wp_error($terms)) {
            echo '<p>' . esc_html__('No terms found.', 'wiz-quiz') . '</p>';
            return;
        }

        $groups = function_exists('wiz_quiz_group_terms')
            ? wiz_quiz_group_terms($terms)
            : array(array('id' => 'tests', 'name' => '', 'terms' => $terms));

        foreach ($groups as $group) {
            if ($group['name'] !== '') {
                echo '<h3 class="wiz-tax-group">' . esc_html($group['name']) . '</h3>';
            }

            echo '<div class="wiz-tax-group-items">';
            foreach ($group['terms'] as $term) {
                $this->render_term_card($term);
            }
            echo '</div>';
        }
    }

    /** One test button, with its availability and remaining attempts. */
    protected function render_term_card($term)
    {
        global $wpdb;

        $term_id = $term->term_id;

        $max_attempt = get_term_meta($term_id, 'max_attempt', true);
        if ($max_attempt === '') {
            $max_attempt = 1;
        }

        $user_id = get_current_user_id();

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT result FROM {$wpdb->prefix}wiz_results WHERE user_id = %d AND quiz_type_id = %d",
            $user_id,
            $term_id
        ));
        $writings = $wpdb->get_results($wpdb->prepare(
            "SELECT result FROM {$wpdb->prefix}wiz_writting_results WHERE user_id = %d AND quiz_type_id = %d",
            $user_id,
            $term_id
        ));

        $taken = 0;
        foreach (array_merge($results, $writings) as $row) {
            if ($row->result !== '') {
                $taken++;
            }
        }

        $remaining_attempt = $max_attempt - $taken;
        $remaining_class   = ($remaining_attempt == 0) ? 'no-retry' : 'retry';

        $publish_time = strtotime((string) get_term_meta($term_id, 'publish_time', true));

        if (time() < $publish_time) {
            $available       = 'Available Soon';
            $available_class = 'available-soon';
        } else {
            $available       = 'Available Now';
            $available_class = 'available-now';
        }

        $param = $user_id . rand(1000, 9999) . rand(1000, 9999);
        ?>
        <div class="wiz-btn">
            <a href="<?php echo esc_url(get_term_link($term) . '?quizid=' . $param); ?>">
                <?php echo esc_html($term->name); ?>
            </a>
            <div class="available <?php echo esc_attr($available_class); ?>"><?php echo esc_html($available); ?></div>
            <div class="reamining <?php echo esc_attr($remaining_class); ?>"><?php echo esc_html($remaining_attempt); ?> Retry</div>
        </div>
        <?php
    }

}
