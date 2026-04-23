CREATE OR REPLACE FUNCTION fun_softdelete_buses_estado(
    wid_bus tab_buses_estado.id_bus%TYPE
)
RETURNS BOOLEAN AS
$$
BEGIN
    DELETE FROM tab_buses_estado
    WHERE id_bus = wid_bus;

    IF FOUND THEN
        RAISE NOTICE 'Bus % eliminado correctamente.', wid_bus;
        RETURN TRUE;
    ELSE
        RAISE NOTICE 'No se encontró el bus.';
        RETURN FALSE;
    END IF;
END;
$$ LANGUAGE PLPGSQL;