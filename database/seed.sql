INSERT IGNORE INTO absence_types (name, color, day_kind, paid, requires_proof, requires_approval, annual_limit_days, legal_basis, hidden_from_peers, sort_order, requires_kinship, max_days_per_request, open_ended, counts_as_vacation) VALUES
('Vacaciones', '#3ED181', 'natural', 1, 0, 1, 30.0, 'Art. 38 ET: 30 días naturales al año.', 0, 10, 0, NULL, 0, 1),
('Baja médica', '#982000', 'natural', 0, 0, 0, NULL, 'Incapacidad temporal. Solo se guardan tipo y fechas, nunca diagnóstico.', 1, 20, 0, NULL, 1, 0),
('Asuntos propios', '#FF8A5C', 'working', 1, 0, 1, 0.0, 'Según pacto o convenio. El límite anual lo fija un admin.', 0, 30, 0, NULL, 0, 0),
('Fuerza mayor familiar', '#C77DFF', 'working', 1, 1, 1, 4.0, 'Art. 37.9 ET: 4 días al año por causas familiares urgentes e imprevisibles.', 0, 40, 0, NULL, 0, 0),
('Duelo por familiar de primer grado o cónyuge', '#4F5D75', 'working', 1, 1, 1, NULL, 'Art. 37.3.b ET: 10 días laborables. Debe iniciarse en las 4 semanas siguientes al fallecimiento.', 1, 50, 1, NULL, 0, 0),
('Duelo por otro familiar', '#6C757D', 'working', 1, 1, 1, NULL, 'Art. 37.3.b ET: 3 días laborables (5 con desplazamiento). Debe iniciarse en las 4 semanas siguientes al fallecimiento.', 1, 60, 1, NULL, 0, 0),
('Matrimonio o pareja de hecho', '#F7B801', 'natural', 1, 1, 1, 15.0, 'Art. 37.1 ET: 15 días naturales.', 0, 70, 0, 15.0, 0, 0),
('Hospitalización o accidente grave de familiar', '#8E3B46', 'working', 1, 1, 1, NULL, 'Art. 37.3.b bis ET: 5 días laborables.', 1, 80, 0, 5.0, 0, 0),
('Mudanza', '#2A9D8F', 'working', 1, 1, 1, 1.0, 'Art. 37.4 ET: 1 día por traslado de domicilio habitual.', 0, 90, 0, NULL, 0, 0),
('Deber inexcusable de carácter público', '#457B9D', 'working', 1, 1, 1, NULL, 'Art. 37.3.d ET: el tiempo indispensable.', 0, 100, 0, NULL, 0, 0),
('Examen', '#1D3557', 'working', 1, 1, 1, NULL, 'Art. 23 ET: el tiempo necesario para concurrir a exámenes.', 0, 110, 0, NULL, 0, 0),
('Otro', '#9A9A9A', 'working', 0, 0, 1, NULL, NULL, 0, 120, 0, NULL, 0, 0);

INSERT IGNORE INTO holidays (holiday_date, name, scope) VALUES
('2027-01-01', 'Año Nuevo', 'national'),
('2027-01-06', 'Epifanía del Señor', 'national'),
('2027-03-26', 'Viernes Santo', 'national'),
('2027-05-01', 'Fiesta del Trabajo', 'national'),
('2027-10-12', 'Fiesta Nacional de España', 'national'),
('2027-11-01', 'Todos los Santos', 'national'),
('2027-12-06', 'Día de la Constitución', 'national'),
('2027-12-08', 'Inmaculada Concepción', 'national'),
('2027-12-25', 'Natividad del Señor', 'national'),
('2027-03-01', 'Día de Andalucía (traslado del 28 de febrero)', 'andalucia'),
('2027-03-25', 'Jueves Santo', 'andalucia'),
('2027-08-16', 'Lunes siguiente a la Asunción de la Virgen', 'andalucia'),
('2027-07-26', 'Fiesta local de Roquetas de Mar', 'local'),
('2027-10-07', 'Fiesta local de Roquetas de Mar', 'local');

INSERT IGNORE INTO holidays (holiday_date, name, scope) VALUES
('2026-01-01', 'Año Nuevo', 'national'),
('2026-01-06', 'Epifanía del Señor', 'national'),
('2026-04-03', 'Viernes Santo', 'national'),
('2026-05-01', 'Fiesta del Trabajo', 'national'),
('2026-10-12', 'Fiesta Nacional de España', 'national'),
('2026-12-08', 'Inmaculada Concepción', 'national'),
('2026-12-25', 'Natividad del Señor', 'national'),
('2026-02-28', 'Día de Andalucía', 'andalucia'),
('2026-04-02', 'Jueves Santo', 'andalucia'),
('2026-08-15', 'Asunción de la Virgen', 'andalucia'),
('2026-11-02', 'Todos los Santos (traslado del 1 de noviembre)', 'andalucia'),
('2026-12-07', 'Día de la Constitución (traslado del 6 de diciembre)', 'andalucia'),
('2026-07-27', 'Fiesta local de Roquetas de Mar', 'local'),
('2026-10-07', 'Fiesta local de Roquetas de Mar', 'local');

INSERT IGNORE INTO services (name, active, sort_order) VALUES
('Gestión interna', 1, 10),
('Redes sociales', 1, 20),
('SEO', 1, 30),
('Ads / SEM', 1, 40),
('Diseño web', 1, 50),
('Contenidos', 1, 60),
('Branding', 1, 70),
('Email marketing', 1, 80),
('Consultoría', 1, 90),
('Otros', 1, 100);

INSERT IGNORE INTO projects (name, client_name, internal, color, sort_order, created_at) VALUES
('La Cochera', 'La Cochera Studio', 1, '#FF3D00', 10, NOW()),
('Mibo Almería', 'Mibo Almería', 0, '#2A9D8F', 20, NOW()),
('Wow Printer', 'Wow Printer', 0, '#457B9D', 30, NOW()),
('Footy', 'Footy', 0, '#3ED181', 40, NOW()),
('Grupo Tracatá', 'Grupo Tracatá', 0, '#F7B801', 50, NOW()),
('Búcaros', 'Búcaros', 0, '#C77DFF', 60, NOW()),
('Galo Sport', 'Galo Sport', 0, '#1D3557', 70, NOW()),
('Athletes Fitness Zone', 'Athletes Fitness Zone', 0, '#8E3B46', 80, NOW()),
('Copi Sur', 'Copi Sur', 0, '#6C757D', 90, NOW()),
('Amparo Montoya Abogados', 'Amparo Montoya Abogados', 0, '#4F5D75', 100, NOW()),
('Chanío Perfumes', 'Chanío Perfumes', 0, '#FF8A5C', 110, NOW());
