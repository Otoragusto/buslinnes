CREATE OR REPLACE FUNCTION fun_insert_dispositivos_gps(
    wid_bus tab_dispositivos_gps.id_bus%TYPE,
    wimei tab_dispositivos_gps.imei%TYPE,
    wmodelo tab_dispositivos_gps.modelo%TYPE DEFAULT NULL,
    wdescripcion tab_dispositivos_gps.descripcion%TYPE DEFAULT NULL,
    wultimo_ping tab_dispositivos_gps.ultimo_ping%TYPE DEFAULT NULL
) RETURNS BOOLEAN AS
$$
    BEGIN
        IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
            RAISE NOTICE 'El ID del bus no puede ser nulo o vacío';
            RETURN FALSE;
        END IF;

        IF wimei IS NULL OR btrim(wimei) = '' THEN
            RAISE NOTICE 'El IMEI no puede ser nulo o vacío';
            RETURN FALSE;
        END IF;

        -- Validar que el bus existe
        IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = wid_bus) THEN
            RAISE NOTICE 'El bus con ID % no existe', wid_bus;
            RETURN FALSE;
        END IF;

        -- Insertar el nuevo registro
        INSERT INTO tab_dispositivos_gps (id_bus, imei, modelo, descripcion, ultimo_ping)
        VALUES (wid_bus, wimei, wmodelo, wdescripcion, wultimo_ping);

        -- Actualizar ultimo_ping con la fecha actual
        UPDATE tab_dispositivos_gps
        SET ultimo_ping = NOW()
        WHERE imei = wimei;

        RAISE NOTICE 'Dispositivo GPS insertado correctamente';
        RETURN TRUE;
    EXCEPTION
        WHEN SQLSTATE '23502' THEN
            RAISE NOTICE 'Campos obligatorios no pueden ser NULL';
            RETURN FALSE;
        WHEN SQLSTATE '23514' THEN
            RAISE NOTICE 'Violación de restricción CHECK. Verifique los valores ingresados';
            RETURN FALSE;
        WHEN SQLSTATE '23505' THEN
            RAISE NOTICE 'El IMEI ya existe o hay una clave duplicada';
            RETURN FALSE;
        WHEN SQLSTATE '23503' THEN
            RAISE NOTICE 'Violación de clave foránea. El bus especificado no existe';
            RETURN FALSE;
        WHEN OTHERS THEN
            RAISE NOTICE 'Error: %', SQLERRM;
            RETURN FALSE;
    END;
$$
LANGUAGE PLPGSQL;