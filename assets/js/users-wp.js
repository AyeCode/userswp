jQuery(window).on('load',function () {
    // Enable auth modals
    uwp_init_auth_modal();uwp_switch_reg_form_init();
});


(function( $, window, undefined ) {
    $(document).ready(function() {
        var showChar = uwp_localize_data.uwp_more_char_limit;
        var ellipsestext = uwp_localize_data.uwp_more_ellipses_text;
        var moretext = uwp_localize_data.uwp_more_text;
        var lesstext = uwp_localize_data.uwp_less_text;
        $('.uwp_more').each(function() {
            var content = $.trim($(this).text());
            var length = $( this ).data( 'maxchar' );
            if(length > 0 ){
                showChar = length;
            }
            if(content.length > showChar) {

                var c = content.substr(0, showChar);
                var h = content.substr(showChar, content.length - showChar);
                var html = uwp_nl2br(uwp_esc_html(c)) + '<span class="uwp_more_ellipses">' + ellipsestext+ '&nbsp;</span><span class="uwp_more_content"><span style="display: none;">' + uwp_nl2br(uwp_esc_html(h)) + '</span>&nbsp;&nbsp;<a href="" class="uwp_more_link">' + moretext + '</a></span>';

                $(this).html(html);
            }

        });

        $(".uwp_more_link").on('click', function(){
            if($(this).hasClass("uwp_less")) {
                $(this).removeClass("uwp_less");
                $(this).html(moretext);
            } else {
                $(this).addClass("uwp_less");
                $(this).html(lesstext);
            }
            $(this).parent().prev().toggle();
            $(this).prev().toggle();
            return false;
        });

        // set the current user selection if set
        if (typeof(Storage) !== "undefined") {
            var $storage_key = "uwp_list_view";
            var $list = jQuery('.uwp-users-loop > .row');
            if (!$list.length) {
                $list = jQuery('.uwp-profile-cpt-loop > .row');
                $storage_key = "uwp_cpt_list_view";
            }
            var $noStore = false;
            var uwp_list_view = localStorage.getItem($storage_key);
            setTimeout(function () {
                if (!uwp_list_view) {
                    $noStore = true;
                    if ($list.hasClass('row-cols-md-0')) {
                        uwp_list_view = 0;
                    } else if ($list.hasClass('row-cols-md-1')) {
                        uwp_list_view = 1;
                    } else if ($list.hasClass('row-cols-md-2')) {
                        uwp_list_view = 2;
                    } else if ($list.hasClass('row-cols-md-3')) {
                        uwp_list_view = 3;
                    } else if ($list.hasClass('row-cols-md-4')) {
                        uwp_list_view = 4;
                    } else if ($list.hasClass('row-cols-md-5')) {
                        uwp_list_view = 5;
                    } else {
                        uwp_list_view = 3;
                    }
                }
                uwp_list_view_select(uwp_list_view, $noStore);
            }, 10); // we need to give it a very short time so the page loads the actual html
        }
    });
}( jQuery, window ));


(function( $, window, undefined ) {

    var uwp_popup_type;

    $(document).ready( function() {
        $( '.uwp-profile-modal-form-trigger' ).on( 'click', function( event ) {
            event.preventDefault();

            uwp_popup_type = $( this ).data( 'type' );

            // do something with the file here
            var data = {
                'action': 'uwp_ajax_image_crop_popup_form',
                'type': uwp_popup_type
            };

            var container = jQuery('#uwp-popup-modal-wrap');
            container.show();

            jQuery.post(uwp_localize_data.ajaxurl, data, function(response) {
                $(document.body).append("<div id='uwp-modal-backdrop'></div>");
                container.replaceWith(response);
            });
        });
    });

    $(document).ready(function() {
        $( '.uwp_upload_file_remove' ).on( 'click', function( event ) {
            event.preventDefault();

            var $this = $(this);
            var htmlvar =  $this.data( 'htmlvar' );
            var uid =  $this.data( 'uid' );

            var data = {
                'action': 'uwp_upload_file_remove',
                'htmlvar': htmlvar,
                'uid': uid,
                'security': uwp_localize_data.basicNonce
            };

            if ($this.closest("form").find('.uwp-field-error').length) {
                $this.closest("form").find('.uwp-field-error').remove();
            }

            jQuery.ajax({
                url: uwp_localize_data.ajaxurl,
                type: 'POST',
                data: data,
                dataType: 'json'
            }).done(function(res, textStatus, jqXHR) {
                if (res && typeof res == 'object') {
                    if (res.success) {
                        $("#"+htmlvar+"_row").find(".uwp_file_preview_wrap").remove();
                        $("#"+htmlvar).closest("td").find(".uwp_file_preview_wrap").remove();
                        if($('input[name='+htmlvar+']').data( 'is-required' )){
                            $('input[name='+htmlvar+']').prop('required',true);
                        }
                    } else if (res.data && typeof res.data == 'object' && res.data.message) {
                        $this.parent(".uwp_file_preview_wrap").append('<div class="uwp-field-error">' + res.data.message + '</div>');
                    }
                }
            });
        });
    });

}( jQuery, window ));

