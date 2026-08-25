<?php

/*
 * Test groups.
 *
 * Lets the site owner sort tests into their own headings - Tests, Homework, and
 * anything else they add later - without a developer. The list of groups is a
 * single site-wide option; each term simply remembers which group it belongs to.
 *
 * @package Wiz Quiz
 * @subpackage admin/term-groups.php
 */

defined('ABSPATH') or exit;

define('WIZ_QUIZ_GROUPS_OPTION', 'wiz_quiz_term_groups');
define('WIZ_QUIZ_DEFAULT_GROUP_OPTION', 'wiz_quiz_default_group');
define('WIZ_QUIZ_TERM_GROUP_META', 'wiz_group');

/**
 * The groups, in the order they should appear on the page.
 *
 * Order is purely display order - which group is the default is stored
 * separately, so dragging a group to the top does not silently make it the
 * default.
 */
function wiz_quiz_get_groups()
{
    $groups = get_option(WIZ_QUIZ_GROUPS_OPTION, null);
    $clean  = array();

    if (is_array($groups)) {
        foreach ($groups as $group) {
            if (!is_array($group) || empty($group['id']) || !isset($group['name'])) {
                continue;
            }
            if ($group['name'] === '') {
                continue;
            }
            $clean[] = array('id' => (string) $group['id'], 'name' => (string) $group['name']);
        }
    }

    if (!$clean) {
        $clean = array(array('id' => 'tests', 'name' => 'Tests'));
    }

    return $clean;
}

/**
 * Id of the group that unassigned tests fall into.
 *
 * Chosen explicitly on the settings screen and kept apart from the display
 * order. Falls back to the first group only if the stored choice no longer
 * exists, so there is always exactly one valid default.
 */
function wiz_quiz_default_group_id()
{
    $groups = wiz_quiz_get_groups();
    $ids    = wp_list_pluck($groups, 'id');
    $chosen = (string) get_option(WIZ_QUIZ_DEFAULT_GROUP_OPTION, '');

    if (in_array($chosen, $ids, true)) {
        return $chosen;
    }

    return $groups[0]['id'];
}

/** Display name for a group id, or '' if there is no such group. */
function wiz_quiz_group_name($group_id)
{
    foreach (wiz_quiz_get_groups() as $group) {
        if ($group['id'] === $group_id) {
            return $group['name'];
        }
    }

    return '';
}

/**
 * Which group a test belongs to.
 *
 * Falls back to the default for a test that has never been assigned, and also
 * for one pointing at a group that has since been deleted - so removing a group
 * never strands its tests.
 */
function wiz_quiz_term_group_id($term_id)
{
    $stored = (string) get_term_meta($term_id, WIZ_QUIZ_TERM_GROUP_META, true);
    $ids    = wp_list_pluck(wiz_quiz_get_groups(), 'id');

    return in_array($stored, $ids, true) ? $stored : wiz_quiz_default_group_id();
}

/**
 * Sort a list of terms into groups.
 *
 * Returns the groups in their configured order, each with its terms, and skips
 * groups that have nothing in them. Term order within a group is left exactly as
 * it came in, which is the natural name sort the widget already applies.
 */
function wiz_quiz_group_terms($terms)
{
    $buckets = array();

    foreach ((array) $terms as $term) {
        if (!isset($term->term_id)) {
            continue;
        }
        $buckets[wiz_quiz_term_group_id($term->term_id)][] = $term;
    }

    $grouped = array();

    foreach (wiz_quiz_get_groups() as $group) {
        if (empty($buckets[$group['id']])) {
            continue;
        }
        $grouped[] = array(
            'id'    => $group['id'],
            'name'  => $group['name'],
            'terms' => $buckets[$group['id']],
        );
    }

    return $grouped;
}

/** Make a unique id for a new group, based on its name. */
function wiz_quiz_make_group_id($name, $taken)
{
    $base = sanitize_key(sanitize_title($name));

    if ($base === '') {
        $base = 'group';
    }

    $id = $base;
    $n  = 2;

    while (in_array($id, $taken, true)) {
        $id = $base . '-' . $n;
        $n++;
    }

    return $id;
}

/* -------------------------------------------------------------------------
   Settings screen
   ------------------------------------------------------------------------- */

