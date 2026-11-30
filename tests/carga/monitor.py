#!/usr/bin/env python3
"""Cada segundo: CPU % real (delta de utime+stime) y RAM (RSS) de los procesos PHP
del servidor, más la CPU total del equipo. Uso: monitor.py salida.csv"""
import os, sys, time
HZ = os.sysconf('SC_CLK_TCK'); NCPU = os.cpu_count()
def php():
    out = {}
    for p in os.listdir('/proc'):
        if not p.isdigit(): continue
        try:
            with open(f'/proc/{p}/stat') as f: s = f.read()
            name = s[s.index('(')+1:s.rindex(')')]
            if name != 'php': continue
            v = s[s.rindex(')')+2:].split()
            out[p] = (int(v[11]) + int(v[12]), int(v[21]) * os.sysconf('SC_PAGE_SIZE'))
        except Exception: pass
    return out
def total():
    with open('/proc/stat') as f: v = list(map(int, f.readline().split()[1:]))
    return sum(v), v[3] + v[4]
with open(sys.argv[1], 'w') as o:
    o.write('t,cpu_php_pct,cpu_equipo_pct,rss_php_mb,procesos\n')
    a, (t0, i0) = php(), total()
    while True:
        time.sleep(1)
        b, (t1, i1) = php(), total()
        ticks = sum(b[p][0] - a.get(p, (b[p][0], 0))[0] for p in b)
        cpu_php = 100 * ticks / HZ / NCPU
        cpu_eq = 100 * (1 - (i1 - i0) / max(1, t1 - t0))
        rss = sum(x[1] for x in b.values()) / 2**20
        o.write(f'{int(time.time())},{cpu_php:.1f},{cpu_eq:.1f},{rss:.1f},{len(b)}\n'); o.flush()
        a, t0, i0 = b, t1, i1
