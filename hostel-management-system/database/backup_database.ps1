param(
    [string]$MySqlDumpPath = "C:\xampp\mysql\bin\mysqldump.exe",
    [string]$Host = "localhost",
    [int]$Port = 3306,
    [string]$Database = "hostel_management",
    [string]$User = "root",
    [string]$Password = "",
    [string]$OutputDir = ".\backups"
)

$ErrorActionPreference = "Stop"

if (!(Test-Path -LiteralPath $MySqlDumpPath)) {
    throw "mysqldump not found at $MySqlDumpPath"
}

if (!(Test-Path -LiteralPath $OutputDir)) {
    New-Item -ItemType Directory -Path $OutputDir | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupFile = Join-Path $OutputDir "$Database-$timestamp.sql"

$env:MYSQL_PWD = $Password
try {
    & $MySqlDumpPath "--host=$Host" "--port=$Port" "--user=$User" "--single-transaction" "--routines" "--events" "--databases" $Database "--result-file=$backupFile"
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}

if (!(Test-Path -LiteralPath $backupFile)) {
    throw "Backup file was not created"
}

Write-Output "Backup created: $backupFile"
