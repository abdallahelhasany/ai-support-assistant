@extends('layouts.app')
@section('title', 'Staff sign in')
@section('content')
<div class="card narrow">
    <h1>Staff sign in</h1>
    <form method="post" action="{{ url('/login') }}" class="stack">
        @csrf
        <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus></div>
        <div><label class="label" for="password">Password</label><input id="password" name="password" type="password" required></div>
        @error('email') <p class="field-error">{{ $message }}</p> @enderror
        <button class="btn" type="submit">Sign in</button>
    </form>
        <p class="demo-note">
            <strong>Demo accounts</strong><br>
            admin@harborhosting.test (admin)<br>
            agent@harborhosting.test (agent)<br>
            Password: <span class="pw">demo-password</span>
        </p>
</div>
@endsection
