CREATE OR REPLACE FUNCTION fun_update_dispositivos_gps(
    wid_dispositivo tab_dispositivos_gps.id_dispositivo%TYPE,
    wid_bus tab_dispositivos_gps.id_bus%TYPE,
    wimei tab_dispositivos_gps.imei%TYPE,
    wmodelo tab_dispositivos_gps.modelo%TYPE,
    wdescripcion tab_dispositivos_gps.descripcion%TYPE,
    wultimo_ping tab_dispositivos_gps.ultimo_ping%TYPE
) RETURNS BOOLEAN AS
$$
    DECLARE
        wreg_dispositivo RECORD;
    BEGIN
        -- Validaciones iniciales
        IF wid_dispositivo IS NULL OR wid_dispositivo <= 0 THEN
            RAISE EXCEPTION USING ERRCODE = '23502';
        END IF;

        IF wid_bus IS NULL OR btrim(wid_bus::text) = '' THEN
            RAISE EXCEPTION USING ERRCODE = '22001';
        END IF;

        IF wimei IS NULL OR btrim(wimei) = '' THEN
            RAISE EXCEPTION USING ERRCODE = '22003';
        END IF;

        -- Verificar si existe el bus
        IF NOT EXISTS (SELECT 1 FROM tab_buses WHERE id_bus = wid_bus) THEN
            RAISE EXCEPTION USING ERRCODE = '23503';
        END IF;

        -- Verificar si existe el registro
        SELECT id_dispositivo, id_bus, imei, modelo, descripcion, ultimo_ping INTO wreg_dispositivo FROM tab_dispositivos_gps
                WHERE id_dispositivo = wid_dispositivo
                    AND fec_delete IS NULL;

        IF FOUND THEN
            -- Actualizar el registro existente
            UPDATE tab_dispositivos_gps SET
                id_bus = wid_bus,
                imei = wimei,
                modelo = wmodelo,
                descripcion = wdescripcion,
                ultimo_ping = wultimo_ping,
                fec_update = CURRENT_TIMESTAMP
                        WHERE id_dispositivo = wid_dispositivo
                            AND fec_delete IS NULL;

            -- Actualizar ultimo_ping con la fecha actual
            UPDATE tab_dispositivos_gps
            SET ultimo_ping = NOW()
            WHERE id_dispositivo = wid_dispositivo
                AND fec_delete IS NULL;

            RAISE NOTICE 'Dispositivo GPS con ID % actualizado correctamente', wid_dispositivo;
            RETURN TRUE;
        ELSE
            RAISE EXCEPTION USING ERRCODE = '23505';
        END IF;

    EXCEPTION
        WHEN SQLSTATE '23502' THEN
            RAISE NOTICE 'El ID del dispositivo no puede ser nulo o menor a 1';
            RETURN FALSE;

        WHEN SQLSTATE '22001' THEN
            RAISE NOTICE 'El ID del bus no puede ser nulo o vacío';
            RETURN FALSE;

        WHEN SQLSTATE '22003' THEN
            RAISE NOTICE 'El IMEI no puede ser nulo o vacío';
            RETURN FALSE;

        WHEN SQLSTATE '22004' THEN
            RAISE NOTICE 'El usuario de actualización no puede ser nulo o vacío';
            RETURN FALSE;

        WHEN SQLSTATE '23503' THEN
            RAISE NOTICE 'El bus especificado no existe';
            RETURN FALSE;

        WHEN SQLSTATE '23505' THEN
            RAISE NOTICE 'El dispositivo GPS con ID % no existe para actualizar', wid_dispositivo;
            RETURN FALSE;

        WHEN OTHERS THEN
            RAISE NOTICE 'Error no esperado: %', SQLERRM;
            RETURN FALSE;
    END;
$$
LANGUAGE PLPGSQL;