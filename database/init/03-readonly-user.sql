-- Uživatel jen pro čtení (např. pro napojení nástrojů na databázi)
CREATE USER IF NOT EXISTS 'readonly'@'%' IDENTIFIED BY 'readonly';
GRANT SELECT ON mcrai.* TO 'readonly'@'%';
FLUSH PRIVILEGES;
