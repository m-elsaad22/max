(function ($) {
  function collectForm() {
    var $f = $('#maxart-generator-form');
    return {
      nonce: $f.find('[name="maxart_preview_nonce"]').val(),
      countries: $f.find('input[name="countries[]"]:checked').map(function () { return this.value; }).get(),
      cities: $f.find('input[name="cities[]"]:checked').map(function () { return this.value; }).get(),
      services: $f.find('input[name="services[]"]:checked').map(function () { return this.value; }).get(),
      types: $f.find('input[name="types[]"]:checked').map(function () { return this.value; }).get(),
      lang: $f.find('input[name="lang"]:checked').val(),
      status: $f.find('input[name="status"]:checked').val()
    };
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
        var key = f.toLowerCase();
        var val = row[key] || row[f] || row.reason || row.url || '';
        if (f === 'URL') val = row.url || '';
        if (f === 'Type') val = row.type || '';
        if (f === 'Lang') val = row.lang || '';
        if (f === 'Title') val = row.title || '';
        if (f === 'Identity') val = row.identity || '';
        if (f === 'Reason') val = row.reason || '';
        html += '<td>' + $('<div>').text(val).html() + '</td>';
      });
      html += '</tr>';
    });
    html += '</tbody></table>';
    return html;
  }

  $(function () {
    $('.maxart-select-cities').on('click', function () {
      var id = $(this).data('country');
      $('.maxart-city-cb[data-country="' + id + '"]').prop('checked', true);
    });
    $('.maxart-clear-cities').on('click', function () {
      var id = $(this).data('country');
      $('.maxart-city-cb[data-country="' + id + '"]').prop('checked', false);
    });
    $('#maxart-select-services').on('click', function () {
      $('input[name="services[]"]').prop('checked', true);
    });
    $('#maxart-run-generate').on('click', function (e) {
      e.preventDefault();
      window.alert(MaxArtLocationsAdmin.i18n.createLocked);
    });
    $('#maxart-run-preview').on('click', function () {
      var data = collectForm();
      data.action = 'maxart_preview_generate';
      $('#maxart-preview-out').html('<p>Running read-only preview…</p>');
      $.post(MaxArtLocationsAdmin.ajaxUrl, data)
        .done(function (resp) {
          if (!resp || !resp.success) {
            $('#maxart-preview-out').html('<p class="maxart-bad">Preview failed.</p>');
            return;
          }
          var d = resp.data;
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
          $('#maxart-preview-out').html('<p class="maxart-bad">AJAX error.</p>');
        });
    });
  });
})(jQuery);