(function( $, window, undefined ) {
    $(document).ready(function() {
        $( '#uwp_layout' ).on( 'change', function() {
            var layout = $(this).val();
            var container = $('#uwp_user_items_layout');
            container.removeClass();
            if (layout == 'list') {
                container.addClass('uwp-users-list-wrap uwp_listview');
            } else if (layout == '2col') {
                container.addClass('uwp-users-list-wrap uwp_gridview uwp_gridview_2col');
            } else if (layout == '3col') {
                container.addClass('uwp-users-list-wrap uwp_gridview uwp_gridview_3col');
            } else if (layout == '4col') {
                container.addClass('uwp-users-list-wrap uwp_gridview uwp_gridview_4col');
            } else if (layout == '5col') {
                container.addClass('uwp-users-list-wrap uwp_gridview uwp_gridview_5col');
            } else {
                container.addClass('uwp-users-list-wrap uwp_listview');
            }
        });

        jQuery( document ).ready(function($) {
            $( '#uwp_login_modal form.uwp-login-form' ).on( 'submit', function( e ) {
                e.preventDefault();
                uwp_ajax_login(this);
            });
        });

        function uwp_ajax_login($this) {

            $('#uwp_login_modal .uwp-login-ajax-notice').remove();
            $('#uwp_login_modal form.uwp-login-form').prev('.alert').remove();

            var data = jQuery($this).serialize()+ "&action=uwp_ajax_login";

            jQuery.post(uwp_localize_data.ajaxurl, data, function(response) {
                if (typeof response === 'string') {
                    response = jQuery.parseJSON(response);
                }

                if(response.success === false || response.error){
                    $('#uwp_login_modal form.uwp-login-form').before(response.data && response.data.message ? response.data.message : response.message);
                } else if (response.success === true && response.data && response.data.is_2fa) {
                    $('#uwp_login_modal form.uwp-login-form').replaceWith(response.data.html);
                    $('#uwp_login_modal form.validate_2fa_form').on('submit', function(e) {
                        e.preventDefault();
                        uwp_ajax_login_2fa('form.validate_2fa_form', '');
                    });
                    $('#uwp_login_modal form.validate_2fa_backup_codes_form').on('submit', function(e) {
                        e.preventDefault();
                        uwp_ajax_login_2fa('form.validate_2fa_backup_codes_form', '');
                    });
                    $('#uwp_login_modal .uwp-2fa-email-resend').on('click', function(e) {
                        e.preventDefault();
                        uwp_ajax_login_2fa('form.validate_2fa_form', '&wp-2fa-email-code-resend=1', this);
                    });
                } else {
                    $('#uwp_login_modal form.uwp-login-form').before(response.data && response.data.message ? response.data.message : response.message);
                    setTimeout(function(){location.reload()}, 1200)
                }

            });
        }

        function uwp_ajax_login_2fa(type, fields, btnEl) {
            $('#uwp_login_modal .uwp-login-ajax-notice').remove();
            $('#uwp_login_modal ' + type).prev('.alert').remove();

            var data = jQuery('#uwp_login_modal ' + type).serialize() + '&action=uwp_ajax_login_process_2fa' + fields;

            jQuery.post(uwp_localize_data.ajaxurl, data, function(response) {
                if (typeof response === 'string') {
                    response = jQuery.parseJSON(response);
                }

                if (response.success === false || response.error) {
                    $('#uwp_login_modal ' + type).before(response.data && response.data.message ? response.data.message : response.message);
                    $('#uwp_login_modal ' + type).find('.uwp-2fa-submit').prop('disabled', false);
                    if (btnEl) {
                        $(btnEl).prop('disabled', false);
                    }
                } else {
                    $('#uwp_login_modal ' + type).before(response.data && response.data.message ? response.data.message : response.message);
                    if (response.data && response.data.redirect) {
                        setTimeout(function(){location.href = response.data.redirect}, 1200);
                    } else {
                        setTimeout(function(){location.reload()}, 1200);
                    }
                }
            });
        }

    });
}( jQuery, window ));

/**
 * Escape a string for safe insertion into HTML.
 *
 * @param {string} str String to escape.
 * @return {string} Escaped string.
 */
