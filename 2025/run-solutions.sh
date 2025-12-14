#!/usr/bin/bash

set -euo pipefail

moanChangeDirectoryThenExit()
{
    local dirName="$1"
    echo "Failed to change directory to '${dirName}' - quitting."
    exit 1
}

scriptAPADN="$( dirname "$(readlink -f "$0")" )"

for dir in {01..12}
do
    questionRPADN="${scriptAPADN}/${dir}"

    if [[ ! -d "$questionRPADN" ]]; then
        echo "[SKIP] $dir (missing directory)"
        continue
    fi
    if [[ ! -f "${questionRPADN}/answer.php" ]]; then
        echo "[SKIP] $dir (missing answer.php)"
        continue
    fi

    echo "=== $dir ==="
    (
        cd "$questionRPADN" || moanChangeDirectoryThenExit "${questionRPADN}"
        php answer.php
    )
    echo
done
