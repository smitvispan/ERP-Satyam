@if($step==='otp')
<h2>Check your email</h2>
<p>Enter the 6-digit code. It expires in 5 minutes.</p>
<form method="post" action="/otp/verify">@csrf
<label for="otp">Email verification code</label>
<div class="field"><input name="otp" id="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required placeholder="6-digit code"></div>
<button class="submit">Verify OTP &rarr;</button>
</form>
<form method="post" action="/otp/resend">@csrf
<button class="back" style="color:#ffab68;text-decoration:underline">Resend OTP</button>
</form>
<a class="back" href="/forgot-password">Use a different email</a>
@elseif($step==='forgot')
<h2>Forgot password?</h2>
@if($mailEnabled)
<p>Enter your registered email for a 6-digit code valid for 5 minutes.</p>
<form method="post" action="/otp/send">@csrf
<label for="mail">Email address</label><div class="field"><input id="mail" type="email" name="email" autocomplete="email" value="{{old('email')}}" required></div>
<button class="submit">Send OTP</button>
</form>
<details><summary style="cursor:pointer;margin-top:20px">Other recovery options</summary>
<form method="post" action="/forgot-password">@csrf
<label for="link-email">Email for a reset link</label><div class="field"><input id="link-email" name="email" type="email" required autocomplete="email"></div>
<button class="submit">Send reset link</button></form>
<h3>Or use a recovery code</h3>
@else
<p>Email delivery is off on this computer. Use your saved recovery code.</p>
@endif
<form method="post" action="/recovery-code">@csrf
<label for="work">Email address</label><div class="field"><input id="work" type="email" name="email" autocomplete="username" placeholder="Enter your email" required></div>
<label for="code">Recovery code</label><div class="field"><input id="code" name="current_password" autocomplete="one-time-code" placeholder="Enter your saved code" maxlength="64" required></div>
<button class="submit">Verify code &rarr;</button>
</form>
<p>No code? Ask your ERP administrator for a private reset link.</p>
@if($mailEnabled)</details>@endif
@elseif($step==='reset')
<h2>New password</h2>
<p>Choose 10 to 72 characters for {{ $email }}.</p>
<form method="post" action="/reset-password">@csrf
<input type="hidden" name="token" value="{{$token}}">
<input type="hidden" name="email" value="{{$email}}">
<label for="new">New password</label><div class="field"><input type="password" name="password" id="new" minlength="10" maxlength="72" autocomplete="new-password" required></div>
<label for="repeat">Confirm password</label><div class="field"><input type="password" name="password_confirmation" id="repeat" minlength="10" maxlength="72" autocomplete="new-password" required></div>
<label style="display:flex;align-items:center;gap:10px"><input style="width:18px;height:18px" type="checkbox" onchange="this.form.querySelectorAll('[autocomplete=new-password]').forEach(el=>el.type=this.checked?'text':'password')">Show passwords</label>
<button class="submit">Reset password &rarr;</button>
</form>
@else
<h2>{{$step==='saved'?'Recovery code':'Private reset link'}}</h2>
<p>{{$step==='saved'?'Save this code in a password manager. It works once and replaces your previous code.':'Share privately with the account owner only. This link works once and expires in 60 minutes.'}}</p>
<textarea readonly rows="{{$step==='saved'?2:6}}" aria-label="Recovery details" onclick="this.select()">{{$code??$link}}</textarea>
<button class="submit" type="button" onclick="const t=document.querySelector('textarea');t.select();navigator.clipboard.writeText(t.value).then(()=>this.textContent='Copied').catch(()=>this.textContent='Press Ctrl+C')">Copy {{$step==='saved'?'code':'link'}}</button>
@endif
<a class="back" href="/">{{auth()->check()?'Back to workspace':'Back to sign in'}}</a>

