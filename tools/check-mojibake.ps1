param(
    [string]$Root = "."
)

$ErrorActionPreference = "Stop"

$extensions = @("*.php", "*.js", "*.json", "*.css", "*.html", "*.md", "*.txt")

$python = Get-Command python -ErrorAction SilentlyContinue

if ($python) {
    $pythonScript = @'
from pathlib import Path
import sys

try:
    from ftfy import fix_text
except Exception:
    sys.exit(3)

root = Path(sys.argv[1]).resolve()
extensions = {".php", ".js", ".json", ".css", ".html", ".md", ".txt"}
excluded = {"vendor", "node_modules", ".kilocode"}

hits = []

for path in root.rglob("*"):
    if not path.is_file() or path.suffix.lower() not in extensions:
        continue
    if any(part in excluded for part in path.parts):
        continue
    try:
        text = path.read_text(encoding="utf-8")
    except Exception:
        continue
    if fix_text(text) != text:
        hits.append(str(path))

if hits:
    for item in hits:
        print(item)
    sys.exit(1)
'@

    $tmpFile = [System.IO.Path]::GetTempFileName()
    try {
        Set-Content -LiteralPath $tmpFile -Value $pythonScript -Encoding UTF8
        $output = & $python.Source $tmpFile (Resolve-Path $Root) 2>$null
        $pythonExitCode = $LASTEXITCODE

        if ($pythonExitCode -eq 1) {
            Write-Host "Possible mojibake detected:" -ForegroundColor Red
            $output | Where-Object { -not [string]::IsNullOrWhiteSpace($_) } | ForEach-Object {
                [PSCustomObject]@{
                    File = [string]$_
                    Pattern = "ftfy"
                }
            } | Sort-Object File | Format-Table -AutoSize
            exit 1
        }

        if ($pythonExitCode -eq 0) {
            Write-Host "No obvious mojibake patterns found." -ForegroundColor Green
            exit 0
        }
    } finally {
        Remove-Item -LiteralPath $tmpFile -ErrorAction SilentlyContinue
    }
}

$patterns = @(
    "�",
    "Ð",
    "Ñ",
    "Â",
    "Ã",
    "в…"
)

$files = Get-ChildItem -Path $Root -Recurse -File -Include $extensions |
    Where-Object {
        $_.FullName -notmatch "\\vendor\\" -and
        $_.FullName -notmatch "\\node_modules\\" -and
        $_.FullName -notmatch "\\.kilocode\\"
    }

$hits = @()

foreach ($file in $files) {
    $content = Get-Content -LiteralPath $file.FullName -Raw -ErrorAction SilentlyContinue
    if ($null -eq $content) {
        continue
    }

    foreach ($pattern in $patterns) {
        if ($content -like "*$pattern*") {
            $hits += [PSCustomObject]@{
                File = $file.FullName
                Pattern = $pattern
            }
            break
        }
    }
}

if ($hits.Count -gt 0) {
    Write-Host "Possible mojibake detected:" -ForegroundColor Red
    $hits | Sort-Object File | Format-Table -AutoSize
    exit 1
}

Write-Host "No obvious mojibake patterns found." -ForegroundColor Green
