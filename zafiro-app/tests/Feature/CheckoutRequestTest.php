<?php

namespace Tests\Feature;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\PagarPedidoRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckoutRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->boolean('requiere_comprobante')->default(false);
        });
    }

    public function test_checkout_does_not_validate_payment_details(): void
    {
        $request = CheckoutRequest::create('/api/checkout', 'POST');
        $rules = $request->rules();

        $this->assertArrayNotHasKey('metodo_pago_id', $rules);
        $this->assertArrayNotHasKey('tarjeta_numero', $rules);
        $this->assertArrayNotHasKey('comprobante', $rules);
    }

    public function test_payment_request_validates_details_for_each_payment_method(): void
    {
        DB::table('metodos_pago')->insert([
            ['id' => 1, 'slug' => 'tarjeta', 'requiere_comprobante' => false],
            ['id' => 2, 'slug' => 'transferencia', 'requiere_comprobante' => true],
        ]);

        $tarjeta = PagarPedidoRequest::create('/', 'POST', ['metodo_pago_id' => 1])->rules();
        $this->assertContains('required', $tarjeta['tarjeta_numero']);
        $this->assertContains('required', $tarjeta['tarjeta_vence']);
        $this->assertSame(['nullable'], $tarjeta['comprobante']);

        $transferencia = PagarPedidoRequest::create('/', 'POST', ['metodo_pago_id' => 2])->rules();
        $this->assertSame(['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'], $transferencia['comprobante']);
    }
}