-- ============================================================================
-- Sportsbet Parlay (sportbetparley.com) — Esquema PostgreSQL 16+
-- Base de datos financiera / analítica (Billetera Única, Ledger y Tickets)
-- Nota: WordPress Core requiere MySQL 8.0/MariaDB; este esquema PostgreSQL
-- permite operar el motor financiero/analítico o microservicios en PostgreSQL.
-- ============================================================================

CREATE TABLE IF NOT EXISTS sbp_wallets (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT NOT NULL UNIQUE,
  currency VARCHAR(10) NOT NULL DEFAULT 'USD',
  balance_available NUMERIC(14, 2) NOT NULL DEFAULT 0.00 CHECK (balance_available >= 0),
  balance_locked NUMERIC(14, 2) NOT NULL DEFAULT 0.00 CHECK (balance_locked >= 0),
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS sbp_transactions (
  id BIGSERIAL PRIMARY KEY,
  user_id BIGINT NOT NULL,
  type VARCHAR(30) NOT NULL CHECK (type IN ('deposit', 'withdrawal', 'lottery_bet', 'lottery_win', 'casino_bet', 'casino_win', 'adjustment')),
  amount NUMERIC(14, 2) NOT NULL,
  balance_after NUMERIC(14, 2) NOT NULL DEFAULT 0.00,
  reference_id VARCHAR(120) DEFAULT '',
  notes TEXT,
  status VARCHAR(20) NOT NULL DEFAULT 'completed' CHECK (status IN ('pending', 'completed', 'rejected')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_sbp_transactions_user_created ON sbp_transactions (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_sbp_transactions_status_type ON sbp_transactions (status, type);

CREATE TABLE IF NOT EXISTS sbp_lottery_tickets (
  id BIGSERIAL PRIMARY KEY,
  ticket_code VARCHAR(40) NOT NULL UNIQUE,
  user_id BIGINT NOT NULL,
  draw_id BIGINT NOT NULL,
  bet_type VARCHAR(40) NOT NULL DEFAULT 'triple_exacto',
  selection VARCHAR(120) NOT NULL,
  stake NUMERIC(12, 2) NOT NULL CHECK (stake > 0),
  potential_payout NUMERIC(12, 2) NOT NULL CHECK (potential_payout >= 0),
  status VARCHAR(20) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'won', 'lost', 'cancelled')),
  created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_sbp_tickets_draw_status ON sbp_lottery_tickets (draw_id, status);
CREATE INDEX IF NOT EXISTS idx_sbp_tickets_user_created ON sbp_lottery_tickets (user_id, created_at DESC);
