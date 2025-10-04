<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function puede_crear_un_usuario()
    {
        $usuario = Usuario::factory()->create();

        $this->assertDatabaseHas('usuarios', [
            'id' => $usuario->id,
            'email' => $usuario->email,
        ]);
    }

    /** @test */
    public function puede_listar_usuarios()
    {
        Usuario::factory()->count(3)->create();

        $usuarios = Usuario::all();

        $this->assertCount(3, $usuarios);
    }

    /** @test */
    public function no_permite_saldo_negativo()
    {
        $this->expectException(\Exception::class);

        Usuario::create([
            'nombre' => 'Test Negativo',
            'email' => 'negativo@example.com',
            'saldo' => -10,
        ]);
    }
}
