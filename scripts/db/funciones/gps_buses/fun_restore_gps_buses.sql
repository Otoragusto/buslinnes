CREATE OR REPLACE FUNCTION fun_restore_gps_buses(wid_gps_registro tab_gps_buses.id_gps_registro%TYPE)
RETURNS BOOLEAN AS
$$
BEGIN
    UPDATE tab_gps_buses
    SET fec_delete = NULL, usr_delete = NULL
    WHERE id_gps_registro = wid_gps_registro AND fec_delete IS NOT NULL;

    IF FOUND THEN
        RAISE NOTICE 'Registro GPS % restaurado correctamente.', wid_gps_registro;
        RETURN TRUE;
    ELSE
        RAISE NOTICE 'No se encontró el registro GPS eliminado.';
        RETURN FALSE;
    END IF;
END;
$$ LANGUAGE plpgsql;