<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Flora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="login-layout">
        <aside class="login-aside">
            <a class="brand" href="{{ route('login') }}">
                <span class="brand-mark" aria-hidden="true">F</span>
                <span>
                    <span class="brand-name">Flora</span>
                    <span class="brand-caption">Vouchers & clientes</span>
                </span>
            </a>

            <div class="login-aside-copy">
                <hr class="login-aside-rule">
                <h1>Un pequeño gesto, bien cuidado.</h1>
                <p>Gestioná los vouchers de tus clientes y validá cada canje desde el mostrador.</p>
            </div>

            <span class="login-aside-note">Acceso reservado al equipo de Flora</span>
        </aside>

        <section class="login-main">
            <form class="login-form reveal" method="POST" action="{{ route('login.store') }}">
                @csrf
                <h2>Buen día</h2>
                <p>Ingresá con tu cuenta del equipo.</p>

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <label class="remember-row" for="remember">
                    <input id="remember" name="remember" type="checkbox" value="1">
                    Mantener la sesión iniciada
                </label>

                <button class="button" type="submit">Ingresar</button>
            </form>
        </section>
    </main>
</body>
</html>