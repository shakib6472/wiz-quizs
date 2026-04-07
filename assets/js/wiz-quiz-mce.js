/* global tinymce */
(function() {
    tinymce.PluginManager.add('wiz_quiz_gap', function(editor, url) {

        editor.addButton('wiz_quiz_gap', {
            text: 'Wiz Gap',
            icon: false,
            tooltip: 'Insert Wiz Quiz gap dropdown',
            onclick: function() {
                editor.windowManager.open({
                    title: 'Insert Wiz Gap',
                    body: [
                        {
                            type: 'textbox',
                            name: 'options',
                            label: 'Options (comma separated)',
                            value: 'successfully,triumphantly,winningly,gloriously'
                        },
                        {
                            type: 'textbox',
                            name: 'ans',
                            label: 'Correct option index (1,2,3...)',
                            value: '2'
                        },
                        {
                            type: 'textbox',
                            name: 'id',
                            label: 'Gap ID (required, e.g. gap_1)',
                            value: ''
                        }
                    ],
                    onsubmit: function(e) {
                        var options = e.data.options || '';
                        var ans     = e.data.ans || '';
                        var id      = (e.data.id || '').trim();
                        // enforce mandatory answer
                        if (!ans) {
                            alert('Correct option index is required.');
                            return false; // prevent insert
                        }
                        // enforce mandatory options
                        if (!options) {
                            alert('Options are required.');
                            return false; // prevent insert
                        }

                        // Enforce mandatory ID
                        if (!id) {
                            alert('Gap ID is required (e.g. 1, 2, gap_id_1).');
                            return false; // prevent insert
                        }

                        var shortcode = '[wiz_gap options="' + options + '" ans="' + ans + '" id="' + id + '"]';

                        editor.insertContent(shortcode);
                    }
                });
            }
        });
    });
})();
