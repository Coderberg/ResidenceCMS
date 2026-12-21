'use strict';

import { escapeHtml } from '../common/_escape_html';

const link = $('#resend');

// Show confirmation link
if (link.length > 0) {
    $.ajax({
        url: '/en/auth/should_link_be_visible',
        type: 'GET',
        success: function (response) {
            if (response.display === true) {
                link.show();
            }
        }
    });
}

const resend = () => {
    $.ajax({
        url: link.data('path'),
        type: 'POST',
        success: function (response) {
            link.hide();
            bootbox.alert(escapeHtml(response.message));
        }
    });
};

link.click(resend);
