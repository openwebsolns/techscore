(function(d) {
    const input = d.getElementById('notice-file');
    const warning = d.getElementById('notice-size-warning');
    if (!input || !input.files || !warning) {
        return;
    }

    function checkSize(file) {
        const limit = input.form.elements.MAX_FILE_SIZE;
        const maxSize = limit && Number(limit.value);
        const tooLarge = file && maxSize > 0 && file.size > maxSize;
        warning.hidden = !tooLarge;
        if (tooLarge) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', warning.id);
        }
        else {
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }
        return !tooLarge;
    }

    input.addEventListener('change', function() {
        checkSize(input.files[0]);
    });
    input.form.addEventListener('reset', function() {
        checkSize(null);
    });
    input.form.addEventListener('submit', function(e) {
        if (!checkSize(input.files[0])) {
            e.preventDefault();
            input.focus();
        }
    });
})(document);
