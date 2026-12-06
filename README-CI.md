# Laboratorio CI Laravel — IS803

Laboratorio independiente inspirado en un restaurante; no modifica ni se conecta al backend Java del proyecto de aula. Requiere PHP 8.4, Composer y las extensiones mbstring, xml y pdo_sqlite. PHP 8.4 es necesario por dependencias fijadas en composer.lock.

## Ejecución local

```powershell
composer install --no-interaction --prefer-dist
Copy-Item .env.example .env
php artisan key:generate
php artisan test
php artisan serve
```

GET http://127.0.0.1:8000/api/health responde JSON con status ok. La prueba de integración está en tests/Feature/HealthTest.php.

## Integración continua

.github/workflows/ci.yml se ejecuta en push y pull_request, instala dependencias, configura el entorno, valida sintaxis y ejecuta php artisan test. El .env generado y vendor están excluidos de Git. No subir claves ni credenciales.

Evidencia: ejecución #2 falló por una expectativa alterada; el commit siguiente corrigió la expectativa y la ejecución #3 pasó. La ejecución #1 encontró previamente que faltaba tests/Unit; se añadió .gitkeep. Los resultados son consultables en Actions. Las pruebas aquí documentadas fueron verificadas en GitHub Actions; la ejecución local depende de los prerrequisitos instalados.
