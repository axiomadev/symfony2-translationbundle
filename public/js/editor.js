const translationModule =  (() => {
    const alert = $('.alert');

    const newTranslation = $('#newTranslation');
    const newTranslationForm = newTranslation.find('form');
    const newTranslationDomain = newTranslationForm.find('#domain');
    const newTranslationKey = newTranslationForm.find('#key');
    const addNewTranslationButton = $('.add-new-translation');
    const closeNewTranslationButton = $('.close-new-translation');

    const searchTranslation = $('#searchTranslation');
    const searchOpenButton = $('.search-form-control');

    const editors = $('.editor');
    const editorsForm = editors.find('form');
    const editorsInput = editorsForm.find('input[name="val"]');
    const editorsCloseButton = editorsForm.find('.close-editor');

    const showEditorButtons = $('.show-editor');

    const openNewTranslationForm = function () {
        newTranslation.show();
        newTranslationDomain.focus()
    };

    const closeNewTranslationForm = function () {
        clearNewTranslationForm();
        newTranslation.hide()
    };

    const clearNewTranslationForm = function () {
        newTranslationDomain.val('');
        newTranslationKey.val('');
        newTranslationForm.find('input').val('');
    }

    const showEditor = function (id) {
        $('#current-' + id).hide();
        $('#editor-' + id).show();
        $('#editor-' + id + ' input[type=text]').focus();
    };

    const hideEditor = function (id) {
        let editor = $('#editor-' + id);

        $('#current-' + id).show();
        editor.hide();

        let valInput = editor.find('input[name="val"]');
        valInput.val(valInput.data('default-value'));
    };

    const showError = function (message) {
        $('#error-translation').html(message).show();
    }

    const hideError = function () {
        $('#error-translation').hide();
    }

    const showSuccess = function (message) {
        $('#success-translation').html(message).show();
    }

    const hideSuccess = function () {
        $('#success-translation').hide();
    }

    const saveTranslation = function (form, index) {
        let oldValue = form.find('input[name="val"]').data('default-value');
        $.ajax({
            type: "POST",
            url: form.attr('action'),
            dataType: 'json',
            data: form.serializeArray(),
            success: function (response) {
                if (response && response.isSuccessfuly) {
                    let newVal = response.data || '';

                    $('#current-' + index).find('span.value').text(newVal);
                    form.find('input[name="val"]').data('default-value', newVal);

                    hideEditor(index);

                    hideError();
                    showSuccess('Translation updated successfully');
                    setInterval(() => hideSuccess(), 5000);

                    let current = $('div#current-' + index);
                    if (newVal.length) {
                        current.find('span.label-danger').hide();
                    }

                    if (oldValue !== newVal) {
                        current.find('span.label-warning').hide();
                    }
                } else {
                    if (response && response.message) {
                        showError(response.message)
                    }
                }
            },
            complete: function () {
                form.find('button').enable();
            }
        });
    };

    const submitNewTranslation = function () {
        alert.hide();

        $.ajax({
            url: newTranslationForm.attr('action'),
            dataType: 'json',
            data: newTranslationForm.serializeArray(),
            type: 'POST',
            success: function (response) {
                if (response && response.isSuccessfuly) {
                    hideError();
                    showSuccess('New translation inserted successfully');
                    setInterval(() => hideSuccess(), 5000);

                    closeNewTranslationForm();

                    setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    if (response && response.message) {
                        showError(response.message)
                    }
                }
            },
            complete: function () {
                newTranslationForm.find('button').enable();
            }
        });

        return false;
    };

    const openSearchForm = function () {
        searchTranslation.show();
    };

    const closeSearchForm = function () {
        searchTranslation.hide();
    };

    const init = function () {
        initEventHandlers();
    }

    const initEventHandlers = function () {
        addNewTranslationButton.click(function (e) {
            e.preventDefault();
            alert.hide();
            closeSearchForm();
            openNewTranslationForm();
        });

        closeNewTranslationButton.click(function (e) {
            e.preventDefault();
            alert.hide();
            closeNewTranslationForm();
        });

        newTranslationForm.submit(function (e) {
            e.preventDefault();
            submitNewTranslation();
        });

        searchOpenButton.click(function (e) {
            e.preventDefault();
            closeNewTranslationForm();
            openSearchForm()
        });

        showEditorButtons.click(function (e) {
            e.preventDefault();
            let id = $(this).data('id');
            showEditor(id);
        });

        editorsForm.submit(function (e) {
            e.preventDefault();
            saveTranslation($(this), $(this).parents('.editor').data('id'));
        });

        editorsCloseButton.click(function (e) {
            e.preventDefault();
            hideEditor($(this).parents('.editor').data('id'));
        });

        editorsInput.keypress(function (e) {
            let k = e.which ? e.which : e.keyCode;

            if (k === 13) {
                e.preventDefault();
                $(e.target).parents('form').submit();
            }
        });
    }

    return {
        init: init
    }
});

$(document).ready(function () {
    translationModule().init();
});
