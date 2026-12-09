param(
    [switch]$OpenBrowser
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$phpExecutable = 'C:\xampp\php\php.exe'
$port = 8000
$loginUrl = "http://127.0.0.1:$port/login"
$userAppData = Join-Path $env:LOCALAPPDATA 'UBMS'
$iniDirectory = Join-Path $userAppData 'php-ini'
$iniPath = Join-Path $iniDirectory 'ubms.ini'
$logDirectory = Join-Path $userAppData 'logs'
$startupLog = Join-Path $logDirectory 'startup.log'
$serverOutput = Join-Path $logDirectory 'server-output.log'
$serverError = Join-Path $logDirectory 'server-error.log'

New-Item -ItemType Directory -Force -Path $iniDirectory, $logDirectory | Out-Null

function Write-StartupLog {
    param([string]$Message)

    Add-Content -Path $startupLog -Value "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] $Message"
}

try {
    if (-not (Test-Path $phpExecutable)) {
        throw "PHP was not found at $phpExecutable."
    }

    if (-not (Test-Path (Join-Path $projectRoot 'vendor\autoload.php'))) {
        throw "Laravel dependencies were not found in $projectRoot\vendor."
    }

    if (-not (Test-Path (Join-Path $projectRoot '.env'))) {
        throw "The Laravel .env file is missing from $projectRoot."
    }

    @(
        'extension_dir="C:\xampp\php\ext"'
        'extension=php_mbstring.dll'
        'extension=php_fileinfo.dll'
        'extension=php_openssl.dll'
    ) | Set-Content -Path $iniPath -Encoding ASCII
    $env:PHP_INI_SCAN_DIR = $iniDirectory

    $modules = @(& $phpExecutable -m 2>&1)
    if ($LASTEXITCODE -ne 0) {
        throw "PHP could not load its extensions. Check $iniPath."
    }

    foreach ($requiredModule in @('mbstring', 'fileinfo', 'openssl', 'pdo_sqlite', 'sqlite3')) {
        if ($modules -notcontains $requiredModule) {
            throw "Required PHP extension '$requiredModule' is not loaded. Check $iniPath."
        }
    }

    $listener = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue |
        Select-Object -First 1
    if ($null -ne $listener) {
        try {
            $response = Invoke-WebRequest -Uri $loginUrl -UseBasicParsing -TimeoutSec 5
            if ([int]$response.StatusCode -ne 200) {
                throw "The login page returned HTTP $([int]$response.StatusCode)."
            }

            Write-StartupLog "Laravel is already responding at $loginUrl."
            if ($OpenBrowser) {
                Start-Process $loginUrl
            }

            exit 0
        } catch {
            throw "Port $port is already occupied, but the login page is not healthy. $($_.Exception.Message)"
        }
    }

    $process = Start-Process `
        -FilePath $phpExecutable `
        -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$port") `
        -WorkingDirectory $projectRoot `
        -WindowStyle Hidden `
        -RedirectStandardOutput $serverOutput `
        -RedirectStandardError $serverError `
        -PassThru

    for ($attempt = 0; $attempt -lt 30; $attempt++) {
        Start-Sleep -Seconds 1

        try {
            $response = Invoke-WebRequest -Uri $loginUrl -UseBasicParsing -TimeoutSec 3
            if ([int]$response.StatusCode -eq 200) {
                Write-StartupLog "Laravel started successfully at $loginUrl (process $($process.Id))."
                if ($OpenBrowser) {
                    Start-Process $loginUrl
                }

                exit 0
            }
        } catch {
            if ($process.HasExited) {
                break
            }
        }
    }

    $details = if (Test-Path $serverError) {
        (Get-Content $serverError -Tail 20) -join ' '
    } else {
        'No PHP server error output was captured.'
    }
    throw "Laravel did not respond at $loginUrl. $details"
} catch {
    Write-StartupLog "ERROR: $($_.Exception.Message)"
    throw
}