function uwp_esc_html(str) {
    return String(str === undefined || str === null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function uwp_nl2br(str, is_xhtml) {
    var breakTag = (is_xhtml || typeof is_xhtml === 'undefined') ? '<br />' : '<br>';
    return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1'+ breakTag +'$2');
}

function uwp_list_view_select($val, $noStore) {

    var $storage_key = "uwp_list_view";
    var $list = jQuery('.uwp-users-loop > .row');
    if (!$list.length) {
        $list = jQuery('.uwp-profile-cpt-loop > .row');
        $storage_key = "uwp_cpt_list_view";
    }

    var $listSelect = jQuery('.uwp-list-view-select');
    if ($val == 0) {
        $list.removeClass('row-cols-sm-2 row-cols-md-2 row-cols-md-3 row-cols-md-4 row-cols-md-5').addClass('row-cols-md-0');
        $listSelect.find('button').removeClass('active');
        $listSelect.find('button.uwp-list-view-select-list').addClass('active');
    } else {
        $listSelect.find('button').removeClass('active');
        $listSelect.find('button.uwp-list-view-select-grid').addClass('active');
        $listSelect.find('button[data-gridview="' + $val + '"]').addClass('active');
        $list.removeClass('row-cols-md-0 row-cols-md-2 row-cols-md-3 row-cols-md-4 row-cols-md-5').addClass('row-cols-sm-2 row-cols-md-' + $val);
    }

    // only store if it was a user action
    if (!$noStore) {
        // store the user selection
        localStorage.setItem($storage_key, $val);
    }
}

function uwp_profile_image_change(type){
    // remove it first
    jQuery('.uwp-profile-image-change-modal').remove();

    var $modal = '<div class="modal fade uwp-profile-image-change-modal bsui" tabindex="-1" role="dialog" aria-labelledby="uwp-profile-modal-title" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="uwp-profile-modal-title"></h5></div><div class="modal-body text-center"><i class="fas fa-circle-notch fa-spin fa-3x"></i></div></div></div></div>';
    jQuery('body').append($modal);

    // jQuery('.uwp-profile-image-change-modal').modal({
    //     backdrop: 'static'
    // });

    if ( window.bootstrap && window.bootstrap.Modal ) {
        var authModal = new window.bootstrap.Modal(document.querySelector('.uwp-profile-image-change-modal'));
        authModal.show();
    } else {
        jQuery('.uwp-profile-image-change-modal').modal({
            backdrop: 'static'
        });
    }

    // do something with the file here
    var data = {
        'action': 'uwp_ajax_image_crop_popup_form',
        'type': type,
        'style': 'bootstrap'
    };

    jQuery.post(uwp_localize_data.ajaxurl, data, function(response) {
        jQuery('.uwp-profile-image-change-modal .modal-content').html(response);
    });
}

function uwp_init_auth_modal(){

    // open login form
    if(uwp_localize_data.login_modal) {
        jQuery('.users-wp-login-nav a, .uwp-login-link, [data-uwp-link="login"]').off('click');
        jQuery('.users-wp-login-nav a, .uwp-login-link, [data-uwp-link="login"]').on('click', function (e) {
            uwp_cancelBubble(e);
            uwp_modal_login_form();
            return false;
        });
    }

    // open the register form
    if(uwp_localize_data.register_modal) {
        jQuery('.users-wp-register-nav a, .uwp-register-link, [data-uwp-link="register"]').off('click');
        jQuery('.users-wp-register-nav a, .uwp-register-link, [data-uwp-link="register"]').on('click', function (e) {
            uwp_cancelBubble(e);
            uwp_modal_register_form();
            return false;
        });
    }

    // open the forgot password form
    if(uwp_localize_data.forgot_modal) {
        jQuery('.users-wp-forgot-nav a, .uwp-forgot-password-link, [data-uwp-link="forgot-password"]').off('click');
        jQuery('.users-wp-forgot-nav a, .uwp-forgot-password-link, [data-uwp-link="forgot-password"]').on('click', function (e) {
            uwp_cancelBubble(e);
            uwp_modal_forgot_password_form();
            return false;
        });
    }
}

function uwp_modal_loading(inputs) {
    $input_single = '<span class="badge badge-pill badge-light p-3 mt-3 w-100 bg-loading">&nbsp;</span>';
    $inputs = inputs ? $input_single.repeat(inputs) : $input_single;

    var $modal_content = '<div class="modal-header">' +
        '<span class="badge badge-pill badge-light p-0 mt-2 w-25 bg-loading">&nbsp;</span></div>' +
        '<div class="modal-body text-center">' + $inputs + '</div>';
    var $modal = '<div class="modal fade uwp-auth-modal bsui" tabindex="-1" role="dialog" aria-labelledby="uwp-profile-modal-title" aria-hidden="true">' +
        '<div class="modal-dialog modal-dialog-centered">' +
        '<div class="modal-content">' +
        $modal_content +
        '</div></div></div>';

    if (!jQuery('.uwp-auth-modal').length) {
        jQuery('body').append($modal);
    } else {
        jQuery('.uwp-auth-modal .modal-content').html($modal_content);
    }

    jQuery('.modal-backdrop').remove();

    if (window.bootstrap && window.bootstrap.Modal) {
        var authModal = new window.bootstrap.Modal(document.querySelector('.uwp-auth-modal'));
        authModal.show();
    } else {
        jQuery('.uwp-auth-modal').modal();
    }
}

/**
 * Get the login form via ajax and load it in a modal.
 */
function uwp_modal_login_form(){
    var data = {
        'action': 'uwp_ajax_login_form' // deliberately no nonce for caching reasons
    };
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        beforeSend: function() {
            uwp_modal_loading(4);
        },
        success: function(data) {
            if(data.success){
                jQuery('.uwp-auth-modal .modal-content').html(data.data);
                setTimeout(function(){jQuery('.uwp-auth-modal .modal-content input:visible:enabled:first').focus().unbind('focus');}, 300); // set focus on the first input after load animation

                // process login form
                jQuery( '.uwp-auth-modal .modal-content form.uwp-login-form' ).on( 'submit', function( e ) {
                    e.preventDefault(e);
                    uwp_modal_login_form_process();
                });
            }
            uwp_init_auth_modal();
        }
    });
}

