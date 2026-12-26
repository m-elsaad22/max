(function ($) {
  var previewedFingerprint = null;
  var lastPreview = null;
  var previewCreateCount = 0;
  var previewToken = '';
  var previewIdentities = [];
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

  function setGenerateStatus(text, bad) {
    var $status = $('#maxart-generate-status');
    $status.removeClass('maxart-ok maxart-bad').addClass(bad ? 'maxart-bad' : 'maxart-ok').text(text || '');
  }

  function hideGenerateConfirm() {
    $('#maxart-generate-confirm').prop('hidden', true);
  }

  function setPreviewToken(token, identities) {
    previewToken = token || '';
    previewIdentities = identities || [];
    $('#maxart-preview-fingerprint, #maxart-generate-fingerprint').val(previewToken);
  }

  function readStoredPlan() {
    var node = document.getElementById('maxart-preview-plan');
    if (!node) return { fingerprint: '', identities: [] };
    try { return JSON.parse(node.textContent || '{}'); } catch (e) { return { fingerprint: '', identities: [] }; }
  }

  function syncGenerateForm() {
    $('#maxart-generate-fingerprint').val(previewToken);
    $('#maxart-generate-status-field').val(currentStatus());
    $('#maxart-generate-ack-field').val($('#maxart-publish-ack').is(':checked') ? '1' : '');
    $('#maxart-generate-parents-field').val($('#maxart-create-parents').is(':checked') ? '1' : '');
  }

  function invalidateGenerate(reason) {
    previewedFingerprint = null;
    lastPreview = null;
    previewCreateCount = 0;
    setPreviewToken('', []);
    hideGenerateConfirm();
    $('#maxart-generate-hint').text(reason || i18n.previewRequired);
  }

  function refreshGenerateAvailability() {
    if (!previewedFingerprint) {
      return;
    }
    if (previewedFingerprint !== selectionFingerprint()) {
      invalidateGenerate(i18n.selectionChanged);
      return;
    }
    $('#maxart-generate-hint').text(i18n.previewMatches || 'المعاينة مطابقة للتحديد الحالي — يمكنك التوليد.');
  }

  function compactSelection() {
    var form = collectForm();
    $('#maxart-compact-countries').val(form.countries.join(','));
    $('#maxart-compact-cities').val(form.cities.join(','));
    $('#maxart-compact-services').val(form.services.join(','));
    $('#maxart-generator-form input[name="countries[]"], #maxart-generator-form input[name="cities[]"], #maxart-generator-form input[name="services[]"]').prop('disabled', true);
  }

  function submitNative(action) {
    compactSelection();
    $('.maxart-all-places').each(function () {
      if (!this.disabled) {
        $('.maxart-city-cb[data-country="' + this.value + '"]').prop('disabled', true);
      }
    });
    if (!$('#maxart-all-services').prop('disabled')) {
      $('input[name="services[]"]').prop('disabled', true);
    }
    $('#maxart-do').val(action);
    $('#maxart-run-preview, #maxart-run-generate').removeAttr('name');
    $('#maxart-generator-form').off('submit.maxart');
    var form = document.getElementById('maxart-generator-form');
    if (form) form.submit();
  }

  function showGenerateReport(report) {
    var html = '<h2>' + (i18n.reportTitle || 'تقرير التوليد') + '</h2>';
    html += renderSection(i18n.created || 'تم إنشاؤها', report.created, ['Title', 'View', 'Edit', 'Identity']);
    html += renderSection(i18n.skipped || 'تم تخطّيها', report.skipped, ['Identity', 'Reason', 'View']);
    html += renderSection(i18n.failed || 'فشلت', report.failed, ['Identity', 'Reason']);
    $('#maxart-preview-out').html(html);
    setGenerateStatus('تم إنشاؤها: ' + report.created.length + ' · فشلت: ' + report.failed.length, report.failed.length > 0);
    invalidateGenerate(i18n.previewRequired);
    var reportBox = document.getElementById('maxart-preview-out');
    if (reportBox && reportBox.scrollIntoView) reportBox.scrollIntoView({ block: 'start' });
  }

  function runAjaxGenerate() {
    var identities = previewIdentities.slice();
    if (!identities.length) {
      submitNative('generate');
      return;
    }
    var statusNow = currentStatus();
    var form = collectForm();
    var batches = [];
    var size = MaxArtLocationsAdmin.batchSize || 5;
    for (var i = 0; i < identities.length; i += size) batches.push(identities.slice(i, i + size));
    var report = { created: [], skipped: [], failed: [] };
    var index = 0;

    function failOver(detail) {
      setGenerateStatus((i18n.ajaxError || 'خطأ في الاتصال (AJAX).') + ' ' + detail + ' — سيتم التوليد كنموذج عادي.', true);
      submitNative('generate');
    }

    function next() {
      if (index >= batches.length) {
        showGenerateReport(report);
        return;
      }
      setGenerateStatus('جاري التوليد… (' + Math.min(index * size, identities.length) + '/' + identities.length + ')', false);
      post({
        action: 'maxart_generate_batch',
        nonce: MaxArtLocationsAdmin.generateNonce,
        status: statusNow,
        publish_ack: form.publish_ack,
        create_missing_parents: form.create_missing_parents,
        maxart_preview_fingerprint: previewToken,
        items: batches[index]
      }).done(function (resp) {
        if (!resp || !resp.success) {
          if (!report.created.length && !report.skipped.length && index === 0) {
            failOver(respMessage(resp, ''));
            return;
          }
          batches[index].forEach(function (identity) {
            report.failed.push({ identity: identity, reason: respMessage(resp, i18n.batchFailed || 'فشلت الدفعة') });
          });
        } else {
          var r = resp.data.results || {};
          (r.created || []).forEach(function (row) { report.created.push(row); });
          (r.skipped || []).forEach(function (row) { report.skipped.push(row); });
          (r.failed || []).forEach(function (row) { report.failed.push(row); });
        }
        index += 1;
        next();
      }).fail(function (err) {
        if (!report.created.length && !report.skipped.length && index === 0) {
          failOver(errDetail(err));
          return;
        }
        batches[index].forEach(function (identity) {
          report.failed.push({ identity: identity, reason: errDetail(err) });
        });
        index += 1;
        next();
      });
    }
    next();
  }

  function runAjaxJob(resume) {
    hideGenerateConfirm();
    var form = collectForm();
    var payload = {
      action: 'maxart_generate_run',
      nonce: MaxArtLocationsAdmin.generateNonce,
      resume: resume ? '1' : '',
      status: form.status,
      publish_ack: form.publish_ack,
      create_missing_parents: form.create_missing_parents,
      lang: form.lang,
      types: form.types,
      maxart_countries: (form.countries || []).join(','),
      maxart_cities: (form.cities || []).join(','),
      maxart_services: (form.services || []).join(','),
      all_places: $('.maxart-all-places').filter(function () { return !this.disabled; }).map(function () { return this.value; }).get(),
      all_services: $('#maxart-all-services').prop('disabled') ? '' : '1'
    };
    function poll() {
      post({ action: 'maxart_generate_status', nonce: MaxArtLocationsAdmin.generateNonce }).done(function (resp) {
        if (!resp || !resp.success) {
          setGenerateStatus(respMessage(resp, 'تعذّر قراءة حالة التوليد.') + ' التوليد ما زال يعمل في الخلفية.', true);
          window.setTimeout(poll, 3000);
          return;
        }
        var counts = resp.data.counts || {};
        var offset = resp.data.offset || 0;
        var total = resp.data.total || 0;
        setGenerateStatus('التوليد يعمل في الخلفية… ' + offset + '/' + total + ' · تم إنشاؤها: ' + (counts.created || 0) + ' · فشلت: ' + (counts.failed || 0) + ' · يمكنك إغلاق الصفحة.', false);
        if (resp.data.done) {
          showGenerateReport(resp.data.results || { created: [], skipped: [], failed: [] });
          $('#maxart-job-resume').remove();
          $('#maxart-continue-form').remove();
          return;
        }
        window.setTimeout(poll, 2500);
      }).fail(function () {
        setGenerateStatus('أُغلق الاتصال بالصفحة. التوليد مستمر في الخلفية، حدّث الصفحة لاحقاً لرؤية النتيجة.', false);
      });
    }
    setGenerateStatus(resume ? 'التوليد يعمل في الخلفية…' : 'بدء التوليد في الخلفية…', false);
    if (resume) {
      poll();
      return;
    }
    post(payload).done(function (resp) {
      if (!resp || !resp.success) {
        setGenerateStatus(respMessage(resp, 'تعذّر بدء التوليد.') + ' سيتم الإكمال عبر النموذج.', true);
        submitNative('generate');
        return;
      }
      poll();
    }).fail(function () {
      submitNative('generate');
    });
  }

  function requestGenerate() {
    hideGenerateConfirm();
    var form = collectForm();
    if (!form.cities.length && !form.countries.length) {
      setGenerateStatus('حدّد مدينة واحدة على الأقل ثم اضغط توليد.', true);
      return;
    }
    if (currentStatus() === 'publish' && form.publish_ack !== '1') {
      setGenerateStatus(i18n.publishAckRequired, true);
      return;
    }
    var countText = previewCreateCount > 0 && previewedFingerprint === selectionFingerprint()
      ? String(previewCreateCount)
      : 'حسب التحديد الحالي';
    var message = (i18n.confirmTitle || 'تأكيد التوليد') + ' — ' +
      (i18n.language || 'اللغة') + ': ' + langLabel(form.lang) + ' · ' +
      (i18n.status || 'الحالة') + ': ' + statusLabel(currentStatus()) + ' · ' +
      (i18n.pagesToCreate || 'عدد الصفحات المراد إنشاؤها') + ': ' + countText + '. ' +
      (i18n.confirmProceed || 'هل تريد إنشاء هذه الصفحات الآن؟');
    $('#maxart-generate-confirm-text').text(message);
    $('#maxart-generate-confirm').prop('hidden', false);
    setGenerateStatus('اضغط «تأكيد التوليد» لبدء إنشاء المسودات.', false);
    var confirmBox = document.getElementById('maxart-generate-confirm');
    if (confirmBox && confirmBox.scrollIntoView) confirmBox.scrollIntoView({ block: 'nearest' });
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

  $(function () {
    if ($('#maxart-generator-form').length) {
      $('#maxart-generator-form').attr('autocomplete', 'off');
      syncPublishAckVisibility();
      $('#maxart-generate-hint').text('زر التوليد مفعّل دائماً. اختر المدن والخدمات ثم اضغط توليد، حتى بدون معاينة.');
      $('#maxart-js-status').removeClass('maxart-bad').addClass('maxart-ok').text('✓ سكربت المولّد جاهز.');

      $('.maxart-select-cities').on('click', function () {
        var country = String($(this).data('country'));
        $('.maxart-city-cb[data-country="' + country + '"]').prop('checked', true);
        $('.maxart-country-toggle[data-country="' + country + '"]').prop('checked', true);
        $('.maxart-all-places[value="' + country + '"]').prop('disabled', false);
        refreshGenerateAvailability();
      });
      $('.maxart-city-cb').on('change', function () {
        if (this.checked) {
          $('.maxart-country-toggle[data-country="' + $(this).data('country') + '"]').prop('checked', true);
        }
      });
      $('.maxart-clear-cities').on('click', function () {
        var country = String($(this).data('country'));
        $('.maxart-city-cb[data-country="' + country + '"]').prop('checked', false);
        $('.maxart-all-places[value="' + country + '"]').prop('disabled', true);
        refreshGenerateAvailability();
      });
      $('.maxart-city-cb').on('change', function () {
        var country = String($(this).data('country'));
        var total = $('.maxart-city-cb[data-country="' + country + '"]').length;
        var checked = $('.maxart-city-cb[data-country="' + country + '"]:checked').length;
        $('.maxart-all-places[value="' + country + '"]').prop('disabled', !(total && total === checked));
      });
      $('#maxart-select-services').on('click', function () {
        $('input[name="services[]"]').prop('checked', true);
        $('#maxart-all-services').prop('disabled', false);
        refreshGenerateAvailability();
      });
      $('#maxart-clear-services').on('click', function () {
        $('input[name="services[]"]').prop('checked', false);
        $('#maxart-all-services').prop('disabled', true);
        refreshGenerateAvailability();
      });
      $('#maxart-place-search').on('input', function () {
        var q = String($(this).val() || '').toLowerCase();
        $('.maxart-place').each(function () {
          var title = String($(this).data('title') || '');
          var match = !q || title.indexOf(q) !== -1;
          $(this).toggle(match || $(this).find('.maxart-place').filter(function () {
            return String($(this).data('title') || '').indexOf(q) !== -1;
          }).length > 0);
          if (q && match) $(this).parents('details').prop('open', true);
        });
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
        var storedPlan = readStoredPlan();
        previewedFingerprint = selectionFingerprint();
        lastPreview = { server: true, create: [] };
        previewCreateCount = parseInt(String($('#maxart-generator-form').attr('data-create-count') || '0'), 10) || 0;
        setPreviewToken(storedPlan.fingerprint || String($('#maxart-preview-fingerprint').val() || ''), storedPlan.identities || []);
        refreshGenerateAvailability();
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
        e.preventDefault();
        requestGenerate();
      });

      $('#maxart-run-generate').on('click', function (e) {
        e.preventDefault();
        requestGenerate();
      });
      $('#maxart-confirm-generate').on('click', function () {
        setGenerateStatus('جاري التوليد…', false);
        runAjaxJob(false);
      });
      $('#maxart-generate-all').on('click', function () {
        $('.maxart-country-toggle').prop('checked', true);
        $('.maxart-city-cb').prop('checked', true);
        $('.maxart-all-places').prop('disabled', false);
        $('input[name="services[]"]').prop('checked', true);
        $('#maxart-all-services').prop('disabled', false);
        $('input[name="types[]"]').prop('checked', true);
        $('input[name="status"][value="draft"]').prop('checked', true);
        syncPublishAckVisibility();
        requestGenerate();
      });
      if ($('#maxart-job-resume').length) {
        runAjaxJob(true);
      }
      $('#maxart-cancel-generate').on('click', function () {
        hideGenerateConfirm();
        setGenerateStatus('أُلغي التوليد. لم تُنشأ صفحات.', true);
      });
      $('#maxart-run-preview').on('click', function (e) {
        e.preventDefault();
        var fingerprint = selectionFingerprint();
        var data = collectForm();
        data.maxart_countries = (data.countries || []).join(',');
        data.maxart_cities = (data.cities || []).join(',');
        data.maxart_services = (data.services || []).join(',');
        data.action = 'maxart_preview_generate';
        data.nonce = MaxArtLocationsAdmin.previewNonce;
        hideGenerateConfirm();
        setGenerateStatus('', false);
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
          previewCreateCount = (d.create || []).length;
          var identities = (d.create || []).map(function (row) { return row.identity; }).filter(Boolean);
          if (collectForm().create_missing_parents === '1') {
            previewCreateCount += (d.missing_parents || []).length;
            (d.missing_parents || []).forEach(function (row) { if (row.identity) identities.push(row.identity); });
          }
          setPreviewToken(d.fingerprint || '', identities);
          $('#maxart-generator-form').attr('data-empty-reason', d.empty_reason || '');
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

    if ($('#maxart-continue-form').length && !$('#maxart-generator-form').length) {
      runAjaxJob(true);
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
