#!/bin/bash
set -euo pipefail
source ops/vps/health.sh
assess 79 15 89 up 108000
for sample in '80 50 0 up 1' '1 14 0 up 1' '1 50 90 up 1' '1 50 0 down 1' '1 50 0 up -1' '1 50 0 up 108001'; do
    read -r -a metrics <<< "$sample"
    if assess "${metrics[@]}"; then exit 1; fi
done
echo 'Health threshold checks passed'
