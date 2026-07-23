(function ($) {
  let sending = false;

  $('.xsmscore-box-head').on('click', function () {
    $(this).parent('.xsmscore-box').toggleClass('box-open');
    return false;
  });

  $('#show-new-config-button').on('click', function () {
    $('#new_gateway_form').slideToggle(200);
  });

  $('#create-new-config-button').on('click', function () {
    $('#create-new-config-button').attr('disabled', 'disabled');
    const gateway = $('#select-new-gateway').val();
    $.post('?xsmscore-api=custom-config-create', { gateway }, function (res) {
      if (res.message) {
        alert(res.message);
      }
      if (res.success) {
        window.location.reload();
      }
      $('#create-new-config-button').removeAttr('disabled');
    }).fail(function () {
      alert('error');
      $('#create-new-config-button').removeAttr('disabled');
    });
  });

  $('.custom_gateway_title_input').on('input', function () {
    const gatewayId = $(this).attr('data-gateway-id');

    if (!gatewayId) {
      return;
    }

    const originalTitleEl = $('#custom_config_title_element_original_' + gatewayId);

    if (originalTitleEl.text() == $(this).val() + ':') {
      originalTitleEl.hide();
    } else {
      originalTitleEl.show();
    }

    $('#custom_config_title_element_' + gatewayId).html($(this).val())
  });

  $('.custom_gateway_save_form').on('submit', function () {
    const form = $(this);
    const submit = form.find('button[type=submit]');
    submit.attr('disabled', 'disabled');
    $.post('?xsmscore-api=custom-config-save', $(this).serialize(), function (res) {
      showNoticeMessageAfterSubmit(submit, res);
      submit.removeAttr('disabled');

      if (res.success) {
        $('#update-data-notice').removeClass('element-hidden');
      }
    }).fail(function () {
      alert('error');
      submit.removeAttr('disabled');
    });

    return false;
  });

  $('#default_gateway_select_form').on('submit', function () {
    hideNoticeMessage();
    const form = $(this);
    const submit = form.find('button[type=submit]');
    submit.attr('disabled', 'disabled');
    $.post('?xsmscore-api=gateway-select', $(this).serialize(), function (res) {
      showNoticeMessageAfterSubmit(submit, res)
      form.find('button[type=submit]').removeAttr('disabled');
    }).fail(function () {
      alert('error');
      form.find('button[type=submit]').removeAttr('disabled');
    });
    return false;
  });

  $('.custom_config_delete').on('click', function () {
    if (confirm($(this).attr('data-confirm') || 'Confirm?')) {
      const gateway_id = $(this).attr('data-gateway-id') || 0;
      $.post('?xsmscore-api=custom-config-delete', { gateway_id }, function (res) {
        if (res.message) {
          alert(res.message);
        }
        if (res.success) {
          $('#custom_gateway_wrapper-' + gateway_id).remove();
        }
      }).fail(function () {
        alert('error');
      });
    }
    return false;
  });

  let messageTimeout = null
  function showNoticeMessageAfterSubmit(submit, res) {
    if (res.message) {
      $('.platform-message').remove();
      submit.after('<div style="flex:0 0 100%;margin-top: 20px;" class="platform-message flex flex-r"><div class="notice notice-' + (res.success ? 'success' : 'error') + ' is-dismissible" style="margin:0;"><p>' + res.message + '</p><button type="button" class="notice-dismiss" onclick="jQuery(this).parents(\'.platform-message\').remove();"></button></div></div>');

      if (messageTimeout) {
        clearTimeout(messageTimeout);
      }

      messageTimeout = setTimeout(function () {
        $('.platform-message').remove();
      }, 6000);
    }
  }

  function hideNoticeMessage() {
    $('.platform-message').remove();
  }

  $(document).ready(function () {
    $('select').select2({ width: '100%' });
  });
})(jQuery);
