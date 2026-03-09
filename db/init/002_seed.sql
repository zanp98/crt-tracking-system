INSERT INTO accounts (account_id, account_name, is_active) VALUES
    ('acc-100', 'Acme Corp', TRUE),
    ('acc-200', 'Dormant Corp', FALSE),
    ('acc-300', 'Beta Ltd', TRUE)
ON CONFLICT (account_id) DO NOTHING;
