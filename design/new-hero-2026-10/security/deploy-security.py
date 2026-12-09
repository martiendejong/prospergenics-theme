#!/usr/bin/env python3
"""Build + upload ONLY the security-experts pages to test.prospergenics.com (FTPS, same login/helpers as deploy-wp-theme-vimexx.py)."""
import importlib.util, io, os, subprocess, sys
HERE = os.path.dirname(os.path.abspath(__file__)); ROOT = os.path.dirname(HERE)
subprocess.run([sys.executable, os.path.join(HERE, "build-security.py")], check=True)
spec = importlib.util.spec_from_file_location("dv", os.path.join(ROOT, "deploy-wp-theme-vimexx.py"))
dv = importlib.util.module_from_spec(spec); spec.loader.exec_module(dv)
dv.VAULT = "F:/projects/jengo/jengo-system-private/tools/vault-api.py"
cred = dv.vault_cred(dv.VAULT_PROJECT, dv.VAULT_CRED, "deploy security-experts example pages naar test.prospergenics.com")
ftp = dv.FTPS(); ftp.connect(dv.FTP_HOST, dv.FTP_PORT, timeout=60); ftp.login(cred["username"], cred["password"]); ftp.prot_p()
base = os.path.join(ROOT, "security-experts"); n = 0
for root, _d, files in os.walk(base):
    rel = os.path.relpath(root, base).replace("\\", "/")
    rd = f"{dv.REMOTE_ROOT}/security-experts" + ("" if rel == "." else f"/{rel}")
    dv.ensure_dir(ftp, rd)
    for fn in files:
        html = open(os.path.join(root, fn), encoding="utf-8").read().replace("../../assets/", dv.THEME_ASSETS).replace("../assets/", dv.THEME_ASSETS)
        ftp.storbinary(f"STOR {rd}/{fn}", io.BytesIO(html.encode("utf-8"))); n += 1
ftp.quit(); print(f"deployed {n} pages")
