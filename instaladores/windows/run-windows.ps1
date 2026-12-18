$ErrorActionPreference = 'SilentlyContinue'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$SystemDir = Split-Path -Parent (Split-Path -Parent $ScriptDir)
$PublicDir = Join-Path $SystemDir 'public'
$ServerRouter = Join-Path $SystemDir 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$ProfileDir = Join-Path $SystemDir 'storage\app\browser-profile'

# Buscar PHP en PATH o en XAMPP
$PhpCmd = Get-Command php -ErrorAction SilentlyContinue
if (-not $PhpCmd -and (Test-Path 'C:\xampp\php\php.exe')) {
    $env:PATH = "C:\xampp\php;$env:PATH"
    $PhpCmd = Get-Command php -ErrorAction SilentlyContinue
}

if (-not $PhpCmd) {
    Add-Type -AssemblyName System.Windows.Forms
    [System.Windows.Forms.MessageBox]::Show(
        "No se encontro PHP en este equipo.`nInstala PHP 8.4 desde https://php.new/windows o XAMPP y vuelve a abrir el instalador.",
        "Fynanzia",
        [System.Windows.Forms.MessageBoxButtons]::OK,
        [System.Windows.Forms.MessageBoxIcon]::Warning
    ) | Out-Null
    exit 1
}

# Preparar .env y APP_KEY si falta
$EnvPath = Join-Path $SystemDir '.env'
if (-not (Test-Path $EnvPath)) {
    Copy-Item (Join-Path $SystemDir '.env.example') $EnvPath -Force
}

$EnvContent = Get-Content $EnvPath -Raw -ErrorAction SilentlyContinue
if ($EnvContent -notmatch '(?m)^APP_KEY=base64:') {
    Start-Process -FilePath $PhpCmd.Source -ArgumentList 'artisan','key:generate','--force' -WorkingDirectory $SystemDir -WindowStyle Hidden -Wait
}

# Preparar SQLite portable si no existe
$SqlitePath = Join-Path $SystemDir 'database\database.sqlite'
if (-not (Test-Path $SqlitePath)) {
    Start-Process -FilePath $PhpCmd.Source -ArgumentList 'artisan','finance:prepare-portable' -WorkingDirectory $SystemDir -WindowStyle Hidden -Wait
}

# Instalar dependencias si faltan (primera ejecucion en clon limpio)
if (-not (Test-Path (Join-Path $SystemDir 'vendor\autoload.php'))) {
    Start-Process -FilePath 'cmd.exe' -ArgumentList '/c','composer install --no-interaction --prefer-dist' -WorkingDirectory $SystemDir -Wait
}
if (-not (Test-Path (Join-Path $SystemDir 'public\build\manifest.json'))) {
    Start-Process -FilePath 'cmd.exe' -ArgumentList '/c','npm install && npm run build' -WorkingDirectory $SystemDir -Wait
}

# Detectar si Fynanzia ya está instalado (installed.lock o base en C:\Fynanzia\finanzas.sqlite)
$LockFile = Join-Path $SystemDir 'storage\app\installed.lock'
$SystemDrive = if ($env:SystemDrive) { $env:SystemDrive } else { 'C:' }
$DefaultDb = Join-Path $SystemDrive 'Fynanzia\finanzas.sqlite'
if ((Test-Path $LockFile) -or ((Test-Path $DefaultDb) -and ((Get-Item $DefaultDb).Length -gt 0))) {
    $TargetUrl = 'http://127.0.0.1:8000/'
    $WinW = 1280
    $WinH = 820
} else {
    $TargetUrl = 'http://127.0.0.1:8000/instalar'
    $WinW = 980
    $WinH = 680
}

# Calcular posición centrada en la pantalla principal (área útil sin barra de tareas)
Add-Type -AssemblyName System.Windows.Forms -ErrorAction SilentlyContinue
$WorkArea = [System.Windows.Forms.Screen]::PrimaryScreen.WorkingArea
if ($WorkArea -and $WorkArea.Width -gt 0 -and $WorkArea.Height -gt 0) {
    $WinW = [Math]::Min($WinW, $WorkArea.Width - 40)
    $WinH = [Math]::Min($WinH, $WorkArea.Height - 40)
    $PosX = $WorkArea.X + [Math]::Max(0, [int](($WorkArea.Width - $WinW) / 2))
    $PosY = $WorkArea.Y + [Math]::Max(0, [int](($WorkArea.Height - $WinH) / 2))
} else {
    $PosX = 160
    $PosY = 80
}
$WinSize = "$WinW,$WinH"
$WinPos = "$PosX,$PosY"

# Liberar puerto 8000 si quedo alguna instancia previa
$Existing = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if ($Existing) {
    $Existing | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    Start-Sleep -Milliseconds 300
}

# Iniciar servidor PHP embebido oculto (no muere al escribir .env)
$PhpProc = Start-Process -FilePath $PhpCmd.Source `
    -ArgumentList '-S','0.0.0.0:8000',$ServerRouter `
    -WorkingDirectory $PublicDir `
    -WindowStyle Hidden `
    -PassThru

try {
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 200
        $listen = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
        if ($listen) { break }
    }

    if (-not (Test-Path $ProfileDir)) {
        New-Item -ItemType Directory -Path $ProfileDir -Force | Out-Null
    }

    $BrowserExe = @(
        "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Microsoft\Edge\Application\msedge.exe",
        "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
        "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe"
    ) | Where-Object { Test-Path $_ } | Select-Object -First 1

    if ($BrowserExe) {
        $BrowserArgs = @(
            "--app=$TargetUrl",
            "--window-size=$WinSize",
            "--window-position=$WinPos",
            "--user-data-dir=$ProfileDir",
            "--no-first-run",
            "--no-default-browser-check"
        )
        $BrowserProc = Start-Process -FilePath $BrowserExe -ArgumentList $BrowserArgs -PassThru

        # Asegurar centrado exacto con Win32 una vez creada la ventana (incluso si el perfil guardó otra posición)
        try {
            Add-Type -TypeDefinition 'using System; using System.Runtime.InteropServices; public static class FynanziaWinCenter { [DllImport("user32.dll")] public static extern bool MoveWindow(IntPtr hWnd, int X, int Y, int nWidth, int nHeight, bool bRepaint); }' -ErrorAction SilentlyContinue
            for ($w = 0; $w -lt 25; $w++) {
                Start-Sleep -Milliseconds 120
                if ($BrowserProc.HasExited) { break }
                $BrowserProc.Refresh()
                if ($BrowserProc.MainWindowHandle -ne [IntPtr]::Zero) {
                    [FynanziaWinCenter]::MoveWindow($BrowserProc.MainWindowHandle, $PosX, $PosY, $WinW, $WinH, $true) | Out-Null
                    break
                }
            }
        } catch {}

        $BrowserProc.WaitForExit()
    } else {
        Start-Process $TargetUrl
        Wait-Process -Id $PhpProc.Id
    }
} finally {
    if ($PhpProc -and -not $PhpProc.HasExited) {
        Stop-Process -Id $PhpProc.Id -Force -ErrorAction SilentlyContinue
    }
    $Leftover = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
    if ($Leftover) {
        $Leftover | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
    }
}
