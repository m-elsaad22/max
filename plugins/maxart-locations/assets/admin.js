(function ($) {
  var previewedFingerprint = null;
  var lastPreview = null;
  var i18n = MaxArtLocationsAdmin.i18n || {};

  function parseJson(txt) {
    if (txt && typeof txt === 'object') return txt;
    txt = String(txt || '');
    try { return JSON.parse(txt); } catch (e) {}
    var i = txt.indexOf('{"success"');
    if (i >= 0) { try { return JSON.parse(txt.slice(i)); } catch (e2) {} }
    return null;
  }

  function post(data) {
    var d = $.Deferred();
    $.ajax({ type: 'POST', url: MaxArtLocationsAdmin.ajaxUrl, data: data, dataType: 'text' })
      .done(function (txt) {
        var j = parseJson(txt);
        if (j) d.resolve(j); else d.reject({ status: 200, text: String(txt || ''), parse: true });
      })
      .fail(function (xhr) {
        var j = parseJson(xhr.responseText);
        if (j) d.resolve(j); else d.reject({ status: xhr.status, text: String(xhr.responseText || '') });
      });
    return d.promise();
  }

  function errDetail(e) {
    if (!e) return '';
    var snippet = String(e.text || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 240);
    return 'HTTP ' + (e.status || '?') + (e.parse ? ' (رد غير صالح)' : '') + (snippet ? ' — ' + snippet : '');
  }

  function respMessage(resp, fallback) {
    return (resp && resp.data && resp.data.message) ? resp.data.message : fallback;
  }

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
    if (lang === 'en') return i18n.langEnglish || 'الإنجليزية';
    if (lang === 'both') return i18n.langBoth || 'الاثنان (عربي + إنجليزي)';
    return i18n.langArabic || 'العربية';
  }

  function statusLabel(status) {
    return status === 'publish' ? (i18n.statusPublish || 'منشورة') : (i18n.statusDraft || 'مسودة');
  }

  function typeLabels(types) {
    var map = {
      country: i18n.typeCountry || 'صفحة الدولة',
      city: i18n.typeCity || 'صفحة المدينة',
      service: i18n.typeService || 'خدمة داخل مدينة'
    };
    return (types || []).map(function (t) { return map[t] || t; }).join('، ') || (i18n.none || '(لا شيء)');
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
    $('#maxart-generate-hint').text(reason || i18n.previewRequired);
  }

  function refreshGenerateAvailability() {
    if (!previewedFingerprint) {
      setGenerateEnabled(false);
      return;
    }
    if (previewedFingerprint !== selectionFingerprint()) {
      invalidateGenerate(i18n.selectionChanged);
      return;
    }
    setGenerateEnabled(true);
    $('#maxart-generate-hint').text(i18n.previewMatches || 'المعاينة مطابقة للتحديد الحالي — يمكنك التوليد.');
  }

  function col(key) {
    var map = {
      Type: i18n.colType || 'النوع',
      Lang: i18n.colLang || 'اللغة',
      Title: i18n.colTitle || 'العنوان',
      URL: i18n.colUrl || 'الرابط',
      Identity: i18n.colIdentity || 'المعرّف',
      Reason: i18n.colReason || 'السبب',
      Edit: i18n.colEdit || 'تعديل',
      View: i18n.colView || 'عرض'
    };
    return map[key] || key;
  }

  function renderSection(title, rows, fields) {
    if (!rows || !rows.length) return '<h3>' + title + ' (0)</h3><p>' + (i18n.none || 'لا شيء') + '</p>';
    var html = '<h3>' + title + ' (' + rows.length + ')</h3><table><thead><tr>';
    fields.forEach(function (f) { html += '<th>' + col(f) + '</th>'; });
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
      window.alert(i18n.previewRequired);
      invalidateGenerate(i18n.selectionChanged);
      return;
    }
    var statusNow = currentStatus();
    var form = collectForm();
    var createItems = (lastPreview.create || []).slice();
    if (form.create_missing_parents === '1' && lastPreview.missing_parents && lastPreview.missing_parents.length) {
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
          title: (p.type || 'parent') + ' — أب'
        });
      });
    }
    var seen = {};
    createItems = createItems.filter(function (item) {
      if (!item.identity || seen[item.identity]) return false;
      seen[item.identity] = true;
      return true;
    });

    if (statusNow === 'publish' && form.publish_ack !== '1') {
      window.alert(i18n.publishAckRequired);
      return;
    }
    if (!createItems.length) {
      window.alert(i18n.nothingToCreate);
      return;
    }

    var message = (i18n.confirmTitle || 'تأكيد التوليد') + '\n\n' +
      (i18n.language || 'اللغة') + ': ' + langLabel(form.lang) + '\n' +
      (i18n.status || 'الحالة') + ': ' + statusLabel(statusNow) + '\n' +
      (i18n.pageTypes || 'أنواع الصفحات') + ': ' + typeLabels(form.types) + '\n' +
      (i18n.pagesToCreate || 'عدد الصفحات المراد إنشاؤها') + ': ' + createItems.length + '\n\n' +
      (i18n.confirmProceed || 'هل تريد إنشاء هذه الصفحات الآن؟');
    if (!window.confirm(message)) return;

    var batches = chunk(createItems, MaxArtLocationsAdmin.batchSize || 5);
    var report = { created: [], skipped: [], failed: [] };
    var done = 0;
    var total = createItems.length;
    setProgress(0, total, i18n.progress || 'جاري التوليد…');

    function sendBatch(index) {
      if (index >= batches.length) {
        setProgress(total, total, i18n.done || 'انتهى التوليد.');
        var html = '<h2>' + (i18n.reportTitle || 'تقرير التوليد') + '</h2>';
        html += renderSection(i18n.created || 'تم إنشاؤها', report.created, ['Title', 'View', 'Edit', 'Identity']);
        html += renderSection(i18n.skipped || 'تم تخطّيها', report.skipped, ['Identity', 'Reason', 'View']);
        html += renderSection(i18n.failed || 'فشلت', report.failed, ['Identity', 'Reason']);
        $('#maxart-preview-out').html(html);
        invalidateGenerate(i18n.previewRequired);
        return;
      }
      post({
        action: 'maxart_generate_batch',
        nonce: MaxArtLocationsAdmin.generateNonce,
        status: statusNow,
        publish_ack: form.publish_ack,
        create_missing_parents: form.create_missing_parents,
        items: batches[index].map(function (i) { return i.identity; })
      }).done(function (resp) {
        if (!resp || !resp.success) {
          batches[index].forEach(function (item) {
            report.failed.push({ identity: item.identity, reason: (resp && resp.data && resp.data.message) || (i18n.batchFailed || 'فشلت الدفعة') });
          });
        } else {
          var r = resp.data.results || {};
          (r.created || []).forEach(function (row) { report.created.push(row); });
          (r.skipped || []).forEach(function (row) { report.skipped.push(row); });
          (r.failed || []).forEach(function (row) { report.failed.push(row); });
        }
        done += batches[index].length;
        setProgress(done, total, i18n.progress || 'جاري التوليد…');
        sendBatch(index + 1);
      }).fail(function (e1) {
        post({
          action: 'maxart_generate_batch',
          nonce: MaxArtLocationsAdmin.generateNonce,
          status: statusNow,
          publish_ack: form.publish_ack,
          create_missing_parents: form.create_missing_parents,
          items: batches[index].map(function (i) { return i.identity; })
        }).done(function (resp) {
          if (resp && resp.success) {
            var r = resp.data.results || {};
            (r.created || []).forEach(function (row) { report.created.push(row); });
            (r.skipped || []).forEach(function (row) { report.skipped.push(row); });
            (r.failed || []).forEach(function (row) { report.failed.push(row); });
          } else {
            batches[index].forEach(function (item) {
              report.failed.push({ identity: item.identity, reason: respMessage(resp, i18n.batchFailedRetry || 'فشلت الدفعة بعد إعادة المحاولة') });
            });
          }
          done += batches[index].length;
          setProgress(done, total, i18n.progress || 'جاري التوليد…');
          sendBatch(index + 1);
        }).fail(function (e2) {
          if (!report.created.length && !report.skipped.length && index === 0) {
            $('#maxart-preview-out').empty().append($('<p class="maxart-bad">').text((i18n.ajaxError || 'خطأ في الاتصال (AJAX).') + ' ' + errDetail(e2) + ' — سيتم التوليد كنموذج عادي.'));
            lastPreview = { server: true, create: [] };
            $('#maxart-do').val('generate');
            $('#maxart-generator-form').off('submit.maxart');
            var formEl = document.getElementById('maxart-generator-form');
            if (formEl) formEl.submit();
            return;
          }
          batches[index].forEach(function (item) {
            report.failed.push({ identity: item.identity, reason: (i18n.networkRetry || 'خطأ شبكة بعد إعادة المحاولة') + ' — ' + errDetail(e2) });
          });
          done += batches[index].length;
          setProgress(done, total, i18n.progress || 'جاري التوليد…');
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
      invalidateGenerate(i18n.previewRequired);
      $('#maxart-js-status').removeClass('maxart-bad').addClass('maxart-ok').text('✓ سكربت المولّد جاهز.');

      $('.maxart-select-cities').on('click', function () {
        var country = String($(this).data('country'));
        $('.maxart-city-cb[data-country="' + country + '"]').prop('checked', true);
        $('.maxart-country-toggle[data-country="' + country + '"]').prop('checked', true);
        refreshGenerateAvailability();
      });
      $('.maxart-city-cb').on('change', function () {
        if (this.checked) {
          $('.maxart-country-toggle[data-country="' + $(this).data('country') + '"]').prop('checked', true);
        }
      });
      $('.maxart-clear-cities').on('click', function () {
        $('.maxart-city-cb[data-country="' + $(this).data('country') + '"]').prop('checked', false);
        refreshGenerateAvailability();
      });
      $('#maxart-select-services').on('click', function () {
        $('input[name="services[]"]').prop('checked', true);
        refreshGenerateAvailability();
      });
      $('#maxart-clear-services').on('click', function () {
        $('input[name="services[]"]').prop('checked', false);
        refreshGenerateAvailability();
      });
      $('.maxart-select-kind').on('click', function () {
        $('.maxart-service[data-kind="' + $(this).data('kind') + '"] input[type=checkbox]').prop('checked', true);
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
      if (String($('#maxart-generator-form').attr('data-server-preview') || '') === '1') {
        previewedFingerprint = selectionFingerprint();
        lastPreview = { server: true, create: [] };
        refreshGenerateAvailability();
      }

      function submitNative(action) {
        $('#maxart-do').val(action);
        $('#maxart-generator-form').off('submit.maxart');
        var form = document.getElementById('maxart-generator-form');
        if (form) form.submit();
      }

      $('#maxart-generator-form').on('submit.maxart', function (e) {
        var submitter = e.originalEvent && e.originalEvent.submitter ? e.originalEvent.submitter : null;
        var action = submitter && submitter.value ? submitter.value : String($('#maxart-do').val() || '');
        if (action === 'preview') {
          e.preventDefault();
          $('#maxart-run-preview').trigger('click');
          return;
        }
        if (action !== 'generate') return;
        if (!previewedFingerprint || previewedFingerprint !== selectionFingerprint()) {
          e.preventDefault();
          window.alert(i18n.previewRequired);
          return;
        }
        if (lastPreview && !lastPreview.server) {
          e.preventDefault();
          runGenerate();
          return;
        }
        var statusNow = currentStatus();
        var form = collectForm();
        if (statusNow === 'publish' && form.publish_ack !== '1') {
          e.preventDefault();
          window.alert(i18n.publishAckRequired);
          return;
        }
        var message = (i18n.confirmTitle || 'تأكيد التوليد') + '\n\n' +
          (i18n.language || 'اللغة') + ': ' + langLabel(form.lang) + '\n' +
          (i18n.status || 'الحالة') + ': ' + statusLabel(statusNow) + '\n\n' +
          (i18n.confirmProceed || 'هل تريد إنشاء هذه الصفحات الآن؟');
        if (!window.confirm(message)) e.preventDefault();
      });

      $('#maxart-run-generate').on('click', function (e) {
        e.preventDefault();
        if (lastPreview && lastPreview.server) {
          $('#maxart-do').val('generate');
          $('#maxart-generator-form').trigger('submit');
          return;
        }
        runGenerate();
      });
      $('#maxart-run-preview').on('click', function (e) {
        e.preventDefault();
        var fingerprint = selectionFingerprint();
        var data = collectForm();
        data.action = 'maxart_preview_generate';
        data.nonce = MaxArtLocationsAdmin.previewNonce;
        setGenerateEnabled(false);
        $('#maxart-preview-out').html('<p>' + (i18n.runningPreview || 'جاري تشغيل معاينة للقراءة فقط…') + '</p>');
        post(data).done(function (resp) {
          if (!resp || !resp.success) {
            invalidateGenerate(i18n.previewRequired);
            $('#maxart-preview-out').empty().append($('<p class="maxart-bad">').text((i18n.previewFailed || 'فشلت المعاينة.') + ' ' + respMessage(resp, '')));
            return;
          }
          var d = resp.data;
          lastPreview = d;
          previewedFingerprint = fingerprint;
          refreshGenerateAvailability();
          var html = '<p><strong>' + (i18n.previewOnly || '') + '</strong></p>';
          if (d.selection) {
            html += '<p>الاختيار الذي وصل: دول ' + (d.selection.countries || 0) +
              ' · مدن ' + (d.selection.cities || 0) +
              ' · خدمات ' + (d.selection.services || 0) +
              ' · اللغة ' + (d.selection.lang || 'ar') + '</p>';
          }
          if (d.empty_reason) {
            html += '<p class="maxart-bad">' + $('<div>').text(d.empty_reason).html() + '</p>';
          }
          html += '<p>' + (i18n.writes || 'عمليات كتابة') + ': ' + d.writes +
            ' · ' + (i18n.pagesBeforeAfter || 'عدد الصفحات قبل/بعد') + ': ' + d.page_count_before + '/' + d.page_count_after +
            ' · ' + (i18n.delta || 'الفرق') + ': ' + d.page_count_delta + '</p>';
          html += renderSection(i18n.wouldCreate || 'سيتم إنشاؤها', d.create, ['Type', 'Lang', 'Title', 'URL', 'Identity']);
          html += renderSection(i18n.skip || 'تخطّي (موجودة مسبقاً)', d.skip, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection(i18n.blocked || 'محظورة', d.blocked, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection(i18n.conflicts || 'تعارضات', d.conflicts, ['Type', 'Lang', 'URL', 'Reason']);
          html += renderSection(i18n.missingParents || 'صفحات أب ناقصة', d.missing_parents || [], ['Type', 'Lang', 'URL', 'Reason']);
          $('#maxart-preview-out').html(html);
        }).fail(function (err) {
          $('#maxart-preview-out').empty().append($('<p class="maxart-bad">').text((i18n.ajaxError || 'خطأ في الاتصال (AJAX).') + ' ' + errDetail(err) + ' — سيتم إرسال المعاينة كنموذج عادي.'));
          submitNative('preview');
        });
      });
    }

    if ($('#maxart-continue-form').length) {
      window.setTimeout(function () {
        var cont = document.getElementById('maxart-continue-form');
        if (cont) cont.submit();
      }, 400);
    }

    $('#maxart-run-ping').on('click', function () {
      var $out = $('#maxart-ping-out').empty().append($('<p>').text('جاري الفحص…'));
      post({ action: 'maxart_ping', nonce: MaxArtLocationsAdmin.previewNonce }).done(function (resp) {
        if (resp && resp.success) {
          $out.empty().append($('<p class="maxart-ok">').text('الاتصال بخادم الإضافة (AJAX) يعمل.'));
          $out.append($('<pre class="maxart-diag">').text(JSON.stringify(resp.data, null, 2)));
        } else {
          $out.empty().append($('<p class="maxart-bad">').text('فشل الفحص: ' + respMessage(resp, '')));
        }
      }).fail(function (e) {
        $out.empty().append($('<p class="maxart-bad">').text('تعذّر الاتصال بـ admin-ajax: ' + errDetail(e)));
      });
    });

    $('[data-maxart-kind-all]').on('click', function () {
      $('.maxart-kind-select').val($(this).data('maxart-kind-all'));
    });

    $('#maxart-run-undo').on('click', function () {
      var confirm = String($('#maxart-undo-confirm').val() || '');
      if (confirm !== 'TRASH_GENERATED') {
        window.alert(i18n.undoConfirm || 'اكتب TRASH_GENERATED للتأكيد.');
        return;
      }
      if (!window.confirm(i18n.undoAsk || 'هل تريد نقل دفعة من الصفحات المُولَّدة إلى سلة المهملات الآن؟')) return;
      post({
        action: 'maxart_undo_batch',
        nonce: MaxArtLocationsAdmin.undoNonce,
        confirm: confirm,
        batch_size: $('#maxart-undo-batch').val()
      }).done(function (resp) {
        if (!resp || !resp.success) {
          $('#maxart-undo-out').empty().append($('<p class="maxart-bad">').text((i18n.undoFailed || 'فشل التراجع.') + ' ' + respMessage(resp, '')));
          return;
        }
        $('#maxart-undo-out').html('<pre>' + $('<div>').text(JSON.stringify(resp.data, null, 2)).html() + '</pre>');
      }).fail(function (e) {
        $('#maxart-undo-out').empty().append($('<p class="maxart-bad">').text((i18n.ajaxError || 'خطأ في الاتصال (AJAX).') + ' ' + errDetail(e)));
      });
    });
  });
})(jQuery);
