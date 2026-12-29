(function ($) {
    'use strict';

    var cfg = window.tavStorytellerForm || {};
    var i18n = cfg.i18n || {};
    var ajaxurl = cfg.ajaxurl || (typeof tavData !== 'undefined' ? tavData.ajaxurl : '');
    var nonce = cfg.nonce || (typeof tavData !== 'undefined' ? tavData.nonce : '');

    function nextIndex($container) {
        var max = -1;
        $container.children('.tav-repeater-row').each(function () {
            var idx = parseInt($(this).attr('data-index'), 10);
            if (!isNaN(idx) && idx > max) {
                max = idx;
            }
        });
        return max + 1;
    }

    function cloneTemplate(templateId, index) {
        var tpl = document.getElementById(templateId);
        if (!tpl) {
            return $();
        }
        var html = tpl.innerHTML.replace(/9999/g, String(index));
        var $row = $(html);
        $row.attr('data-index', index);
        return $row;
    }

    function showErrors(messages) {
        var $box = $('#tav-form-client-errors');
        if (!$box.length) {
            return;
        }
        if (!messages.length) {
            $box.prop('hidden', true).empty();
            return;
        }
        var items = messages.map(function (msg) {
            return '<li>' + $('<div>').text(msg).html() + '</li>';
        }).join('');
        $box.html('<strong>Fix these before saving:</strong><ul>' + items + '</ul>').prop('hidden', false);
        $box[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function markInvalid($el, on) {
        $el.toggleClass('tav-input-error', !!on);
        $el.closest('.tav-form-group').toggleClass('tav-st-invalid', !!on);
    }

    function validate() {
        var messages = [];
        var $first = $('#first_name');
        var $country = $('#country');
        var $email = $('#contact_email');
        var $low = $('#rate_range_low');
        var $high = $('#rate_range_high');

        $('.tav-st-invalid').removeClass('tav-st-invalid');
        $('.tav-input-error').not('.tav-engagement-input').removeClass('tav-input-error');

        if (!$.trim($first.val() || '')) {
            messages.push(i18n.firstName || 'Enter a first name.');
            markInvalid($first, true);
        }
        if (!$.trim($country.val() || '')) {
            messages.push(i18n.country || 'Select a country.');
            markInvalid($country, true);
        }
        if (!$('input[name="languages[]"]:checked').length) {
            messages.push(i18n.languages || 'Select at least one language.');
        }

        var email = $.trim($email.val() || '');
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            messages.push(i18n.email || 'Enter a valid contact email, or leave it blank.');
            markInvalid($email, true);
        }

        var low = $.trim($low.val() || '');
        var high = $.trim($high.val() || '');
        if (low !== '' && high !== '' && parseInt(high, 10) < parseInt(low, 10)) {
            messages.push(i18n.rateRange || 'Rate range high cannot be lower than rate range low.');
            markInvalid($high, true);
        }

        var complete = 0;
        var pairError = false;
        $('#platforms-container .tav-platform-row').each(function () {
            var platform = $.trim($(this).find('select[name*="[platform_name]"]').val() || '');
            var handle = $.trim($(this).find('input[name*="[handle]"]').val() || '');
            if (!platform && !handle) {
                return;
            }
            if (!platform || !handle) {
                pairError = true;
                markInvalid($(this).find('select[name*="[platform_name]"], input[name*="[handle]"]'), true);
                return;
            }
            complete += 1;
        });
        if (pairError) {
            messages.push(i18n.platformPair || 'Each platform row needs both a network and a handle.');
        } else if (complete < 1) {
            messages.push(i18n.platform || 'Add at least one platform with a handle.');
            markInvalid($('#platforms-container .tav-platform-row').first().find('select[name*="[platform_name]"], input[name*="[handle]"]'), true);
        }

        showErrors(messages);
        return messages.length === 0;
    }

    function showDedup(html) {
        var $b = $('#tav-dedup-banner');
        if (!html) {
            $b.prop('hidden', true).empty();
            return;
        }
        $b.html(html).prop('hidden', false);
    }

    function lookupHandle($row) {
        if (!ajaxurl || !nonce) {
            return;
        }
        var platform = $row.find('select[name*="[platform_name]"]').val();
        var handle = $row.find('input[name*="[handle]"]').val();
        if (!platform || !handle) {
            return;
        }
        $.post(ajaxurl, {
            action: 'tav_lookup_platform_handle',
            nonce: nonce,
            platform: platform,
            handle: handle,
            exclude: $('input[name="post_id"]').val() || 0
        }, function (res) {
            if (!res || !res.success || !res.data || !res.data.match) {
                return;
            }
            var m = res.data.match;
            showDedup(
                '<strong>' + (i18n.handleExists || 'This handle already exists.') + '</strong> ' +
                '<a href="' + m.url + '">' + m.title + '</a>'
            );
        });
    }

    var nameTimer;
    function lookupName() {
        if (!ajaxurl || !nonce) {
            return;
        }
        clearTimeout(nameTimer);
        nameTimer = setTimeout(function () {
            $.post(ajaxurl, {
                action: 'tav_lookup_creator_name',
                nonce: nonce,
                first_name: $('#first_name').val(),
                last_name: $('#last_name').val(),
                exclude: $('input[name="post_id"]').val() || 0
            }, function (res) {
                if (!res || !res.success || !res.data || !res.data.matches || !res.data.matches.length) {
                    return;
                }
                var links = res.data.matches.map(function (m) {
                    return '<a href="' + m.url + '">' + m.title + '</a>';
                }).join(', ');
                showDedup('<strong>' + (i18n.similarName || 'A similar name is already on the roster.') + '</strong> ' + links);
            });
        }, 400);
    }

    $(function () {
        var $form = $('#tav-storyteller-form');
        if (!$form.length) {
            return;
        }

        $('#add-platform').on('click', function () {
            var index = nextIndex($('#platforms-container'));
            var $row = cloneTemplate('tav-platform-row-template', index);
            $row.find('input[name*="[figures_as_of]"]').val(cfg.today || '');
            $row.find('input[name*="[sample_size]"]').val('12');
            $('#platforms-container').append($row);
        });

        $('#add-sample-work').on('click', function () {
            var index = nextIndex($('#sample-work-container'));
            $('#sample-work-container').append(cloneTemplate('tav-sample-row-template', index));
        });

        $(document).on('click', '.tav-st-card-remove', function () {
            $(this).closest('.tav-repeater-row').remove();
        });

        $('#platforms-container').on('blur', 'input[name*="[handle]"]', function () {
            lookupHandle($(this).closest('.tav-platform-row'));
        });
        $('#platforms-container').on('change', 'select[name*="[platform_name]"]', function () {
            lookupHandle($(this).closest('.tav-platform-row'));
        });
        $('#first_name, #last_name').on('blur', lookupName);

        $('#platforms-container').on('input', '.tav-engagement-input', function () {
            var $input = $(this);
            var rate = parseFloat($input.val());
            var $row = $input.closest('.tav-platform-row');
            $row.find('.tav-inline-warning').remove();
            $input.removeClass('tav-input-error tav-input-warning');
            if (isNaN(rate)) {
                return;
            }
            if (rate > 40) {
                $input.addClass('tav-input-error');
                $input.after('<span class="tav-inline-warning tav-inline-warning--error">' + (i18n.engagementBlock || '') + '</span>');
            } else if (rate > 15) {
                $input.addClass('tav-input-warning');
                $input.after('<span class="tav-inline-warning">' + (i18n.engagementWarn || '') + '</span>');
            }
        });

        $('#profile-image-zone').on('click', function (e) {
            if ($(e.target).closest('.tav-upload-remove').length) {
                return;
            }
            if (typeof wp === 'undefined' || !wp.media) {
                window.alert(i18n.mediaUnavailable || 'Image library is not available.');
                return;
            }
            var frame = wp.media({
                title: i18n.selectImage || 'Select profile image',
                button: { text: i18n.useImage || 'Use this image' },
                multiple: false
            });
            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                var url = (attachment.sizes && attachment.sizes.thumbnail)
                    ? attachment.sizes.thumbnail.url
                    : attachment.url;
                $('#profile_image').val(attachment.id);
                $('#profile-image-preview').html(
                    '<img src="' + url + '" alt=""><button type="button" class="tav-upload-remove" id="remove-profile-image">&times;</button>'
                ).show();
                $('#profile-image-placeholder').hide();
            });
            frame.open();
        });

        $(document).on('click', '#remove-profile-image', function (e) {
            e.stopPropagation();
            $('#profile_image').val('');
            $('#profile-image-preview').hide().html('');
            $('#profile-image-placeholder').show();
        });

        $form.on('submit', function (e) {
            if (!validate()) {
                e.preventDefault();
                return false;
            }
            $('#tav-storyteller-submit').prop('disabled', true).text('Saving…');
            return true;
        });
    });
})(jQuery);
