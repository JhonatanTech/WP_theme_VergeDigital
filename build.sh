#!/usr/bin/env bash
# Valida a sintaxe dos arquivos PHP do plugin Campos SEO e gera campos-seo.zip.
#
# Uso: ./build.sh
# Se o php não estiver no PATH, aponte para ele: PHP=/caminho/para/php ./build.sh
set -euo pipefail

cd "$(dirname "$0")"

PLUGIN=campos-seo
ZIP="$PLUGIN.zip"
PHP="${PHP:-php}"

if ! command -v "$PHP" >/dev/null 2>&1; then
	echo "Erro: php não encontrado. Defina a variável PHP com o caminho do executável." >&2
	exit 1
fi

echo "Verificando sintaxe com $("$PHP" -r 'echo PHP_VERSION;')..."
errors=0
while IFS= read -r -d '' file; do
	if ! "$PHP" -l "$file" >/dev/null; then
		errors=$((errors + 1))
	fi
done < <(find "$PLUGIN" -type f -name '*.php' -print0)

if [ "$errors" -gt 0 ]; then
	echo "Erro: $errors arquivo(s) PHP com erro de sintaxe. Zip não gerado." >&2
	exit 1
fi
echo "Sintaxe OK."

rm -f "$ZIP"
if command -v zip >/dev/null 2>&1; then
	zip -rq "$ZIP" "$PLUGIN" -x '*.DS_Store' '*/.git*'
else
	# Sem o zip (comum no Git Bash do Windows): usa o módulo zipfile do Python,
	# que grava caminhos com "/" e funciona no instalador do WordPress.
	PY=""
	for candidate in python3 python; do
		if command -v "$candidate" >/dev/null 2>&1 && "$candidate" -c 'import zipfile' >/dev/null 2>&1; then
			PY="$candidate"
			break
		fi
	done
	if [ -z "$PY" ]; then
		echo "Erro: nem zip nem python encontrados para gerar o $ZIP." >&2
		exit 1
	fi
	"$PY" - "$PLUGIN" "$ZIP" <<'PYEOF'
import os, sys, zipfile
src, out = sys.argv[1], sys.argv[2]
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for root, dirs, files in os.walk(src):
        dirs[:] = sorted(d for d in dirs if not d.startswith("."))
        for name in sorted(files):
            if name == ".DS_Store":
                continue
            path = os.path.join(root, name)
            z.write(path, path.replace(os.sep, "/"))
PYEOF
fi

echo "Gerado: $ZIP"
