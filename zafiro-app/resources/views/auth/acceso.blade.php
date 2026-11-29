<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso | Floristería Zafiro</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;1,500&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/acceso.css') }}" rel="stylesheet">
</head>
<body>
    @php($pestana = $errors->registro->any() ? 'registro' : 'login')

    <main class="acceso">

        <section class="acceso-jardin" aria-hidden="true">
            <video class="jardin-media" id="jardin-video" autoplay muted loop playsinline preload="auto"
                poster="{{ asset('img/acceso-flores.jpg') }}">
                <source src="{{ asset('video/acceso-flores.mp4') }}" type="video/mp4">
            </video>
            <div class="jardin-velo"></div>

            <div class="jardin-texto">
                <p class="jardin-etiqueta">Arreglos hechos a mano</p>
                <p class="jardin-frase">Flores que dicen <em>lo que sientes.</em></p>
                <p class="jardin-sub">Diseña, ordena y recibe.</p>
            </div>
        </section>

        <section class="acceso-panel">
            <div class="tarjeta-acceso" data-activa="{{ $pestana }}">

                <a href="{{ url('/') }}" class="marca">
                    <svg class="marca-gema" viewBox="0 0 40 40" aria-hidden="true">
                        <path d="M8 14 L14 6 H26 L32 14 L20 34 Z" fill="#C4455A" />
                        <path d="M8 14 H32 L20 34 Z" fill="#A83648" />
                        <path d="M14 6 L20 14 L26 6 Z" fill="#F8CDD4" />
                    </svg>
                    <span class="marca-texto">
                        <span class="marca-nombre">Zafiro</span>
                        <span class="marca-sub">Floristería</span>
                    </span>
                </a>

                <div class="pestanas" role="tablist">
                    <button type="button" role="tab" class="pestana {{ $pestana === 'login' ? 'activa' : '' }}"
                        data-pestana="login" aria-selected="{{ $pestana === 'login' ? 'true' : 'false' }}">Iniciar sesión</button>
                    <button type="button" role="tab" class="pestana {{ $pestana === 'registro' ? 'activa' : '' }}"
                        data-pestana="registro" aria-selected="{{ $pestana === 'registro' ? 'true' : 'false' }}">Crear cuenta</button>
                    <span class="pestana-indicador"></span>
                </div>

                <form method="POST" action="{{ route('login.entrar') }}" data-formulario="login"
                    class="formulario {{ $pestana === 'login' ? 'visible' : '' }}" novalidate>
                    @csrf
                    <h1 class="titulo">Qué gusto verte</h1>
                    <p class="subtitulo">Inicia sesión para seguir tus pedidos y crear arreglos únicos.</p>

                    <div class="form-floating mb-3">
                        <input type="email" name="email" id="login-email" placeholder="correo"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ $pestana === 'login' ? old('email') : '' }}" autocomplete="email" required>
                        <label for="login-email"><i class="bi bi-envelope"></i> Correo electrónico</label>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-floating mb-3 campo-clave">
                        <input type="password" name="password" id="login-password" placeholder="contraseña"
                            class="form-control campo-secreto @error('password') is-invalid @enderror"
                            autocomplete="current-password" required>
                        <label for="login-password"><i class="bi bi-lock"></i> Contraseña</label>
                        <button type="button" class="ver-clave" data-objetivo="login-password" aria-label="Mostrar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="recordarme" id="recordarme" value="1">
                        <label class="form-check-label" for="recordarme">Mantener mi sesión iniciada</label>
                    </div>

                    <button type="submit" class="btn-zafiro">
                        <span class="btn-texto">Entrar</span>
                        <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                    </button>

                    <p class="cambiar">¿Todavía no tienes cuenta? <button type="button" data-pestana="registro">Créala aquí</button></p>
                </form>

                <form method="POST" action="{{ route('registro') }}" data-formulario="registro"
                    class="formulario {{ $pestana === 'registro' ? 'visible' : '' }}" novalidate>
                    @csrf
                    <h1 class="titulo">Crea tu cuenta</h1>
                    <p class="subtitulo">Guarda tus direcciones, tus fechas especiales y tus diseños.</p>

                    <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="form-floating mb-3">
                                <input type="text" name="nombre" id="registro-nombre" placeholder="nombre" maxlength="80"
                                    class="form-control @error('nombre', 'registro') is-invalid @enderror"
                                    value="{{ $pestana === 'registro' ? old('nombre') : '' }}" autocomplete="given-name" required>
                                <label for="registro-nombre">Nombre</label>
                                @error('nombre', 'registro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-floating mb-3">
                                <input type="text" name="apellido" id="registro-apellido" placeholder="apellido" maxlength="80"
                                    class="form-control @error('apellido', 'registro') is-invalid @enderror"
                                    value="{{ $pestana === 'registro' ? old('apellido') : '' }}" autocomplete="family-name" required>
                                <label for="registro-apellido">Apellido</label>
                                @error('apellido', 'registro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-floating mb-1">
                        <input type="email" name="email" id="registro-email" placeholder="correo" maxlength="150"
                            class="form-control @error('email', 'registro') is-invalid @enderror"
                            value="{{ $pestana === 'registro' ? old('email') : '' }}"
                            data-url="{{ route('correo.disponible') }}" autocomplete="email" required>
                        <label for="registro-email"><i class="bi bi-envelope"></i> Correo electrónico</label>
                        @error('email', 'registro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="estado-correo mb-3" id="estado-correo" aria-live="polite"></div>

                    <div class="form-floating mb-3">
                        <input type="tel" name="telefono" id="registro-telefono" placeholder="teléfono" maxlength="8" inputmode="numeric"
                            class="form-control @error('telefono', 'registro') is-invalid @enderror"
                            value="{{ $pestana === 'registro' ? old('telefono') : '' }}" autocomplete="tel" required>
                        <label for="registro-telefono"><i class="bi bi-phone"></i> Teléfono</label>
                        @error('telefono', 'registro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-floating mb-1 campo-clave">
                        <input type="password" name="password" id="registro-password" placeholder="contraseña"
                            class="form-control campo-secreto @error('password', 'registro') is-invalid @enderror"
                            autocomplete="new-password" required>
                        <label for="registro-password"><i class="bi bi-lock"></i> Contraseña</label>
                        <button type="button" class="ver-clave" data-objetivo="registro-password" aria-label="Mostrar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password', 'registro') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="fuerza mb-3" id="fuerza" data-nivel="0">
                        <div class="fuerza-barras"><span></span><span></span><span></span><span></span></div>
                        <small class="fuerza-texto" id="fuerza-texto">Usa 8 caracteres o más, con letras y números.</small>
                    </div>

                    <div class="form-floating mb-1 campo-clave">
                        <input type="password" name="password_confirmation" id="registro-confirmacion" placeholder="confirmar"
                            class="form-control campo-secreto" autocomplete="new-password" required>
                        <label for="registro-confirmacion"><i class="bi bi-shield-check"></i> Confirmar contraseña</label>
                        <button type="button" class="ver-clave" data-objetivo="registro-confirmacion" aria-label="Mostrar contraseña">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="estado-coincide mb-4" id="estado-coincide" aria-live="polite"></div>

                    <button type="submit" class="btn-zafiro">
                        <span class="btn-texto">Crear mi cuenta</span>
                        <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                    </button>

                    <p class="cambiar">¿Ya tienes cuenta? <button type="button" data-pestana="login">Inicia sesión</button></p>
                </form>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/acceso.js') }}"></script>
</body>
</html>