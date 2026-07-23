(function ($) {
  let sending = false;

  $('.xsmscore-box-head').on('click', function () {
    const parent = $(this).parent('.xsmscore-box');
    parent.toggleClass('box-open');
    const slug = parent.attr('data-type') || false;
    if (slug && window.localStorage) {
      if (parent.hasClass('box-open')) {
        window.localStorage.setItem('xsmscore-box-status-' + slug, 'open');
      } else {
        window.localStorage.removeItem('xsmscore-box-status-' + slug);
      }
    }
    return false;
  });

  $('.xsmscore-send-type-item').each(function () {
    if ($(this).hasClass('item-selected')) {
      send_type_select_init(this);
    }
  });
  $('.xsmscore-send-type-item').on('click', function () {
    $('.platform-message').remove();
    send_type_select_init(this);
    return false;
  });

  function send_type_select_init(element) {
    let sms_type = $(element).attr('data-type') || false;
    if (sms_type) {
      $(element).parent('.xsmscore-send-type').find('.xsmscore-send-type-item').removeClass('item-selected');
      $(element).addClass('item-selected');

      if (sms_type == 'pattern') {
        $(element)
          .parents('.xsmscore-box-contents')
          .find('.xsmscore-fields-text')
          .hide();
        $(element)
          .parents('.xsmscore-box-contents')
          .find('.xsmscore-fields-pattern')
          .fadeIn(200);
        $(element).parents('.xsmscore-sms-config-form').find('input[name="is_pattern"]').val('yes');
      } else {
        $(element)
          .parents('.xsmscore-box-contents')
          .find('.xsmscore-fields-text')
          .fadeIn(200);
        $(element)
          .parents('.xsmscore-box-contents')
          .find('.xsmscore-fields-pattern')
          .hide();
        $(element).parents('.xsmscore-sms-config-form').find('input[name="is_pattern"]').val('no');
      }
    }
  }

  $('.xsmscore-sms-config-form').on('submit', function () {
    if (sending == false) {
      sending = true;
      const submit = $(this).find('button[type=submit]');
      submit.attr('disabled', 'disabled');
      $('.platform-message').remove();
      $('.text-sms-block-response').hide();
      $.post('?xsmscore-api=sms-config', $(this).serialize(), function (res) {
        sending = false;
        submit.removeAttr('disabled');
        if (res.success == true) {
          if (res.message) {
            submit.after('<div style="flex:0 0 100%;margin-top: 20px;" class="platform-message flex flex-r"><div class="notice notice-success is-dismissible" style="margin:0;"><p>' + res.message + '</p><button type="button" class="notice-dismiss" onclick="jQuery(this).parents(\'.platform-message\').remove();"></button></div></div>');
          }
        }

      }).fail(function () {
        sending = false;
        submit.removeAttr('disabled');
      });
    }
    return false;
  });

  $('.xsmscore-sms-text-var').on('click', function () {
    let element = $(this).find('.xsmscore-sms-text-var-copy');
    let value = element.attr('data-value') || false;
    if (value) {

      element.addClass('copy-success');
      textCopy(value);
      setTimeout(function () {
        element.removeClass('copy-success');
      }, 2000);
    }
  });

  function fallbackCopyTextToClipboard(text) {
    let textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.top = "0";
    textArea.style.left = "0";
    textArea.style.position = "fixed";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
      document.execCommand('copy');
    } catch (err) { }
    document.body.removeChild(textArea);
  }
  function textCopy(text) {
    if (!navigator.clipboard) {
      fallbackCopyTextToClipboard(text);
      return;
    }
    navigator.clipboard.writeText(text);
  }


  pattern_vars_select_init();
  $('.xsmscore-pattern-select-var').on('click', function () {
    $(this).toggleClass('item-selected');
    pattern_vars_select_init();
  });
  function pattern_vars_select_init() {
    $('.xsmscore-pattern-fields').each(function () {
      const fieldsElement = $(this);
      fieldsElement.find('.xsmscore-pattern-fields-wrapper').html('');
      const placeholderText = fieldsElement.attr('data-placeholder') || 'Varaible';

      let selectVars = [];
      let i = 100;
      fieldsElement.find('.xsmscore-pattern-select-var.item-selected').each(function () {
        let index = $(this).attr('data-order') || false;
        if (index) {
          selectVars[index] = this;
        } else {
          selectVars[i] = this;
        }
        i++;
      });

      $.each(selectVars, function () {
        let var_name = $(this).attr('data-var-name') || false;
        let var_value = $(this).attr('data-var-value') || '';
        let var_title = $(this).children('span').text();

        if (var_name) {
          let fieldId = Math.floor(Math.random() * 1000);
          let template = '<div class="xsmscore-pattern-field flex flex-r flex-icenter">';
          template += '<div class="xsmscore-pattern-field-sortable flex flex-center">';
          template += '<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none"><path d="M3 7H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path><path d="M3 12H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path><path d="M3 17H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path></svg>';
          template += '</div>';
          template += '<label for="pattern_var_' + fieldId + '" class="xsmscore-pattern-field-title">';
          template += var_title;
          template += '</label>';
          template += '<div class="xsmscore-pattern-field-input flex flex-c">';
          template += '<input type="hidden" name="pattern_vars_names[]" id="pattern_var_name_' + fieldId + '">';
          template += '<input type="text" name="pattern_vars[]" class="pattern_var__input" id="pattern_var_' + fieldId + '" data-var-name="' + var_name + '" placeholder="' + placeholderText + '">';
          template += '</div>';
          template += '<div class="xsmscore-pattern-field-delete flex flex-center" data-var-name="' + var_name + '">';
          template += '<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="none"> <path d="M9.1709 4C9.58273 2.83481 10.694 2 12.0002 2C13.3064 2 14.4177 2.83481 14.8295 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path> <path d="M20.5001 6H3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path> <path d="M18.8332 8.5L18.3732 15.3991C18.1962 18.054 18.1077 19.3815 17.2427 20.1907C16.3777 21 15.0473 21 12.3865 21H11.6132C8.95235 21 7.62195 21 6.75694 20.1907C5.89194 19.3815 5.80344 18.054 5.62644 15.3991L5.1665 8.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path> <path d="M9.5 11L10 16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path> <path d="M14.5 11L14 16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path> </svg>';
          template += '</div>';
          template += '</div>';
          fieldsElement.find('.xsmscore-pattern-fields-wrapper').append(template);
          $('#pattern_var_' + fieldId).val(var_value);
          $('#pattern_var_name_' + fieldId).val(var_name);
        }
      });
    });

    $('.xsmscore-pattern-fields-wrapper').sortable({
      handle: '.xsmscore-pattern-field-sortable',
      axis: 'y'
    });

    $('.xsmscore-pattern-field-delete').unbind('click').on('click', function () {
      let var_name = $(this).attr('data-var-name') || false;
      if (var_name) {
        $(this).parents('.xsmscore-pattern-fields').find('.xsmscore-pattern-select-var[data-var-name="' + var_name + '"]').removeClass('item-selected');
        $(this).parent('.xsmscore-pattern-field').slideUp(100, function () {
          $(this).remove();
        });

        return false;
      }
    });

    $('.pattern_var__input').unbind('keyup').on('keyup', function () {
      let var_name = $(this).attr('data-var-name') || false;
      if (var_name) {
        $(this).parents('.xsmscore-pattern-fields').find('.xsmscore-pattern-select-var[data-var-name="' + var_name + '"]').attr('data-var-value', $(this).val());
      }
    });

  }

  $('.test_sms_phone').on('keydown', function (e) {
    if (e.keyCode == 13) {
      $(this).parent('.text-sms-block-form').find('.test_sms_submit').click();
      return false;
    }
  });

  const sms_text_phone_key = 'xsmscore/platform/sms_test_send/phone';
  $('.test_sms_phone').on('keyup', function () {
    if (window.localStorage) {
      window.localStorage.setItem(sms_text_phone_key, $(this).val());
    }
    $('.test_sms_phone').val($(this).val());
  });

  if (window.localStorage && window.localStorage.getItem(sms_text_phone_key)) {
    $('.test_sms_phone').val(window.localStorage.getItem(sms_text_phone_key));
  }

  $('.test_sms_submit').on('click', function () {
    if (sending == false) {
      sending = true;
      const submit = $(this);
      const responseElement = $(this).parents('.text-sms-block').find('.text-sms-block-response');
      submit.attr('disabled', 'disabled');
      responseElement.hide();
      $('.platform-message').remove();
      let to = $(this).parent('.text-sms-block-form').find('.test_sms_phone').val();
      let sms_type = $(this).parents('.xsmscore-sms-config-form').find('input[name="sms_type"]').val();
      let gateway_id = $(this).parents('.xsmscore-sms-config-form').find('input[name="gateway_id"]').val();
      $.post('?xsmscore-api=sms-test-send', { to, sms_type, gateway_id }, function (res) {
        submit.removeAttr('disabled');
        sending = false;
        responseElement.show();
        if (res.data && res.data.result) {
          responseElement.find('.text-sms-block-response-value').html(res.data.result);
        } else {
          responseElement.find('.text-sms-block-response-value').html(res.message || 'fail');
        }
      }).fail(function () {
        submit.removeAttr('disabled');
        sending = false;
        responseElement.show();
        responseElement.find('.text-sms-block-response-value').html('fail');
      });
    }
    return false;
  });

  $('.text-sms-block-response-close').on('click', function () {
    $(this).parents('.text-sms-block').find('.text-sms-block-response').hide();
    return false;
  });

  $('.xsmscore-type-status-item.item-selected').each(function () {
    item_status_init(this);
  });
  $('.xsmscore-type-status-item').on('click', function (e) {
    e.stopPropagation();
    if (sending == false) {
      item_status_init(this, true);
    }
    return false;
  });

  function item_status_init(element, submit_form) {
    let value = $(element).attr('data-value') || false;
    const form = $(element).parents('.xsmscore-sms-config-form');
    let type_slug = form.attr('data-type') || false;
    const parent = $(element).parent('.xsmscore-type-status');
    if (value && type_slug) {
      parent.find('.xsmscore-type-status-item').removeClass('item-selected');
      if (value == 'active') {
        parent.find('.xsmscore-type-status-item.item-active').addClass('item-selected');
        form.find('input[name="status"]').val('active');
        $('.xsmscore-sms-config-form-support-' + type_slug).find('input[name="status"]').val('active');
        form.find('.text-sms-block').show();
        $('.xsmscore-sms-config-form-support-' + type_slug).find('.text-sms-block').show();
        $('.xsmscore-sms-config-form-support-' + type_slug).find('.xsmscore-deactive-status').hide();
      } else {
        parent.find('.xsmscore-type-status-item.item-deactive').addClass('item-selected');
        form.find('input[name="status"]').val('deactive');
        $('.xsmscore-sms-config-form-support-' + type_slug).find('input[name="status"]').val('deactive');
        form.find('.text-sms-block').hide();
        $('.xsmscore-sms-config-form-support-' + type_slug).find('.text-sms-block').hide();
        $('.xsmscore-sms-config-form-support-' + type_slug).find('.xsmscore-deactive-status').show();
      }
      if (submit_form == true) {
        form.submit();
      }
    }
  }


  box_open_status_handle();
  function box_open_status_handle() {
    if (window.localStorage) {
      $('.xsmscore-box').each(function () {
        const slug = $(this).attr('data-type') || false;
        if (slug) {
          const is_open = window.localStorage.getItem('xsmscore-box-status-' + slug) == 'open';
          if (is_open) {
            $(this).addClass('box-open');
          }
        }
      });
    }
  }


  $('.xsmscore-type-settings-button').on('click', function (e) {
    e.stopPropagation();
    const slug = $(this).attr('data-slug');
    const gatewayId = $(this).attr('data-gateway');
    const supportGatewayId = $(this).attr('data-support-gateway');
    const typeTitle = $(this).attr('data-type-title');

    if (!slug) {
      return false;
    }

    const form = $('#xsmscore-type-settings-form');

    form.find('input[name="slug"]').val(slug);
    form.find('select[name="custom_gateway_name"]').val(gatewayId);
    form.find('select[name="custom_support_gateway_name"]').val(supportGatewayId);
    $('#xsmscore-type-settings-popup-title').text(typeTitle);

    $('select').select2({ width: '100%' });

    $('#xsmscore-type-settings-popup').fadeIn(200);
    return false;
  });

  $('#xsmscore-type-settings-form').on('submit', function () {
    $.post('?xsmscore-api=sms-config-gateway-change', $(this).serialize(), function (res) {
      if (res.message) {
        alert(res.message);
      }
      if (res.success) {
        window.location.reload();
      }
    }).fail(function () {
      alert('error');
    });
    return false;
  });

  $('.xsmscore-type-settings-popup-close').on('click', function () {
    $('#xsmscore-type-settings-popup').fadeOut(200);
    $('#xsmscore-type-settings-form').find('input[name="slug"]').val('');
    return false;
  });

  $(document).ready(function () {
    $('select').select2({ width: '100%' });
  });
})(jQuery);