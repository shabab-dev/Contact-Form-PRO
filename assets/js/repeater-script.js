(function($) {
    $(document).ready(function() {

        // Add new row
        $('#add-row').on('click', function() {
            var container = $('#repeater-container');
            var template = $('#repeater-row-template').html();

            var new_index = container.find('.repeater-row').length;
            var new_row = template.replace(/__INDEX__/g, new_index);

            container.append(new_row);
        });

        // Remove row
        $('#repeater-container').on('click', '.remove-row', function() {
            $(this).closest('.repeater-row').remove();
            reindex_repeater();
        });

        // Reindex fields
        function reindex_repeater() {
            $('#repeater-container .repeater-row').each(function(i) {
                $(this).find('input').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        name = name.replace(/\[\d+\]/, '[' + i + ']');
                        $(this).attr('name', name);
                    }
                });
            });
        }

    });
}(jQuery));
