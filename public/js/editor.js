var updateUrl, removeUrl, translation = new function () {

    this.openNewEditor = function () {
        $('.alert').hide();
        $('#newTranslation').show();
        $('#domain').focus()
    };

    this.closeNewEditor = function () {
        $('.alert').hide();
        $('#newTranslation').hide()
    };

    this.deleteTranslation = function (id, key) {
        $.ajax({
            type: "POST",
            url: removeUrl,
            data: {'key': key},
            success: function (data) {
                $('#entry-' + id).remove();
            }
        });
    };

    this.showEditor = function (id) {
        $('#current-' + id).hide();
        $('#editor-' + id).show();
        $('#editor-' + id + ' input[type=text]').focus();
    };

    this.hideEditor = function (id) {
        $('#current-' + id).show();
        $('#editor-' + id).hide();
    };

    this.showError = function (message) {
        $('#error-translation').html(message).show();
    }

    this.hideError = function () {
        $('#error-translation').hide();
    }

    this.showSuccess = function (message) {
        $('#success-translation').html(message).show();
    }

    this.hideSuccess = function () {
        $('#success-translation').hide();
    }

    this.saveTranslation = function (index, domain, key, locale, defaultLocale) {
        var newVal = $('#editor-' + index + ' input').val();
        $.ajax({
            type: "POST",
            url: updateUrl,
            data: {'domain': domain, 'key': key, 'locale': locale, 'val': newVal},
            success: function (response) {
                if (response && response.isSuccessfuly) {
                    $('#save-' + index).val('Save');
                    $('#current-' + index + '-content span.value').text(newVal);
                    translation.hideEditor(index);

                    translation.hideError();
                    translation.showSuccess('Translation updated successfully');
                    setInterval(() => translation.hideSuccess(), 5000);

                    if (newVal.length) {
                        $('div#current-' + index).find('span.label-danger').hide();
                    }

                    if (defaultLocale.length) {

                        if ($('#default-current-' + index + '-' + defaultLocale + '-content').text().trim() != newVal) {
                            $('div#current-' + index).find('span.label-warning').hide();
                        } else {
                            $('div#current-' + index).find('span.label-warning').show();
                        }
                    }
                } else {
                    if (response && response.message) {
                        translation.showError(response.message)
                    }
                }
            }
        });
    };

    this.submitNewTranslation = function () {
        var form = $('#newTranslation');
        $('.alert').hide();

        $.ajax({
            url: form.attr('action'),
            dataType: 'json',
            data: form.serializeArray(),
            type: 'POST',
            success: function (response) {
                if (response && response.isSuccessfuly) {
                    $('#key').val('');
                    $('#domain').val('').focus();
                    form.find('input').val('');

                    translation.hideError();
                    translation.showSuccess('New translation inserted successfully');
                    setInterval(() => translation.hideSuccess(), 5000);

                    form.hide();
                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    if (response && response.message) {
                        translation.showError(response.message)
                    }
                }
            }
        });

        return false;
    };

    this.openSearchForm = function (e) {
        e.preventDefault();
        translation.closeNewEditor();
        $('form#searchTranslation').show();
    };

    this.closeSearchForm = function (e) {
        e.preventDefault();
        $('form#searchTranslation').hide();
    };

    this.initSearchForm = function () {
        $('.sonata-actions .search-form').click(this.openSearchForm);
        $('form#searchTranslation input.btn-close').click(this.closeSearchForm);
    }

}();

$(document).ready(function () {
    $('.add-new-translation').click(function (e) {
        e.preventDefault();
        translation.closeSearchForm(e);
        translation.openNewEditor();
    });

    $('#newTranslation').submit(function (e) {
        e.preventDefault();
        translation.submitNewTranslation();
    });

    $('.close-new-translation').click(function (e) {
        e.preventDefault();
        translation.closeNewEditor();
    });

    translation.initSearchForm();

    $('.js-trans-value').keypress(function (e) {

        var k = e.which ? e.which : e.keyCode;

        if (k === 13) {
            e.preventDefault();
            $(e.target).parent('.editor').children('.js-submit-trans-value').click();
        }
    });
});
