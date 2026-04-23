-- ================================================
-- UPDATE - BUSLINNES
-- ================================================

-- Usuarios (firma real: id, tipo_doc, nombre, email, contrasena)
SELECT fun_update_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'CD',
    'Usuario Uno Actualizado',
    'usuario1.buslinnes@example.com',
    'ClaveNueva123'
);
SELECT fun_update_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'CD',
    'Usuario Dos Actualizado',
    'usuario2.buslinnes@example.com',
    'ClaveNueva456'
);

-- Roles
SELECT fun_update_roles(1, 'admin');
SELECT fun_update_roles(2, 'conductor');
SELECT fun_update_roles(3, 'pasajero');

-- Rutas
SELECT fun_update_rutas(600, 'Ruta Norte Modificada', '06:30', '22:30', 'Terminal A1', 'Terminal B1', 16, 2600);
SELECT fun_update_rutas(601, 'Ruta Sur Ampliada', '05:15', '21:45', 'Terminal C1', 'Terminal D1', 13, 2300);

-- Conductores (usar id_usuario)
SELECT fun_update_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'Carlos Actualizado',
    'Ramirez Torres',
    'M',
    'conductor1.buslinnes@example.com',
    '7654321',
    'C2',
    '2029-06-30',
    'A',
    '1991-05-10',
    'O+',
    TRUE
);
SELECT fun_update_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'Andres Actualizado',
    'Morales Perez',
    'M',
    'conductor2.buslinnes@example.com',
    '8765432',
    'C3',
    '2030-11-30',
    'A',
    '1986-09-21',
    'A+',
    TRUE
);

-- Pasajeros
SELECT fun_update_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'Usuario Uno Pasajero', 'usuario1.buslinnes@example.com'
);
SELECT fun_update_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    'Usuario Dos Pasajero', 'usuario2.buslinnes@example.com'
);

-- Buses (firma real: id_bus, id_usuario, anio_fab, capacidad, tipo, gps, estado)
SELECT fun_update_buses(
    'ABC123',
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    2024,
    50,
    'M',
    TRUE,
    'A'
);
SELECT fun_update_buses(
    'DEF456',
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    2023,
    42,
    'A',
    FALSE,
    'A'
);

-- Propietarios
SELECT fun_update_propietarios(1000000210, 'ABC123', 'Luis Fernando', 'Martinez Gomez', 3115556666, 'lf.martinez@example.com');
SELECT fun_update_propietarios(1000000211, 'DEF456', 'Diana Patricia', 'Suarez Vega', 3128889901, 'diana.suarez@example.com');

-- Parque automotor
SELECT fun_update_parque_automotor(700, 'ABC123', 'Av. Nueva 90 #12-34');
SELECT fun_update_parque_automotor(701, 'DEF456', 'Carrera 68 #30-50');

-- Mantenimiento
SELECT fun_update_mantenimiento(800, 'ABC123', 'Revision general completa', '2026-02-10 09:00:00'::timestamp, 180000);
SELECT fun_update_mantenimiento(801, 'DEF456', 'Cambio de llantas y frenos', '2026-02-12 11:00:00'::timestamp, 220000);

-- Incidentes
SELECT fun_update_incidentes(1200, 'pichazo actualizado', 'Pinchazo atendido en via principal', 'ABC123', 900101, 'O');
SELECT fun_update_incidentes(1201, 'falla electrica actualizada', 'Falla electrica reparada', 'DEF456', 900102, 'E');

-- Cambio de bus
-- Nota: fun_update_cambio_bus esta tipada con wid_bus INT, pero tab_cambio_bus.id_bus es VARCHAR(6).
-- Para mantener consistencia con el modelo actual (placas), se usa UPDATE directo.
UPDATE tab_cambio_bus
SET id_incidente = 1200,
    id_bus = 'DEF456',
    ubicacion_cambio = 'Estacion Norte Actualizada'
WHERE id_cambio_bus = 1300
  AND fec_delete IS NULL;

UPDATE tab_cambio_bus
SET id_incidente = 1201,
    id_bus = 'ABC123',
    ubicacion_cambio = 'Terminal Central Actualizada'
WHERE id_cambio_bus = 1301
  AND fec_delete IS NULL;

-- Notificaciones
-- Se usa un solo destino por notificación: usuario o rol.
SELECT fun_update_notificaciones(
    1400,
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    NULL,
    'Aviso de ruta actualizado',
    'La ruta 600 ya fue normalizada.'
);
SELECT fun_update_notificaciones(
    1401,
    NULL,
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1),
    'Recordatorio actualizado',
    'Su perfil fue actualizado exitosamente.'
);

-- Ruta-Bus
SELECT fun_update_ruta_bus(1100, 601, 'ABC123');
SELECT fun_update_ruta_bus(1101, 600, 'DEF456');

-- Rutas favoritas
SELECT fun_update_rutas_favoritas(
    1600,
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario1.buslinnes@example.com' LIMIT 1),
    601
);
SELECT fun_update_rutas_favoritas(
    1601,
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario2.buslinnes@example.com' LIMIT 1),
    600
);