/** Rendered from admin/settings.php. */
function wiz_quiz_render_group_settings()
{
    $groups     = wiz_quiz_get_groups();
    $default_id = wiz_quiz_default_group_id();
    ?>
    <div class="wiz-groups">
        <h2 class="font-selector-title">Test Groups</h2>
        <p class="wiz-groups__intro">
            These are the headings your tests are listed under. Drag them to change
            the order they appear in. Tick <strong>Default</strong> on the one that
            should hold any test you have not put somewhere else - that is separate
            from the order, so moving a group up or down never changes it.
        </p>

        <div class="wiz-groups__list" id="wiz-groups-list">
            <?php foreach ($groups as $group) { ?>
                <div class="wiz-groups__row" data-id="<?php echo esc_attr($group['id']); ?>">
                    <span class="wiz-groups__handle" title="Drag to reorder">&#8942;&#8942;</span>
                    <input type="text" class="wiz-groups__name" value="<?php echo esc_attr($group['name']); ?>"
                        maxlength="60" aria-label="Group name" />
                    <label class="wiz-groups__default">
                        <input type="radio" name="wiz_default_group" value="<?php echo esc_attr($group['id']); ?>"
                            <?php checked($group['id'], $default_id); ?> />
                        Default
                    </label>
                    <button type="button" class="button-link wiz-groups__remove">Remove</button>
                </div>
            <?php } ?>
        </div>

        <p class="wiz-groups__actions">
            <button type="button" class="button" id="wiz-groups-add">Add group</button>
            <button type="button" class="button button-primary" id="wiz-groups-save">Save groups</button>
            <span class="wiz-groups__status" aria-live="polite"></span>
        </p>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
   Group column on the term list tables
   ------------------------------------------------------------------------- */

function wiz_quiz_group_column($columns)
{
    $new = array();

    foreach ($columns as $key => $label) {
        $new[$key] = $label;

        /* Straight after the two date columns, so the list reads
           Name | Publish Date | Result Open Date | Group | Slug | Count. */
        if ($key === 'wiz_result_open_time') {
            $new['wiz_group'] = 'Group';
        }
    }

    if (!isset($new['wiz_group'])) {
        $new['wiz_group'] = 'Group';
    }

    return $new;
}

function wiz_quiz_group_column_content($content, $column_name, $term_id)
{
    if ($column_name !== 'wiz_group') {
        return $content;
    }

    $current = wiz_quiz_term_group_id($term_id);

    if (!current_user_can(wiz_quiz_term_date_capability())) {
        return esc_html(wiz_quiz_group_name($current));
    }

    $out = '<span class="wiz-term-group-field">';
    $out .= '<select class="wiz-term-group" data-term="' . (int) $term_id . '">';

    foreach (wiz_quiz_get_groups() as $group) {
        $out .= sprintf(
            '<option value="%s"%s>%s</option>',
            esc_attr($group['id']),
            selected($group['id'], $current, false),
            esc_html($group['name'])
        );
    }

    $out .= '</select>';
    $out .= '<span class="wiz-term-date-status" aria-live="polite"></span>';
    $out .= '</span>';

    return $out;
}

foreach (wiz_quiz_date_taxonomies() as $wiz_quiz_group_tax) {
    add_filter("manage_edit-{$wiz_quiz_group_tax}_columns", 'wiz_quiz_group_column');
    add_filter("manage_{$wiz_quiz_group_tax}_custom_column", 'wiz_quiz_group_column_content', 10, 3);
}
unset($wiz_quiz_group_tax);

/* -------------------------------------------------------------------------
   Saving
   ------------------------------------------------------------------------- */

/** Save the whole group list at once, keeping the order it was sent in. */
function wiz_quiz_save_groups()
{
    check_ajax_referer('wiz_quiz_groups', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Not allowed'), 403);
    }

    $raw = isset($_POST['groups']) ? wp_unslash($_POST['groups']) : array();

    if (!is_array($raw)) {
        wp_send_json_error(array('message' => 'Nothing to save'), 400);
    }

    $existing = wp_list_pluck(wiz_quiz_get_groups(), 'id');
    $groups   = array();
    $taken    = array();

    foreach ($raw as $item) {
        $name = isset($item['name']) ? sanitize_text_field($item['name']) : '';

        if ($name === '') {
            continue; // a blank row is a row the user meant to drop
        }

        $id = isset($item['id']) ? sanitize_key($item['id']) : '';

        if ($id === '' || !in_array($id, $existing, true) || in_array($id, $taken, true)) {
            $id = wiz_quiz_make_group_id($name, array_merge($existing, $taken));
        }

        $taken[]  = $id;
        $groups[] = array('id' => $id, 'name' => $name);
    }

    if (!$groups) {
        wp_send_json_error(array('message' => 'Keep at least one group'), 400);
    }

    update_option(WIZ_QUIZ_GROUPS_OPTION, $groups);

    /* The default is a separate choice from the order. If the group that was
       default has just been removed, hand it to the first one so there is always
       exactly one valid default. */
    $ids   = wp_list_pluck($groups, 'id');
    $index = isset($_POST['default_index']) ? (int) $_POST['default_index'] : 0;

    /* Sent as a position rather than an id, because a group being created in this
       same save does not have an id until the server makes one. */
    $default = isset($ids[$index]) ? $ids[$index] : $ids[0];

    update_option(WIZ_QUIZ_DEFAULT_GROUP_OPTION, $default);

    wp_send_json_success(array('groups' => $groups, 'default' => $default));
}
add_action('wp_ajax_wiz_quiz_save_groups', 'wiz_quiz_save_groups');

/** Put one test into a group. */
function wiz_quiz_save_term_group()
{
    check_ajax_referer('wiz_quiz_save_term_date', 'nonce');

    if (!current_user_can(wiz_quiz_term_date_capability())) {
        wp_send_json_error(array('message' => 'Not allowed'), 403);
    }

    $term_id  = isset($_POST['term_id']) ? absint($_POST['term_id']) : 0;
    $group_id = isset($_POST['group_id']) ? sanitize_key(wp_unslash($_POST['group_id'])) : '';

    $term = get_term($term_id);

    if (!$term || is_wp_error($term) || !in_array($term->taxonomy, wiz_quiz_date_taxonomies(), true)) {
        wp_send_json_error(array('message' => 'Unknown test'), 400);
    }

    if (!in_array($group_id, wp_list_pluck(wiz_quiz_get_groups(), 'id'), true)) {
        wp_send_json_error(array('message' => 'Unknown group'), 400);
    }

    update_term_meta($term_id, WIZ_QUIZ_TERM_GROUP_META, $group_id);

    wp_send_json_success(array('group_id' => $group_id, 'name' => wiz_quiz_group_name($group_id)));
}
add_action('wp_ajax_wiz_quiz_save_term_group', 'wiz_quiz_save_term_group');

/* -------------------------------------------------------------------------
   Settings screen assets
   ------------------------------------------------------------------------- */

function wiz_quiz_group_settings_assets($hook)
{
    /* Matching on the page query arg rather than the generated hook suffix,
       which depends on the parent menu title. */
    if (!isset($_GET['page']) || $_GET['page'] !== 'wiz-quiz-settings') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    wp_register_script('wiz-quiz-groups', false, array('jquery', 'jquery-ui-sortable'), '1.0.0', true);
    wp_enqueue_script('wiz-quiz-groups');

    wp_localize_script('wiz-quiz-groups', 'wizGroups', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('wiz_quiz_groups'),
    ));

    wp_add_inline_script('wiz-quiz-groups', wiz_quiz_group_settings_script());
    wp_add_inline_style('common', wiz_quiz_group_settings_style());
}
add_action('admin_enqueue_scripts', 'wiz_quiz_group_settings_assets');

