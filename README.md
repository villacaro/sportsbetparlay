# Sportsbet Parlay (`sportbetparley.com`) — WordPress Modular

Implementación completa de **Fase 1A** (Portal deportivo y Partidos en Vivo), **Fase 1B** (Billetera Única transaccional y Loterías) y **base lista para Fase 2** (Casino Online).

## Estructura del Proyecto

```text
sportsbet-parlay/
├── docker-compose.yml                        # Entorno local WordPress 6.7 + PHP 8.2 + MySQL 8.0 + WP-CLI
├── estructura-wordpress-sportsbetparlay.md   # Especificación técnica base
└── wp-content/
    ├── themes/sportsbet-parlay/              # Tema Mobile-First (#C81D77 + #12151E + #0F9D58)
    └── plugins/sportsbet-core/               # Plugin modular (tablas SQL, billetera, lotería, REST API, casino stub)
```

## Credenciales Locales (WordPress)

- **Sitio Web:** `http://localhost:8085`
- **Panel Admin (`wp-admin`):** `http://localhost:8085/wp-admin`
- **Usuario Admin:** `admin`
- **Contraseña:** `Sportsbet2026!`
- **Saldo inicial de pruebas (Billetera):** `$250.00 USD`

## Rutas Principales

- `/` — Portada híbrida (Hero editorial, Ticker en vivo, Tablas de posiciones, Próximos sorteos, Noticias por deporte, Teaser Casino)
- `/noticias/` — Archivo de noticias (`/noticias/futbol/`, `/noticias/beisbol/`, `/noticias/tenis/`, `/noticias/formula-1/`)
- `/en-vivo/` — Centro de marcadores en tiempo real y tablas de posiciones
- `/loterias/` — Taquilla interactiva de jugadas con carrito, cuenta regresiva y emisión atómica de tickets
- `/mi-cuenta/` — Billetera única, historial de tickets, libro contable y solicitudes de recarga/retiro
- `/casino/` — Pantalla "Próximamente" con lista de espera (Fase 1) y lobby preparado para Fase 2 (`SBP_ENABLE_CASINO_MODULE`)
- `/juego-responsable/` y `/contacto/` — Cumplimiento +18 y soporte
