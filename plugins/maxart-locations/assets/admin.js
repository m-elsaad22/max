(function ($) {
  var previewedFingerprint = null;
  var lastPreview = null;

  function sortedValues(selector) {
    return $(selector).map(function () { return String(this.value); }).get().slice().sort();
  }

  function selectionFingerprint() {
    // Status is intentionally excluded: it is re-read at confirmation time.
    return JSON.stringify({
      countries: sortedValues('#maxart-generator-form input[name="countries[]"]:checked'),
      cities: sortedValues('#maxart-generator-form input[name="cities[]"]:checked'),
      services: sortedValues('#maxart-generator-form input[name="services[]"]:checked'),
      types: sortedValues('#maxart-generator-form input[name="types[]"]:checked'),
      lang: String($('#maxart-generator-form input[name="lang"]:checked').val() || '')
    });
  }

  function currentStatus() {
    return String($('#maxart-generator-form input[name="status"]:checked').val() || 'draft');
  }

  function langLabel(lang) {
    if (lang === 'en') return 'English';
    if (lang === 'both') return 'Both (Arabic + English)';
    return 'Arabic';
  }

  function statusLabel(status) {
    return status === 'publish' ? 'Published' : 'Draft';
  }

  function typeLabels(types) {
    var map = { country: 'Country homepage', city: 'City homepage', service: 'Service-in-city' };
    return (types || []).map(function (t) { return map[t] || t; }).join(', ') || '(none)';
  }

  function collectForm() {
    var $f = $('#maxart-generator-form');
    return {
      nonce: $f.find('[name="maxart_preview_nonce"]').val(),
      countries: $f.find('input[name="countries[]"]:checked').map(function () { return this.value; }).get(),
      cities: $f.find('input[name="cities[]"]:checked').map(function () { return this.value; }).get(),
      services: $f.find('input[name="services[]"]:checked').map(function () { return this.value; }).get(),
      types: $f.find('input[name="types[]"]:checked').map(function () { return this.value; }).get(),
      lang: $f.find('input[name="lang"]:checked').val(),
      status: $f.find('input[name="status"]:checked').val(),
      publish_ack: $f.find('#maxart-publish-ack').is(':checked') ? '1' : '0'
    };
  }

  function syncPublishAckVisibility() {
    var isPublish = currentStatus() === 'publish';
    $('#maxart-publish-ack-wrap').prop('hidden', !isPublish);
    if (!isPublish) {
      $('#maxart-publish-ack').prop('checked', false);
    }
  }

  function setGenerateEnabled(enabled) {
    var $btn = $('#maxart-run-generate');
    $btn.prop('disabled', !enabled);
    $btn.attr('title', enabled ? 'Generate with confirmation' : 'Run Preview first');
  }

  function invalidateGenerate(reason) {
    previewedFingerprint = null;
    lastPreview = null;
    setGenerateEnabled(false);
    if (reason) {
      $('#maxart-generate-hint').text(reason);
    } else {
      $('#maxart-generate-hint').text(MaxArtLocationsAdmin.i18n.previewRequired);
    }
  }

  function refreshGenerateAvailability() {
    if (!previewedFingerprint) {
      setGenerateEnabled(false);
      return;
    }
    if (previewedFingerprint !== selectionFingerprint()) {
      invalidateGenerate(MaxArtLocationsAdmin.i18n.selectionChanged);
      return;
    }
    setGenerateEnabled(true);
    $('#maxart-generate-hint').text('Preview matches the current selection. Generate will ask for confirmation.');
  }

  function renderSection(title, rows, fields) {
    if (!rows || !rows.length) {
      return '<h3>' + title + ' (0)</h3><p>None.</p>';
    }
    var html = '<h3>' + title + ' (' + rows.length + ')</h3><table><thead><tr>';
    fields.forEach(function (f) { html += '<th>' + f + '</th>'; });
    html += '</tr></thead><tbody>';
    rows.forEach(function (row) {
      html += '<tr>';
      fields.forEach(function (f) {
        var val = '';
        if (f === 'URL') val = row.url || '';
        else if (f === 'Type') val = row.type || '';
        else if (f === 'Lang') val = row.lang || '';
        else if (f === 'Title') val = row.title || '';
        else if (f === 'Identity') val = row.identity || '';
        else if (f === 'Reason') val = row.reason || '';
        html += '<td>' + $('<div>').text(val).html() + '</td>';
      });
      html += '</tr>';
    });
    html += '</tbody></table>';
    return html;
  }

  function confirmGenerate() {
    if (!lastPreview || previewedFingerprint !== selectionFingerprint()) {
      window.alert(MaxArtLocationsAdmin.i18n.previewRequired);
      invalidateGenerate(MaxArtLocationsAdmin.i18n.selectionChanged);
      return;
    }

    // Re-read status at confirmation time (requirement).
    var statusNow = currentStatus();
    var form = collectForm();
    var createCount = (lastPreview.totals && typeof lastPreview.totals.create === 'number')
      ? lastPreview.totals.create
      : ((lastPreview.create || []).length);

    if (statusNow === 'publish' && form.publish_ack !== '1') {
      window.alert(MaxArtLocationsAdmin.i18n.publishAckRequired);
      return;
    }

    if (createCount < 1) {
      window.alert(MaxArtLocationsAdmin.i18n.nothingToCreate);
      return;
    }

    var message = MaxArtLocationsAdmin.i18n.confirmTitle + '\n\n' +
      'Language: ' + langLabel(form.lang) + '\n' +
      'Status: ' + statusLabel(statusNow) + '\n' +
      'Page types: ' + typeLabels(form.types) + '\n' +
      'Pages to create: ' + createCount + '\n\n' +
      MaxArtLocationsAdmin.i18n.confirmProceed;

    if (!window.confirm(message)) {
      return;
    }

    // Safety UI complete. This build still does not write pages (agent/Stage-3 gate).
    window.alert(MaxArtLocationsAdmin.i18n.generateNotWired);
  }

  $(function () {
    if (!$('#maxart-generator-form').length) {
      return;
    }

    $('#maxart-generator-form').attr('autocomplete', 'off');
    syncPublishAckVisibility();
    invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);

    $('.maxart-select-cities').on('click', function () {
      var id = $(this).data('country');
      $('.maxart-city-cb[data-country="' + id + '"]').prop('checked', true);
      refreshGenerateAvailability();
    });
    $('.maxart-clear-cities').on('click', function () {
      var id = $(this).data('country');
      $('.maxart-city-cb[data-country="' + id + '"]').prop('checked', false);
      refreshGenerateAvailability();
    });
    $('#maxart-select-services').on('click', function () {
      $('input[name="services[]"]').prop('checked', true);
      refreshGenerateAvailability();
    });

    $('#maxart-generator-form').on('change input', 'input', function () {
      if ($(this).attr('name') === 'status' || $(this).attr('id') === 'maxart-publish-ack') {
        syncPublishAckVisibility();
        return;
      }
      refreshGenerateAvailability();
    });

    $('#maxart-run-generate').on('click', function (e) {
      e.preventDefault();
      confirmGenerate();
    });

    $('#maxart-run-preview').on('click', function () {
      var fingerprint = selectionFingerprint();
      var data = collectForm();
      data.action = 'maxart_preview_generate';
      setGenerateEnabled(false);
      $('#maxart-preview-out').html('<p>Running read-only preview…</p>');
      $.post(MaxArtLocationsAdmin.ajaxUrl, data)
        .done(function (resp) {
          if (!resp || !resp.success) {
            invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);
            $('#maxart-preview-out').html('<p class="maxart-bad">Preview failed.</p>');
            return;
          }
          var d = resp.data;
          lastPreview = d;
          previewedFingerprint = fingerprint;
          // If the user changed selection during the request, keep Generate disabled.
          refreshGenerateAvailability();

          var html = '';
          html += '<p><strong>' + MaxArtLocationsAdmin.i18n.previewOnly + '</strong></p>';
          html += '<p>Writes: ' + d.writes +
            ' · Pages before: ' + d.page_count_before +
            ' · Pages after: ' + d.page_count_after +
            ' · Delta: ' + d.page_count_delta + '</p>';
          html += renderSection('Would create', d.create, ['Type', 'Lang', 'Title', 'URL', 'Identity']);
          html += renderSection('Skip (already generated)', d.skip, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection('Blocked (EN gate / validation)', d.blocked, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection('Conflicts', d.conflicts, ['Type', 'Lang', 'URL', 'Reason']);
          $('#maxart-preview-out').html(html);
        })
        .fail(function () {
          invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);
          $('#maxart-preview-out').html('<p class="maxart-bad">AJAX error.</p>');
        });
    });
  });
})(jQuery);
