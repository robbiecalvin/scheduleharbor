(function ($, i18n) {
    'use strict';

    $(document).on('submit', '.rclsh-booking-form', function (event) {
        event.preventDefault();

        var $form = $(this);
        var $button = $form.find('[type="submit"]');
        var $message = $form.find('.rclsh-message');
        var failed = i18n.__('The request could not be sent. Please try again.', 'schedule-harbor');

        $message.empty();
        $button.prop('disabled', true);

        $.post($form.attr('action'), $form.serialize())
            .done(function (response) {
                if (!response || !response.success) {
                    $message.text(response && response.data && response.data.message || failed);
                    $button.prop('disabled', false);
                    return;
                }

                $message.text(response.data.message);
                if (response.data.payment_url) {
                    var paymentUrl = new URL(response.data.payment_url, window.location.href);
                    if (paymentUrl.protocol === 'https:' || paymentUrl.protocol === 'http:') {
                        $message.append(' ').append(
                            $('<a>').attr('href', paymentUrl.href).text(i18n.__('Pay now', 'schedule-harbor'))
                        );
                    }
                }
            })
            .fail(function (xhr) {
                var response = xhr.responseJSON;
                $message.text(response && response.data && response.data.message || failed);
                $button.prop('disabled', false);
            });
    });
})(jQuery, wp.i18n);
