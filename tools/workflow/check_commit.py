#!/usr/bin/env python3
import argparse, re, subprocess, sys
PATTERN = re.compile(r'^(feat|fix|refactor|perf|test|docs|chore|ci|build|style|revert|security)(\([a-zA-Z0-9][a-zA-Z0-9._/-]*\))?!?: \S.*$')
NOISE = re.compile(r'^(wip\b|checkpoint\b|save progress\b|update status\b|fix again\b|continue task\b|record handoff\b)', re.I)
def valid(s):
    return bool(PATTERN.fullmatch(s)) and not NOISE.match(s.split(': ',1)[1])
def main():
    p=argparse.ArgumentParser()
    g=p.add_mutually_exclusive_group(required=True)
    g.add_argument('--subject')
    g.add_argument('--range',nargs=2)
    g.add_argument('--self-test',action='store_true')
    a=p.parse_args()
    if a.self_test:
        assert all(map(valid,['feat(crm): transfer ownership','fix: preserve focus','refactor(api)!: remove legacy','docs: clarify release']))
        assert not any(map(valid,['WIP','fix: fix again','docs: update status','feat: ','feat: checkpoint','Save progress']))
        print('commit policy self-test PASS'); return 0
    if a.range:
        if not all(re.fullmatch(r'[0-9a-fA-F]{7,64}',x) for x in a.range): p.error('expected SHAs')
        subjects=subprocess.check_output(['git','log','--first-parent','--no-merges','--format=%s','..'.join(a.range)],text=True).splitlines()
    else: subjects=[a.subject]
    bad=[s for s in subjects if not valid(s)]
    for s in bad: print('Invalid integration subject:',s,file=sys.stderr)
    if bad: return 1
    print('Commit policy PASS:',len(subjects)); return 0
if __name__=='__main__': sys.exit(main())
