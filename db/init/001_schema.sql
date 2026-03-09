CREATE TABLE IF NOT EXISTS accounts (
    account_id VARCHAR(128) PRIMARY KEY,
    account_name VARCHAR(255) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS tracking_events (
    id BIGSERIAL PRIMARY KEY,
    account_id VARCHAR(128) NOT NULL REFERENCES accounts(account_id),
    data TEXT NOT NULL,
    received_at TIMESTAMPTZ NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_tracking_events_received_at ON tracking_events (received_at);
CREATE INDEX IF NOT EXISTS idx_tracking_events_account_id ON tracking_events (account_id);
