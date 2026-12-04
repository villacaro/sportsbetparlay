# Especificación Técnica y Estructura WordPress — Sportsbet Parlay (`sportbetparley.com`)

Este documento define la arquitectura, el mapa del sitio, el modelo de datos y el plan por fases para construir el sitio de **Sportsbet Parlay (`sportbetparley.com`)** en WordPress de forma modular: comenzando con el portal de noticias deportivas, partidos en vivo y apuestas de lotería (**Fase 1**), y dejando preparada la base para integrar el casino online (**Fase 2**) sin rehacer el sistema.

---

## 1. Visión del Proyecto e Identidad Visual

- **Marca:** Sportsbet Parlay (`sportbetparley.com`)
- **Propósito:** Portal informativo deportivo (Fútbol, Béisbol, Tenis, Fórmula 1 y partidos en vivo) integrado con una plataforma de apuestas de lotería (Fase 1) y expansión futura a casino online (Fase 2).
- **Enfoque de diseño:** *Mobile-First* (priorizando la experiencia en teléfonos para leer noticias, seguir marcadores y jugar lotería rápidamente).
- **Paleta visual:**
  - **Primario (marca):** `#C81D77` (Magenta deportivo)
  - **Secundario (navegación y bloques oscuros):** `#12151E` (Grafito oscuro)
  - **Estado resultados / ganador:** `#0F9D58` (Verde marcador)
  - **Estado en vivo:** `#E53935` (Rojo EN VIVO)
  - **Superficies:** `#F7F8FA` (Fondo claro) y `#FFFFFF` (Tarjetas editoriales)

---

## 2. Mapa del Sitio (Sitemap)

| Ruta | Sección | Fase |
| :--- | :--- | :--- |
| `/` | Inicio | Fase 1 |
| `/noticias/` | Noticias Deportivas (`/noticias/futbol/`, `/beisbol/`, `/tenis/`, `/formula-1/`) | Fase 1 |
| `/en-vivo/` | Partidos en Vivo | Fase 1 |
| `/loterias/` | Loterías y Apuestas | Fase 1 |
| `/casino/` | Casino Online ("Próximamente" en Fase 1 / Lobby en Fase 2) | Fase 2 |
| `/mi-cuenta/` | Mi Cuenta y Billetera | Fase 1 |
| `/juego-responsable/` | Juego Responsable (+18) | Fase 1 |
| `/contacto/` | Contacto y Soporte | Fase 1 |

---

## 3. Arquitectura Modular

- **Tema (`wp-content/themes/sportsbet-parlay/`):** Presentación visual, `theme.json`, plantillas, template parts y assets Mobile-First.
- **Plugin (`wp-content/plugins/sportsbet-core/`):** Tablas SQL propias (`wp_sbp_wallets`, `wp_sbp_transactions`, `wp_sbp_lottery_tickets`), roles (`sbp_jugador`, `sbp_operador_loteria`), CPTs (`sbp_match`, `sbp_lottery_draw`, `sbp_casino_game`), taxonomías (`deporte`, `tipo_loteria`, `categoria_casino`), billetera transaccional, motor de loterías, panel en `wp-admin`, REST API (`/wp-json/sbp/v1/`) e interfaz de proveedores de casino para Fase 2.
