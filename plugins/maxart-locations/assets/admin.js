(function ($) {
  var previewedFingerprint = null;
  var lastPreview = null;

  function sortedValues(selector) {
    return $(selector).map(function () { return String(this.value); }).get().slice().sort();
  }

  function selectionFingerprint() {
    return JSON.stringify({
      countries: sortedValues('#maxart-generator-form input[name="countries[]"]:checked'),
      cities: sortedValues('#maxart-generator-form input[name="cities[]"]:checked'),
      services: sortedValues('#maxart-generator-form input[name="services[]"]:checked'),
      types: sortedValues('#maxart-generator-form input[name="types[]"]:checked'),
      lang: String($('#maxart-generator-form input[name="lang"]:checked').val() || ''),
      createParents: $('#maxart-create-parents').is(':checked') ? '1' : '0'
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
      countries: $f.find('input[name="countries[]"]:checked').map(function () { return this.value; }).get(),
      cities: $f.find('input[name="cities[]"]:checked').map(function () { return this.value; }).get(),
      services: $f.find('input[name="services[]"]:checked').map(function () { return this.value; }).get(),
      types: $f.find('input[name="types[]"]:checked').map(function () { return this.value; }).get(),
      lang: $f.find('input[name="lang"]:checked').val(),
      status: $f.find('input[name="status"]:checked').val(),
      publish_ack: $f.find('#maxart-publish-ack').is(':checked') ? '1' : '0',
      create_missing_parents: $f.find('#maxart-create-parents').is(':checked') ? '1' : '0'
    };
  }

  function syncPublishAckVisibility() {
    var isPublish = currentStatus() === 'publish';
    $('#maxart-publish-ack-wrap').prop('hidden', !isPublish);
    if (!isPublish) $('#maxart-publish-ack').prop('checked', false);
  }

  function setGenerateEnabled(enabled) {
    $('#maxart-run-generate').prop('disabled', !enabled);
  }

  function invalidateGenerate(reason) {
    previewedFingerprint = null;
    lastPreview = null;
    setGenerateEnabled(false);
    $('#maxart-generate-hint').text(reason || MaxArtLocationsAdmin.i18n.previewRequired);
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
    $('#maxart-generate-hint').text('Preview matches the current selection.');
  }

  function renderSection(title, rows, fields) {
    if (!rows || !rows.length) return '<h3>' + title + ' (0)</h3><p>None.</p>';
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
        else if (f === 'Edit') val = row.edit || '';
        else if (f === 'View') val = row.view || row.url || '';
        html += '<td>' + $('<div>').text(val).html() + '</td>';
      });
      html += '</tr>';
    });
    return html + '</tbody></table>';
  }

  function chunk(arr, size) {
    var out = [];
    for (var i = 0; i < arr.length; i += size) out.push(arr.slice(i, i + size));
    return out;
  }

  function setProgress(done, total, text) {
    var pct = total ? Math.round((done / total) * 100) : 0;
    $('#maxart-progress').prop('hidden', false);
    $('#maxart-progress .maxart-progress-bar span').css('width', pct + '%');
    $('#maxart-progress .maxart-progress-text').text(text + ' (' + done + '/' + total + ')');
  }

  function runGenerate() {
    if (!lastPreview || previewedFingerprint !== selectionFingerprint()) {
      window.alert(MaxArtLocationsAdmin.i18n.previewRequired);
      invalidateGenerate(MaxArtLocationsAdmin.i18n.selectionChanged);
      return;
    }
    var statusNow = currentStatus();
    var form = collectForm();
    var createItems = (lastPreview.create || []).slice();
    if (form.create_missing_parents === '1' && lastPreview.missing_parents && lastPreview.missing_parents.length) {
      // Prepend missing parents as create items reconstructed from identity.
      lastPreview.missing_parents.forEach(function (p) {
        var parts = String(p.identity || '').split('|');
        if (parts.length < 5) return;
        createItems.unshift({
          type: parts[0],
          lang: parts[4],
          country_id: parts[1],
          city_id: parts[2],
          service_id: parts[3],
          identity: p.identity,
          url: p.url,
          title: p.type + ' parent'
        });
      });
    }
    // Dedupe by identity.
    var seen = {};
    createItems = createItems.filter(function (item) {
      if (!item.identity || seen[item.identity]) return false;
      seen[item.identity] = true;
      return true;
    });

    if (statusNow === 'publish' && form.publish_ack !== '1') {
      window.alert(MaxArtLocationsAdmin.i18n.publishAckRequired);
      return;
    }
    if (!createItems.length) {
      window.alert(MaxArtLocationsAdmin.i18n.nothingToCreate);
      return;
    }

    var message = MaxArtLocationsAdmin.i18n.confirmTitle + '\n\n' +
      'Language: ' + langLabel(form.lang) + '\n' +
      'Status: ' + statusLabel(statusNow) + '\n' +
      'Page types: ' + typeLabels(form.types) + '\n' +
      'Pages to create: ' + createItems.length + '\n\n' +
      MaxArtLocationsAdmin.i18n.confirmProceed;
    if (!window.confirm(message)) return;

    var batches = chunk(createItems, MaxArtLocationsAdmin.batchSize || 5);
    var report = { created: [], skipped: [], failed: [] };
    var done = 0;
    var total = createItems.length;
    setProgress(0, total, MaxArtLocationsAdmin.i18n.progress);

    function sendBatch(index) {
      if (index >= batches.length) {
        setProgress(total, total, MaxArtLocationsAdmin.i18n.done);
        var html = '<h2>Generation report</h2>';
        html += renderSection('Created', report.created, ['Title', 'View', 'Edit', 'Identity']);
        html += renderSection('Skipped', report.skipped, ['Identity', 'Reason', 'View']);
        html += renderSection('Failed', report.failed, ['Identity', 'Reason']);
        $('#maxart-preview-out').html(html);
        invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);
        return;
      }
      $.post(MaxArtLocationsAdmin.ajaxUrl, {
        action: 'maxart_generate_batch',
        nonce: MaxArtLocationsAdmin.generateNonce,
        status: statusNow,
        publish_ack: form.publish_ack,
        create_missing_parents: form.create_missing_parents,
        items: JSON.stringify(batches[index])
      }).done(function (resp) {
        if (!resp || !resp.success) {
          batches[index].forEach(function (item) {
            report.failed.push({ identity: item.identity, reason: (resp && resp.data && resp.data.message) || 'Batch failed' });
          });
        } else {
          var r = resp.data.results || {};
          (r.created || []).forEach(function (row) { report.created.push(row); });
          (r.skipped || []).forEach(function (row) { report.skipped.push(row); });
          (r.failed || []).forEach(function (row) { report.failed.push(row); });
        }
        done += batches[index].length;
        setProgress(done, total, MaxArtLocationsAdmin.i18n.progress);
        sendBatch(index + 1);
      }).fail(function () {
        // retry once
        $.post(MaxArtLocationsAdmin.ajaxUrl, {
          action: 'maxart_generate_batch',
          nonce: MaxArtLocationsAdmin.generateNonce,
          status: statusNow,
          publish_ack: form.publish_ack,
          create_missing_parents: form.create_missing_parents,
          items: JSON.stringify(batches[index])
        }).done(function (resp) {
          if (resp && resp.success) {
            var r = resp.data.results || {};
            (r.created || []).forEach(function (row) { report.created.push(row); });
            (r.skipped || []).forEach(function (row) { report.skipped.push(row); });
            (r.failed || []).forEach(function (row) { report.failed.push(row); });
          } else {
            batches[index].forEach(function (item) {
              report.failed.push({ identity: item.identity, reason: 'Batch failed after retry' });
            });
          }
          done += batches[index].length;
          setProgress(done, total, MaxArtLocationsAdmin.i18n.progress);
          sendBatch(index + 1);
        }).fail(function () {
          batches[index].forEach(function (item) {
            report.failed.push({ identity: item.identity, reason: 'Network error after retry' });
          });
          done += batches[index].length;
          setProgress(done, total, MaxArtLocationsAdmin.i18n.progress);
          sendBatch(index + 1);
        });
      });
    }
    sendBatch(0);
  }

  $(function () {
    if ($('#maxart-generator-form').length) {
      $('#maxart-generator-form').attr('autocomplete', 'off');
      syncPublishAckVisibility();
      invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);

      $('.maxart-select-cities').on('click', function () {
        $('.maxart-city-cb[data-country="' + $(this).data('country') + '"]').prop('checked', true);
        refreshGenerateAvailability();
      });
      $('.maxart-clear-cities').on('click', function () {
        $('.maxart-city-cb[data-country="' + $(this).data('country') + '"]').prop('checked', false);
        refreshGenerateAvailability();
      });
      $('#maxart-select-services').on('click', function () {
        $('input[name="services[]"]').prop('checked', true);
        refreshGenerateAvailability();
      });
      $('#maxart-service-search').on('input', function () {
        var q = String($(this).val() || '').toLowerCase();
        $('.maxart-service').each(function () {
          var title = String($(this).data('title') || '');
          $(this).toggle(!q || title.indexOf(q) !== -1);
        });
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
        runGenerate();
      });
      $('#maxart-run-preview').on('click', function () {
        var fingerprint = selectionFingerprint();
        var data = collectForm();
        data.action = 'maxart_preview_generate';
        data.nonce = MaxArtLocationsAdmin.previewNonce;
        setGenerateEnabled(false);
        $('#maxart-preview-out').html('<p>Running read-only preview…</p>');
        $.post(MaxArtLocationsAdmin.ajaxUrl, data).done(function (resp) {
          if (!resp || !resp.success) {
            invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);
            $('#maxart-preview-out').html('<p class="maxart-bad">Preview failed.</p>');
            return;
          }
          var d = resp.data;
          lastPreview = d;
          previewedFingerprint = fingerprint;
          refreshGenerateAvailability();
          var html = '<p><strong>' + MaxArtLocationsAdmin.i18n.previewOnly + '</strong></p>';
          html += '<p>Writes: ' + d.writes + ' · Pages before/after: ' + d.page_count_before + '/' + d.page_count_after + ' · Delta: ' + d.page_count_delta + '</p>';
          html += renderSection('Would create', d.create, ['Type', 'Lang', 'Title', 'URL', 'Identity']);
          html += renderSection('Skip', d.skip, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection('Blocked', d.blocked, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection('Conflicts', d.conflicts, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection('Missing parents', d.missing_parents || [], ['Type', 'Lang', 'URL', 'Reason']);
          $('#maxart-preview-out').html(html);
        }).fail(function () {
          invalidateGenerate(MaxArtLocationsAdmin.i18n.previewRequired);
          $('#maxart-preview-out').html('<p class="maxart-bad">AJAX error.</p>');
        });
      });
    }

    $('#maxart-run-undo').on('click', function () {
      var confirm = String($('#maxart-undo-confirm').val() || '');
      if (confirm !== 'TRASH_GENERATED') {
        window.alert(MaxArtLocationsAdmin.i18n.undoConfirm);
        return;
      }
      if (!window.confirm('Trash a batch of generated pages now?')) return;
      $.post(MaxArtLocationsAdmin.ajaxUrl, {
        action: 'maxart_undo_batch',
        nonce: MaxArtLocationsAdmin.undoNonce,
        confirm: confirm,
        batch_size: $('#maxart-undo-batch').val()
      }).done(function (resp) {
        if (!resp || !resp.success) {
          $('#maxart-undo-out').html('<p class="maxart-bad">Undo failed.</p>');
          return;
        }
        $('#maxart-undo-out').html('<pre>' + $('<div>').text(JSON.stringify(resp.data, null, 2)).html() + '</pre>');
      }).fail(function () {
        $('#maxart-undo-out').html('<p class="maxart-bad">AJAX error.</p>');
      });
    });
  });
})(jQuery);