/**
 * Check if we are waiting on a recaptcha callback.
 *
 * @param $form
 * @returns {boolean}
 */
function uwp_maybe_check_recaptcha($form){
    if(typeof uwp_recaptcha_loops === 'undefined' || !uwp_recaptcha_loops){uwp_recaptcha_loops = 1;}
    if(jQuery('.uwp-auth-modal .modal-content .g-recaptcha-response').length && jQuery('.uwp-auth-modal .modal-content .g-recaptcha-response').val() == ''){
        setTimeout(function(){
            // remove the original spinner
            jQuery('.uwp-auth-modal .modal-content button[type="submit"] i.fa-spin,.uwp-auth-modal .modal-content button[type="submit"] svg.fa-spin').remove();

            // bail and add warning if still no recaptcha after 5 loops`
            if(uwp_recaptcha_loops>=6){
                jQuery('.uwp-auth-modal .modal-content .uwp_login_submit').prop('disabled', false);
                jQuery('.uwp-auth-modal .modal-content .uwp_register_submit').prop('disabled', false);
                jQuery('.uwp-auth-modal .modal-content .uwp_forgot_submit').prop('disabled', false);
                jQuery('.uwp-auth-modal .modal-content .uwp-captcha-render').addClass("alert alert-danger");

                // maybe show general error
                if(jQuery('.uwp-auth-modal .modal-content .modal-error').html()==''){
                    jQuery('.uwp-auth-modal .modal-content .modal-error').html("<div class='alert alert-danger'>"+uwp_localize_data.error_retry+"</div>");
                }

                return false;
            }

            if($form=='login'){
                uwp_modal_login_form_process();
            }else if($form == 'register'){
                uwp_modal_register_form_process();
            }else if($form == 'forgot'){
                uwp_modal_forgot_password_form_process();
            }
        }, 500); // 6 x 500 = 3 seconds we wait for response before showing error.
        uwp_recaptcha_loops++;
        return false;
    }
    uwp_recaptcha_loops = 0;
    return true;
}

/**
 * Maybe reset the recaptcha on ajax submit fail.
 */
function uwp_maybe_reset_recaptcha() {
    if( jQuery('.uwp-auth-modal .modal-content .g-recaptcha-response').length ){
        var id = jQuery('.uwp-auth-modal .modal-content .g-recaptcha-response').attr('id');
        uwp_reset_captcha(id);
    }

    document.dispatchEvent(new Event('ayecode_reset_captcha'));
}

/**
 * Show an error in the auth modal and reset the button when an ajax request fails
 * or returns something other than a JSON response.
 */
function uwp_modal_ajax_error(xhr, $button, button_text) {
    var message = '';
    if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
        message = xhr.responseJSON.data.message;
    } else {
        var text = uwp_localize_data.error_retry ? uwp_localize_data.error_retry : 'Something went wrong, please retry.';
        message = jQuery('<div class="alert alert-danger" role="alert"></div>').text(text);
    }
    jQuery('.uwp-auth-modal .modal-content .modal-error').html(message);
    if ($button && $button.length) {
        $button.html(button_text).prop('disabled', false);
    }
}

/**
 * Scroll the auth modal to the error message, it can be out of view on long forms.
 */
function uwp_modal_scroll_to_error() {
    var error = jQuery('.uwp-auth-modal .modal-content .modal-error')[0];
    if (error && error.scrollIntoView) {
        error.scrollIntoView({behavior: 'smooth', block: 'center'});
    }
}

/**
 * Submit the login form via ajax.
 */
