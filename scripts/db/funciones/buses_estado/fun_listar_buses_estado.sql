CREATE OR REPLACE FUNCTION fun_listar_buses_estado(wid_bus tab_buses_estado.id_bus%TYPE)
RETURNS BOOLEAN AS
$$
DECLARE
    wreg_estado tab_buses_estado%ROWTYPE; -- Usamos %ROWTYPE para manejar toda la fila
BEGIN
    IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
        RAISE NOTICE 'El ID del bus no puede ser nulo o vacío.';
        RETURN FALSE;
    END IF;

    -- Obtener el estado del bus
    SELECT id_bus, lat, lng, fecha, usr_insert, usr_update
    INTO wreg_estado
    FROM tab_buses_estado
        WHERE id_bus = wid_bus;

    -- Verificar si se encontró un registro
    IF NOT FOUND THEN
        RAISE NOTICE 'El estado del bus con ID % no existe.', wid_bus;
        RETURN FALSE;
    END IF;

    RAISE NOTICE 'ID Bus: %, Latitud: %, Longitud: %, Fecha: %, Usuario Insert: %, Usuario Update: %',
                  wreg_estado.id_bus,
                  wreg_estado.lat,
                  wreg_estado.lng,
                  wreg_estado.fecha,
                  wreg_estado.usr_insert,
                  wreg_estado.usr_update;
    RETURN TRUE;
EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'Error: %', SQLERRM;
        RETURN FALSE;
END;
$$
LANGUAGE PLPGSQL;