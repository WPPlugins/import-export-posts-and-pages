(function($) {
    $(document).ready(function() {
        let plugin_name = 'import-export-posts-and-pages';
        let plugin_slug = 'import-export-posts-and-pages';
        const ajaxAction = window.iepapCoreFeedback && window.iepapCoreFeedback.ajaxAction ? window.iepapCoreFeedback.ajaxAction : 'iepap_core_submit_deactivation_response';
        const i18n = $.extend({
            clarification: 'We would appreciate further clarification.',
            consent: 'Please provide your consent to proceed.',
            deactivating: 'Deactivating...',
            deactivated: 'Deactivated'
        }, window.iepapCoreFeedback && window.iepapCoreFeedback.i18n ? window.iepapCoreFeedback.i18n : {});
        const $target =$('#the-list').find('[data-slug="' + plugin_name + '"] span.deactivate a');
        const plugin_deactivate_link = $target.attr('href');

        $($target).on('click', function(event) {
            event.preventDefault();
            $('#wpwrap').css('opacity', '0.5');  //remove single comment from this line need to check.

            $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").animate({
                opacity: 1
            }, 0, function() {
                $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").removeClass('hide-feedback-popup');
                $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper " + "." + plugin_slug + "-deactivation-container").addClass('deactivation-container-background');
                $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").find('#' + plugin_slug + '-plugin-submitNdeactivate').addClass(plugin_slug);
                $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").find('#' + plugin_slug + '-plugin-skipNdeactivate').addClass(plugin_slug);
            });
        });

        $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper ." + plugin_slug + "-deactivate-feedback-dialog-close").on('click', function(ev) {
            if ($("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper.hide-feedback-popup").length == 0) {
                ev.preventDefault();
                $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").animate({
                    opacity: 0
                }, 0, function() {
                    $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").addClass("hide-feedback-popup");
                    $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper " + "." + plugin_slug + "-deactivation-container").removeClass('deactivation-container-background');
                    $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").find('#' + plugin_slug + '-plugin-submitNdeactivate').removeClass(plugin_slug);
                    $('#wpwrap').css('opacity', '1');
                });

            }
        });
        $(document).on('click', function(e) {
            // If the click is NOT inside the popup
            if (
                !$(e.target).closest('.' + plugin_slug + '-deactivation-response').length &&
                $(e.target).closest('.' + plugin_slug + '-deactivation-container').length
            ) {
                if ($("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper.hide-feedback-popup").length == 0) {
                    e.preventDefault();
                    $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").animate({
                        opacity: 0
                    }, 0, function() {
                        $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").addClass("hide-feedback-popup");
                        $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper " + "." + plugin_slug + "-deactivation-container").removeClass('deactivation-container-background');
                        $("#" + plugin_slug + "-deactivate-feedback-dialog-wrapper").find('#' + plugin_slug + '-plugin-submitNdeactivate').removeClass(plugin_slug);
                        $('#wpwrap').css('opacity', '1');
                    });

                }
            }
        });

        $(document).on('click', '#' + plugin_slug + '-plugin-submitNdeactivate.' + plugin_slug, function(event) {
            let nonce = $("input[name='"+ plugin_slug +"-wpnonce']").val();
            let reason = $('.' + plugin_slug + '-deactivate-feedback-dialog-input:checked').val();
            let errormessage = [];
            if(reason == undefined){
                //errormessage = '<p class="">Please choose a reason to deactivate the plugin.</p>';
            }
            let message = '';            

            if (reason != undefined && reason.length > 0 && $('textarea[name="reason_' + reason + '"]').length > 0) {
                if (String($('textarea.' + plugin_slug + '-feedback-text[name="reason_' + reason + '"]').val() || '').trim() == '') {
                    errormessage.push(i18n.clarification);
                } else {
                    message = $('textarea.' + plugin_slug + '-feedback-text[name="reason_' + reason + '"]').val();
                }
            }

            let consent = $('#' + plugin_slug + '-GDPR-data-notice').is(":checked");
            if (! consent ){
                errormessage.push(i18n.consent);
            }

            if(errormessage.length){
                let $messages = $('.' + plugin_slug + '-required-field-messages').empty();
                $.each(errormessage, function(index, text) {
                    $messages.append($('<p class=""></p>').text(text));
                });
                return false;
            }

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    'action': ajaxAction,
                    '_wpnonce': nonce,
                    'reason': reason,
                    'message': message,
                    'consent': consent ? '1' : '',
                },
                beforeSend: function(data) {
                    $('#' + plugin_slug + '-plugin-submitNdeactivate').text(i18n.deactivating);
                    $('#' + plugin_slug + '-plugin-submitNdeactivate').attr('id', 'deactivating-plugin');
                    $('#' + plugin_slug + '-loader-wrapper').show();
                    $('#' + plugin_slug + '-plugin-skipNdeactivate').remove();
                },
                success: function(res) {
                    $('#' + plugin_slug + '-loader-wrapper').hide();
                    window.location = plugin_deactivate_link;
                    $('#deactivating-plugin').text(i18n.deactivated);
                },
                error: function() {
                    // Sending feedback failed; do not block deactivation.
                    $('#' + plugin_slug + '-loader-wrapper').hide();
                    window.location = plugin_deactivate_link;
                }
            })

        });

        $(document).on('click', '#' + plugin_slug + '-plugin-skipNdeactivate.' + plugin_slug , function() {
            $('#' + plugin_slug + '-plugin-skipNdeactivate').text(i18n.deactivating);
            $('#' + plugin_slug + '-plugin-skipNdeactivate').attr('id', 'deactivating-plugin');            
            window.location = plugin_deactivate_link;
        });

    });
})(jQuery);
