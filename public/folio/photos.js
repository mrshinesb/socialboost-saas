document.querySelectorAll('.paper-editor [data-photo]').forEach(slot => {
    const input = slot.querySelector('input[type=file]');
    const remove = slot.querySelector('input[type=checkbox]');
    const frame = slot.querySelector('.crop-frame');
    const fit = slot.querySelector('select');
    const original = frame.querySelector('img');
    let url;

    function refresh() {
        if (url) URL.revokeObjectURL(url);
        frame.replaceChildren();
        const file = input.files[0];
        if (remove.checked) return;
        if (!file) {
            if (original) frame.append(original);
            return;
        }
        const image = new Image();
        url = URL.createObjectURL(file);
        image.src = url;
        image.alt = '';
        frame.append(image);
    }

    input.addEventListener('change', () => {
        if (input.files.length) {
            remove.checked = false;
            fit.value = 'contain';
        }
        refresh();
    });
    remove.addEventListener('change', () => {
        if (remove.checked) input.value = '';
        refresh();
    });
    if (remove.checked) refresh();
});
