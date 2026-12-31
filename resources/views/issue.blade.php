<details class="box" style="margin:16px 0"><summary style="cursor:pointer;font-weight:600">{{$member->is($u)?'My recovery code':'Create password reset link'}}</summary>
<p>{{$member->is($u)?'Generate a new single-use backup code. Keep it private.':'Confirm your administrator password to create a private link for this user.'}}</p>
<form method="post" action="/recovery/{{$member->id}}" class="actions">@csrf
<input type="password" placeholder="Your current password" aria-label="Your current password" name="current_password" autocomplete="current-password" required>
<button>{{$member->is($u)?'Generate recovery code':'Generate reset link'}}</button>
</form></details>
