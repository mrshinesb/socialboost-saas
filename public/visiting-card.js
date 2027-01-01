/* Crop before submission: the existing API accepts at most 600,000 base64 characters per slot. */
async function cropCardPhoto(file, maxSize) {
    const objectUrl = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = objectUrl;
        await image.decode();

        const sourceSize = Math.min(image.naturalWidth, image.naturalHeight);
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = Math.min(sourceSize, maxSize);
        const context = canvas.getContext('2d');
        context.imageSmoothingQuality = 'high';
        context.drawImage(
            image, (image.naturalWidth - sourceSize) / 2, (image.naturalHeight - sourceSize) / 2,
            sourceSize, sourceSize, 0, 0, canvas.width, canvas.height
        );

        const encode = (type, quality) => new Promise(resolve => canvas.toBlob(resolve, type, quality));
        let blob = await encode('image/jpeg', 0.72);
        // Keep the alpha channel for transparent logos rather than baking in a matte.
        const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
        if (pixels.some((value, index) => index % 4 === 3 && value < 255)) {
            blob = await encode('image/png');
        }
        if (!blob || blob.size > 450_000) throw new Error('Photo could not be compressed.');
        return await new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(blob);
        });
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
}

(() => {
    const sheet = document.querySelector('[data-card-sheet]');
    if (!sheet) return;

    for (const button of document.querySelectorAll('[data-card-print]')) {
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                await Promise.allSettled(Array.from(sheet.querySelectorAll('img'), image => image.decode()));
                window.print();
            } finally {
                button.disabled = false;
            }
        });
    }

    const share = document.querySelector('[data-card-share]');
    share?.addEventListener('click', async () => {
        const url = window.location.href;
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url });
            } else {
                await navigator.clipboard.writeText(url);
                share.textContent = 'Link copied';
            }
        } catch (error) {
            if (error.name !== 'AbortError') share.textContent = 'Could not share link';
        }
    });

    const form = document.querySelector('[data-card-editor]');
    if (!form) return;
    const inputs = Array.from(form.querySelectorAll('[data-photo-slot]'));
    const resets = Array.from(form.querySelectorAll('[data-reset-photo]'));
    const submit = form.querySelector('[type=submit]');
    const status = form.querySelector('[data-card-status]');
    const original = Object.fromEntries(inputs.map(input => [input.dataset.photoSlot, input.dataset.photoOriginal]));
    const photos = { ...original };
    const pending = new Map();
    let busy = false;

    function updateControls() {
        for (const input of inputs) input.disabled = busy;
        for (const button of resets) button.disabled = busy || !photos[button.dataset.resetPhoto];
        submit.disabled = busy || !pending.size;
    }

    function setPhoto(slot, url) {
        photos[slot] = url;
        let field = pending.get(slot);
        if (url === original[slot]) {
            field?.remove();
            pending.delete(slot);
        } else {
            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'visiting_card_artwork[' + slot + ']';
                form.append(field);
                pending.set(slot, field);
            }
            field.value = url ? url.split(',')[1] : '';
        }
        for (const frame of sheet.querySelectorAll('[data-card-photo]')) {
            const selected = photos[frame.dataset.cardPhoto] || photos.logo;
            const image = frame.querySelector('img');
            frame.classList.toggle('is-qr', !selected);
            image.src = selected || sheet.dataset.cardQr;
            image.alt = selected ? 'Visiting card photo' : 'Visiting card QR code';
        }
    }

    for (const input of inputs) {
        input.addEventListener('change', async () => {
            const file = input.files[0];
            if (!file || busy) return;
            busy = true;
            status.textContent = 'Preparing photo…';
            updateControls();
            try {
                const cropped = await cropCardPhoto(file, Number(input.dataset.photoSize));
                setPhoto(input.dataset.photoSlot, cropped);
                status.textContent = 'Photo cropped and ready to save.';
            } catch {
                status.textContent = 'Could not prepare this photo. Try a JPEG, PNG, or WebP.';
            } finally {
                input.value = '';
                busy = false;
                updateControls();
            }
        });
    }
    for (const button of resets) {
        button.addEventListener('click', () => {
            setPhoto(button.dataset.resetPhoto, '');
            status.textContent = 'Default image restored in preview.';
            updateControls();
        });
    }
    form.addEventListener('submit', event => {
        if (busy || !pending.size) {
            event.preventDefault();
        } else {
            busy = true;
            updateControls();
        }
    });
    updateControls();
})();
