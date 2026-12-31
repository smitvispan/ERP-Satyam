<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ isset($step) ? 'Account recovery' : 'Sign in' }} | Satyam Metals</title>
    <style>{!! file_get_contents(resource_path('css/signin.css')) !!}</style>
</head>
<body>
<main>
    <section class="scene" aria-label="Satyam Metals">
        <div class="brand">
            <div aria-hidden="true">@include('satyam')</div>
            <span>Satyam Metals<small>Plant ERP</small></span>
        </div>
        <h1>Forging <em>&amp;</em><br>Heat Treatment</h1>
        @include('forge')
    </section>
    <section class="panel" aria-label="{{ isset($step) ? 'Account recovery' : 'Employee sign in' }}">
        <div class="card">
            <div class="tag">Employee portal</div>
            @if(session('status'))
                <p role="status" class="success">{{ session('status') }}</p>
            @endif
            @if(isset($step))
                @if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
                @include('recovery')
            @else
                <h2>{{ $first ? 'Admin setup' : 'Welcome back' }}</h2>
                <p>{{ $first ? 'Create your first administrator.' : 'Sign in to your plant workspace.' }}</p>
                @if($errors->any() || request()->has('expired'))
                    <p class="error" role="alert" tabindex="-1" id="auth-error">{{ $errors->any() ? ($first ? 'Check your name, email and password and try again.' : 'Sign-in failed. Check your email and password and try again.') : 'Your session expired. Please sign in again.' }}</p>
                @endif
                <form method="post" action="/access" id="signin">
                    @csrf
                    @if($first)
                        <label for="name">Full name</label>
                        <div class="field"><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="80" required aria-describedby="name-error"></div>
                        <span id="name-error" class="hint" aria-live="polite"></span>
                    @endif
                    <label for="email">Email address</label>
                    <div class="field">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg>
                        <input id="email" type="email" autocomplete="username" autocapitalize="none" spellcheck="false" name="email" value="{{ old('email') }}" placeholder="Enter your email" required aria-describedby="email-error">
                    </div>
                    <span id="email-error" class="hint" aria-live="polite"></span>
                    <label for="login-password">Password</label>
                    <div class="field">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="12" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3M12 15v2"/></svg>
                        <input id="login-password" type="password" autocomplete="{{ $first ? 'new-password' : 'current-password' }}" minlength="10" name="password" placeholder="{{ $first ? 'At least 10 characters' : 'Enter your password' }}" required aria-describedby="login-password-error">
                        <button type="button" id="reveal" aria-label="Show password" aria-controls="login-password" hidden>
                            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12Q12 -4 22 12Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3l18 18"/></svg>
                        </button>
                    </div>
                    <span id="login-password-error" class="hint" aria-live="polite"></span>
                    @unless($first)<a class="forgot" href="/forgot-password">Forgot password?</a>@endunless
                    <button type="submit" class="submit">
                        <span>{{ $first ? 'Create account' : 'Sign in' }}</span>
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h18m-7-7 7 7-7 7"/></svg>
                    </button>
                    <span role="status" class="sr-only" id="progress"></span>
                </form>
            @endif
        </div>
    </section>
</main>
@unless(isset($step))
<script>
const form = document.querySelector('#signin');
const reveal = document.querySelector('#reveal');
const password = form.elements.password;
const submit = form.querySelector('.submit');
const progress = document.querySelector('#progress');
const inputs = [...form.querySelectorAll('input[required]')];

function showPassword(show) {
    password.type = show ? 'text' : 'password';
    reveal.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    reveal.classList.toggle('visible', show);
}

reveal.hidden = false;
reveal.addEventListener('click', () => showPassword(password.type === 'password'));
document.querySelector('#auth-error')?.focus();

function validate(input) {
    let message = '';
    if (input === password) {
        if (!input.value) message = 'Enter your password.';
        else if (input.value.length < 10) message = 'Use at least 10 characters.';
    } else if (input.type === 'email') {
        if (!input.value) message = 'Enter your email address.';
        else if (!input.validity.valid) message = 'Enter a valid email address.';
    } else if (!input.value.trim()) message = 'Enter your full name.';
    input.setAttribute('aria-invalid', String(Boolean(message)));
    document.getElementById(input.id + '-error').textContent = message;
    return !message;
}

for (const input of inputs) {
    input.addEventListener('input', () => {
        if (input.getAttribute('aria-invalid') === 'true') validate(input);
    });
}
form.addEventListener('submit', event => {
    if (submit.disabled) return event.preventDefault();
    const invalid = inputs.filter(input => !validate(input));
    if (invalid.length) {
        event.preventDefault();
        invalid[0].focus();
        return;
    }
    showPassword(false);
    submit.disabled = true;
    submit.setAttribute('aria-busy', 'true');
    progress.textContent = 'Submitting. Please wait.';
});
form.addEventListener('focusin', () => document.querySelector('.scene').classList.add('started'), { once: true });
form.noValidate = true;
window.addEventListener('pageshow', () => {
    submit.disabled = false;
    submit.removeAttribute('aria-busy');
    progress.textContent = '';
    showPassword(false);
});
</script>
@endunless
</body>
</html>
