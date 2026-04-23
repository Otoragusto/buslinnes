-- ================================================
-- RESTORE - BUSLINNES
-- En orden directo al insert para respetar FKs
-- ================================================

-- 0. Usuarios (base para restaurar relaciones)
SELECT fun_restore_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' LIMIT 1)
);
SELECT fun_restore_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' LIMIT 1)
);
SELECT fun_restore_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor1.buslinnes@example.com' LIMIT 1)
);
SELECT fun_restore_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor2.buslinnes@example.com' LIMIT 1)
);

-- 1. Usuarios-Roles
SELECT fun_restore_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'admin' LIMIT 1)
);
SELECT fun_restore_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' LIMIT 1)
);
SELECT fun_restore_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' LIMIT 1)
);
SELECT fun_restore_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor1.buslinnes@example.com' LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' LIMIT 1)
);
SELECT fun_restore_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor2.buslinnes@example.com' LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' LIMIT 1)
);

-- 1. Usuarios
-- (movido al bloque 0)

-- 2. Rutas
SELECT fun_restore_rutas(600);
SELECT fun_restore_rutas(601);

-- 3. Conductores
SELECT fun_restore_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor1.buslinnes@example.com' LIMIT 1)
);
SELECT fun_restore_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor2.buslinnes@example.com' LIMIT 1)
);

-- 4. Pasajeros
SELECT fun_restore_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario1.buslinnes@example.com' LIMIT 1)
);
SELECT fun_restore_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario2.buslinnes@example.com' LIMIT 1)
);

-- 5. Buses
SELECT fun_restore_buses('ABC123');
SELECT fun_restore_buses('DEF456');

-- 5.1 Seguro bus (si existe)
SELECT fun_restore_seguro_bus(
    (SELECT id_control FROM tab_seguro_bus WHERE id_bus = 'ABC123' ORDER BY id_control DESC LIMIT 1)
);
SELECT fun_restore_seguro_bus(
    (SELECT id_control FROM tab_seguro_bus WHERE id_bus = 'DEF456' ORDER BY id_control DESC LIMIT 1)
);

-- 5.2 Dispositivos GPS (si existen)
SELECT fun_restore_dispositivos_gps(
    (SELECT id_dispositivo FROM tab_dispositivos_gps WHERE id_bus = 'ABC123' ORDER BY id_dispositivo DESC LIMIT 1)
);
SELECT fun_restore_dispositivos_gps(
    (SELECT id_dispositivo FROM tab_dispositivos_gps WHERE id_bus = 'DEF456' ORDER BY id_dispositivo DESC LIMIT 1)
);

-- 5.3 Registros GPS buses (si existen)
SELECT fun_restore_gps_buses(
    (SELECT id_gps_registro FROM tab_gps_buses WHERE id_bus = 'ABC123' ORDER BY id_gps_registro DESC LIMIT 1)
);
SELECT fun_restore_gps_buses(
    (SELECT id_gps_registro FROM tab_gps_buses WHERE id_bus = 'DEF456' ORDER BY id_gps_registro DESC LIMIT 1)
);

-- 6. Propietarios
SELECT fun_restore_propietarios(1000000210);
SELECT fun_restore_propietarios(1000000211);

-- 7. Parque automotor
SELECT fun_restore_parque_automotor(700);
SELECT fun_restore_parque_automotor(701);

-- 8. Mantenimiento
SELECT fun_restore_mantenimiento(800);
SELECT fun_restore_mantenimiento(801);

-- 9. Incidentes
SELECT fun_restore_incidentes(1200);
SELECT fun_restore_incidentes(1201);

-- 10. Cambio de bus
SELECT fun_restore_cambio_bus(1300);
SELECT fun_restore_cambio_bus(1301);

-- 11. Notificaciones
SELECT fun_restore_notificaciones(1400);
SELECT fun_restore_notificaciones(1401);

-- 12. Ruta-Bus
SELECT fun_restore_ruta_bus(1100);
SELECT fun_restore_ruta_bus(1101);

-- 13. Rutas favoritas
-- No aplica restore: tab_rutas_favoritas no maneja borrado lógico.

-- 14. Usuarios-Roles
-- (movido al bloque 1)

-- 15. Roles (opcional)
-- No se ejecuta por defecto para no alterar catalogos base del sistema.
-- SELECT fun_restore_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'admin' LIMIT 1));
-- SELECT fun_restore_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' LIMIT 1));
-- SELECT fun_restore_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' LIMIT 1));
