CREATE OR REPLACE FUNCTION fun_insert_buses_estado(
    wid_bus tab_buses_estado.id_bus%TYPE,
    wlat tab_buses_estado.lat%TYPE,
    wlng tab_buses_estado.lng%TYPE
) RETURNS BOOLEAN AS
$$
    BEGIN
        IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
            RAISE NOTICE 'El ID del bus no puede ser nulo o vacío';
            RETURN FALSE;
        END IF;

        -- Validar que el bus existe
        IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = wid_bus) THEN
            RAISE NOTICE 'El bus con ID % no existe', wid_bus;
            RETURN FALSE;
        END IF;

        -- Insertar o actualizar el estado del bus
        INSERT INTO tab_buses_estado (id_bus, lat, lng)
        VALUES (wid_bus, wlat, wlng)
        ON CONFLICT (id_bus)
        DO UPDATE SET
            lat = EXCLUDED.lat,
            lng = EXCLUDED.lng,
            fecha = EXCLUDED.fecha,
            usr_update = EXCLUDED.usr_update;

        RAISE NOTICE 'Estado del bus insertado/actualizado correctamente';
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