-- ================================================
-- SOFT DELETE - BUSLINNES
-- En orden inverso al insert para respetar FKs
-- ================================================

-- 0. Registros GPS y dispositivos (si existen)
-- Estos bloques son seguros: si no hay registros, la funcion devuelve FALSE.
SELECT fun_softdelete_gps_buses(
    (SELECT id_gps_registro FROM tab_gps_buses WHERE id_bus = 'ABC123' AND fec_delete IS NULL ORDER BY id_gps_registro DESC LIMIT 1)
);
SELECT fun_softdelete_gps_buses(
    (SELECT id_gps_registro FROM tab_gps_buses WHERE id_bus = 'DEF456' AND fec_delete IS NULL ORDER BY id_gps_registro DESC LIMIT 1)
);

SELECT fun_softdelete_dispositivos_gps(
    (SELECT id_dispositivo FROM tab_dispositivos_gps WHERE id_bus = 'ABC123' AND fec_delete IS NULL ORDER BY id_dispositivo DESC LIMIT 1)
);
SELECT fun_softdelete_dispositivos_gps(
    (SELECT id_dispositivo FROM tab_dispositivos_gps WHERE id_bus = 'DEF456' AND fec_delete IS NULL ORDER BY id_dispositivo DESC LIMIT 1)
);

-- 0.1 Seguro bus (si existe)
SELECT fun_softdelete_seguro_bus(
    (SELECT id_control FROM tab_seguro_bus WHERE id_bus = 'ABC123' AND fec_delete IS NULL ORDER BY id_control DESC LIMIT 1)
);
SELECT fun_softdelete_seguro_bus(
    (SELECT id_control FROM tab_seguro_bus WHERE id_bus = 'DEF456' AND fec_delete IS NULL ORDER BY id_control DESC LIMIT 1)
);

-- 1. Cambio de bus
SELECT fun_softdelete_cambio_bus(1300);
SELECT fun_softdelete_cambio_bus(1301);

-- 2. Incidentes
SELECT fun_softdelete_incidentes(1200);
SELECT fun_softdelete_incidentes(1201);

-- 3. Notificaciones
SELECT fun_softdelete_notificaciones(1400);
SELECT fun_softdelete_notificaciones(1401);

-- 4. Rutas favoritas
-- En el esquema actual esta función elimina físicamente los registros.
SELECT fun_softdelete_rutas_favoritas(1600);
SELECT fun_softdelete_rutas_favoritas(1601);

-- 5. Usuarios-Roles
SELECT fun_softdelete_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'admin' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios_roles(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1),
    (SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1)
);

-- 6. Mantenimiento
SELECT fun_softdelete_mantenimiento(800);
SELECT fun_softdelete_mantenimiento(801);

-- 7. Parque automotor
SELECT fun_softdelete_parque_automotor(700);
SELECT fun_softdelete_parque_automotor(701);

-- 8. Ruta-Bus
SELECT fun_softdelete_ruta_bus(1100);
SELECT fun_softdelete_ruta_bus(1101);

-- 9. Propietarios
SELECT fun_softdelete_propietarios(1000000210);
SELECT fun_softdelete_propietarios(1000000211);

-- 10. Buses
SELECT fun_softdelete_buses('ABC123');
SELECT fun_softdelete_buses('DEF456');

-- 11. Pasajeros
SELECT fun_softdelete_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_pasajeros(
    (SELECT id_usuario FROM tab_pasajeros WHERE email_pasajero = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);

-- 12. Conductores
SELECT fun_softdelete_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_conductores(
    (SELECT id_usuario FROM tab_conductores WHERE email_conductor = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);

-- 13. Rutas
SELECT fun_softdelete_rutas(600);
SELECT fun_softdelete_rutas(601);

-- 14. Usuarios
SELECT fun_softdelete_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'usuario2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor1.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);
SELECT fun_softdelete_usuarios(
    (SELECT id_usuario FROM tab_usuarios WHERE email_usuario = 'conductor2.buslinnes@example.com' AND fec_delete IS NULL LIMIT 1)
);

-- 15. Roles (opcional)
-- No se ejecuta por defecto para no eliminar catalogos base del sistema.
-- SELECT fun_softdelete_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'admin' AND fec_delete IS NULL LIMIT 1));
-- SELECT fun_softdelete_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'conductor' AND fec_delete IS NULL LIMIT 1));
-- SELECT fun_softdelete_roles((SELECT id_rol FROM tab_roles WHERE nombre_rol = 'pasajero' AND fec_delete IS NULL LIMIT 1));
