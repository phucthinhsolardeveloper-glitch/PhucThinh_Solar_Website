#!/usr/bin/env python3
"""Syntax gate for integration subjects; not a substitute for code review."""
import argparse, re, subprocess, sys
TYPES = 'feat|fix|refactor|perf|test|docs|chore|ci|build|style|revert|security|release'
PATTERN = re.compile(r'^('+TYPES+r')(\([a-zA-Z0-9][a-zA-Z0-9._/,-]*\))?!?: \S.*$')
NOISE = re.compile(r'^(wip|checkpoint|save progress|update status|fix again|continue task|record handoff|temporary checkpoint|update|stuff|temp)[.!]?$|\[wip\]', re.I)
def valid(s):
    if re.fullmatch(r'Revert ".+"',s): return True
    return bool(PATTERN.fullmatch(s)) and not NOISE.search(s.split(': ',1)[1])
def self_test():
    good=['release: v3.6.0','release(pts): v2026.12.01.1','docs: update status code mapping','feat: checkpoint recovery','fix: continue task queue after restart','fix: fix again after network retry','fix: sửa lỗi đăng nhập','refactor(api)!: remove legacy','fix(crm,bridge): restore sync','Revert "feat: add feature"','docs: record final QA evidence']
    bad=['WIP','fix: fix again','docs: update status','feat: ','feat: checkpoint','Save progress','feat: update','fix: stuff','chore: temporary checkpoint','feat: login [wip]','chore: temp']
    for s in good: assert valid(s),s
    for s in bad: assert not valid(s),s
    print('commit policy self-test PASS:',len(good)+len(bad),'cases')
def main():
    p=argparse.ArgumentParser()
    g=p.add_mutually_exclusive_group(required=True)
    g.add_argument('--subject')
    g.add_argument('--range',nargs=2)
    g.add_argument('--self-test',action='store_true')
    a=p.parse_args()
    if a.self_test: self_test(); return 0
    if a.range:
        if not all(re.fullmatch(r'[0-9a-fA-F]{7,64}',x) for x in a.range): p.error('expected SHAs')
        if subprocess.run(['git','merge-base','--is-ancestor',*a.range]).returncode:
            print('Base is not an ancestor; inspect history, do not bypass.',file=sys.stderr); return 1
        subjects=subprocess.check_output(['git','log','--first-parent','--no-merges','--format=%s','..'.join(a.range)],text=True).splitlines()
    else: subjects=[a.subject]
    bad=[s for s in subjects if not valid(s)]
    for s in bad: print('Invalid integration subject:',s,file=sys.stderr)
    if bad: return 1
    print('Commit policy PASS:',len(subjects)); return 0
if __name__=='__main__': sys.exit(main())
