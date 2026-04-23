CREATE OR REPLACE FUNCTION fun_update_gps_buses(
    wid_gps_registro tab_gps_buses.id_gps_registro%TYPE,
    wimei tab_gps_buses.imei%TYPE
) RETURNS BOOLEAN AS
$$
    DECLARE
        wreg_gps RECORD;
    BEGIN
        -- Validaciones iniciales
        IF wid_gps_registro IS NULL OR wid_gps_registro <= 0 THEN
            RAISE EXCEPTION USING ERRCODE = '23502';
        END IF;

        IF wimei IS NULL OR btrim(wimei) = '' THEN
            RAISE EXCEPTION USING ERRCODE = '22003';
        END IF;

        -- Verificar si existe el registro
        SELECT id_gps_registro, imei INTO wreg_gps FROM tab_gps_buses
                WHERE id_gps_registro = wid_gps_registro;

        IF FOUND THEN
            -- Actualizar el registro existente
            UPDATE tab_gps_buses SET
                imei = wimei
                        WHERE id_gps_registro = wid_gps_registro;

            RAISE NOTICE 'Registro GPS con ID % actualizado correctamente', wid_gps_registro;
            RETURN TRUE;
        ELSE
            RAISE EXCEPTION USING ERRCODE = '23505';
        END IF;

    EXCEPTION
        WHEN SQLSTATE '23502' THEN
            RAISE NOTICE 'El ID del registro GPS no puede ser nulo o menor a 1';
            RETURN FALSE;

        WHEN SQLSTATE '22004' THEN
            RAISE NOTICE 'El usuario de actualización no puede ser nulo o vacío';
            RETURN FALSE;

        WHEN SQLSTATE '23505' THEN
            RAISE NOTICE 'El registro GPS con ID % no existe para actualizar', wid_gps_registro;
            RETURN FALSE;

        WHEN OTHERS THEN
            RAISE NOTICE 'Error no esperado: %', SQLERRM;
            RETURN FALSE;
    END;
$$
LANGUAGE PLPGSQL;