function wiz_quiz_group_settings_style()
{
    return '
    .wiz-groups { margin-top: 40px; }
    .wiz-groups__intro { max-width: 46em; color: #50575e; }
    .wiz-groups__list { max-width: 32em; margin: 16px 0; }
    .wiz-groups__row { display: flex; align-items: center; gap: 10px; padding: 8px 10px; margin-bottom: 8px;
        background: #fff; border: 1px solid #dcdcde; border-radius: 4px; }
    .wiz-groups__row.is-dragging { opacity: .7; }
    .wiz-groups__handle { cursor: grab; color: #a7aaad; letter-spacing: -3px; user-select: none; }
    .wiz-groups__name { flex: 1 1 auto; }
    .wiz-groups__default { display: inline-flex; align-items: center; gap: 5px; white-space: nowrap;
        font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #50575e; }
    .wiz-groups__default input { margin: 0; }
    .wiz-groups__remove { color: #b32d2e !important; }
    .wiz-groups__status { margin-left: 10px; font-size: 13px; }
    .wiz-groups__status.is-saved { color: #46804a; }
    .wiz-groups__status.is-error { color: #dc3232; }
    ';
}

function wiz_quiz_group_settings_script()
{
    return <<<'JS'
jQuery(function ($) {
    var $list = $('#wiz-groups-list');

    if (!$list.length) {
        return;
    }

    function rowHtml(id, name, isDefault) {
        return '<div class="wiz-groups__row" data-id="' + (id || '') + '">' +
            '<span class="wiz-groups__handle" title="Drag to reorder">&#8942;&#8942;</span>' +
            '<input type="text" class="wiz-groups__name" maxlength="60" placeholder="Group name" aria-label="Group name" />' +
            '<label class="wiz-groups__default"><input type="radio" name="wiz_default_group"' +
            (isDefault ? ' checked' : '') + ' /> Default</label>' +
            '<button type="button" class="button-link wiz-groups__remove">Remove</button>' +
            '</div>';
    }

    /* There must always be exactly one default. Order is deliberately not involved:
       dragging a group around never changes which one it is. */
    function ensureDefault() {
        if (!$list.find('input[name="wiz_default_group"]:checked').length) {
            $list.find('input[name="wiz_default_group"]').first().prop('checked', true);
        }
    }

    if ($.fn.sortable) {
        $list.sortable({
            handle: '.wiz-groups__handle',
            axis: 'y',
            start: function (e, ui) { ui.item.addClass('is-dragging'); },
            stop: function (e, ui) { ui.item.removeClass('is-dragging'); }
        });
    }

    $('#wiz-groups-add').on('click', function () {
        $list.append(rowHtml('', '', false));
        ensureDefault();
        $list.find('.wiz-groups__name').last().trigger('focus');
    });

    $list.on('click', '.wiz-groups__remove', function () {
        var $row = $(this).closest('.wiz-groups__row');
        var name = $row.find('.wiz-groups__name').val();

        if ($list.find('.wiz-groups__row').length < 2) {
            window.alert('Keep at least one group.');
            return;
        }
        if (!window.confirm('Remove "' + name + '"? Any test in it moves to the default group.')) {
            return;
        }

        $row.remove();
        ensureDefault();
    });

    $('#wiz-groups-save').on('click', function () {
        var $btn = $(this);
        var $status = $('.wiz-groups__status');
        var groups = [];
        var defaultIndex = 0;
        var blank = false;

        $list.find('.wiz-groups__row').each(function () {
            var $row = $(this);
            var name = $.trim($row.find('.wiz-groups__name').val());

            if (!name) { blank = true; return; }

            if ($row.find('input[name="wiz_default_group"]').prop('checked')) {
                defaultIndex = groups.length;   // position among the rows actually sent
            }
            groups.push({ id: $row.attr('data-id') || '', name: name });
        });

        if (blank) {
            $status.text('Give every group a name, or remove the empty one').attr('class', 'wiz-groups__status is-error');
            return;
        }
        if (!groups.length) {
            $status.text('Keep at least one group').attr('class', 'wiz-groups__status is-error');
            return;
        }

        $btn.prop('disabled', true);
        $status.text('Saving...').attr('class', 'wiz-groups__status');

        $.post(wizGroups.ajax_url, {
            action: 'wiz_quiz_save_groups',
            nonce: wizGroups.nonce,
            groups: groups,
            default_index: defaultIndex
        }).done(function (response) {
            if (response && response.success) {
                // Redraw so groups created just now pick up the id the server gave them.
                $list.empty();
                $.each(response.data.groups, function (i, g) {
                    $list.append(rowHtml(g.id, g.name, g.id === response.data.default));
                    $list.find('.wiz-groups__name').last().val(g.name);
                });
                ensureDefault();
                $status.text('Saved').attr('class', 'wiz-groups__status is-saved');
            } else {
                var m = (response && response.data && response.data.message) ? response.data.message : 'Could not save';
                $status.text(m).attr('class', 'wiz-groups__status is-error');
            }
        }).fail(function () {
            $status.text('Could not save').attr('class', 'wiz-groups__status is-error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    ensureDefault();
});
JS;
}
