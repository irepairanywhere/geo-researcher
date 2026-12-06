#!/bin/sh
# Copies the skill playbooks and evidence table next to index.php for deployment.
set -e
cd "$(dirname "$0")"
rm -rf data && mkdir -p data/skills
for d in ../skills/*/; do n=$(basename "$d"); cp "$d/SKILL.md" "data/skills/$n.md"; done
cp ../EVIDENCE.md data/EVIDENCE.md
printf 'Options -Indexes\n<Files "build.sh">\n  Require all denied\n</Files>\n' > .htaccess
printf 'Options -Indexes\nRequire all denied\n' > data/.htaccess
echo "built: $(ls data/skills | wc -l) playbooks"
