#!/bin/bash
# Linux host probe. No credentials, writes, or outbound notifications.
set -euo pipefail
assess() {
    local disk=$1 memory=$2 cpu=$3 service=$4 age=$5 result=0
    if (( disk >= 80 )); then echo 'Disk usage at least 80%'; result=1; fi
    if (( memory < 15 )); then echo 'Available RAM below 15%'; result=1; fi
    if (( cpu >= 90 )); then echo 'CPU busy at least 90%'; result=1; fi
    if [[ $service != up ]]; then echo 'Service check failed'; result=1; fi
    if (( age < 0 || age > 108000 )); then echo 'Backup missing or stale'; result=1; fi
    return "$result"
}
sample_cpu() {
    awk '/^cpu /{print $2+$3+$4+$5+$6+$7+$8+$9, $5+$6; exit}' /proc/stat
}
measure_cpu() {
    local total idle next rest
    read -r total idle < <(sample_cpu)
    sleep 5
    read -r next rest < <(sample_cpu)
    ((next > total)) || return 2
    echo "$((100*(next-total-rest+idle)/(next-total)))"
}
check_services() {
    systemctl is-active --quiet caddy || return 1
    systemctl is-active --quiet docker || return 1
    curl -fsS --max-time 5 http://127.0.0.1:18082/en | grep -F 'boekhouding.shivacomputers.nl' >/dev/null
}
probe() {
    local disk memory cpu state=down age=-1
    disk=$(df -P / | awk 'NR==2 {sub(/%/,"",$5); print $5}')
    memory=$(awk '/^MemTotal:/{t=$2} /^MemAvailable:/{if(t) print int(100*$2/t)}' /proc/meminfo)
    cpu=$(measure_cpu)
    [[ $disk =~ ^[0-9]+$ && $memory =~ ^[0-9]+$ && $cpu =~ ^[0-9]+$ ]] || return 2
    if check_services; then state=up; fi
    if [[ -f ${BACKUP_RECEIPT:-} ]]; then
        age=$(($(date +%s)-$(stat -c %Y "$BACKUP_RECEIPT")))
    fi
    assess "$disk" "$memory" "$cpu" "$state" "$age"
}
if [[ ${BASH_SOURCE[0]} == "$0" ]]; then probe; fi
