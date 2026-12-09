param(
    [switch]$Fast,
    [switch]$Santai,
    [switch]$Headless,
    [int]$Slow = 260,
    [int]$Pause = 900,
    [int]$Port = 8018
)

$argsList = @('scripts/e2e/run-all-levels-e2e.mjs', "--port=$Port", "--slow=$Slow", "--pause=$Pause")
if ($Fast) { $argsList += '--fast' }
if ($Santai) { $argsList += '--santai' }
if ($Headless) { $argsList += '--headless' }

& node @argsList
exit $LASTEXITCODE