function uwp_modal_login_form_process(){
    var data = jQuery(".modal-content form.uwp-login-form").serialize() + '&action=uwp_ajax_login';
    $button_text = jQuery('.uwp-auth-modal .modal-content .uwp_login_submit').html();
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        dataType: 'json',
        beforeSend: function() {
            jQuery('.uwp-auth-modal .modal-content .uwp_login_submit').html('<i class="fas fa-circle-notch fa-spin"></i> ' + $button_text).prop('disabled', true);// disable submit
            jQuery('.uwp-auth-modal .modal-content .modal-error').html(''); // clear error messages
            return uwp_maybe_check_recaptcha('login');
        },
        error: function(xhr) {
            uwp_modal_ajax_error(xhr, jQuery('.uwp-auth-modal .modal-content .uwp_login_submit'), $button_text);
            uwp_maybe_reset_recaptcha();
        },
        success: function(data) {
            if (!data || typeof data !== 'object' || typeof data.success === 'undefined') {
                uwp_modal_ajax_error(null, jQuery('.uwp-auth-modal .modal-content .uwp_login_submit'), $button_text);
                uwp_maybe_reset_recaptcha();
                return;
            }
            if(data.success==true){
                jQuery('.uwp-auth-modal .modal-content .uwp_login_submit').html($button_text).prop('disabled', true);// remove spinner
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                // Show success message for 1 second before redirecting.
                if(data.data.is_2fa){
                    jQuery(".modal-content form.uwp-login-form").replaceWith(data.data.html);

                    jQuery( '.uwp-auth-modal .modal-content form.validate_2fa_form' ).on( 'submit', function( e ) {
                        e.preventDefault(e);
                        uwp_modal_login_form_2fa_process('form.validate_2fa_form', '');
                    });

                    jQuery( '.uwp-auth-modal .modal-content form.validate_2fa_backup_codes_form' ).on( 'submit', function( e ) {
                        e.preventDefault(e);
                        uwp_modal_login_form_2fa_process('form.validate_2fa_backup_codes_form', '');
                    });

                    jQuery( '.uwp-auth-modal .modal-content .uwp-2fa-email-resend' ).on( 'click', function( e ) {
                        e.preventDefault(e);
                        uwp_modal_login_form_2fa_process('form.validate_2fa_form', '&wp-2fa-email-code-resend=1', jQuery(this));
                    });
                } else {
                    if(data.data.redirect){
                        setTimeout(function(){
                            location.href = data.data.redirect;
                        }, 1000);
                    } else {
                        setTimeout(function(){
                            location.reload();
                        }, 1000);
                    }
                }

            }else if(data.success===false){
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                jQuery('.uwp-auth-modal .modal-content .uwp_login_submit').html($button_text).prop('disabled', false);// enable submit
                uwp_maybe_reset_recaptcha();
            }
            uwp_init_auth_modal();
        }
    });
}

function uwp_modal_login_form_2fa_process(type, fields, $button){
    var data = jQuery(".modal-content " + type).serialize() + '&action=uwp_ajax_login_process_2fa'+fields;
    if (!$button) {
        $button = jQuery('.uwp-auth-modal .modal-content '+type).find('.uwp-2fa-submit');
    }
    var $button_text = $button.html();
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        dataType: 'json',
        beforeSend: function() {
            $button.html('<i class="fas fa-circle-notch fa-spin"></i> ' + $button_text).prop('disabled', true);// disable submit
            jQuery('.uwp-auth-modal .modal-content .modal-error').html(''); // clear error messages
        },
        error: function(xhr) {
            uwp_modal_ajax_error(xhr, $button, $button_text);
        },
        success: function(data) {
            if (!data || typeof data !== 'object' || typeof data.success === 'undefined') {
                uwp_modal_ajax_error(null, $button, $button_text);
                return;
            }
            if(data.success==true){
                $button.html($button_text).prop('disabled', true);// remove spinner
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                // Show success message for 1 second before redirecting.
                if(data.data.redirect){
                    setTimeout(function(){
                        location.href = data.data.redirect;
                    }, 1000);
                } else {
                    setTimeout(function(){
                        location.reload();
                    }, 1000);
                }

            }else if(data.success===false){
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                $button.html($button_text).prop('disabled', false);// enable submit
            }
            uwp_init_auth_modal();
        }
    });
}


/**
 * Get the register form via ajax and load it in a modal.
 */
function uwp_modal_register_form(form_id){
    var data = {
        'action': 'uwp_ajax_register_form', // deliberately no nonce for caching reasons
        'form_id': form_id,
    };
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        beforeSend: function() {
            uwp_modal_loading(6);
        },
        success: function(data) {
            if(data.success){
                jQuery('.uwp-auth-modal .modal-content').html(data.data);
                setTimeout(function(){jQuery('.uwp-auth-modal .modal-content input:visible:enabled:first').focus().unbind('focus');}, 300); // set focus on the first input after load animation

                // process register form
                jQuery(".uwp-auth-modal .modal-content form.uwp-registration-form").submit(function(e){
                    e.preventDefault(e);
                    uwp_modal_register_form_process();
                });
            }
            uwp_init_auth_modal();aui_init_select2();uwp_switch_reg_form_init();aui_init();
        }
    });
}

/**
 * Load register form via AJAX for normal (non-modal) forms.
 */
function uwp_load_register_form(form_id, form, activeElement) {
    var data = {
        'action': 'uwp_ajax_register_form',
        'form_id': form_id,
    };

    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        beforeSend: function() {
            jQuery(document).trigger('uwp_form_loading', { form_id, form });

            if (activeElement) {
                activeElement.addClass('active');
            }
            var $inputDivs = form.find('input, select, textarea').not('#uwp-form-type-select');
            var $placeholder = '<div class="badge badge-pill badge-light p-3 mt-3 w-100 bg-loading">&nbsp;</div>';

            // Replace each input's parent div with the placeholder
            $inputDivs.each(function() {
                jQuery(this).replaceWith($placeholder);
            });

            // Remove everything else in the form except the placeholders
            form.children().not('.badge, #uwp-form-select').remove();
        },
        success: function(data) {
            if(data.success){
                var $returnedForm = jQuery(data.data).find('form');
                var $formSelector = form.find('#uwp-form-select');

                form.html($returnedForm.html());

                if (!$returnedForm.find('#uwp-form-select').length && !$returnedForm.find('#uwp-form-select-ajax').length && $formSelector) {
                    form.prepend($formSelector);
                }

                form.find('#uwp-form-select-ajax').attr('id', 'uwp-form-select');

                jQuery(document).trigger('uwp_form_loaded', { form_id, form, html: data.data });
            }

            uwp_init_auth_modal();
            aui_init_select2();
            uwp_switch_reg_form_init();
        }
    });
}

