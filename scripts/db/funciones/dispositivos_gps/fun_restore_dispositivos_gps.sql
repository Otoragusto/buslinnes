CREATE OR REPLACE FUNCTION fun_restore_dispositivos_gps(wid_dispositivo tab_dispositivos_gps.id_dispositivo%TYPE)
RETURNS BOOLEAN AS
$$
BEGIN
    UPDATE tab_dispositivos_gps
    SET fec_delete = NULL, usr_delete = NULL
    WHERE id_dispositivo = wid_dispositivo AND fec_delete IS NOT NULL;

    IF FOUND THEN
        RAISE NOTICE 'Dispositivo GPS % restaurado correctamente.', wid_dispositivo;
        RETURN TRUE;
    ELSE
        RAISE NOTICE 'No se encontró el dispositivo GPS eliminado.';
        RETURN FALSE;
    END IF;
END;
$$ LANGUAGE plpgsql;