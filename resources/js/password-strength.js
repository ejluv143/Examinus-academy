/**
 * Live feedback while a password is typed. The rules the server enforces (App\Providers\AppServiceProvider)
 * are: at least 12 characters, a letter and a number. Special characters and mixed case are only advice.
 * The meter estimates strength from length and the kinds of characters, and caps weak habits
 * (common words, runs like 1234 or aaaa) so a long but predictable password is not called strong.
 */
export const MIN_LENGTH = 12;

const LEVELS = [
    { label: 'Very weak', bar: 'bg-rose-600', text: 'text-rose-700' },
    { label: 'Weak', bar: 'bg-orange-500', text: 'text-orange-700' },
    { label: 'Fair', bar: 'bg-amber-500', text: 'text-amber-700' },
    { label: 'Strong', bar: 'bg-lime-600', text: 'text-lime-700' },
    { label: 'Very strong', bar: 'bg-emerald-600', text: 'text-emerald-700' },
];

const COMMON = ['password', 'passw0rd', 'qwerty', 'letmein', 'welcome', 'admin', 'iloveyou', 'capstone', 'student', 'sic.edu', '123456', 'abc123'];

export function checks(pw) {
    return {
        length: pw.length >= MIN_LENGTH,
        letter: /[A-Za-z]/.test(pw),
        number: /\d/.test(pw),
        special: /[^A-Za-z0-9\s]/.test(pw),
        mixed: /[a-z]/.test(pw) && /[A-Z]/.test(pw),
    };
}

function hasPattern(pw) {
    const lower = pw.toLowerCase();
    if (COMMON.some((w) => lower.includes(w))) return true;
    if (/(.)\1{3,}/.test(pw)) return true;                       // aaaa
    const seq = 'abcdefghijklmnopqrstuvwxyz0123456789';
    for (let i = 0; i + 4 <= lower.length; i++) {
        const part = lower.slice(i, i + 4);
        if (seq.includes(part) || seq.split('').reverse().join('').includes(part)) return true;   // abcd, 1234, 4321
    }
    return false;
}

/** @returns {{level: number, percent: number, bits: number}} level 0 (very weak) to 4 (very strong); -1 when empty */
export function strength(pw) {
    if (!pw) return { level: -1, percent: 0, bits: 0 };

    let pool = 0;
    if (/[a-z]/.test(pw)) pool += 26;
    if (/[A-Z]/.test(pw)) pool += 26;
    if (/\d/.test(pw)) pool += 10;
    if (/[^A-Za-z0-9]/.test(pw)) pool += 32;

    // Repeated characters add little: count each repeat as a third of a character.
    const unique = new Set(pw).size;
    const effective = unique + (pw.length - unique) * 0.3;
    const bits = effective * Math.log2(Math.max(pool, 2));

    let level = bits < 28 ? 0 : bits < 40 ? 1 : bits < 56 ? 2 : bits < 72 ? 3 : 4;
    const c = checks(pw);

    if (hasPattern(pw)) level = Math.min(level, 1);
    if (!(c.length && c.letter && c.number)) level = Math.min(level, 1);   // cannot be used yet, so never "fair" or better
    if (pw.length < 8) level = 0;

    return { level, percent: Math.max(6, Math.min(100, Math.round((level + 1) * 20))), bits: Math.round(bits) };
}

export function describe(level) {
    return level < 0 ? null : LEVELS[level];
}

/** Alpine component: x-data="passwordStrength('input-id')" */
window.passwordStrength = (inputId) => ({
    pw: '',
    init() {
        const input = document.getElementById(inputId);
        if (!input) return;
        this.pw = input.value;
        input.addEventListener('input', () => (this.pw = input.value));
    },
    get s() { return strength(this.pw); },
    get c() { return checks(this.pw); },
    get info() { return describe(this.s.level); },
    get left() { return Math.max(0, MIN_LENGTH - this.pw.length); },
});

/** Alpine component: x-data="passwordMatch('password-id', 'confirm-id')". state: 'empty' | 'match' | 'mismatch' | 'partial' */
window.passwordMatch = (passwordId, confirmId) => ({
    pw: '',
    confirm: '',
    init() {
        const a = document.getElementById(passwordId);
        const b = document.getElementById(confirmId);
        if (!a || !b) return;
        this.pw = a.value;
        this.confirm = b.value;
        a.addEventListener('input', () => (this.pw = a.value));
        b.addEventListener('input', () => (this.confirm = b.value));
    },
    get state() {
        if (!this.confirm) return 'empty';
        if (this.confirm === this.pw) return 'match';
        // Still typing the right thing: what is typed so far is the start of the password.
        return this.pw.startsWith(this.confirm) ? 'partial' : 'mismatch';
    },
});
