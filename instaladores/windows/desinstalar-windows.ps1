Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

[System.Windows.Forms.Application]::EnableVisualStyles()

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$SystemDir = Split-Path -Parent (Split-Path -Parent $ScriptDir)
$IconPath = Join-Path $SystemDir 'public\icons\app.ico'
$LogoPath = Join-Path $SystemDir 'public\icons\icon-192.png'
$SystemDrive = if ($env:SystemDrive) { $env:SystemDrive } else { 'C:' }
$DefaultDataDir = Join-Path $SystemDrive 'Fynanzia'

# Detectar carpeta de datos configurada actualmente en .env (si existe)
$ConfiguredDataDir = $null
$EnvPath = Join-Path $SystemDir '.env'
if (Test-Path $EnvPath) {
    $envText = Get-Content $EnvPath -Raw -ErrorAction SilentlyContinue
    if ($envText -match '(?m)^DB_DATABASE="?([^"\r\n]+)"?') {
        $dbVal = $Matches[1].Trim()
        if ($dbVal -match '\.sqlite$') {
            $parent = Split-Path -Parent ($dbVal -replace '/', '\')
            if ($parent -and (Test-Path $parent)) {
                $ConfiguredDataDir = $parent
            }
        }
    }
}

# Colores corporativos Fynanzia
$ColorNavy      = [System.Drawing.Color]::FromArgb(7, 26, 63)
$ColorNavyBtn   = [System.Drawing.Color]::FromArgb(10, 42, 102)
$ColorMint      = [System.Drawing.Color]::FromArgb(0, 196, 140)
$ColorBg        = [System.Drawing.Color]::FromArgb(248, 250, 252)
$ColorCard      = [System.Drawing.Color]::White
$ColorBorder    = [System.Drawing.Color]::FromArgb(226, 232, 240)
$ColorText      = [System.Drawing.Color]::FromArgb(15, 23, 42)
$ColorMuted     = [System.Drawing.Color]::FromArgb(100, 116, 139)
$ColorDanger    = [System.Drawing.Color]::FromArgb(190, 18, 60)

# Ventana principal
$Form = New-Object System.Windows.Forms.Form
$Form.Text = 'Desinstalar Fynanzia'
$Form.Size = New-Object System.Drawing.Size(540, 435)
$Form.StartPosition = 'CenterScreen'
$Form.FormBorderStyle = 'FixedDialog'
$Form.MaximizeBox = $false
$Form.BackColor = $ColorBg
$Form.Font = New-Object System.Drawing.Font('Segoe UI', 9.5)
if (Test-Path $IconPath) {
    try { $Form.Icon = New-Object System.Drawing.Icon($IconPath) } catch {}
}

# Encabezado corporativo Navy Fynanzia
$Header = New-Object System.Windows.Forms.Panel
$Header.Dock = 'Top'
$Header.Height = 76
$Header.BackColor = $ColorNavy

$AccentBar = New-Object System.Windows.Forms.Panel
$AccentBar.Dock = 'Bottom'
$AccentBar.Height = 4
$AccentBar.BackColor = $ColorMint
$Header.Controls.Add($AccentBar)

if (Test-Path $LogoPath) {
    $Pic = New-Object System.Windows.Forms.PictureBox
    $Pic.Image = [System.Drawing.Image]::FromFile($LogoPath)
    $Pic.SizeMode = 'Zoom'
    $Pic.BackColor = [System.Drawing.Color]::White
    $Pic.Location = New-Object System.Drawing.Point(20, 14)
    $Pic.Size = New-Object System.Drawing.Size(44, 44)
    $Header.Controls.Add($Pic)
}

$TitleLbl = New-Object System.Windows.Forms.Label
$TitleLbl.Text = 'Desinstalar Fynanzia'
$TitleLbl.ForeColor = [System.Drawing.Color]::White
$TitleLbl.Font = New-Object System.Drawing.Font('Segoe UI', 14, [System.Drawing.FontStyle]::Bold)
$TitleLbl.Location = New-Object System.Drawing.Point(76, 13)
$TitleLbl.AutoSize = $true
$Header.Controls.Add($TitleLbl)

$SubLbl = New-Object System.Windows.Forms.Label
$SubLbl.Text = 'PulsoDigitalWeb · Selecciona cómo deseas desinstalar la aplicación'
$SubLbl.ForeColor = [System.Drawing.Color]::FromArgb(203, 213, 225)
$SubLbl.Font = New-Object System.Drawing.Font('Segoe UI', 8.5)
$SubLbl.Location = New-Object System.Drawing.Point(78, 41)
$SubLbl.AutoSize = $true
$Header.Controls.Add($SubLbl)

$Form.Controls.Add($Header)

# Tarjeta Opción 1: Solo programa (conservar carpetas)
$CardKeep = New-Object System.Windows.Forms.Panel
$CardKeep.Location = New-Object System.Drawing.Point(22, 96)
$CardKeep.Size = New-Object System.Drawing.Size(480, 96)
$CardKeep.BackColor = $ColorCard
$CardKeep.BorderStyle = 'FixedSingle'

$RadioKeep = New-Object System.Windows.Forms.RadioButton
$RadioKeep.Text = 'Desinstalar programa y conservar carpetas de datos'
$RadioKeep.Font = New-Object System.Drawing.Font('Segoe UI', 10, [System.Drawing.FontStyle]::Bold)
$RadioKeep.ForeColor = $ColorNavyBtn
$RadioKeep.Location = New-Object System.Drawing.Point(14, 12)
$RadioKeep.Size = New-Object System.Drawing.Size(450, 24)
$RadioKeep.Checked = $true
$CardKeep.Controls.Add($RadioKeep)

$DescKeep = New-Object System.Windows.Forms.Label
$DescKeep.Text = 'Detiene Fynanzia, quita el acceso directo del Escritorio y el registro de Windows, pero conserva intactas tus carpetas de datos y copias de seguridad.'
$DescKeep.ForeColor = $ColorMuted
$DescKeep.Font = New-Object System.Drawing.Font('Segoe UI', 8.75)
$DescKeep.Location = New-Object System.Drawing.Point(34, 40)
$DescKeep.Size = New-Object System.Drawing.Size(430, 44)
$CardKeep.Controls.Add($DescKeep)

$Form.Controls.Add($CardKeep)

# Tarjeta Opción 2: Eliminación completa
$CardFull = New-Object System.Windows.Forms.Panel
$CardFull.Location = New-Object System.Drawing.Point(22, 204)
$CardFull.Size = New-Object System.Drawing.Size(480, 108)
$CardFull.BackColor = $ColorCard
$CardFull.BorderStyle = 'FixedSingle'

$RadioFull = New-Object System.Windows.Forms.RadioButton
$RadioFull.Text = 'Eliminación completa (borrar programa y todas las carpetas)'
$RadioFull.Font = New-Object System.Drawing.Font('Segoe UI', 10, [System.Drawing.FontStyle]::Bold)
$RadioFull.ForeColor = $ColorDanger
$RadioFull.Location = New-Object System.Drawing.Point(14, 12)
$RadioFull.Size = New-Object System.Drawing.Size(455, 24)
$CardFull.Controls.Add($RadioFull)

$FoldersPreview = $DefaultDataDir
if ($ConfiguredDataDir -and ($ConfiguredDataDir -ne $DefaultDataDir)) {
    $FoldersPreview = "$DefaultDataDir y $ConfiguredDataDir"
}

$DescFull = New-Object System.Windows.Forms.Label
$DescFull.Text = "Elimina el acceso directo, registro de Windows, configuración local y TODAS las carpetas creadas ($FoldersPreview, copias y perfil del navegador). Esta acción no se puede deshacer."
$DescFull.ForeColor = $ColorMuted
$DescFull.Font = New-Object System.Drawing.Font('Segoe UI', 8.75)
$DescFull.Location = New-Object System.Drawing.Point(34, 40)
$DescFull.Size = New-Object System.Drawing.Size(430, 58)
$CardFull.Controls.Add($DescFull)

$Form.Controls.Add($CardFull)

# Sincronizar radios entre tarjetas distintas
$RadioKeep.Add_Click({ $RadioFull.Checked = $false })
$RadioFull.Add_Click({ $RadioKeep.Checked = $false })
$CardKeep.Add_Click({ $RadioKeep.Checked = $true; $RadioFull.Checked = $false })
$CardFull.Add_Click({ $RadioFull.Checked = $true; $RadioKeep.Checked = $false })

# Estado inferior
$StatusLbl = New-Object System.Windows.Forms.Label
$StatusLbl.Text = ''
$StatusLbl.ForeColor = $ColorNavyBtn
$StatusLbl.Font = New-Object System.Drawing.Font('Segoe UI', 9, [System.Drawing.FontStyle]::Bold)
$StatusLbl.Location = New-Object System.Drawing.Point(22, 322)
$StatusLbl.Size = New-Object System.Drawing.Size(480, 22)
$Form.Controls.Add($StatusLbl)

# Botones inferiores
$BtnCancel = New-Object System.Windows.Forms.Button
$BtnCancel.Text = 'Cancelar'
$BtnCancel.Location = New-Object System.Drawing.Point(244, 350)
$BtnCancel.Size = New-Object System.Drawing.Size(115, 34)
$BtnCancel.BackColor = [System.Drawing.Color]::White
$BtnCancel.FlatStyle = 'Flat'
$BtnCancel.Add_Click({ $Form.Close() })
$Form.Controls.Add($BtnCancel)

$BtnUninstall = New-Object System.Windows.Forms.Button
$BtnUninstall.Text = 'Desinstalar ahora'
$BtnUninstall.Location = New-Object System.Drawing.Point(367, 350)
$BtnUninstall.Size = New-Object System.Drawing.Size(135, 34)
$BtnUninstall.BackColor = $ColorNavyBtn
$BtnUninstall.ForeColor = [System.Drawing.Color]::White
$BtnUninstall.FlatStyle = 'Flat'
$BtnUninstall.Font = New-Object System.Drawing.Font('Segoe UI', 9.5, [System.Drawing.FontStyle]::Bold)

$BtnUninstall.Add_Click({
    $isFull = $RadioFull.Checked
    $confirmMsg = if ($isFull) {
        "¿Seguro que deseas realizar una ELIMINACIÓN COMPLETA de Fynanzia?`n`nSe borrarán el programa, accesos directos y TODAS las carpetas de datos creadas ($FoldersPreview)."
    } else {
        "¿Seguro que deseas desinstalar Fynanzia de este equipo?`n`nTus carpetas de datos y copias de seguridad se conservarán intactas."
    }

    $ans = [System.Windows.Forms.MessageBox]::Show(
        $confirmMsg,
        'Fynanzia — Confirmar desinstalación',
        [System.Windows.Forms.MessageBoxButtons]::YesNo,
        $(if ($isFull) { [System.Windows.Forms.MessageBoxIcon]::Warning } else { [System.Windows.Forms.MessageBoxIcon]::Question })
    )
    if ($ans -ne [System.Windows.Forms.DialogResult]::Yes) { return }

    $BtnUninstall.Enabled = $false
    $BtnCancel.Enabled = $false
    $StatusLbl.Text = 'Deteniendo Fynanzia y limpiando componentes...'
    $Form.Refresh()

    try {
        # 1. Detener servidor local en puerto 8000 y ventana de Fynanzia si están abiertos
        $conns = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
        if ($conns) {
            $conns | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
            Start-Sleep -Milliseconds 400
        }
        Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
            Where-Object { $_.CommandLine -and ($_.CommandLine -like '*storage\app\browser-profile*') } |
            ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
        Start-Sleep -Milliseconds 300

        # 2. Eliminar accesos directos en Escritorio local, OneDrive y Público
        $desktops = @(
            [Environment]::GetFolderPath('Desktop'),
            [Environment]::GetFolderPath('CommonDesktopDirectory'),
            (Join-Path $env:USERPROFILE 'OneDrive\Desktop'),
            (Join-Path $env:USERPROFILE 'OneDrive\Escritorio')
        ) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -Unique

        foreach ($d in $desktops) {
            foreach ($name in @('Fynanzia.lnk', 'Finanzas Personales.lnk')) {
                $lnk = Join-Path $d $name
                if (Test-Path $lnk) { Remove-Item $lnk -Force -ErrorAction SilentlyContinue }
            }
        }

        # 3. Eliminar entrada del Panel de Control / Aplicaciones instaladas
        $regPath = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\FinanzasPersonales'
        if (Test-Path $regPath) {
            Remove-Item -Path $regPath -Recurse -Force -ErrorAction SilentlyContinue
        }

        # 4. Limpiar lock y .env
        foreach ($rel in @('storage\app\installed.lock', '.env')) {
            $p = Join-Path $SystemDir $rel
            if (Test-Path $p) { Remove-Item $p -Force -ErrorAction SilentlyContinue }
        }

        # 5. Si eligió eliminación completa, borrar carpetas de datos, copias y perfil de navegador
        if ($isFull) {
            $dirsToDelete = @($DefaultDataDir)
            if ($ConfiguredDataDir -and ($ConfiguredDataDir -ne $SystemDir) -and ($ConfiguredDataDir -notlike "$SystemDir*")) {
                $dirsToDelete += $ConfiguredDataDir
            }
            $dirsToDelete += (Join-Path $SystemDir 'storage\app\browser-profile')
            $dirsToDelete += (Join-Path $env:USERPROFILE 'Documents\FinanzasPersonales')

            foreach ($dir in ($dirsToDelete | Select-Object -Unique)) {
                if ($dir -and (Test-Path $dir)) {
                    Remove-Item -Path $dir -Recurse -Force -ErrorAction SilentlyContinue
                }
            }

            foreach ($extraFile in @(
                (Join-Path $SystemDir 'database\database.sqlite'),
                (Join-Path $SystemDir 'storage\app\private\fynanzia-version.json'),
                (Join-Path $SystemDir 'storage\app\private\fynanzia-update-history.json')
            )) {
                if (Test-Path $extraFile) { Remove-Item -Path $extraFile -Force -ErrorAction SilentlyContinue }
            }
        }

        [System.Media.SystemSounds]::Asterisk.Play()
        $StatusLbl.ForeColor = [System.Drawing.Color]::FromArgb(5, 150, 105)
        $StatusLbl.Text = if ($isFull) {
            '✓ Eliminación completa finalizada correctamente.'
        } else {
            '✓ Fynanzia desinstalado. Tus carpetas de datos se conservaron.'
        }

        [System.Windows.Forms.MessageBox]::Show(
            $(if ($isFull) {
                "Fynanzia y todas sus carpetas de datos fueron eliminados correctamente."
            } else {
                "Fynanzia fue desinstalado correctamente.`nTus carpetas de datos y copias de seguridad se conservaron seguras."
            }),
            'Fynanzia — Desinstalación completada',
            [System.Windows.Forms.MessageBoxButtons]::OK,
            [System.Windows.Forms.MessageBoxIcon]::Information
        ) | Out-Null

        $Form.Close()
    } catch {
        [System.Media.SystemSounds]::Hand.Play()
        $StatusLbl.ForeColor = $ColorDanger
        $StatusLbl.Text = 'Error al desinstalar: ' + $_.Exception.Message
        $BtnUninstall.Enabled = $true
        $BtnCancel.Enabled = $true
    }
})

$Form.Controls.Add($BtnUninstall)
[void]$Form.ShowDialog()
