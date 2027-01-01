if ! sudo -u postgres psql -v ON_ERROR_STOP=1 -q -1 -d "$DB_NAME" <<'EOSQL'
DROP SCHEMA IF EXISTS vito_guard CASCADE;
@if ($protectedUsers !== [])
CREATE SCHEMA vito_guard;

CREATE FUNCTION vito_guard.is_protected(role_name text) RETURNS boolean
LANGUAGE sql IMMUTABLE SET search_path = pg_catalog, pg_temp AS $fn$
    SELECT role_name = ANY (ARRAY[@foreach ($protectedUsers as $protectedUser)'{{ $protectedUser }}'@if (! $loop->last), @endif @endforeach]::text[]);
$fn$;

CREATE FUNCTION vito_guard.is_transient(table_name text) RETURNS boolean
LANGUAGE sql IMMUTABLE SET search_path = pg_catalog, pg_temp AS $fn$
    SELECT table_name = ANY (ARRAY[@foreach ($transientTables as $transientTable)'{{ $transientTable }}'@if (! $loop->last), @endif @endforeach]::text[]);
$fn$;

CREATE FUNCTION vito_guard.restrict_tables(role_name text) RETURNS void
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $fn$
DECLARE
    target record;
BEGIN
    FOR target IN
        SELECT c.oid, n.nspname, c.relname, vito_guard.is_transient(c.relname) AS transient
        FROM pg_class c
        JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE c.relkind IN ('r', 'p')
          AND c.relpersistence <> 't'
          AND pg_get_userbyid(c.relowner) = role_name
    LOOP
        IF has_table_privilege(role_name, target.oid, 'TRUNCATE') THEN
            EXECUTE format('REVOKE TRUNCATE ON TABLE %I.%I FROM PUBLIC, %I', target.nspname, target.relname, role_name);
        END IF;
        IF NOT target.transient AND has_table_privilege(role_name, target.oid, 'DELETE') THEN
            EXECUTE format('REVOKE DELETE ON TABLE %I.%I FROM PUBLIC, %I', target.nspname, target.relname, role_name);
        END IF;
    END LOOP;
END;
$fn$;

CREATE FUNCTION vito_guard.refuse_grant() RETURNS event_trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $fn$
BEGIN
    IF vito_guard.is_protected(session_user) THEN
        RAISE insufficient_privilege USING MESSAGE = 'This database user is protected and cannot change privileges.';
    END IF;
END;
$fn$;

CREATE FUNCTION vito_guard.restrict_created() RETURNS event_trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $fn$
BEGIN
    IF vito_guard.is_protected(session_user) THEN
        PERFORM vito_guard.restrict_tables(session_user);
    END IF;
END;
$fn$;

CREATE FUNCTION vito_guard.refuse_drop() RETURNS event_trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $fn$
DECLARE
    dropped record;
BEGIN
    IF NOT vito_guard.is_protected(session_user) THEN
        RETURN;
    END IF;

    FOR dropped IN
        SELECT object_type, object_identity
        FROM pg_event_trigger_dropped_objects()
        WHERE object_type IN ('table', 'table column', 'schema') AND NOT is_temporary
    LOOP
        RAISE insufficient_privilege USING MESSAGE = format('This database user is protected and cannot drop the %s %s.', dropped.object_type, dropped.object_identity);
    END LOOP;
END;
$fn$;

REVOKE ALL ON ALL FUNCTIONS IN SCHEMA vito_guard FROM PUBLIC;

CREATE EVENT TRIGGER vito_guard_grant ON ddl_command_start WHEN TAG IN ('GRANT') EXECUTE FUNCTION vito_guard.refuse_grant();
CREATE EVENT TRIGGER vito_guard_create ON ddl_command_end WHEN TAG IN ('CREATE TABLE', 'CREATE TABLE AS', 'SELECT INTO', 'CREATE SCHEMA', 'ALTER TABLE') EXECUTE FUNCTION vito_guard.restrict_created();
CREATE EVENT TRIGGER vito_guard_drop ON sql_drop EXECUTE FUNCTION vito_guard.refuse_drop();

@foreach ($protectedUsers as $protectedUser)
SELECT vito_guard.restrict_tables('{{ $protectedUser }}');
SELECT format('GRANT DELETE ON TABLE public.%I TO %I', tablename, '{{ $protectedUser }}')
FROM pg_catalog.pg_tables
WHERE schemaname = 'public' AND vito_guard.is_transient(tablename)
\gexec
@endforeach
@endif
EOSQL
then
    echo 'VITO_SSH_ERROR' && exit 1
fi
