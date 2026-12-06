<?php

namespace Tests\Feature;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Cupon;
use App\Services\CarritoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CarritoCuponTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('estados_pedido', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
        });
        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo');
            $table->string('descripcion')->nullable();
            $table->string('tipo_descuento');
            $table->decimal('valor', 10, 2);
            $table->decimal('monto_minimo', 10, 2)->default(0);
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->unsignedInteger('usos_maximos')->nullable();
            $table->unsignedSmallInteger('usos_por_cliente')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        Schema::create('carritos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('tienda_id');
            $table->unsignedBigInteger('cupon_id')->nullable();
            $table->dateTime('expira_en');
            $table->timestamps();
        });
        Schema::create('carrito_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('carrito_id');
            $table->unsignedBigInteger('variante_arreglo_id')->nullable();
            $table->unsignedBigInteger('diseno_personalizado_id')->nullable();
            $table->unsignedInteger('cantidad')->default(1);
            $table->timestamps();
        });
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cliente_id');
            $table->unsignedBigInteger('estado_pedido_id');
            $table->unsignedBigInteger('cupon_id')->nullable();
        });
    }

    public function test_summary_exposes_an_invalid_coupon_so_it_can_be_removed_from_cart(): void
    {
        $clienteId = DB::table('clientes')->insertGetId([]);
        $estadoId = DB::table('estados_pedido')->insertGetId(['slug' => 'pendiente']);
        $cupon = Cupon::create([
            'codigo' => 'AGOTADO',
            'descripcion' => 'Descuento de prueba',
            'tipo_descuento' => 'porcentaje',
            'valor' => 10,
            'fecha_inicio' => now()->subDay(),
            'fecha_fin' => now()->addDay(),
            'usos_por_cliente' => 1,
            'activo' => true,
        ]);
        DB::table('pedidos')->insert([
            'cliente_id' => $clienteId,
            'estado_pedido_id' => $estadoId,
            'cupon_id' => $cupon->id,
        ]);
        $carrito = Carrito::create([
            'cliente_id' => $clienteId,
            'tienda_id' => 1,
            'cupon_id' => $cupon->id,
            'expira_en' => now()->addHour(),
        ]);
        CarritoItem::create([
            'carrito_id' => $carrito->id,
            'cantidad' => 1,
        ]);

        $resumen = app(CarritoService::class)->resumen($carrito->fresh('items'));

        $this->assertNull($resumen['cupon']);
        $this->assertSame('Ya usaste este cupón el máximo de veces.', $resumen['cupon_mensaje']);
        $this->assertSame([
            'id' => $cupon->id,
            'codigo' => 'AGOTADO',
            'descripcion' => 'Descuento de prueba',
        ], $resumen['cupon_invalido']);

        app(CarritoService::class)->quitarCupon($carrito);
        $resumenSinCupon = app(CarritoService::class)->resumen($carrito->fresh('items'));

        $this->assertNull($resumenSinCupon['cupon']);
        $this->assertNull($resumenSinCupon['cupon_invalido']);
        $this->assertNull($resumenSinCupon['cupon_mensaje']);
    }
}