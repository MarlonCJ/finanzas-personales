$ErrorActionPreference = 'Stop'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ProjectRoot = Split-Path -Parent (Split-Path -Parent $ScriptDir)
$OutDir = Join-Path $ProjectRoot 'instaladores\android'
$ApkOut = Join-Path $OutDir 'Fynanzia.apk'
$LegacyApk = Join-Path $OutDir 'FinanzasPersonales.apk'

Write-Host "Compilando Fynanzia.apk mediante Docker..." -ForegroundColor Cyan

# Copiar icono oficial al proyecto Android
$IconSrc = Join-Path $ProjectRoot 'public\icons\icon-192.png'
$MipmapDir = Join-Path $ScriptDir 'app\src\main\res\mipmap-xxxhdpi'
New-Item -ItemType Directory -Path $MipmapDir -Force | Out-Null
Copy-Item $IconSrc (Join-Path $MipmapDir 'ic_launcher.png') -Force

# Construir imagen Docker que compila el APK firmado
docker build -t fynanzia-android-builder $ScriptDir
if ($LASTEXITCODE -ne 0) { throw "Error compilando el APK en Docker." }

# Extraer el APK compilado desde el contenedor
New-Item -ItemType Directory -Path $OutDir -Force | Out-Null
if (Test-Path $LegacyApk) { Remove-Item $LegacyApk -Force -ErrorAction SilentlyContinue }
$ContainerId = docker create fynanzia-android-builder
try {
    docker cp "${ContainerId}:/project/app/build/outputs/apk/release/app-release.apk" $ApkOut
    if ($LASTEXITCODE -ne 0) { throw "No se pudo extraer el APK compilado." }
} finally {
    docker rm $ContainerId | Out-Null
}

Write-Host "APK generado correctamente en: $ApkOut" -ForegroundColor Green
