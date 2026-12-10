
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | SofStock</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background: #f8fafc;
        }

        .sena-verde {
            background-color: #39A900;
        }

        .sena-verde:hover {
            background-color: #2f8b00;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <main class="w-full max-w-md bg-white rounded-2xl shadow-lg p-8">

        <div class="text-center mb-8">
            <img
                src="{{ asset('images/sofstock-logo.png') }}"
                alt="SofStock: gestiona, controla y crece"
                class="mx-auto mb-4 h-40 w-40 rounded-full object-cover shadow-md"
            >

            <h1 class="text-3xl font-bold text-gray-800">
                SofStock
            </h1>

            <p class="mt-2 text-gray-500">
                Sistema de gestión de inventario
            </p>

        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-lg bg-red-50 border border-red-200 p-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif
        @if (session('success'))
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">{{ session('warning') }}</div>
        @endif

        <form method="POST" action="{{ route('login.authenticate') }}">
            @csrf

            <div class="mb-5">
                <label for="correo"
                       class="block mb-2 text-sm font-semibold text-gray-700">
                    Correo electrónico
                </label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    value="{{ old('correo', $correoRecordado ?? '') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="ejemplo@correo.com"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                >
            </div>

            <div class="mb-6">
                <label for="contrasena"
                       class="block mb-2 text-sm font-semibold text-gray-700">
                    Contraseña
                </label>

                <div class="relative">
                    <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    required
                    autocomplete="current-password"
                    placeholder="Ingresa tu contraseña"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 pr-12 outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"
                    >
                    <button type="button" id="alternar-contrasena" class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-500 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-green-500 rounded-r-lg" aria-label="Mostrar contraseña" aria-pressed="false" aria-controls="contrasena" title="Mostrar contraseña">
                        <svg id="icono-mostrar-contrasena" aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12 18.25 18.25 12 18.25 2.25 12 2.25 12Z" />
                            <circle cx="12" cy="12" r="2.75" />
                        </svg>
                        <svg id="icono-ocultar-contrasena" aria-hidden="true" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.9A10.8 10.8 0 0 1 12 5.75c6.25 0 9.75 6.25 9.75 6.25a16.2 16.2 0 0 1-3.1 3.7M6.2 6.2C3.65 8 2.25 12 2.25 12s3.5 6.25 9.75 6.25c1.4 0 2.65-.3 3.75-.8" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="mb-6">
                <label for="recordarme" class="flex items-start gap-2 text-sm text-gray-700">
                    <input
                        type="checkbox"
                        id="recordarme"
                        name="recordarme"
                        value="1"
                        @checked(old('recordarme', filled($correoRecordado ?? null)))
                        class="mt-0.5 rounded border-gray-300 text-green-600 focus:ring-green-500"
                    >
                    <span>
                        <span>
                            <span class="block font-medium">Recordarme</span>
                        </span>
                    </span>
                </label>
            </div>

            <button
                type="submit"
                class="w-full sena-verde text-white font-semibold rounded-lg py-3 transition duration-200">
                Iniciar sesión
            </button>
        </form>

        <a href="{{ route('password.forgot') }}" class="mt-5 block text-center text-sm font-medium text-green-700 hover:text-green-800">¿Olvidaste tu contraseña?</a>
        @if ($setupDisponible)
            <a href="{{ route('initial-admin.create') }}" class="mt-3 block text-center text-sm font-medium text-green-700 hover:text-green-800">Crear la primera cuenta de administrador</a>
        @else
            <a href="{{ route('register') }}" class="mt-3 block text-center text-sm font-medium text-green-700 hover:text-green-800">Crear cuenta</a>
        @endif

        <div class="mt-8 text-center text-xs text-gray-400">
            SofStock · Sistema de gestión de inventario
        </div>

    </main>

<script>
    const campoContrasena = document.getElementById('contrasena');
    const botonAlternarContrasena = document.getElementById('alternar-contrasena');
    const iconoMostrarContrasena = document.getElementById('icono-mostrar-contrasena');
    const iconoOcultarContrasena = document.getElementById('icono-ocultar-contrasena');

    botonAlternarContrasena?.addEventListener('click', () => {
        const mostrar = campoContrasena.type === 'password';
        campoContrasena.type = mostrar ? 'text' : 'password';
        const etiqueta = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
        botonAlternarContrasena.setAttribute('aria-label', etiqueta);
        botonAlternarContrasena.setAttribute('title', etiqueta);
        botonAlternarContrasena.setAttribute('aria-pressed', String(mostrar));
        iconoMostrarContrasena.classList.toggle('hidden', mostrar);
        iconoOcultarContrasena.classList.toggle('hidden', !mostrar);
    });
</script>
</body>
</html>

