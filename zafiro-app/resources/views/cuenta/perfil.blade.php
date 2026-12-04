@extends('layouts.publico')

@section('title', 'Mi perfil · Floristería Zafiro')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/perfil.css') }}" rel="stylesheet">
    <link href="{{ asset('css/foto-perfil.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="prf container py-4 py-lg-5" id="perfil"
        data-url-perfil="{{ route('cuenta.perfil.update') }}"
        data-url-direcciones="{{ route('cuenta.direcciones.index') }}">

        <section class="prf-portada mb-4">
            <div class="fp-zona" id="fp-zona" data-url="{{ route('cuenta.perfil.foto.update') }}">
                <div class="prf-avatar">
                    <img id="prf-foto" src="{{ $usuario->foto_perfil ? asset('storage/' . $usuario->foto_perfil) : '' }}" alt="Tu foto de perfil" @class(['d-none' => ! $usuario->foto_perfil])>
                    <span id="prf-iniciales" @class(['d-none' => $usuario->foto_perfil])>{{ mb_strtoupper(mb_substr($usuario->nombre, 0, 1) . mb_substr($usuario->apellido, 0, 1)) }}</span>
                    <span class="fp-cargando d-none" id="fp-cargando"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span></span>
                </div>
                <button type="button" class="fp-boton fp-boton--cambiar" id="btn-cambiar-foto" title="Cambiar foto" aria-label="Cambiar foto de perfil">
                    <i class="bi bi-camera"></i>
                </button>
                <button type="button" class="fp-boton fp-boton--quitar" id="btn-quitar-foto" title="Quitar foto" aria-label="Quitar foto de perfil" @if (! $usuario->foto_perfil) hidden @endif>
                    <i class="bi bi-trash"></i>
                </button>
                <input type="file" class="d-none" id="campo-foto" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="prf-portada-texto">
                <p class="prf-saludo">Hola,</p>
                <h1 class="prf-nombre" id="prf-nombre">{{ $usuario->nombre }} {{ $usuario->apellido }}</h1>
                <p class="prf-correo"><i class="bi bi-envelope"></i> {{ $usuario->email }}</p>
                <div class="prf-chips">
                    <span class="prf-chip"><i class="bi bi-calendar-heart"></i> Cliente desde {{ $usuario->created_at->locale('es')->translatedFormat('F \d\e Y') }}</span>
                    <span class="prf-chip"><i class="bi bi-geo-alt"></i> <span id="prf-total-direcciones">0 direcciones</span></span>
                    <span class="prf-chip" id="prf-chip-factura">
                        <i class="bi bi-receipt"></i> {{ $cliente->rtn ? 'Factura con RTN' : 'Consumidor final' }}
                    </span>
                </div>
            </div>
        </section>

        <div id="prf-alerta"></div>

        <div class="row g-4">
            <div class="col-lg-5">
                <section class="prf-tarjeta">
                    <div class="prf-tarjeta-encabezado">
                        <span class="prf-icono"><i class="bi bi-person-heart"></i></span>
                        <div>
                            <h2 class="prf-titulo">Mis datos</h2>
                            <p class="prf-subtitulo">Así te saludamos y te contactamos.</p>
                        </div>
                    </div>

                    <form id="form-perfil" novalidate>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="perfil-nombre">Nombre</label>
                                <input type="text" class="form-control" id="perfil-nombre" name="nombre" maxlength="80" value="{{ $usuario->nombre }}">
                                <div class="invalid-feedback" data-error="nombre"></div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="perfil-apellido">Apellido</label>
                                <input type="text" class="form-control" id="perfil-apellido" name="apellido" maxlength="80" value="{{ $usuario->apellido }}">
                                <div class="invalid-feedback" data-error="apellido"></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="perfil-correo">Correo</label>
                                <input type="email" class="form-control" id="perfil-correo" value="{{ $usuario->email }}" disabled>
                                <div class="form-text">Es tu usuario para iniciar sesión, por eso no se puede cambiar aquí.</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="perfil-telefono">Teléfono</label>
                                <input type="tel" class="form-control" id="perfil-telefono" name="telefono" maxlength="8" inputmode="numeric" value="{{ $usuario->telefono }}">
                                <div class="invalid-feedback" data-error="telefono"></div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="perfil-nacimiento">Fecha de nacimiento</label>
                                <input type="date" class="form-control" id="perfil-nacimiento" name="fecha_nacimiento" max="{{ now()->subDay()->toDateString() }}"
                                    value="{{ $cliente->fecha_nacimiento ? \Illuminate\Support\Carbon::parse($cliente->fecha_nacimiento)->format('Y-m-d') : '' }}">
                                <div class="invalid-feedback" data-error="fecha_nacimiento"></div>
                            </div>
                        </div>

                        <div class="prf-factura mt-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="perfil-quiere-rtn" @checked($cliente->rtn)>
                                <label class="form-check-label" for="perfil-quiere-rtn">Quiero mis facturas con RTN</label>
                            </div>
                            <p class="prf-ayuda">Si no lo activas, tus facturas salen como Consumidor Final.</p>

                            <div class="row g-3 mt-1" id="perfil-campos-rtn" @if (! $cliente->rtn) hidden @endif>
                                <div class="col-sm-6">
                                    <label class="form-label" for="perfil-rtn">RTN</label>
                                    <input type="text" class="form-control" id="perfil-rtn" name="rtn" maxlength="14" inputmode="numeric" placeholder="14 dígitos" value="{{ $cliente->rtn }}">
                                    <div class="invalid-feedback" data-error="rtn"></div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="perfil-facturacion">Nombre en la factura</label>
                                    <input type="text" class="form-control" id="perfil-facturacion" name="nombre_facturacion" maxlength="150" value="{{ $cliente->nombre_facturacion }}">
                                    <div class="invalid-feedback" data-error="nombre_facturacion"></div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="prf-btn mt-4" id="btn-guardar-perfil">
                            <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                            <i class="bi bi-check2-circle"></i> Guardar cambios
                        </button>
                    </form>
                </section>
            </div>

            <div class="col-lg-7">
                <section class="prf-tarjeta">
                    <div class="prf-tarjeta-encabezado">
                        <span class="prf-icono"><i class="bi bi-house-heart"></i></span>
                        <div class="flex-grow-1">
                            <h2 class="prf-titulo">Mis direcciones</h2>
                            <p class="prf-subtitulo">A dónde llevamos tus flores.</p>
                        </div>
                        <button type="button" class="prf-btn prf-btn--pequeno" id="btn-nueva-direccion">
                            <i class="bi bi-plus-lg"></i> Agregar
                        </button>
                    </div>

                    <div class="prf-direcciones" id="lista-direcciones">
                        <p class="text-muted mb-0">Cargando direcciones...</p>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <x-modal id="modalDireccion" titulo="Nueva dirección">
        <form id="form-direccion" novalidate>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="direccion-alias">¿Cómo la llamas?</label>
                    <input type="text" class="form-control" id="direccion-alias" name="alias" maxlength="50" placeholder="Casa, Oficina, Casa de mamá...">
                    <div class="prf-sugerencias">
                        <button type="button" class="prf-sugerencia" data-alias="Casa"><i class="bi bi-house"></i> Casa</button>
                        <button type="button" class="prf-sugerencia" data-alias="Oficina"><i class="bi bi-briefcase"></i> Oficina</button>
                        <button type="button" class="prf-sugerencia" data-alias="Casa de mamá"><i class="bi bi-heart"></i> Casa de mamá</button>
                    </div>
                    <div class="invalid-feedback" data-error="alias"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="direccion-zona">Colonia o zona</label>
                    <select class="form-select" id="direccion-zona" name="zona_id">
                        <option value="">Elige dónde está</option>
                        @foreach ($zonas->groupBy('municipio.nombre') as $municipio => $grupo)
                            <optgroup label="{{ $municipio }}">
                                @foreach ($grupo as $zona)
                                    <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <div class="form-text">Solo aparecen las zonas donde hacemos entregas.</div>
                    <div class="invalid-feedback" data-error="zona_id"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="direccion-exacta">Dirección exacta</label>
                    <textarea class="form-control" id="direccion-exacta" name="direccion_exacta" rows="2" maxlength="255" placeholder="Bloque, calle, número de casa..."></textarea>
                    <div class="invalid-feedback" data-error="direccion_exacta"></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="direccion-referencias">Referencias <span class="text-muted">(opcional)</span></label>
                    <textarea class="form-control" id="direccion-referencias" name="referencias" rows="2" maxlength="255" placeholder="Portón negro, frente a la pulpería..."></textarea>
                    <div class="invalid-feedback" data-error="referencias"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="direccion-contacto">¿Quién recibe?</label>
                    <input type="text" class="form-control" id="direccion-contacto" name="nombre_contacto" maxlength="120" placeholder="Nombre y apellido">
                    <div class="invalid-feedback" data-error="nombre_contacto"></div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="direccion-telefono">Su teléfono</label>
                    <input type="tel" class="form-control" id="direccion-telefono" name="telefono_contacto" maxlength="8" inputmode="numeric" placeholder="8 dígitos">
                    <div class="invalid-feedback" data-error="telefono_contacto"></div>
                </div>
                <div class="col-12 mt-1">
                    <div class="form-text" id="nota-contacto"><i class="bi bi-info-circle"></i> Pusimos tus datos. Si otra persona recibe aquí, cambia el nombre y el teléfono por los suyos.</div>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="direccion-principal" name="es_principal">
                        <label class="form-check-label" for="direccion-principal">Usar como mi dirección principal</label>
                    </div>
                </div>
            </div>
        </form>

        <x-slot:pie>
            <button type="button" class="prf-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" form="form-direccion" class="prf-btn" id="btn-guardar-direccion">
                <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                Guardar dirección
            </button>
        </x-slot:pie>
    </x-modal>

    <x-modal id="modalEliminarDireccion" titulo="Eliminar dirección" tamano="">
        <p class="mb-0" id="texto-eliminar"></p>

        <x-slot:pie>
            <button type="button" class="prf-btn-secundario" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="prf-btn prf-btn--peligro" id="btn-confirmar-eliminar">Eliminar</button>
        </x-slot:pie>
    </x-modal>
@endsection

@push('scripts')
    <script src="{{ asset('js/perfil.js') }}" defer></script>
    <script src="{{ asset('js/foto-perfil.js') }}" defer></script>
@endpush