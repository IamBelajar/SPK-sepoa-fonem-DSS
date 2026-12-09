<#
.SYNOPSIS
    Salin skill terpilih atau preset dari catalog ke folder .agents\skills\ pada project target.

.EXAMPLE
    .\scripts\apply-skills.ps1 -List

.EXAMPLE
    .\scripts\apply-skills.ps1 -TargetProject "D:\Projects\my-app" -Preset laravel-react-mysql-lean

.EXAMPLE
    .\scripts\apply-skills.ps1 -TargetProject "D:\Projects\my-app" -Preset core-superpowers -Skills "nextjs-app-router-patterns,postgresql"
#>
[CmdletBinding()]
param(
    [string]$TargetProject,
    [string[]]$Preset = @(),
    [string[]]$Skills = @(),
    [switch]$List,
    [switch]$Force,
    [switch]$DryRun
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$RepoRoot = Split-Path -Parent $PSScriptRoot
$CatalogDir = Join-Path $RepoRoot "catalog"
$PresetsDir = Join-Path $RepoRoot "presets"

function Get-SkillCatalogIndex {
    if (-not (Test-Path $CatalogDir)) {
        throw "Folder catalog tidak ditemukan: $CatalogDir"
    }
    $index = @{}
    $categories = Get-ChildItem -Path $CatalogDir -Directory | Sort-Object Name
    foreach ($cat in $categories) {
        $skillDirs = Get-ChildItem -Path $cat.FullName -Directory | Sort-Object Name
        foreach ($sk in $skillDirs) {
            $skillFile = Join-Path $sk.FullName "SKILL.md"
            if (-not (Test-Path $skillFile)) {
                continue
            }
            if ($index.ContainsKey($sk.Name)) {
                throw "Nama skill duplikat di catalog: $($sk.Name)"
            }
            $index[$sk.Name] = [PSCustomObject]@{
                Name     = $sk.Name
                Category = $cat.Name
                Path     = $sk.FullName
            }
        }
    }
    return $index
}

function Read-PresetSkills {
    param([string]$PresetName)
    $cleanName = $PresetName -replace '\.txt$', ''
    $presetPath = Join-Path $PresetsDir "$cleanName.txt"
    if (-not (Test-Path $presetPath)) {
        throw "Preset '$PresetName' tidak ditemukan di $PresetsDir"
    }
    $items = @()
    foreach ($line in Get-Content -Path $presetPath -Encoding UTF8) {
        $trimmed = $line.Trim()
        if ($trimmed -eq "" -or $trimmed.StartsWith("#")) {
            continue
        }
        $items += $trimmed
    }
    return $items
}

$catalog = Get-SkillCatalogIndex

if ($List) {
    Write-Host "=== PRESETS TERSEDIA ($PresetsDir) ===" -ForegroundColor Cyan
    if (Test-Path $PresetsDir) {
        foreach ($p in (Get-ChildItem -Path $PresetsDir -Filter "*.txt" | Sort-Object Name)) {
            $count = (Read-PresetSkills -PresetName $p.BaseName).Count
            Write-Host ("  - {0} ({1} skills)" -f $p.BaseName, $count)
        }
    }
    Write-Host ""
    Write-Host "=== CATALOG SKILLS ($CatalogDir) ===" -ForegroundColor Cyan
    $grouped = $catalog.Values | Group-Object Category | Sort-Object Name
    foreach ($g in $grouped) {
        Write-Host "[$($g.Name)] ($($g.Count))" -ForegroundColor Yellow
        $names = ($g.Group | Sort-Object Name | ForEach-Object { $_.Name }) -join ", "
        Write-Host "  $names"
    }
    exit 0
}

if (-not $TargetProject) {
    $TargetProject = Read-Host "Masukkan path folder project tujuan (mis. D:\Projects\app-baru)"
    if (-not $TargetProject) {
        throw "Path TargetProject wajib diisi."
    }
}

if (-not $Preset -and -not $Skills) {
    Write-Host "Preset tersedia:" -ForegroundColor Cyan
    Get-ChildItem -Path $PresetsDir -Filter "*.txt" | Sort-Object Name | ForEach-Object {
        Write-Host "  - $($_.BaseName)"
    }
    $chosen = Read-Host "Masukkan nama preset (kosongkan jika hanya ingin memilih skill manual)"
    if ($chosen) {
        $Preset = $chosen -split ',' | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" }
    }
    $extra = Read-Host "Tambahan skill manual dipisah koma (opsional, Enter untuk lewati)"
    if ($extra) {
        $Skills = $extra -split ',' | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" }
    }
}

$requested = New-Object System.Collections.Generic.List[string]
if ($Preset) {
    foreach ($p in $Preset) {
        if (-not $p) { continue }
        foreach ($s in (Read-PresetSkills -PresetName $p)) {
            if (-not $requested.Contains($s)) {
                $requested.Add($s)
            }
        }
    }
}
if ($Skills) {
    foreach ($s in $Skills) {
        if (-not $s) { continue }
        foreach ($part in ($s -split ',')) {
            $clean = $part.Trim()
            if ($clean -and -not $requested.Contains($clean)) {
                $requested.Add($clean)
            }
        }
    }
}

if ($requested.Count -eq 0) {
    throw "Tidak ada preset atau skill yang dipilih."
}

$missing = @($requested | Where-Object { -not $catalog.ContainsKey($_) })
if ($missing.Count -gt 0) {
    throw "Skill berikut tidak ditemukan di catalog: $($missing -join ', '). Jalankan dengan -List untuk melihat daftar skill."
}

$resolvedTarget = Resolve-Path -LiteralPath $TargetProject -ErrorAction SilentlyContinue
$baseProjectPath = if ($resolvedTarget) { $resolvedTarget.ProviderPath } else { $TargetProject }
$destSkillsRoot = Join-Path $baseProjectPath ".agents\skills"

if (-not $DryRun) {
    New-Item -ItemType Directory -Path $destSkillsRoot -Force | Out-Null
}

$copied = 0
$skipped = 0
foreach ($skillName in $requested) {
    $srcDir = $catalog[$skillName].Path
    $dstDir = Join-Path $destSkillsRoot $skillName
    if (Test-Path $dstDir) {
        if ($Force) {
            if ($DryRun) {
                Write-Host "[DRY-RUN] Overwrite: $skillName -> $dstDir" -ForegroundColor DarkYellow
            } else {
                Remove-Item -Path $dstDir -Recurse -Force
                Copy-Item -Path $srcDir -Destination $dstDir -Recurse -Force
                Write-Host "[OVERWRITE] $skillName" -ForegroundColor Yellow
            }
            $copied++
        } else {
            Write-Host "[SKIP] $skillName (sudah ada, gunakan -Force untuk menimpa)" -ForegroundColor DarkGray
            $skipped++
        }
    } else {
        if ($DryRun) {
            Write-Host "[DRY-RUN] Copy: $skillName -> $dstDir" -ForegroundColor Green
        } else {
            Copy-Item -Path $srcDir -Destination $dstDir -Recurse -Force
            Write-Host "[COPY] $skillName" -ForegroundColor Green
        }
        $copied++
    }
}

Write-Host ""
Write-Host "Selesai! Target: $destSkillsRoot | Disalin: $copied | Dilewati: $skipped" -ForegroundColor Cyan
