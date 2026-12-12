'use strict';
const form = document.getElementById('student-password-form');
if (form && typeof TextEncoder !== 'undefined') {
    const next = document.getElementById('new_password');
    const confirm = document.getElementById('confirm_password');
    const panel = document.getElementById('password-guidance');
    const length = document.getElementById('password-length');
    const meter = document.getElementById('password-length-meter');
    const fill = meter.querySelector('.profile-length-fill');
    const hint = document.getElementById('password-length-hint');
    const match = document.getElementById('password-match');
    const encoder = new TextEncoder();
    function update() {
        const count = Array.from(next.value).length;
        const bytes = encoder.encode(next.value).length;
        panel.hidden = count === 0;
        length.textContent = count + (count === 1 ? ' character' : ' characters');
        const capped = Math.min(count, 15);
        meter.setAttribute('aria-valuenow', String(capped));
        meter.setAttribute('aria-valuetext', count + (count === 1 ? ' character' : ' characters') + ' toward a recommended 15');
        fill.style.width = (capped / 15 * 100) + '%';
        let message, tone;
        if (bytes > 72 || next.value.includes('\u0000')) { message = 'Password is too long or contains an invalid character.'; tone = 'danger'; }
        else if (count < 6) { message = 'Add more characters to meet the minimum.'; tone = 'danger'; }
        else if (count < 15) { message = 'Minimum length met. A longer unique password is recommended.'; tone = 'neutral'; }
        else { message = 'Recommended length reached. Use a unique password.'; tone = 'success'; }
        meter.dataset.tone = tone; hint.dataset.tone = tone; hint.textContent = message;
        match.hidden = confirm.value.length === 0;
        const ok = next.value !== '' && next.value === confirm.value;
        match.dataset.tone = ok ? 'success' : 'danger';
        match.textContent = ok ? 'New passwords match.' : 'New passwords do not match.';
    }
    next.addEventListener('input', update);
    confirm.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
}
