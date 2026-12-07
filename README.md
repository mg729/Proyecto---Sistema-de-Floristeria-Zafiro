# Floristería Zafiro — Sistema de gestión y venta en línea

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Bootstrap 5.3](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![three.js](https://img.shields.io/badge/three.js-0.165-000000?logo=threedotjs&logoColor=white)
![TiDB Cloud](https://img.shields.io/badge/TiDB_Cloud-MySQL-4479A1?logo=mysql&logoColor=white)

Sistema web para una floristería con sucursales en **Tegucigalpa** y **San Pedro Sula**. Cubre toda la operación del negocio:

- **Venta en línea:** catálogo, promociones, cupones, carrito y pago.
- **Creador 3D:** el cliente diseña su propio arreglo.
- **Agenda de entregas:** zonas, tarifas, turnos y cupos.
- **Taller:** tablero Kanban para los floristas.
- **Entregas:** panel del repartidor con foto de evidencia.
- **Inventario:** por lotes, con compras y kardex.
- **Facturación:** con CAI, según las reglas fiscales de Honduras (ISV 15 %, RTN, montos en lempiras).

---

## Contenido

- [Qué hace el sistema](#qué-hace-el-sistema)
- [Flujo de un pedido](#flujo-de-un-pedido)
- [Reglas del negocio](#reglas-del-negocio)
- [Tecnologías](#tecnologías)
- [Instalación local](#instalación-local)
- [Base de datos](#base-de-datos)
- [Cuentas de prueba](#cuentas-de-prueba)
- [Comandos útiles](#comandos-útiles)
- [Links](#links)

---

## Qué hace el sistema

El sistema tiene cuatro tipos de usuario. Al iniciar sesión, cada uno llega a su pantalla principal.

### Visitante (sin sesión)

| Pantalla | Ruta | Qué hace |
|---|---|---|
| Inicio | `/` | Portada con banners, categorías por ocasión y promociones vigentes. |
| Catálogo | `/catalogo` | Arreglos disponibles, que se pueden filtrar por ocasión o por promoción. |
| Creador 3D | `/creador` | Diseña un arreglo en 3D con flores, follajes, base, complementos, listón, moño y tarjeta. Permite descargar la foto en PNG. |
| Acceso | `/login` | Iniciar sesión y crear una cuenta de cliente. |

### Cliente

| Pantalla | Ruta | Qué hace |
|---|---|---|
| Perfil | `/cuenta/perfil` | Datos personales, foto de perfil y direcciones de entrega. |
| Mis pedidos | `/cuenta/pedidos` | Historial de pedidos con su seguimiento. |
| Fechas especiales | `/cuenta/fechas-especiales` | Recordatorios de cumpleaños, aniversarios y otras fechas. |
| Carrito | `/carrito` | Arreglos del catálogo y diseños del Creador 3D, cupones y dedicatorias. |
| Checkout | `/checkout` | Entrega a domicilio o retiro en tienda, turno, fecha y pago. |
| Factura | `/facturas/{id}` | Ver, imprimir y sacar la tirilla de la factura. |

El Creador 3D guarda el diseño en la cuenta del cliente y lo agrega al carrito. El precio es la suma de las piezas que se eligieron.

### Administrador

| Área | Rutas | Qué hace |
|---|---|---|
| Panel | `/panel` | Ventas, pedidos del mes, entregas y alertas de inventario, por sucursal. |
| Personas | `/admin/empleados`, `/admin/clientes` | Empleados con sus roles, lista de clientes, clientes frecuentes y acceso. |
| Facturación | `/admin/facturas`, `/admin/configuracion-fiscal` | Historial y anulación de facturas. Empresa, logo, puntos de emisión y CAI. |
| Ventas | `/admin/cupones`, `/admin/promociones` | Cupones (porcentaje o monto fijo, usos máximos) y promociones por ocasión. |
| Creador 3D | `/admin/modelos-3d`, `/admin/plantillas` | Modelos 3D (procedurales o `.glb`) y plantillas de tarjeta. |
| Agenda | `/admin/zonas`, `/admin/turnos`, `/admin/excepciones`, `/admin/metodos-pago` | Zonas y tarifas de envío, turnos con cupo, excepciones de cupo por fecha y métodos de pago. |
| Pedidos | `/admin/pedidos` | Todos los pedidos, con la opción de cancelar los que no se han pagado. |
| Inventario | `/admin/insumos`, `/admin/inventario`, `/admin/compras`, `/admin/kardex`, `/admin/unidades`, `/admin/categorias-insumo`, `/admin/proveedores` | Insumos, existencias por sucursal, lotes, compras a proveedores y kardex. |

### Florista y Repartidor

| Rol | Ruta | Qué hace |
|---|---|---|
| Florista (y administrador) | `/taller/tablero` | Tablero Kanban: *pendiente → en armado → listo*. Muestra la receta de cada arreglo. |
| Repartidor (y administrador) | `/repartidor` | Sus entregas: salir a ruta y confirmar la entrega con una foto. Si el pago es en efectivo, ahí se cobra. |

---

## Flujo de un pedido
1. **Checkout:** el cliente agenda el pedido. Se revisa que la sucursal haga envíos a la zona elegida y que el turno tenga cupo ese día. El pedido queda **Pendiente**.
2. **Taller:** cuando el florista pasa un arreglo a **En armado**, el sistema descuenta su receta del inventario. Cuando todos los arreglos están listos, el pedido pasa a **Listo para entregar**.
3. **Pago:** el pago se habilita hasta que el pedido está listo, y el cliente tiene 2 días para pagar.
   - Con **tarjeta** o **transferencia** (subiendo el comprobante), el pedido pasa a **Pagado** y se emite la factura.
   - Con **efectivo**, se cobra al entregar. En ese momento se aprueba el pago y se emite la factura.
4. **Entrega:** el repartidor sale a ruta (**En ruta**) y confirma con una foto (**Entregado**). Si el cliente recoge en tienda, el administrador marca la entrega.

---

## Reglas del negocio

- **Carrito:** cada carrito es de una sola sucursal y vence a las **4 horas**. El ISV es del **15 %**.
- **Descuentos:** las promociones se aplican por arreglo. Los cupones se aplican al carrito y tienen monto mínimo, vigencia y límite de usos, total y por cliente.
- **Inventario por lotes (PEPS):** siempre se consume primero el lote más antiguo.
  - Al recibir una compra, cada línea crea un lote con su propio costo.
  - Las flores y los follajes vencen según su vida en florero (7 días si no tienen ese dato). Un lote vencido se registra como merma.
  - Todo movimiento queda en el **kardex**.
- **Facturación:**
  - Se usa el **CAI** vigente del punto de emisión de la sucursal.
  - El número de factura sigue el formato `establecimiento-punto-01-correlativo` y avanza dentro del rango autorizado.
  - El total también se escribe en letras (*… LEMPIRAS*).
  - Una factura se puede anular, pero no se borra.
- **Pagos con tarjeta:** son **simulados**. No hay conexión con una pasarela real; solo se valida el número y la fecha de vencimiento.
- **Archivos subidos** (fotos de perfil, logo, insumos, diseños, comprobantes y evidencias): pasan 4 controles antes de guardarse:
  1. extensión permitida;
  2. tipo MIME real, leído del contenido del archivo;
  3. máximo 4 MB;
  4. nombre único.

  Se guardan en `storage/app/public`.

---

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | Laravel 13 y PHP 8.4. Laravel Sanctum para que las pantallas consulten la API con la sesión del navegador. |
| Base de datos | TiDB Cloud, compatible con MySQL, con conexión cifrada por SSL. |
| Vistas | Blade, Bootstrap 5.3 y Bootstrap Icons (por CDN), con CSS propio en `public/css`. |
| Interactividad | JavaScript sin frameworks (`public/js`), que usa `fetch` contra `/api/...` y envía el token CSRF. |
| Creador 3D | three.js 0.165, cargado como módulo desde jsDelivr. |
| Pruebas | PHPUnit 12, con SQLite en memoria. |

---

---

## Instalación local

### Requisitos

- **PHP 8.4 o superior**, con las extensiones `pdo_mysql`, `mbstring`, `fileinfo` y `openssl`. Para las pruebas también se necesita `pdo_sqlite`. En Windows, [Laravel Herd](https://herd.laravel.com) ya incluye PHP y Composer.
- **Composer 2**.
- Acceso a la base de datos de TiDB Cloud. El equipo comparte las credenciales en privado.
- El certificado **ISRG Root X1** (`isrgrootx1.pem`) para la conexión SSL con TiDB.

> `composer.lock` usa paquetes de Symfony 8, que exigen PHP 8.4.1 o superior. Con PHP 8.3, `composer install` falla.

### Pasos

```bash
git clone https://github.com/mg729/proyecto---sistema-de-floristeria-zafiro.git
```

```bash
cd proyecto---sistema-de-floristeria-zafiro/zafiro-app
```

```bash
git checkout develop
```

```bash
composer install
```

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

Abre el archivo `.env` y completa la conexión a la base de datos:

| Variable | Valor |
|---|---|
| `DB_HOST` / `DB_PORT` | Ya vienen en `.env.example` (TiDB Cloud, puerto `4000`). |
| `DB_DATABASE` | La base de datos que te asignó el equipo. En `.env.example` aparece `zafiro_iN`. |
| `DB_USERNAME` / `DB_PASSWORD` | Las credenciales de TiDB. **Nunca las subas a git.** |
| `MYSQL_ATTR_SSL_CA` | Ruta del certificado `isrgrootx1.pem` en tu computadora (en Windows, por ejemplo, `C:/certs/isrgrootx1.pem`). |

Crea el enlace para las imágenes subidas:

```bash
php artisan storage:link
```

Copia las fotos del catálogo. El seeder las copia solo cuando llena la base; si tu base ya tiene datos, cópialas a mano. En PowerShell:

```powershell
Copy-Item database\seeders\imagenes\arreglos\* public\arreglos\
```

En Linux o macOS:

```bash
cp database/seeders/imagenes/arreglos/* public/arreglos/
```

Levanta el servidor y abre http://localhost:8000:

```bash
php artisan serve
```

Las pantallas usan Bootstrap por CDN y los archivos de `public/css` y `public/js`, así que para trabajar no hace falta compilar con Vite (`npm`).

---

## Base de datos

![Modelo relacional](docs/base-de-datos/Modelo_Relacional_Floristeria.png)

- La descripción de cada tabla y columna está en el diccionario de datos: [`docs/base-de-datos/Diccionario_de_Datos_Floristeria.pdf`](docs/base-de-datos/Diccionario_de_Datos_Floristeria.pdf).
- Las **59 migraciones** crean 64 tablas: las del negocio y las propias de Laravel (sesiones, caché, colas y tokens de Sanctum).
- `DatabaseSeeder` llena la base por **olas**. Cada ola usa solo datos de las anteriores:

| Ola | Qué carga |
|---|---|
| 1 | Roles, departamentos y municipios, empresa, sucursales, usuarios, datos fiscales (puntos de emisión, CAI), proveedores, ocasiones, formatos, tamaños, unidades, categorías, estados de pedido, modelos 3D, plantillas de tarjeta, cupones, zonas, tarifas, turnos y métodos de pago. |
| 2 | Insumos, inventario por sucursal, lotes iniciales, compras y direcciones. |
| 3 | Arreglos (con fotos), variantes, recetas, promociones, diseños personalizados, fechas especiales y mermas. |
| 4 | Carritos y pedidos de prueba. |
| 5 | Historial de estados, movimientos de inventario (kardex) y facturas. |

Para llenar una base **nueva y vacía**:

```bash
php artisan migrate --seed
```

> **No ejecutes `migrate:fresh` ni `db:seed` contra una base que ya tiene datos o que comparte el equipo.** `migrate:fresh` borra todas las tablas, y `db:seed` duplica los registros.

---

## Cuentas de prueba

Estas cuentas existen solo si la base se llenó con `DatabaseSeeder`. Todas usan la contraseña de la constante `CLAVE` en [`database/seeders/UsuarioSeeder.php`](zafiro-app/database/seeders/UsuarioSeeder.php).

| Rol | Correo | Llega a |
|---|---|---|
| Administrador | `admin@zafiro.hn` | `/panel` |
| Florista | `florista@zafiro.hn` | `/taller/tablero` |
| Repartidor | `repartidor@zafiro.hn` | `/repartidor` |
| Cliente | `cliente@zafiro.hn` | `/` |
| Cliente inactivo | `inactivo@zafiro.hn` | No puede entrar (sirve para probar el bloqueo). |

> En producción, cambia estas contraseñas o desactiva estas cuentas.

---

## Comandos útiles

Ejecutar las pruebas (usan SQLite en memoria):

```bash
php artisan test
```

Ver todas las rutas de la aplicación:

```bash
php artisan route:list
```

Limpiar la caché de configuración, rutas y vistas:

```bash
php artisan optimize:clear
```

Abrir una consola para consultar la base de datos:

```bash
php artisan tinker
```



## Links

| Recurso | Enlace |
|---|---|
| Repositorio en GitHub | [github.com/mg729/Proyecto---Sistema-de-Floristeria-Zafiro](https://github.com/mg729/Proyecto---Sistema-de-Floristeria-Zafiro) |
| Video en YouTube | [Ver el video de demostración](https://youtube.com/playlist?list=PLFsdMZH0tzmQ&si=mdsA9ePSrMbVTrrM) |
| Sitio web | [zafirofloristeria.site](https://www.zafirofloristeria.site/) |
