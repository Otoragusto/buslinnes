-- ================================================
-- DATOS DE PRUEBA - BUSLINNES (AJUSTADO A FUNCIONES ACTUALES)
-- Este script asume que ya existen los roles admin/conductor/pasajero.
-- ================================================

-- Usuarios base (firma real: fun_insert_usuario(id, nombre, email, contrasena, tipo_doc))
SELECT public.fun_insert_usuario(900001, 'Usuario Uno', 'usuario1.buslinnes@example.com', 'ClaveSegura123', 'CD');
SELECT public.fun_insert_usuario(900002, 'Usuario Dos', 'usuario2.buslinnes@example.com', 'ClaveSegura456', 'CD');
SELECT public.fun_insert_usuario(900101, 'Carlos Ramirez', 'conductor1.buslinnes@example.com', 'ClaveSegura789', 'CD');
SELECT public.fun_insert_usuario(900102, 'Andres Morales', 'conductor2.buslinnes@example.com', 'ClaveSegura012', 'CD');

-- Usuarios-Roles
-- El rol pasajero crea automaticamente el perfil en tab_pasajeros por trigger.
SELECT fun_insert_tab_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' AND fec_delete IS NULL LIMIT 1),
    'system'
);
SELECT fun_insert_tab_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' AND fec_delete IS NULL LIMIT 1),
    'system'
);
SELECT fun_insert_tab_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1),
    'system'
);
SELECT fun_insert_tab_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1),
    'system'
);
SELECT fun_insert_tab_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'admin' AND fec_delete IS NULL LIMIT 1),
    'system'
);

-- Rutas
SELECT fun_insert_rutas(600, 'Ruta Norte', '06:00:00', '22:00:00', 'Terminal Norte', 'Terminal Centro', 16, 2800);
SELECT fun_insert_rutas(601, 'Ruta Sur', '05:30:00', '21:30:00', 'Terminal Sur', 'Terminal Centro', 12, 2600);

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM tab_rutas WHERE id_ruta = 600 AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe la ruta 600; revise fun_insert_rutas antes de continuar.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM tab_rutas WHERE id_ruta = 601 AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe la ruta 601; revise fun_insert_rutas antes de continuar.';
    END IF;
END $$;

-- Conductores
-- Firma real: (id_usuario, nombre, apellido, genero, email, licencia, tipo_licencia,
--              fecha_venc_licencia, estado, fecha_nacimiento, tipo_sangre, perfil_completdo)
SELECT fun_insert_conductores(
    900101,
    'Carlos',
    'Ramirez',
    'M',
    'conductor1.buslinnes@example.com',
    '1234567',
    'C2',
    '2028-12-31',
    'A',
    '1992-05-10',
    'O+',
    TRUE
);
SELECT fun_insert_conductores(
    900102,
    'Andres',
    'Morales',
    'M',
    'conductor2.buslinnes@example.com',
    '2345678',
    'C3',
    '2029-11-30',
    'A',
    '1987-09-21',
    'A+',
    TRUE
);

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM tab_conductores WHERE id_usuario = 900101 AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe el conductor 900101; revise fun_insert_conductores antes de continuar.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM tab_conductores WHERE id_usuario = 900102 AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe el conductor 900102; revise fun_insert_conductores antes de continuar.';
    END IF;
END $$;

-- Pasajeros
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM tab_pasajeros
        WHERE id_usuario = (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
          AND fec_delete IS NULL
    ) THEN
        RAISE EXCEPTION 'No se creo el perfil de pasajero para usuario1.buslinnes@example.com.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM tab_pasajeros
        WHERE id_usuario = (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
          AND fec_delete IS NULL
    ) THEN
        RAISE EXCEPTION 'No se creo el perfil de pasajero para usuario2.buslinnes@example.com.';
    END IF;
END $$;

-- Buses (id_bus en el modelo es placa de 6 caracteres)
SELECT fun_insert_buses('ABC123', 900101, 2022, 40, 'U', TRUE, 'L');
SELECT fun_insert_buses('DEF456', 900102, 2023, 45, 'M', TRUE, 'A');

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = 'ABC123' AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe el bus ABC123; revise fun_insert_buses antes de continuar.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = 'DEF456' AND fec_delete IS NULL) THEN
        RAISE EXCEPTION 'No existe el bus DEF456; revise fun_insert_buses antes de continuar.';
    END IF;
END $$;

-- Propietarios
SELECT fun_insert_propietarios(1000000210, 'ABC123', 'Luis', 'Martinez', 3115556677, 'luis.martinez@example.com');
SELECT fun_insert_propietarios(1000000211, 'DEF456', 'Diana', 'Suarez', 3128889900, 'diana.suarez@example.com');

-- Parque automotor
SELECT fun_insert_parque_automotor(700, 'ABC123', 'Zona Industrial Calle 80 #12-34');
SELECT fun_insert_parque_automotor(701, 'DEF456', 'Parqueadero Central Carrera 15 #45-60');

-- Mantenimiento
SELECT fun_insert_mantenimiento(800, 'ABC123', 'Cambio de aceite y filtros principales', '2026-01-10 08:00:00', 350000);
SELECT fun_insert_mantenimiento(801, 'DEF456', 'Revision de frenos y suspension', '2026-01-12 10:30:00', 420000);

-- Incidentes
SELECT fun_insert_incidentes(1200, 'pichazo', 'Pinchazo en via principal', 'ABC123', 900101, 'O');
SELECT fun_insert_incidentes(1201, 'falla electrica', 'Falla electrica menor', 'DEF456', 900102, 'E');

-- Cambio de bus
-- Nota: la funcion fun_insert_cambio_bus actualmente tipa wid_bus como INT,
-- pero el modelo/tablas usan id_bus VARCHAR(6). Para mantener consistencia
-- con placas, se usa insercion directa en esta seccion.
INSERT INTO tab_cambio_bus (id_cambio_bus, id_incidente, id_bus, ubicacion_cambio)
VALUES (1300, 1200, 'DEF456', 'Estacion Norte');

INSERT INTO tab_cambio_bus (id_cambio_bus, id_incidente, id_bus, ubicacion_cambio)
VALUES (1301, 1201, 'ABC123', 'Terminal Central');

-- Notificaciones
-- Se usa un destino por notificacion: usuario o rol.
SELECT fun_insert_notificaciones(
    1400,
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    NULL,
    'Aviso de ruta',
    'La ruta 600 presenta desvio temporal.'
);
SELECT fun_insert_notificaciones(
    1401,
    NULL,
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1),
    'Recordatorio',
    'Actualice su informacion de perfil.'
);

-- Ruta-Bus
SELECT fun_insert_ruta_bus(1100, 600, 'ABC123');
SELECT fun_insert_ruta_bus(1101, 601, 'DEF456');

-- Rutas favoritas
SELECT fun_insert_rutas_favoritas(
    1600,
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    600
);
SELECT fun_insert_rutas_favoritas(
    1601,
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    601
);