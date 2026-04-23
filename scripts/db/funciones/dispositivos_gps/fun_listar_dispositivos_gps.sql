CREATE OR REPLACE FUNCTION fun_listar_dispositivos_gps(wid_dispositivo tab_dispositivos_gps.id_dispositivo%TYPE)
RETURNS BOOLEAN AS
$$
DECLARE
    wreg_dispositivo tab_dispositivos_gps%ROWTYPE; -- Usamos %ROWTYPE para manejar toda la fila
BEGIN
    IF wid_dispositivo IS NULL OR wid_dispositivo <= 0 THEN
        RAISE NOTICE 'El ID del dispositivo no puede ser nulo o menor a 1.';
        RETURN FALSE;
    END IF;

    -- Obtener el dispositivo GPS
    SELECT id_dispositivo, id_bus, imei, modelo, descripcion, ultimo_ping, usr_insert, fec_insert, usr_update, fec_update
    INTO wreg_dispositivo
    FROM tab_dispositivos_gps
        WHERE id_dispositivo = wid_dispositivo
            AND fec_delete IS NULL;

    -- Verificar si se encontró un registro
    IF NOT FOUND THEN
        RAISE NOTICE 'El dispositivo GPS con ID % no existe.', wid_dispositivo;
        RETURN FALSE;
    END IF;

    RAISE NOTICE 'ID Dispositivo: %, ID Bus: %, IMEI: %, Modelo: %, Descripción: %, Último Ping: %, Usuario Insert: %, Fecha Insert: %, Usuario Update: %, Fecha Update: %',
                  wreg_dispositivo.id_dispositivo,
                  wreg_dispositivo.id_bus,
                  wreg_dispositivo.imei,
                  wreg_dispositivo.modelo,
                  wreg_dispositivo.descripcion,
                  wreg_dispositivo.ultimo_ping,
                  wreg_dispositivo.usr_insert,
                  wreg_dispositivo.fec_insert,
                  wreg_dispositivo.usr_update,
                  wreg_dispositivo.fec_update;
    RETURN TRUE;
EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'Error: %', SQLERRM;
        RETURN FALSE;
END;
$$
LANGUAGE PLPGSQL;