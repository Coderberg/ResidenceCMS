import $ from 'jquery';
window.jQuery = $;
window.$ = $;
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
import 'lazysizes';
import bootbox from 'bootbox';
window.bootbox = bootbox;

// Bootbox 6 still talks to Bootstrap through the legacy jQuery plugin API.
if (!$.fn.modal) {
    $.fn.modal = function (configOrCommand, relatedTarget) {
        return this.each(function () {
            const options =
                typeof configOrCommand === 'object'
                    ? configOrCommand
                    : {};
            const modal = bootstrap.Modal.getOrCreateInstance(
                this,
                options
            );

            if (configOrCommand === 'show') {
                modal.show(relatedTarget);
            } else if (configOrCommand === 'hide') {
                modal.hide();
            } else if (configOrCommand === 'toggle') {
                modal.toggle();
            } else if (configOrCommand === 'dispose') {
                modal.dispose();
            } else if (configOrCommand === 'handleUpdate') {
                modal.handleUpdate();
            }
        });
    };
    $.fn.modal.Constructor = bootstrap.Modal;
}

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});
