<div class="heading">
    <h1>@include('plant-icon',['icon'=>'Edit'])<span><small>My account</small>Edit Profile</span></h1>
    <a class="outline" href="{{route('login')}}">&larr; Overview</a>
</div>
<section class="box account">
    <form method="post" action="{{route('profile.update')}}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="account-head">
            <div class="avatar">
                @if($hasPhoto)<img src="{{route('profile.photo')}}" alt="">@else{{mb_strtoupper(mb_substr($u->name,0,1))}}@endif
            </div>
            <div><h2>{{$u->name}}</h2><small>{{$u->role}}</small></div>
        </div>
        <div class="sheet">
            <label class="wide">Profile photo
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG or WebP up to 2 MB. Photos are cropped to a square.</small>
            </label>
            @if($hasPhoto)
                <label class="remove-photo wide"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
            @endif
            <label>Full name<input required name="name" autocomplete="name" maxlength="80" value="{{old('name',$u->name)}}"></label>
            <label>Email address<input required type="email" name="email" autocomplete="username" maxlength="254" value="{{old('email',$u->email)}}"></label>
            <div class="wide"><h2>Account security</h2><small>Enter your current password to change your email or password. Leave the new password fields blank to keep your password.</small></div>
            <label class="wide">Current password<input name="current_password" type="password" autocomplete="current-password"></label>
            <label>New password<input type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" placeholder="10 to 72 characters"></label>
            <label>Confirm new password<input name="password_confirmation" type="password" autocomplete="new-password"></label>
            <div class="wide actions"><button type="submit">Save changes</button><a href="{{route('login')}}">Cancel</a></div>
        </div>
    </form>
</section>
