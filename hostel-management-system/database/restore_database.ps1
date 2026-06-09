param(
    [Parameter(Mandatory = $true)]
    [string]$BackupFile,
    [string]$MySqlPath = "C:\xampp\mysql\bin\mysql.exe",
    [string]$Host = "localhost",
    [int]$Port = 3306,
    [string]$User = "root",
    [string]$Password = ""
)

$ErrorActionPreference = "Stop"

if (!(Test-Path -LiteralPath $MySqlPath)) {
    throw "mysql client not found at $MySqlPath"
}

if (!(Test-Path -LiteralPath $BackupFile)) {
    throw "Backup file not found: $BackupFile"
}

$env:MYSQL_PWD = $Password
try {
    Get-Content -LiteralPath $BackupFile | & $MySqlPath "--host=$Host" "--port=$Port" "--user=$User"
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}

Write-Output "Restore completed from: $BackupFile"
