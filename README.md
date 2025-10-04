# Proyecto Laravel - Prueba Técnica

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
    git clone https://github.com/TU_USUARIO/TU_REPOSITORIO.git
    cd TU_REPOSITORIO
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

7. **Documentación API**
Generada con Laravel Scribe en:
http://localhost:8000/docs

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