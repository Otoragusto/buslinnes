CREATE OR REPLACE FUNCTION fun_softdelete_dispositivos_gps(
    wid_dispositivo tab_dispositivos_gps.id_dispositivo%TYPE
)
RETURNS BOOLEAN AS
$$
BEGIN
    UPDATE tab_dispositivos_gps
    SET 
        fec_delete = CURRENT_TIMESTAMP,
        usr_delete = COALESCE(NULLIF(current_setting('app.current_user', true), ''), CURRENT_USER)
    WHERE id_dispositivo = wid_dispositivo
      AND fec_delete IS NULL;

    IF FOUND THEN
        RAISE NOTICE 'Dispositivo GPS % eliminado lógicamente.', wid_dispositivo;
        RETURN TRUE;
    ELSE
        RAISE NOTICE 'No se encontró el dispositivo GPS o ya está eliminado.';
        RETURN FALSE;
    END IF;
END;
$$ LANGUAGE PLPGSQL;