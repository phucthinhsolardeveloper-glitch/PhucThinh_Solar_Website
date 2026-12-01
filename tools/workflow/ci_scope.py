#!/usr/bin/env python3
"""Conservative CI selection: only known Markdown policy files can skip app tests."""
import argparse, subprocess, sys
from pathlib import PurePosixPath
ROOT_DOCS={'AGENTS.md','CLAUDE.md','CONTRIBUTING.md','README.md','SECURITY.md'}
def docs_only(paths):
    return bool(paths) and all(p in ROOT_DOCS or
        (p.startswith('docs/workflow/') and PurePosixPath(p).suffix=='.md')
        for p in paths)
def classify(paths):
    if docs_only(paths): return False,False,False
    if not paths: return True,True,True
    front=back=False
    for p in paths:
        if docs_only([p]): continue
        if p.startswith('frontend/') or p=='.nvmrc': front=True
        elif p.startswith('backend/'): back=True
        else: front=back=True
    # Cross-layer contracts: changes in either layer may affect the other.
    if any('contract' in p.lower() or 'schema' in p.lower() for p in paths):
        front=back=True
    return True,front,back
def self_test():
    cases=[
        (['AGENTS.md','docs/workflow/QUALITY-GATES.md'],(False,False,False)),
        (['docs/workflow/a.md','backend/app/Foo.php'],(True,False,True)),
        (['frontend/components/Foo.vue'],(True,True,False)),
        (['frontend/shared/contracts/x.ts'],(True,True,True)),
        (['.github/workflows/ci.yml'],(True,True,True)),
        (['docs/workflow/a.py'],(True,True,True)),
        (['docs/02-development/testing.md'],(True,True,True)),
        (['CHANGELOG.md'],(True,True,True)),
        ([],(True,True,True)),
        (['frontend/AGENTS.md'],(True,True,False)),
        (['package-lock.json'],(True,True,True)),
    ]
    for paths,expected in cases: assert classify(paths)==expected,(paths,classify(paths))
    print('CI scope self-test PASS:',len(cases),'cases')
def main():
    p=argparse.ArgumentParser()
    p.add_argument('--base',default='')
    p.add_argument('--head',default='')
    p.add_argument('--self-test',action='store_true')
    a=p.parse_args()
    if a.self_test: self_test(); return
    try:
        # Compare event base to checked-out candidate; renames count both old/new paths.
        raw=subprocess.check_output(['git','diff','--no-renames','--name-only','-z',a.base,a.head,'--'],stderr=subprocess.DEVNULL)
        paths=[x.decode('utf-8','surrogateescape') for x in raw.split(b'\0') if x]
        result=classify(paths)
    except (subprocess.CalledProcessError,OSError):
        print('Unknown diff; full checks required',file=sys.stderr)
        result=(True,True,True)
    for key,flag in zip(('app','frontend','backend'),result):
        print(key+'='+str(flag).lower())
if __name__=='__main__': main()
