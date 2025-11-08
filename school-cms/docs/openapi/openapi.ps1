param(
  [string]$Command
)

$ErrorActionPreference = "Stop"

# Resolve script directory
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Definition
$OpenApiYml = Join-Path $ScriptDir "openapi.yml"
$BuildDir = Join-Path $ScriptDir "build"
$BundledJson = Join-Path $BuildDir "openapi.bundled.json"

function Ensure-Command($cmd, $package) {
  if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) {
    Write-Host "$cmd not found. Installing..."
    npm install -g $package
  }
}

Ensure-Command "redocly" "@redocly/cli"
Ensure-Command "spectral" "@stoplight/spectral-cli"

switch ($Command) {
  "lint" {
    redocly lint $OpenApiYml
  }
  "build" {
    if (-not (Test-Path $BuildDir)) {
      New-Item -ItemType Directory -Path $BuildDir | Out-Null
    }
    redocly bundle $OpenApiYml -o $BundledJson
  }
  "spectral-lint" {
    spectral lint $BundledJson
  }
  "check" {
    if (-not (Test-Path $BuildDir)) {
      New-Item -ItemType Directory -Path $BuildDir | Out-Null
    }
    redocly bundle $OpenApiYml -o $BundledJson
    spectral lint $BundledJson
  }
  Default {
    Write-Host "Usage: .\openapi.ps1 {lint|build|spectral-lint|check}"
    exit 1
  }
}
