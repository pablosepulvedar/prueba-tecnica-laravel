<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransaccionTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaccion_no_supera_saldo_y_limite()
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $emisor = Usuario::factory()->create(['saldo' => 1000]);
        $receptor = Usuario::factory()->create(['saldo' => 500]);

        $response = $this->postJson('/api/transaccion', [
            'usuario_emisor_id' => $emisor->id,
            'usuario_receptor_id' => $receptor->id,
            'monto' => 1500
        ]);

        $response->assertStatus(400);
    }

    public function test_transaccion_supera_saldo()
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $emisor = Usuario::factory()->create(['saldo' => 1000]);
        $receptor = Usuario::factory()->create(['saldo' => 500]);

        $response = $this->postJson('/api/transaccion', [
            'usuario_emisor_id' => $emisor->id,
            'usuario_receptor_id' => $receptor->id,
            'monto' => 50
        ]);

        $response->assertStatus(200);
    }
}
