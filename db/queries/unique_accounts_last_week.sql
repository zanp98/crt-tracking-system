SELECT COUNT(DISTINCT account_id) AS unique_accounts_last_week
FROM tracking_events
WHERE received_at >= NOW() - INTERVAL '7 days';
