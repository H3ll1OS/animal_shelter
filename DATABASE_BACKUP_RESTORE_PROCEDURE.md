# MySQL Backup and Restore Test Procedure

This procedure is for an operator with authorized access to the MySQL deployment. Do not use the production database as the restore target. Do not put backup files in the web root or Git.

## Preparation

1. Provision a separate, empty MySQL test database (for example `animal_shelter_restore_test`) with a compatible MySQL version and character set. Confirm it is not the production schema.
2. Configure a protected MySQL client login path interactively with `mysql_config_editor`. Do not put passwords on a command line, in shell history, or in evidence screenshots.
3. Create a backup directory outside the application web root. Restrict its filesystem permissions to the authorized operator/service account. Enable encryption at rest or encrypt the resulting backup before transfer/storage.

## Create and verify the backup (PowerShell)

```powershell
$Database = '<production-schema-name>'
$BackupFile = '<protected-backup-directory>\animal_shelter_YYYYMMDD_HHMMSS.sql'
mysqldump --login-path=animal-shelter --single-transaction --quick --routines --triggers --events --hex-blob --no-tablespaces $Database --result-file="$BackupFile"
if ($LASTEXITCODE -ne 0) { throw 'mysqldump failed' }
if ((Get-Item -LiteralPath $BackupFile).Length -le 0) { throw 'Backup file is empty' }
Get-FileHash -Algorithm SHA256 -LiteralPath $BackupFile
```

Capture command completion, file size, and checksum without revealing credentials or personal records. Confirm the file is excluded from Git and web-accessible directories.

## Restore into the separate test schema

The dump contains a `USE` directive for its source schema. Make a restore copy with that directive removed, while retaining the SQL statements and data. In a streaming text-processing step, remove only the exact `USE `<production-schema-name>`;` line (and any matching `CREATE DATABASE` statement); review the transformed header before import. Do not run the unmodified dump against production.

```powershell
$RestoreDatabase = 'animal_shelter_restore_test'
$RestoreFile = '<protected-backup-directory>\animal_shelter_restore_test.sql'
# Create this schema only on the explicitly identified test MySQL server:
mysql --login-path=animal-shelter -e "CREATE DATABASE ``$RestoreDatabase`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
# After the reviewed source-schema directives have been removed from the restore copy:
cmd /c "mysql --login-path=animal-shelter --database=$RestoreDatabase < `"$RestoreFile`""
if ($LASTEXITCODE -ne 0) { throw 'Restore import failed' }
```

For stronger isolation, use a separate MySQL instance and credentials that cannot write to production. Never point restore commands at a production host/schema.

## Verify restored data

Compare the production and restore schemas using read-only queries over non-sensitive aggregate values. Record table names, row counts, and relevant migration version counts; do not paste personal data into evidence. Check representative foreign-key relationships and application startup against the test schema. Record the source backup checksum, restore timestamp, test host/schema label, import exit code, and verification results.

## Current execution status

No backup or restore was executed in this workspace. The local application configuration points to MySQL, but its target was not established as a disposable test database. This procedure must be run by an authorized operator against an isolated restore target before this control can be marked PASS.
