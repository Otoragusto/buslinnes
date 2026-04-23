CREATE OR REPLACE FUNCTION fun_softdelete_gps_buses(
    wid_gps_registro tab_gps_buses.id_gps_registro%TYPE
)
RETURNS BOOLEAN AS
$$
BEGIN
    UPDATE tab_gps_buses
    SET 
        fec_delete = CURRENT_TIMESTAMP,
        usr_delete = COALESCE(NULLIF(current_setting('app.current_user', true), ''), CURRENT_USER)
    WHERE id_gps_registro = wid_gps_registro
      AND fec_delete IS NULL;

    IF FOUND THEN
        RAISE NOTICE 'Registro GPS % eliminado lógicamente.', wid_gps_registro;
        RETURN TRUE;
    ELSE
        RAISE NOTICE 'No se encontró el registro GPS o ya está eliminado.';
        RETURN FALSE;
    END IF;
END;
$$ LANGUAGE PLPGSQL;