(function(d) {
    const input = d.getElementById('notice-file');
    const warning = d.getElementById('notice-size-warning');
    if (!input || !input.files || !warning) {
        return;
    }

    function checkSize(files) {
        const limit = input.form.elements.MAX_FILE_SIZE;
        const maxSize = limit && Number(limit.value);
        let tooLarge = false;
        for (let i = 0; i < files.length; i++) {
            if (maxSize > 0 && files[i].size > maxSize) {
                tooLarge = true;
                break;
            }
        }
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
        checkSize(input.files);
    });
    input.form.addEventListener('reset', function() {
        checkSize([]);
    });
    input.form.addEventListener('submit', function(e) {
        if (!checkSize(input.files)) {
            e.preventDefault();
            // The session check can otherwise resubmit the form directly.
            e.stopImmediatePropagation();
            input.focus();
        }
    });
})(document);
