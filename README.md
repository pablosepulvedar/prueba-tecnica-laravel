# 🧩 Prueba Técnica - API de Usuarios y Transacciones

Este repositorio contiene la implementación de la prueba técnica solicitada, incluyendo gestión de usuarios, transacciones, autenticación y exportación CSV.

---

## 📦 Instrucciones de Instalación

### Requisitos
- PHP >= 8.1
- Composer
- MySQL
- Laravel 11
- Laragon (opcional)

---

### Pasos de instalación

1. **Clonar el repositorio**
    ```bash
    git clone https://github.com/psepulveda/prueba-tecnica-laravel.git
    cd prueba-tecnica-laravel
2. **Instalar dependencias**
    ```bash
    composer install
    npm install
3. **Configurar archivo .env**
    ```bash
    cp .env.example .env
    
Editar .env con tus credenciales de base de datos y configuración.

Ejemplo:

    APP_NAME=PruebaTecnicaLaravel
    APP_ENV=local
    APP_KEY=base64:GENERAR_AQUI
    APP_DEBUG=true
    APP_URL=http://localhost

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=prueba_tecnica
    DB_USERNAME=root
    DB_PASSWORD=

4. **Generar clave de aplicación**

    ```bash
    php artisan key:generate
5. **Ejecutar migraciones**
    ```bash
    php artisan migrate
6. **Ejecutar servidor**
    ```bash
    php artisan serve
Por defecto, estará disponible en:
http://localhost:8000

---
# 📚 Documentación de la API
La documentación de la API está generada automáticamente con **Laravel Scribe** y se encuentra disponible en:

🔗 [Documentación API](http://localhost:8000/docs)  

Desde ahí podrás:
- Ver todos los endpoints disponibles.
- Consultar parámetros y respuestas.
- Probar los endpoints con el botón **"Try it out"**.
- Descargar la colección Postman y el archivo OpenAPI.

### Archivos generados
- Blade docs: `resources/views/scribe/`
- Assets: `public/vendor/scribe/`
- Colección Postman: `storage/app/private/scribe/collection.json`
- OpenAPI spec: `storage/app/private/scribe/openapi.yaml`
---
# 🔑 Autenticación
La API utiliza Laravel Sanctum para proteger rutas sensibles.
1. Registrar un usuario

        POST /api/register
        {
            "name": "Juan Pérez",
            "email": "juan@example.com",
            "password": "12345678"
        }
2. Inicir sesión

        POST /api/login
        {
        "email": "juan@example.com",
        "password": "12345678"
        }
La respuesta devuelve un token que debe enviarse en las rutas protegidas:

    Authorization: Bearer TU_TOKEN_AQUI
---
# 🌐 Endpoints principales
| Método | Ruta                        | Descripción             | Protegida |
| ------ | --------------------------- | ----------------------- | --------- |
| POST   | /api/register               | Registrar usuario       | ❌         |
| POST   | /api/login                  | Iniciar sesión          | ❌         |
| GET    | /api/usuarios               | Listar usuarios         | ✅         |
| POST   | /api/usuarios               | Crear usuario           | ✅         |
| PUT    | /api/usuarios/{id}          | Actualizar usuario      | ✅         |
| DELETE | /api/usuarios/{id}          | Eliminar usuario        | ✅         |
| POST   | /api/transacciones          | Registrar transferencia | ✅         |
| GET    | /api/transacciones/resumen  | Totales y promedios     | ✅         |
| GET    | /api/transacciones/exportar | Exportar CSV            | ✅         |
---
# 🔍 Caso Práctico 2 de Análisis
**Escenario:**
Los usuarios reportan que el sistema permite hacer más de 5.000 USD en transferencias diarias.

## 1. Cómo identificar el origen del problema
- Revisar lógica en TransaccionController@store para validar límite diario.

- Crear pruebas unitarias/fucionales para validar la regla.

- Verificar concurrencia y condiciones de carrera.

- Revisar base de datos para constraints o triggers.

- Confirmar uso correcto de timestamps (created_at).

## 2. Posibles soluciones
**Solución 1** — Corregir lógica en backend
Validar correctamente el total diario antes de crear la transacción:
    
    $totalHoy = Transaccion::where('usuario_emisor_id', $emisor->id)
        ->whereDate('created_at', now()->toDateString())
        ->sum('monto');

    if (($totalHoy + $request->monto) > 5000) {
        return response()->json(['error' => 'Límite diario superado'], 400);
    }
**Solución 2** — Usar transacciones y bloqueo
Prevenir condiciones de carrera:

    DB::transaction(function () use ($emisor, $receptor, $request) {
        $totalHoy = Transaccion::where('usuario_emisor_id', $emisor->id)
            ->whereDate('created_at', now()->toDateString())
            ->lockForUpdate()
            ->sum('monto');

        if (($totalHoy + $request->monto) > 5000) {
            throw new \Exception("Límite diario superado");
        }

        // Crear transacción
    });

## 3. Estrategia de implementación recomendada
**Usar una combinación:**

- Validación en backend (respuesta rápida y mensajes personalizados).

- Uso de transacciones y bloqueo (lockForUpdate) para evitar condiciones de carrera.

- Constraint/trigger en base de datos como última capa de seguridad.

**Justificación:**
Esto asegura que:

- El límite se valida antes de ejecutar la transacción.

- Se mantiene la integridad de los datos en entornos concurrentes.

- Se añade una capa extra de seguridad directamente en la base de datos.

# 📊 Métricas de Desarrollo

Puedes ver las métricas del desarrollo del proyecto en mi dashboard de WakaTime:  
[Ver métricas](https://wakatime.com/@psepulveda/projects/arjuqbqiis?start=2025-09-28&end=2025-10-04)