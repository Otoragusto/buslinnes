CREATE OR REPLACE FUNCTION fun_update_buses_estado(
    wid_bus tab_buses_estado.id_bus%TYPE,
    wlat tab_buses_estado.lat%TYPE,
    wlng tab_buses_estado.lng%TYPE
) RETURNS BOOLEAN AS
$$
    DECLARE
        wreg_estado RECORD;
    BEGIN
        -- Validaciones iniciales
        IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
            RAISE EXCEPTION USING ERRCODE = '23502';
        END IF;

        -- Verificar si existe el registro
        SELECT id_bus, lat, lng INTO wreg_estado FROM tab_buses_estado
                WHERE id_bus = wid_bus;

        IF FOUND THEN
            -- Actualizar el registro existente
            UPDATE tab_buses_estado SET
                lat = wlat,
                lng = wlng
                        WHERE id_bus = wid_bus;

            RAISE NOTICE 'Estado del bus con ID % actualizado correctamente', wid_bus;
            RETURN TRUE;
        ELSE
            RAISE EXCEPTION USING ERRCODE = '23505';
        END IF;

    EXCEPTION
        WHEN SQLSTATE '23502' THEN
            RAISE NOTICE 'El ID del bus no puede ser nulo o vacío';
            RETURN FALSE;

        WHEN SQLSTATE '23505' THEN
            RAISE NOTICE 'El estado del bus con ID % no existe para actualizar', wid_bus;
            RETURN FALSE;

        WHEN OTHERS THEN
            RAISE NOTICE 'Error no esperado: %', SQLERRM;
            RETURN FALSE;
    END;
$$
LANGUAGE PLPGSQL;