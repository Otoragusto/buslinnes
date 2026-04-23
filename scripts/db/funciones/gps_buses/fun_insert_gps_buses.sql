CREATE OR REPLACE FUNCTION fun_insert_gps_buses(
    wid_bus tab_gps_buses.id_bus%TYPE,
    wlat tab_gps_buses.lat%TYPE,
    wlng tab_gps_buses.lng%TYPE,
    wimei tab_gps_buses.imei%TYPE DEFAULT NULL
) RETURNS BOOLEAN AS
$$
    BEGIN
        IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
            RAISE NOTICE 'El ID del bus no puede ser nulo o vacío';
            RETURN FALSE;
        END IF;

        IF wlat IS NULL OR wlat < -90 OR wlat > 90 THEN
            RAISE NOTICE 'La latitud debe estar entre -90 y 90';
            RETURN FALSE;
        END IF;

        IF wlng IS NULL OR wlng < -180 OR wlng > 180 THEN
            RAISE NOTICE 'La longitud debe estar entre -180 y 180';
            RETURN FALSE;
        END IF;

        -- Validar que el bus existe
        IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = wid_bus) THEN
            RAISE NOTICE 'El bus con ID % no existe', wid_bus;
            RETURN FALSE;
        END IF;

        -- Insertar el nuevo registro GPS
        INSERT INTO tab_gps_buses (id_bus, imei, lat, lng, fecha, usr_insert, fec_insert)
        VALUES (wid_bus, wimei, wlat, wlng, CURRENT_TIMESTAMP, 'admin', CURRENT_TIMESTAMP);

        RAISE NOTICE 'Registro GPS del bus insertado correctamente';
        RETURN TRUE;
    EXCEPTION
        WHEN SQLSTATE '23502' THEN
            RAISE NOTICE 'Campos obligatorios no pueden ser NULL';
            RETURN FALSE;
        WHEN SQLSTATE '23514' THEN
            RAISE NOTICE 'Violación de restricción CHECK. Verifique los valores ingresados';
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