function uwp_switch_reg_form_init() {
    // Handle button clicks for lightbox (AJAX modal)
    jQuery( '#uwp-form-select-ajax a' ).off( 'click.uwpSwitchRegForm' ).on( 'click.uwpSwitchRegForm', function( e ) {
        e.preventDefault(e);
        var form_id = jQuery(this).attr('data-form_id');
        uwp_modal_register_form(form_id);
    });

    // Handle select dropdown for lightbox (AJAX modal)
    jQuery( '#uwp-form-select-ajax select#uwp-form-type-select' ).off( 'change.uwpSwitchRegForm' ).on( 'change.uwpSwitchRegForm', function( e ) {
        var form_id = jQuery(this).find('option:selected').attr('data-form_id');
        uwp_modal_register_form(form_id);
    });

    // Handle button clicks for normal forms
    jQuery( '#uwp-form-select a' ).off( 'click.uwpSwitchRegForm' ).on( 'click.uwpSwitchRegForm', function( e ) {
        e.preventDefault(e);
        var self = jQuery(this);
        var form_id = self.attr('data-form_id');
        var form = self.parents('form');
        jQuery('#uwp-form-select a').removeClass('active');
        
        uwp_load_register_form(form_id, form, self);
    });

    // Handle select dropdown for normal forms
    jQuery( '#uwp-form-select select#uwp-form-type-select' ).off( 'change.uwpSwitchRegForm' ).on( 'change.uwpSwitchRegForm', function( e ) {
        var self = jQuery(this);
        var form_id = self.find('option:selected').attr('data-form_id');
        var form = self.parents('form');
        
        uwp_load_register_form(form_id, form);
    });
}

/**
 * Submit the login form via ajax.
 */
function uwp_modal_register_form_process(){
    // Use FormData as serialize() does not include the file fields.
    var data = new FormData(jQuery(".uwp-auth-modal .modal-content form.uwp-registration-form")[0]);
    data.append('action', 'uwp_ajax_register');
    $button = jQuery('.uwp-auth-modal .modal-content .uwp_register_submit');
    $button_text = $button.html();
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        processData: false, // don't let jQuery convert FormData to a string
        contentType: false, // let the browser set the multipart boundary
        beforeSend: function() {
            $button.html('<i class="fas fa-circle-notch fa-spin"></i> ' + $button_text).prop('disabled', true);// disable submit
            jQuery('.uwp-auth-modal .modal-content .modal-error').html(''); // clear error messages
            return uwp_maybe_check_recaptcha('register');
        },
        error: function(xhr) {
            uwp_modal_ajax_error(xhr, $button, $button_text); // e.g. the upload is larger than the server allows
            uwp_modal_scroll_to_error();
            uwp_maybe_reset_recaptcha();
        },
        success: function(data) {
            if(data.success){
                $button.html($button_text).prop('disabled', true);// remove spinner
                if(data.data.message){
                    jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                    jQuery(".modal-content form.uwp-registration-form").hide().trigger('reset');
                    setTimeout(function(){
                        if(data.data.redirect){
                            window.location = data.data.redirect;
                        }
                    }, 3000);
                }else{
                    jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                }
                uwp_modal_scroll_to_error();
            }else if(data.success===false){
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data.message);
                $button.html($button_text).prop('disabled', false);// enable submit
                uwp_modal_scroll_to_error();
                uwp_maybe_reset_recaptcha();
            }
            uwp_init_auth_modal();aui_init_select2();uwp_switch_reg_form_init();
        }
    });
}

/**
 * Get the forgot password form via ajax and load it in a modal.
 */
function uwp_modal_forgot_password_form(){
    var data = {
        'action': 'uwp_ajax_forgot_password_form' // deliberately no nonce for caching reasons
    };
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        beforeSend: function() {
            uwp_modal_loading(2);
        },
        success: function(data) {
            if(data.success){
                jQuery('.uwp-auth-modal .modal-content').html(data.data);
                setTimeout(function(){jQuery('.uwp-auth-modal .modal-content input:visible:enabled:first').focus().unbind('focus');}, 300); // set focus on the first input after load animation

                // process login form
                jQuery( '.uwp-auth-modal .modal-content form.uwp-forgot-form' ).on( 'submit', function( e ) {
                    e.preventDefault(e);
                    uwp_modal_forgot_password_form_process();
                });
            }
            uwp_init_auth_modal();
        }
    });
}

