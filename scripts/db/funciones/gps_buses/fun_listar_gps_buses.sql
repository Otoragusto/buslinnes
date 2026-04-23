CREATE OR REPLACE FUNCTION fun_listar_gps_buses(wid_gps_registro tab_gps_buses.id_gps_registro%TYPE)
RETURNS BOOLEAN AS
$$
DECLARE
    wreg_gps tab_gps_buses%ROWTYPE; -- Usamos %ROWTYPE para manejar toda la fila
BEGIN
    IF wid_gps_registro IS NULL OR wid_gps_registro <= 0 THEN
        RAISE NOTICE 'El ID del registro GPS no puede ser nulo o menor a 1.';
        RETURN FALSE;
    END IF;

    -- Obtener el registro GPS
    SELECT id_gps_registro, id_bus, imei, lat, lng, fecha, usr_insert
    INTO wreg_gps
    FROM tab_gps_buses
    WHERE id_gps_registro = wid_gps_registro
      AND fec_delete IS NULL;

    -- Verificar si se encontró un registro
    IF NOT FOUND THEN
        RAISE NOTICE 'El registro GPS con ID % no existe.', wid_gps_registro;
        RETURN FALSE;
    END IF;

    RAISE NOTICE 'ID Registro GPS: %, ID Bus: %, IMEI: %, Latitud: %, Longitud: %, Fecha: %, Usuario Insert: %',
                  wreg_gps.id_gps_registro,
                  wreg_gps.id_bus,
                  wreg_gps.imei,
                  wreg_gps.lat,
                  wreg_gps.lng,
                  wreg_gps.fecha,
                  wreg_gps.usr_insert;
    RETURN TRUE;
EXCEPTION
    WHEN OTHERS THEN
        RAISE NOTICE 'Error: %', SQLERRM;
        RETURN FALSE;
END;
$$
LANGUAGE PLPGSQL;