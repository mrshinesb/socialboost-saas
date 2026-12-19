const check = document.getElementById('check-code');
const plan = document.getElementById('signup-plan');
const code = document.getElementById('signup-code');
const quote = document.getElementById('signup-quote');
const result = document.getElementById('promo-result');
let revision = 0;

function resetQuote() {
    revision++;
    quote.value = '';
    result.textContent = '';
    check.disabled = !plan.value || !code.value.trim();
}

plan.addEventListener('change', resetQuote);
code.addEventListener('input', resetQuote);
check.hidden = false;
resetQuote();

check.addEventListener('click', async () => {
    const current = ++revision;
    check.disabled = true;
    result.textContent = 'Checking…';
    quote.value = '';
    try {
        const response = await fetch(check.dataset.url, {
            method: 'POST',
            headers: {Accept: 'application/json', 'X-CSRF-TOKEN': check.form.elements._token.value},
            body: new URLSearchParams({plan_id: plan.value, promo_code: code.value}),
        });
        const data = await response.json();
        if (revision !== current) return;
        if (!response.ok) {
            result.textContent = data.errors?.promo_code?.[0] ?? 'Unable to check this code. Try again later.';
        } else {
            quote.value = data.total_minor;
            result.textContent = data.message;
        }
    } catch {
        if (revision === current) result.textContent = 'Unable to check this code. Try again later.';
    } finally {
        if (revision === current) check.disabled = false;
    }
});

const refreshCaptcha = document.getElementById('new-captcha');
refreshCaptcha.addEventListener('click', async () => {
    refreshCaptcha.disabled = true;
    const error = document.getElementById('captcha-error');
    try {
        const response = await fetch(refreshCaptcha.dataset.url, {headers: {Accept:'application/json'},cache:'no-store'});
        if (!response.ok) throw new Error();
        const challenge = await response.json();
        document.getElementById('captcha-id').value = challenge.captcha_id;
        document.getElementById('captcha-image').src = challenge.image;
        const input = document.getElementById('captcha');
        input.value = '';
        input.focus();
        error.textContent = '';
    } catch {
        error.textContent = 'Could not refresh the code. Try again in a minute.';
    } finally {
        refreshCaptcha.disabled = false;
    }
});