/**
 * Submit the forgot password form via ajax.
 */
function uwp_modal_forgot_password_form_process(){
    var data = jQuery(".modal-content form.uwp-forgot-form").serialize() + '&action=uwp_ajax_forgot_password';
    $button = jQuery('.uwp-auth-modal .modal-content .uwp_forgot_submit');
    $button_text = $button.html();
    jQuery.ajax({
        type: "POST",
        url: uwp_localize_data.ajaxurl,
        data: data,
        beforeSend: function() {
            $button.html('<i class="fas fa-circle-notch fa-spin"></i> ' + $button_text).prop('disabled', true);// disable submit
            jQuery('.uwp-auth-modal .modal-content .modal-error').html(''); // clear error messages
            return uwp_maybe_check_recaptcha('forgot');
        },
        success: function(data) {
            if(data.success){
                $button.html($button_text).prop('disabled', true);// remove spinner
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data);
                setTimeout(function(){
                    jQuery('.uwp-auth-modal').modal('hide');
                }, 2000);
            }else if(data.success===false){
                jQuery('.uwp-auth-modal .modal-content .modal-error').html(data.data);
                $button.html($button_text).prop('disabled', false);// enable submit
                uwp_maybe_reset_recaptcha();
            }
            uwp_init_auth_modal();
        }
    });
}

/**
 * A password strength indicator.
 *
 * @param $pass1
 * @param $pass2
 * @param $strengthResult
 * @param $submitButton
 * @param blacklistArray
 * @returns {*|number}
 */
function uwp_checkPasswordStrength( $pass1,
                                    $pass2,
                                    $strengthResult,
                                    $submitButton,
                                    blacklistArray ) {
    var pass1 = $pass1.val();
    var pass2 = $pass2.val();

    // maybe insert
    if(!jQuery('#uwp-password-strength').length && pass1){
        if($pass2.length){
            $container = $pass2.closest('.uwp-password-wrap');
        }else{
            $container = $pass1.closest('.uwp-password-wrap');
        }
        $container.append( '<div class="progress mt-1"><div id="uwp-password-strength" class="progress-bar" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0;"></div></div>' );
        $strengthResult = jQuery('#uwp-password-strength');
    }else if(!pass1 && !pass2){
        $strengthResult.parent().remove();
    }

    if ( parseInt(uwp_localize_data.uwp_pass_strength) > 0 ) {
        $submitButton.attr('disabled', 'disabled');
    }

    // Reset the form & meter
    $strengthResult.removeClass( 'short bad good strong bg-warning bg-success bg-danger' );

    // Extend our blacklist array with those from the inputs & site data
    blacklistArray = blacklistArray.concat( wp.passwordStrength.userInputDisallowedList() );

    // Get the password strength
    var strength = wp.passwordStrength.meter( pass1, blacklistArray, pass2 );

    // Add the strength meter results
    switch ( strength ) {

        case -1:
            $strengthResult.addClass( 'short bg-danger' ).html( pwsL10n.unknown );
            break;

        case 2:
            $strengthResult.addClass( 'bad bg-danger' ).html( pwsL10n.bad ).width('50%');
            break;

        case 3:
            $strengthResult.addClass( 'good bg-warning' ).html( pwsL10n.good ).width('75%');
            break;

        case 4:
            $strengthResult.addClass( 'strong bg-success' ).html( pwsL10n.strong ).width('100%');
            break;

        case 5:
            $strengthResult.addClass( 'short bg-danger' ).html( pwsL10n.mismatch ).width('25%');
            break;

        default:
            $strengthResult.addClass( 'short bg-danger' ).html( pwsL10n.short ).width('25%');

    }

    // set the status of the submit button
    if ( parseInt(uwp_localize_data.uwp_pass_strength) > 0) {
        if($pass2.length){
            $container = $pass2.closest('.uwp-password-wrap');
        }else{
            $container = $pass1.closest('.uwp-password-wrap');
        }
        $container.find('small').remove();

        if(4 == parseInt(uwp_localize_data.uwp_pass_strength) && strength === 4){
            $submitButton.removeAttr( 'disabled' );
        } else if(3 == parseInt(uwp_localize_data.uwp_pass_strength) && (strength === 3 || strength === 4)){
            $submitButton.removeAttr( 'disabled' );
        } else {
            $container.append("<small class='text-danger'>"+uwp_localize_data.uwp_strong_pass_msg+"</small>");
        }
    }

    return strength;
}

/**
 * Prevent onclick affecting parent elements.
 *
 * @param e
 */
function uwp_cancelBubble(e){
    var evt = e ? e:window.event;
    if (evt.stopPropagation)    evt.stopPropagation();
    if (evt.cancelBubble!=null) evt.cancelBubble = true;
}

