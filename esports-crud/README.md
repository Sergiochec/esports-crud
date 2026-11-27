# Esports Arena Manager (CRUD PHP + MySQL + Bootstrap 5)

Aplicación web responsiva para la gestión integral de torneos de eSports y el seguimiento de sus partidas programadas, desarrollada mediante ingeniería de prompts con IA generativa.

## Características Principales
- **CRUD Completo:** Creación, lectura, actualización y eliminación con confirmación modal de torneos (10 atributos).
- **Base de Datos Relacional:** Entidad fuerte (`torneos`, 100 registros) y entidad débil (`partidas`, 50 registros) unidas mediante relación identificadora y consulta `INNER JOIN` en interfaz.
- **Búsqueda, Filtros y Paginación:** Filtrado multicriterio por videojuego, estado y búsqueda por texto.
- **Personalización Persistente:** Selector de tema (Claro / Oscuro) y soporte bilingüe dinámico (Español / Inglés) mediante `localStorage`.
- **Seguridad:** Consultas preparadas con PDO (anti-SQL Injection), sanitización con `htmlspecialchars()` (anti-XSS), tokens CSRF en peticiones POST, validación cliente/servidor y aislamiento de credenciales (`config/db.php` fuera de `public/`).

## Estructura del Proyecto
```text
esports-crud/
├── config/
│   └── db.php          # Credenciales y conexión PDO (fuera de directorio público)
├── public/
│   ├── index.php       # Interfaz principal, listados, filtros, paginación y JOIN
│   ├── guardar.php     # Procesamiento seguro de INSERT y UPDATE
│   ├── eliminar.php    # Procesamiento seguro de DELETE
│   └── app.js          # Lógica de temas, traducción ES/EN y validación cliente
├── database.sql        # Script de creación de BD, tablas y carga inicial (100 + 50)
└── README.md           # Documentación del proyecto