'use strict';

import { escapeHtml } from './_escape_html';

// Confirm deletion
$('[data-type="delete"]').click(function (e) {
    e.preventDefault();
    const $form = $(this).closest('form');
    const message = escapeHtml($(this).data('message'));
    const confirmationText = escapeHtml(
        $(this).data('confirmation-text')
    );
    const cancellationText = escapeHtml(
        $(this).data('cancellation-text')
    );

    bootbox.confirm({
        message,
        buttons: {
            cancel: {
                label: cancellationText,
                className: 'btn-light'
            },
            confirm: {
                label: confirmationText,
                className: 'btn-danger'
            }
        },
        callback: function (result) {
            if (result) {
                $form.submit();
            }
        }
    });
});
