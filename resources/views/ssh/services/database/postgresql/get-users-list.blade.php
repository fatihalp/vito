if ! sudo -u postgres psql -c "SELECT r.rolname                  AS username,
       ''                         as host,
       STRING_AGG(d.datname, ',') AS databases
FROM pg_roles r
         LEFT JOIN
     pg_database d ON d.datdba = r.oid
         OR EXISTS (SELECT 1 FROM aclexplode(d.datacl) acl WHERE acl.grantee = r.oid AND acl.privilege_type = 'CONNECT')
WHERE r.rolcanlogin
  AND NOT starts_with(r.rolname, 'vito_replica_')
  AND NOT starts_with(r.rolname, 'vito_upgrade_')
GROUP BY r.rolname
ORDER BY r.rolname;";
then
    echo 'VITO_SSH_ERROR' && exit 1
fi
