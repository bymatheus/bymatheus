#!/usr/bin/env bash
set -euo pipefail

branch=$(git symbolic-ref --quiet --short HEAD)
files=(README.md)
for file in wakatime-desktop.svg wakatime-mobile.svg; do
  if [[ -f "$file" ]]; then files+=("$file"); fi
done
git add -- "${files[@]}"
if git diff --cached --quiet HEAD -- "${files[@]}"; then
  exit 0
fi

git -c user.name='github-actions[bot]' \
    -c user.email='41898282+github-actions[bot]@users.noreply.github.com' \
    commit --only -m 'Atualiza métricas do README' -- "${files[@]}"
git push origin "HEAD:refs/heads/$branch"