function uwp_gd_delete_post($post_id){
    var message = geodir_params.my_place_listing_del;
    if (confirm(message)) {

        jQuery.ajax({
            url: uwp_localize_data.ajaxurl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'geodir_user_delete_post',
                security: geodir_params.basic_nonce,
                post_id: $post_id
            },
            timeout: 20000,
            success: function(data) {

                if(data.success){
                    var $modal_content = '<div class="alert alert-success m-0"><i class="fas fa-check-circle"></i> '+ data.data.message +'</div>';
                }else{
                    var $modal_content = '<div class="alert alert-danger m-0"><i class="fas fa-exclamation-circle"></i> '+ data.data.message +'</div>';
                }

                var $modal = '<div class="modal fade uwp-gd-modal bsui" tabindex="-1" role="dialog" aria-labelledby="uwp-gd-modal-title" aria-hidden="true">' +
                    '<div class="modal-dialog modal-dialog-centered">' +
                    '<div class="modal-content">' +
                    $modal_content +
                    '</div></div></div>';

                if(!jQuery('.uwp-gd-modal').length){
                    jQuery('body').append($modal);
                }else{
                    jQuery('.uwp-gd-modal .modal-content').html($modal_content);
                }

                // jQuery('.uwp-gd-modal').modal();

                if ( window.bootstrap && window.bootstrap.Modal ) {
                    var authModal = new window.bootstrap.Modal(document.querySelector('.uwp-gd-modal'));
                    authModal.show();
                } else {
                    jQuery('.uwp-gd-modal').modal();
                }

                if(data.success){
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                }
            }
        });

        return true;
    } else {
        return false;
    }
}

/**
 * Use the same two-step AJAX login flow on an in-page form as the login modal.
 * This lets Wordfence validate the password first and return a separate 2FA form.
 */
(function ($) {
    $(document).ready(function () {
        if (!uwp_localize_data.wordfence_2fa_active) {
            return;
        }

        $('form.uwp-login-form').each(function () {
            var $form = $(this);

            if ($form.closest('#uwp_login_modal, .uwp-auth-modal').length) {
                return;
            }

            $form.on('submit.uwpPageLogin', function (e) {
                e.preventDefault();
                uwp_page_login_process($form);
            });
        });
    });

    function uwp_page_login_process($form) {
        var $submit = $form.find('.uwp_login_submit');
        var buttonText = $submit.html();

        $form.prev('.alert').remove();
        $submit.prop('disabled', true);

        $.post(uwp_localize_data.ajaxurl, $form.serialize() + '&action=uwp_ajax_login', function (response) {
            if (typeof response === 'string') {
                response = $.parseJSON(response);
            }

            if (response.success === true && response.data && response.data.is_2fa) {
                var $twoFactorMarkup = $(response.data.html);
                var twoFactorSelector = 'form.validate_2fa_form, form.validate_2fa_backup_codes_form';
                var $twoFactorForms = $twoFactorMarkup.filter(twoFactorSelector).add($twoFactorMarkup.find(twoFactorSelector));
                var $twoFactorForm = $twoFactorForms.filter('form.validate_2fa_form').first();

                $form.replaceWith($twoFactorMarkup);
                $twoFactorForms.each(function () {
                    bind_2fa_form($(this));
                });
                $twoFactorForm.find('.uwp-2fa-email-resend').on('click.uwpPageLogin2fa', function (e) {
                    e.preventDefault();
                    post_2fa_form($twoFactorForm, '&wp-2fa-email-code-resend=1', $(this));
                });
                $twoFactorForm.find('input:visible:enabled:first').trigger('focus');
                return;
            }

            if (response.success === true) {
                if (response.data && response.data.message) {
                    $form.before(response.data.message);
                }
                window.setTimeout(function () {
                    if (response.data && response.data.redirect) {
                        window.location.href = response.data.redirect;
                    } else {
                        window.location.reload();
                    }
                }, 1000);
                return;
            }

            $form.before(response.data && response.data.message ? response.data.message : response.message);
            $submit.html(buttonText).prop('disabled', false);
            document.dispatchEvent(new Event('ayecode_reset_captcha'));
        }).fail(function () {
            $submit.html(buttonText).prop('disabled', false);
        });
    }

    function bind_2fa_form($form) {
        $form.on('submit.uwpPageLogin2fa', function (e) {
            e.preventDefault();
            post_2fa_form($form, '');
        });
    }

    function post_2fa_form($form, fields, $button) {
        var $submit = $button && $button.length ? $button : $form.find('.uwp-2fa-submit');
        $form.prev('.alert').remove();
        $submit.prop('disabled', true);

        $.post(uwp_localize_data.ajaxurl, $form.serialize() + '&action=uwp_ajax_login_process_2fa' + fields, function (response) {
            if (typeof response === 'string') {
                response = $.parseJSON(response);
            }

            $form.before(response.data && response.data.message ? response.data.message : response.message);

            if (response.success === true) {
                window.setTimeout(function () {
                    if (response.data && response.data.redirect) {
                        window.location.href = response.data.redirect;
                    } else {
                        window.location.reload();
                    }
                }, 1000);
            } else {
                $submit.prop('disabled', false);
            }
        }).fail(function () {
            $submit.prop('disabled', false);
        });
    }
})(jQuery);