@extends('panel.layout')

@section('content')
    <h1>Panel de observabilidad</h1>
    @error('email') <p class="error" role="alert">{{ $message }}</p> @enderror
    <form method="post" action="/panel/login">
        @csrf
        <label>Correo <input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
        <label>Contraseña <input type="password" name="password" required></label>
        <button type="submit">Entrar</button>
    </form>
@endsection
