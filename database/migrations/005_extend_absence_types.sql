ALTER TABLE absence_types
    ADD COLUMN requires_kinship TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN max_days_per_request DECIMAL(5,1) NULL,
    ADD COLUMN open_ended TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN counts_as_vacation TINYINT(1) NOT NULL DEFAULT 0;

UPDATE absence_types SET requires_kinship = 1 WHERE name LIKE 'Duelo%';
UPDATE absence_types SET open_ended = 1 WHERE name = 'Baja médica';
UPDATE absence_types SET counts_as_vacation = 1 WHERE name = 'Vacaciones';
UPDATE absence_types SET max_days_per_request = 15 WHERE name = 'Matrimonio o pareja de hecho';
UPDATE absence_types SET max_days_per_request = 5 WHERE name = 'Hospitalización o accidente grave de familiar';
