# Sportsbet Parlay (`sportbetparley.com`) — WordPress Modular 100% Autogestionado

Portal deportivo editorial (**Fútbol, Béisbol, Tenis y Fórmula 1**), **Cabina en Vivo con 2 comentaristas especialistas por deporte**, **Resultados Oficiales por Liga actualizados a la fecha**, **Taquilla de Loterías con Billetera Única transaccional (Fase 1)** y base lista para **Casino Online (Fase 2)** — sin depender de servicios externos.

---

## Estructura del Proyecto

```text
sportsbet-parlay/
├── Dockerfile                                # Imagen WordPress 6.7 + PHP 8.2 + WP-CLI + tema/plugin
├── docker-entrypoint-sbp.sh                  # Auto-instalación y conexión a MySQL local
├── docker-compose.yml                        # Entorno local Docker (WordPress + MySQL 8.0)
├── docker-compose.prod.yml                   # Producción para DigitalOcean Droplet (WordPress + MySQL 8.0 local)
├── deploy-digitalocean.sh                    # Instalador automático 1 comando para DigitalOcean Ubuntu
├── .env.production.example                   # Plantilla de variables y claves MySQL para DigitalOcean
├── iniciar_wordpress.bat                     # Arranque rápido en Windows con base de datos local persistente
├── database/
│   ├── schema.sql                            # Esquema SQL MySQL 8.0 (wallets, transactions, lottery_tickets)
│   └── data/.ht.sqlite                       # Base de datos local persistente en desarrollo Windows
├── dist/
│   ├── sportsbet-parlay-theme.zip            # Tema listo para subir manualmente a cualquier WordPress
│   └── sportsbet-core-plugin.zip             # Plugin listo para subir manualmente a cualquier WordPress
└── wp-content/
    ├── themes/sportsbet-parlay/              # Tema Mobile-First (#C81D77 + #12151E + #0F9D58)
    └── plugins/sportsbet-core/               # Plugin modular (tablas SQL, billetera, lotería, cabina, casino stub)
```

---

## 1. Uso en tu PC (100% local con base de datos persistente)

Haz doble clic en **`iniciar_wordpress.bat`**.
- **URL local:** `http://127.0.0.1:8085/`
- **Panel Admin (`wp-admin`):** `http://127.0.0.1:8085/wp-admin/` (`admin` / `password`)
- **Base de datos local persistente:** se guarda automáticamente en `database/data/.ht.sqlite` (tus noticias, tickets, usuarios y saldos se mantienen al reiniciar).

---

## 2. Despliegue en DigitalOcean Droplet (con MySQL 8.0 local en el mismo servidor)

Conéctate por SSH a tu Droplet Ubuntu en DigitalOcean y ejecuta:

```bash
git clone https://github.com/villacaro/sportsbetparlay.git
cd sportsbetparlay
chmod +x deploy-digitalocean.sh
./deploy-digitalocean.sh
```

El script instala Docker si hace falta, crea `.env` con contraseñas aleatorias seguras, levanta **MySQL 8.0** local dentro del Droplet aplicando `database/schema.sql`, construye **WordPress 6.7 (PHP 8.2)**, activa automáticamente el tema `sportsbet-parlay` y el plugin `sportsbet-core`, y deja la web lista en el puerto `80`.

*(Para activar HTTPS gratis con tu dominio `sportbetparley.com`, apunta el registro DNS `A` a la IP de tu Droplet y configura Nginx + Certbot o Cloudflare SSL frente al puerto `80`.)*
