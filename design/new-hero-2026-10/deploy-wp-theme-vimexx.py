#!/usr/bin/env python3
"""
Build the theme + profile/list pages and upload them to the Vimexx hosting
(test.prospergenics.com moved there 2026-10-18; deploy-wp-theme-to-test.py
targeted the old IIS server and is superseded by this script).

    python deploy-wp-theme-vimexx.py                 # backup, upload, prune, manifest
    python deploy-wp-theme-vimexx.py --dry-run       # connect and log what would happen, change nothing
    python deploy-wp-theme-vimexx.py --switch        # upload to a new folder, then switch by rename
    python deploy-wp-theme-vimexx.py --no-build --theme-only --theme-dir <backup>/prospergenics-2026
                                                     # restore a backup taken by an earlier run
    python deploy-wp-theme-vimexx.py --target production --confirm prospergenics.com [--dry-run]
                                                     # production (card #7232): see "Production" below

Credentials: PG_FTP_USER / PG_FTP_PASSWORD from the environment when set (GitHub Actions),
otherwise the Jengo vault (Martien's machine).

Server: web0168.zxcs.nl (Vimexx DA pakket u63291p434771, FTPS poort 21,
TLS session reuse verplicht). FTP root = DA home, so paths start at domains/.
Uploads:
  wp-theme/prospergenics-2026/  -> public_html/wp-content/themes/prospergenics-2026/
  people/<slug>/index.html      -> public_html/people/<slug>/index.html
  people/.htaccess              -> public_html/people/.htaccess (the security headers WordPress sends, card #6449)
  people/index.php              -> public_html/people/index.php (hands /people/ to WordPress: the People list, everyone with a profile)
  experts/                      -> REMOVED from public_html: /experts/ is a WordPress page (all experts, incl. security)
  community/index.html, .htaccess -> public_html/community/ (the same)
  (generated) team/.htaccess    -> public_html/team/.htaccess (the same, static_headers.py)
  (last) version.json           -> public_html/version.json: the deployed commit, read by the board (#7145)
                                   (relative asset URLs rewritten to the theme assets URL)
  team/<slug>/index.html        -> redirect stub to /people/<slug>/ (the profiles
                                   briefly lived under /team/ on 18-10)

How a theme deploy stays safe (audit ARC-17):
  1. Backup: the remote theme is downloaded to --backup-dir (default .deploy-backups/<UTC time>/,
     CI keeps it as a workflow artifact) before anything is overwritten. Restore it with the
     --theme-dir line above.
  2. Upload, default ("in place"): every file goes up under a temporary name and is renamed over
     the old one, so no request ever reads a half-written PHP file. Order: assets first, then the
     includes deepest-first, then the templates, and the root functions.php last, so the old
     functions.php never requires an inc/ file that is not there yet.
     --switch instead uploads the whole theme to domains/<site>/deploy/incoming-<time>/ (outside
     the web root), then renames the live folder to deploy/prospergenics-2026-prev-<time>/ and
     the new one into place: two renames, one FTP round trip apart. The last three previous
     folders are kept on the server as remote backups. If the host refuses the rename, nothing
     live has changed.
  3. Prune: a manifest of the deployed files (domains/<site>/deploy/prospergenics-2026.manifest.json,
     outside the web root) is written at the end of each deploy. Files listed in the previous
     manifest that are no longer in the build are deleted. Files on the server that no manifest
     ever listed are only logged, unless --prune-unlisted. Nothing outside the theme folder is
     ever deleted.

Production (card #7232, docs/OPERATIONS.md "Deploying to production"): --target production deploys to
domains/prospergenics.com/public_html (PG_FTP_ROOT overrides it, but must stay a prospergenics.com root),
and a production web root is refused without --target production, so production is never reached by
accident with the test command. With --target production the script also:
  - needs --confirm prospergenics.com;
  - always backs the live theme up (--no-backup and --prune-unlisted are refused) and, by hand, needs a
    clean working tree, so what goes up is exactly the commit that is recorded;
  - checks the production gate (prod_gate.py: CI green on this exact commit, the commit already on test,
    production not newer). In GitHub Actions the gate is a job of deploy-production.yml, before the
    approval; the deploy step gets its result as PG_PRODUCTION_GATE=<sha> and refuses any other commit.
    By hand the script runs the gate itself (the GitHub API through GH_TOKEN or `gh`);
  - refuses to replace newer work on production (deploy_guard.require_not_older); --allow-older for a
    deliberate rollback. Restoring a theme backup (--theme-dir) skips the CI/test gate, not the confirmation.
The database and uploads backups before a production deploy are backup-site.py, a step of the workflow.

Testing against a local FTP server: PG_FTP_HOST, PG_FTP_PORT and PG_FTP_ROOT override the host,
port and web root; PG_FTP_PLAIN=1 allows plain FTP, for localhost only.
"""
import argparse, datetime, ftplib, hashlib, io, json, os, posixpath, re, subprocess, sys, time

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import deploy_guard  # noqa: E402
import static_headers  # noqa: E402  security headers for the static folders (#6449)

HERE   = os.path.dirname(os.path.abspath(__file__))
REPO   = os.path.normpath(os.path.join(HERE, "..", ".."))
THEME  = os.path.join(REPO, "wp-theme", "prospergenics-2026")
PEOPLE = os.path.join(HERE, "people")
LISTS  = ("community",)
VAULT  = "C:/jengo/projects/jengo-system-private/tools/vault-api.py"

VAULT_PROJECT = 6
VAULT_CRED    = 266
FTP_HOST      = os.environ.get("PG_FTP_HOST") or "web0168.zxcs.nl"
FTP_PORT      = int(os.environ.get("PG_FTP_PORT") or 21)
TEST_ROOT     = "domains/test.prospergenics.com/public_html"
PRODUCTION_HOSTS = ("prospergenics.com", "www.prospergenics.com")
PRODUCTION_ROOT  = "domains/prospergenics.com/public_html"
THEME_SLUG    = "prospergenics-2026"
THEME_ASSETS  = "/wp-content/themes/prospergenics-2026/assets/"


def configure(root):
    """Point every remote path at the web root `root` (FTP path, from the DA home)."""
    global REMOTE_ROOT, REMOTE_THEMES, REMOTE_THEME, DEPLOY_DIR, MANIFEST, VERSION_FILE
    REMOTE_ROOT   = root.strip("/")
    REMOTE_THEMES = f"{REMOTE_ROOT}/wp-content/themes"
    REMOTE_THEME  = f"{REMOTE_THEMES}/{THEME_SLUG}"
    # Next to public_html, so neither the manifest nor the switch folders are served or seen by WordPress.
    DEPLOY_DIR    = f"{posixpath.dirname(REMOTE_ROOT)}/deploy" if "/" in REMOTE_ROOT else "deploy"
    MANIFEST      = f"{DEPLOY_DIR}/{THEME_SLUG}.manifest.json"
    VERSION_FILE  = f"{REMOTE_ROOT}/version.json"


configure(os.environ.get("PG_FTP_ROOT") or TEST_ROOT)


def is_production_root(root):
    """Whether an FTP web root belongs to prospergenics.com itself (domains/<host>/...)."""
    parts = (root or "").strip("/").split("/")
    return len(parts) >= 2 and parts[0] == "domains" and parts[1].lower() in PRODUCTION_HOSTS


def target_problems(target, root, confirm="", no_backup=False, prune_unlisted=False, dirty=False, restoring=False):
    """Why this combination must not run (pure; card #7232). Empty when it may."""
    found = []
    if target != "production":
        if is_production_root(root):
            found.append(f"{root} is production (prospergenics.com): deploy there with --target production "
                         "--confirm prospergenics.com, which adds the production checks, or better through the "
                         "\"Deploy to production\" workflow")
        return found
    if not is_production_root(root):
        found.append(f"--target production, but the web root {root} is not prospergenics.com's")
    if (confirm or "").strip().lower() != PRODUCTION_HOSTS[0]:
        found.append("--target production needs --confirm prospergenics.com")
    if no_backup:
        found.append("--no-backup is refused for production: the live theme is always backed up first")
    if prune_unlisted:
        found.append("--prune-unlisted is refused for production: only files a previous deploy listed are deleted")
    if dirty and not restoring:
        found.append("the working tree has uncommitted changes: production gets exactly a committed, tested commit")
    return found
TMP_SUFFIX    = ".deploy-tmp"
KEEP_PREVIOUS = 3
SKIP_NAMES    = {"__pycache__", ".DS_Store", "Thumbs.db"}


class FTPS(ftplib.FTP_TLS):
    """FTPS met TLS-session-reuse (web0168 vereist dit)."""
    def ntransfercmd(self, cmd, rest=None):
        conn, size = ftplib.FTP.ntransfercmd(self, cmd, rest)
        if self._prot_p:
            conn = self.context.wrap_socket(conn, server_hostname=self.host,
                                            session=self.sock.session)
        return conn, size


def vault_cred(project, cred_id, reason):
    r = subprocess.run([sys.executable, VAULT, "credential", str(project), str(cred_id),
                        "--reason", reason], capture_output=True, text=True)
    m = re.search(r"\{.*\}", r.stdout, re.S)
    if not m:
        sys.exit(f"vault gaf geen credential terug:\n{r.stdout}\n{r.stderr}")
    return json.loads(m.group(0))


def ensure_dir(ftp, path):
    parts = path.split("/")
    for i in range(1, len(parts) + 1):
        try:
            ftp.mkd("/".join(parts[:i]))
        except ftplib.error_perm:
            pass


REDIRECT = """<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8" />
<meta name="robots" content="noindex" />
<meta http-equiv="refresh" content="0; url=/people/{slug}/" />
<link rel="canonical" href="/people/{slug}/" />
<title>Moved · ProsperGenics</title></head>
<body><p>This profile moved to <a href="/people/{slug}/">/people/{slug}/</a>.</p></body></html>
"""


# ───────────────────────── local build ─────────────────────────

def local_files(theme_dir):
    """Relative POSIX paths of every file in the built theme."""
    out = []
    for root, dirs, files in os.walk(theme_dir):
        dirs[:] = sorted(d for d in dirs if d not in SKIP_NAMES)
        for fn in files:
            if fn in SKIP_NAMES or fn.endswith(TMP_SUFFIX):
                continue
            out.append(os.path.relpath(os.path.join(root, fn), theme_dir).replace("\\", "/"))
    return sorted(out)


def upload_order(files):
    """Assets, then nested files deepest first, then root files, root functions.php last."""
    def key(rel):
        depth = rel.count("/")
        if rel == "functions.php":
            group = 3
        elif rel.startswith("assets/"):
            group = 0
        elif depth:
            group = 1
        else:
            group = 2
        return (group, -depth, rel)
    return sorted(files, key=key)


def sha256_file(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def safe_rel(rel):
    """A path inside the theme folder: relative, normalised, no '..', no backslashes."""
    if not isinstance(rel, str) or not rel or "\\" in rel or "\0" in rel or rel.startswith("/"):
        return False
    norm = posixpath.normpath(rel)
    return norm == rel and not norm.startswith("../") and ".." not in norm.split("/") and norm != "."


def commit_sha():
    # PG_DEPLOY_COMMIT: the production workflow deploys the gated commit, which can be older than the
    # branch head that GITHUB_SHA names on a "Run workflow"
    if os.environ.get("PG_DEPLOY_COMMIT"):
        return os.environ["PG_DEPLOY_COMMIT"]
    if os.environ.get("GITHUB_SHA"):
        return os.environ["GITHUB_SHA"]
    r = subprocess.run(["git", "-C", REPO, "rev-parse", "HEAD"], capture_output=True, text=True)
    return r.stdout.strip() or "unknown"


# ───────────────────────── remote helpers ─────────────────────────

def walk_remote(ftp, base):
    """Relative paths of all files under base (MLSD). None when the folder does not exist."""
    out = []

    def walk(rel):
        path = base if not rel else f"{base}/{rel}"
        for name, facts in ftp.mlsd(path, facts=["type"]):
            if name in (".", "..") or facts.get("type") in ("cdir", "pdir"):
                continue
            child = name if not rel else f"{rel}/{name}"
            if facts.get("type") == "dir":
                walk(child)
            else:
                out.append(child)
    try:
        walk("")
    except ftplib.error_perm as e:
        if str(e).startswith("550"):
            return None
        raise
    return sorted(out)


def read_remote_json(ftp, path):
    buf = io.BytesIO()
    try:
        ftp.retrbinary(f"RETR {path}", buf.write)
    except ftplib.error_perm:
        return None
    try:
        return json.loads(buf.getvalue().decode("utf-8"))
    except ValueError:
        print(f"  warning: {path} is not valid JSON, ignoring it")
        return None


def download_tree(ftp, remote_base, files, dest):
    """Download each file; web0168/web0157 now and then drop the control connection mid-run (EOFError),
    so reconnect on the same object and retry the file (up to 5 times)."""
    for rel in files:
        local = os.path.join(dest, *rel.split("/"))
        os.makedirs(os.path.dirname(local), exist_ok=True)
        for attempt in range(1, 6):
            try:
                with open(local, "wb") as f:
                    ftp.retrbinary(f"RETR {remote_base}/{rel}", f.write)
                break
            except (EOFError, OSError, ftplib.error_temp) as e:
                cred = getattr(ftp, "_cred", None)
                if attempt == 5 or not cred:
                    raise
                print(f"  connection dropped while downloading {rel} ({e!r}), reconnecting (attempt {attempt})")
                time.sleep(2 * attempt)
                try:
                    ftp.close()
                except Exception:
                    pass
                ftp.connect(FTP_HOST, FTP_PORT, timeout=60)
                ftp.login(cred["username"], cred["password"])
                ftp.prot_p()


class Uploader:
    """STOR under a temporary name, then rename over the target (falls back to a plain STOR
    when the host does not allow renaming)."""
    def __init__(self, ftp):
        self.ftp = ftp
        self.rename_ok = True
        self.made = set()

    def mkdirs(self, remote_dir):
        if remote_dir not in self.made:
            ensure_dir(self.ftp, remote_dir)
            self.made.add(remote_dir)

    def put(self, data, remote, atomic=True):
        """put with automatic reconnect: web0168 now and then drops the control connection mid-run."""
        for attempt in range(6):
            try:
                return self._put(data, remote, atomic)
            except (EOFError, OSError, ftplib.error_temp) as e:
                cred = getattr(self.ftp, "_cred", None)
                if not cred or attempt == 5:
                    raise
                print(f"  connection dropped ({e!r}), reconnecting (attempt {attempt + 1})")
                time.sleep(2)
                try:
                    self.ftp.close()
                except Exception:
                    pass
                self.ftp.connect(FTP_HOST, FTP_PORT, timeout=60)
                self.ftp.login(cred["username"], cred["password"])
                self.ftp.prot_p()
                self.made.clear()

    def _put(self, data, remote, atomic=True):
        self.mkdirs(posixpath.dirname(remote))
        if not atomic or not self.rename_ok:
            self.ftp.storbinary(f"STOR {remote}", io.BytesIO(data), blocksize=262144)
            return
        tmp = remote + TMP_SUFFIX
        self.ftp.storbinary(f"STOR {tmp}", io.BytesIO(data), blocksize=262144)
        try:
            self.ftp.rename(tmp, remote)
            return
        except ftplib.error_perm as e:
            refused = e
        try:  # renaming works, just not over an existing file: remove the old one first
            self.ftp.rename(tmp, tmp + "2")
            self.ftp.rename(tmp + "2", tmp)
        except ftplib.error_perm:
            print(f"  warning: the server refused the rename ({refused}); uploading in place from now on")
            self.rename_ok = False
            try:
                self.ftp.delete(tmp)
            except ftplib.error_perm:
                pass
            self.ftp.storbinary(f"STOR {remote}", io.BytesIO(data), blocksize=262144)
            return
        self.ftp.delete(remote)
        self.ftp.rename(tmp, remote)


def delete_in_theme(ftp, rel, dry):
    """Delete one file of the live theme folder, and its folders if they end up empty."""
    if not safe_rel(rel):
        print(f"  refusing to delete unsafe path {rel!r}")
        return
    target = f"{REMOTE_THEME}/{rel}"
    if dry:
        print(f"  would delete {target}")
        return
    try:
        ftp.delete(target)
        print(f"  deleted {target}")
    except ftplib.error_perm as e:
        print(f"  could not delete {target}: {e}")
        return
    parent = posixpath.dirname(rel)
    while parent:
        try:
            ftp.rmd(f"{REMOTE_THEME}/{parent}")  # fails (fine) while the folder still has files
        except ftplib.error_perm:
            break
        parent = posixpath.dirname(parent)


def rmtree_remote(ftp, path):
    """Delete a switch-mode folder under DEPLOY_DIR (and nothing else)."""
    name = posixpath.basename(path)
    if posixpath.dirname(path) != DEPLOY_DIR or not re.fullmatch(
            rf"({re.escape(THEME_SLUG)}-prev|incoming)-\d{{8}}T\d{{6}}Z", name):
        raise ValueError(f"refusing to delete {path}")
    for rel in walk_remote(ftp, path) or []:
        ftp.delete(f"{path}/{rel}")
    for rel in sorted(walk_remote_dirs(ftp, path), key=lambda r: -r.count("/")):
        ftp.rmd(f"{path}/{rel}")
    ftp.rmd(path)


def walk_remote_dirs(ftp, base):
    out = []

    def walk(rel):
        for name, facts in ftp.mlsd(base if not rel else f"{base}/{rel}", facts=["type"]):
            if facts.get("type") == "dir" and name not in (".", ".."):
                child = name if not rel else f"{rel}/{name}"
                out.append(child)
                walk(child)
    walk("")
    return out


# ───────────────────────── deploy ─────────────────────────

def plan(ftp, files):
    """What is on the server now, and what a deploy of `files` would delete."""
    remote = walk_remote(ftp, REMOTE_THEME)
    manifest = read_remote_json(ftp, MANIFEST)
    listed = set()
    if manifest and isinstance(manifest.get("files"), dict):
        listed = {p for p in manifest["files"] if safe_rel(p)}
    build = set(files)
    on_server = set(remote or [])
    stale = sorted((listed - build) & on_server) if remote is not None else sorted(listed - build)
    leftovers = sorted(p for p in on_server if p.endswith(TMP_SUFFIX))
    unlisted = sorted(p for p in on_server - build - listed if not p.endswith(TMP_SUFFIX))
    return remote, manifest, stale, leftovers, unlisted


def deploy_theme(ftp, args, theme_dir, files, log_dir):
    remote, manifest, stale, leftovers, unlisted = plan(ftp, files)
    print(f"theme: {len(files)} files in the build, "
          f"{'no theme folder' if remote is None else f'{len(remote)} files'} on the server, "
          f"{'no manifest yet' if manifest is None else 'manifest of ' + str(manifest.get('commit', '?'))[:12]}")
    ordered = upload_order(files)
    print(f"  upload order: {ordered[0]} … {ordered[-1]} ({len(ordered)} files, functions.php last)")
    if manifest is None:
        print("  no manifest on the server yet: nothing is deleted by manifest this time")
    for rel in stale:
        print(f"  stale (in the previous manifest, not in the build): {rel}")
    for rel in unlisted:
        print(f"  not in the build and never in a manifest: {rel}"
              + ("" if args.prune_unlisted else "  (kept; --prune-unlisted deletes it)"))

    # 1. backup
    if remote and not args.no_backup:
        dest = os.path.join(log_dir, THEME_SLUG)
        if args.dry_run:
            print(f"  would back up {len(remote)} remote files to {dest}")
        else:
            download_tree(ftp, REMOTE_THEME, [p for p in remote if not p.endswith(TMP_SUFFIX)], dest)
            if manifest is not None:
                with open(os.path.join(log_dir, "previous-manifest.json"), "w", encoding="utf-8") as f:
                    json.dump(manifest, f, indent=1)
            print(f"  backed up {len(remote)} remote files to {dest}")

    # temp files an interrupted deploy left behind go first, before uploads reuse their names
    for rel in leftovers:
        delete_in_theme(ftp, rel, args.dry_run)
    if args.dry_run:
        for rel in stale + (unlisted if args.prune_unlisted else []):
            delete_in_theme(ftp, rel, True)
        print("  dry run: nothing uploaded, renamed or deleted")
        return

    data = {}
    for rel in files:
        with open(os.path.join(theme_dir, *rel.split("/")), "rb") as f:
            data[rel] = f.read()
    up = Uploader(ftp)
    if args.switch:
        switch_theme(ftp, up, ordered, data, remote is not None)
    else:
        # 2. upload in place
        for i, rel in enumerate(ordered, 1):
            up.put(data[rel], f"{REMOTE_THEME}/{rel}")
            if i % 25 == 0:
                print(f"  {i} files...")
        # 3. prune
        for rel in stale + (unlisted if args.prune_unlisted else []):
            delete_in_theme(ftp, rel, False)

    # 4. manifest, last: only a complete deploy is recorded
    new_manifest = {
        "theme": THEME_SLUG,
        "commit": commit_sha(),
        "deployed_at": datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ"),
        "mode": "switch" if args.switch else "in-place",
        "files": {rel: hashlib.sha256(data[rel]).hexdigest() for rel in files},
    }
    up.put(json.dumps(new_manifest, indent=1).encode("utf-8"), MANIFEST)
    print(f"  theme deployed ({len(files)} files), manifest written to {MANIFEST}")


def switch_theme(ftp, up, ordered, data, live_exists):
    stamp = datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%SZ")
    incoming = f"{DEPLOY_DIR}/incoming-{stamp}"
    prev = f"{DEPLOY_DIR}/{THEME_SLUG}-prev-{stamp}"
    print(f"  uploading to {incoming}")
    for rel in ordered:
        up.put(data[rel], f"{incoming}/{rel}", atomic=False)  # not live yet
    if live_exists:
        try:
            ftp.rename(REMOTE_THEME, prev)
        except ftplib.error_perm as e:
            rmtree_remote(ftp, incoming)
            sys.exit(f"the server refused to rename the theme folder ({e}); nothing live changed. "
                     "Deploy without --switch.")
    try:
        ftp.rename(incoming, REMOTE_THEME)
    except ftplib.error_perm as e:
        if live_exists:
            ftp.rename(prev, REMOTE_THEME)
        sys.exit(f"could not move the new theme into place ({e}); the previous theme is back.")
    print(f"  switched: previous theme kept at {prev}")
    previous = sorted(n for n, f in ftp.mlsd(DEPLOY_DIR, facts=["type"])
                      if f.get("type") == "dir" and n.startswith(f"{THEME_SLUG}-prev-"))
    for name in previous[:-KEEP_PREVIOUS]:
        rmtree_remote(ftp, f"{DEPLOY_DIR}/{name}")
        print(f"  removed old remote backup {DEPLOY_DIR}/{name}")


def remove_static_experts(ftp):
    """/experts/ used to be a static folder (index.html + .htaccess). It is a WordPress page now, and a
    real folder would be answered by Apache first (403 without an index), so the old files go.
    Only those two files and then the empty folder; anything else in it is left alone."""
    for name in ("index.html", ".htaccess"):
        try:
            ftp.delete(f"{REMOTE_ROOT}/experts/{name}")
            print(f"  removed {REMOTE_ROOT}/experts/{name}")
        except ftplib.error_perm:
            pass  # already gone
    try:
        ftp.rmd(f"{REMOTE_ROOT}/experts")
        print(f"  removed the empty folder {REMOTE_ROOT}/experts")
    except ftplib.error_perm:
        pass  # not there, or not empty


def remove_static_companies(ftp):
    """/companies/codearmy/ was first uploaded as a static page. It is a WordPress post now
    (pg_company_profile, jw-9487) and Apache answers a real folder first, so the old files go.
    Only those two files and then the empty folders; anything else in them is left alone."""
    for name in ("index.html", ".htaccess"):
        try:
            ftp.delete(f"{REMOTE_ROOT}/companies/codearmy/{name}")
            print(f"  removed {REMOTE_ROOT}/companies/codearmy/{name}")
        except ftplib.error_perm:
            pass  # already gone
    for folder in ("companies/codearmy", "companies"):
        try:
            ftp.rmd(f"{REMOTE_ROOT}/{folder}")
            print(f"  removed the empty folder {REMOTE_ROOT}/{folder}")
        except ftplib.error_perm:
            pass  # not there, or not empty


TEST_SITE       = "https://test.prospergenics.com"
PRODUCTION_SITE = "https://prospergenics.com"
STATIC_NOINDEX  = '<meta name="robots" content="noindex" />'


def for_site(html, root):
    """A static page as the site at web root `root` must serve it (pure).

    build-profiles.py builds the pages once, for the test site: noindex, and the test address in the
    canonical, sharing tags and JSON-LD. Uploaded like that to production, every profile told Google
    to skip it and that the real page is on the test site. On production the pages get production's
    address and no noindex; anywhere else they stay as built."""
    if not is_production_root(root):
        return html
    html = html.replace(STATIC_NOINDEX + "\n", "").replace(STATIC_NOINDEX, "")
    return html.replace(TEST_SITE, PRODUCTION_SITE)


def deploy_static(ftp, dry):
    """Personal profile pages and the list pages (static, outside the theme)."""
    pages = []
    for slug in sorted(os.listdir(PEOPLE)):
        page = os.path.join(PEOPLE, slug, "index.html")
        if not os.path.isfile(page):
            continue
        with open(page, encoding="utf-8") as f:
            html = f.read().replace("../../assets/", THEME_ASSETS)
        pages.append((f"{REMOTE_ROOT}/people/{slug}/index.html", for_site(html, REMOTE_ROOT)))
        # the profiles briefly lived under /team/<slug>/ (18-10): leave a redirect
        pages.append((f"{REMOTE_ROOT}/team/{slug}/index.html", REDIRECT.format(slug=slug)))
    # /people/ itself is a WordPress page (everyone with a profile, inc/people-directory.php). Apache serves
    # the real people/ folder before WordPress, so index.php hands /people/ over to it; .htaccess has the
    # security headers. Both come from build-profiles.py.
    for name in (".htaccess", "index.php"):
        with open(os.path.join(PEOPLE, name), encoding="utf-8") as f:
            pages.append((f"{REMOTE_ROOT}/people/{name}", f.read()))
    for folder in LISTS:
        with open(os.path.join(HERE, folder, "index.html"), encoding="utf-8") as f:
            html = f.read().replace("../assets/", THEME_ASSETS)
        pages.append((f"{REMOTE_ROOT}/{folder}/index.html", for_site(html, REMOTE_ROOT)))
        # the security headers WordPress sends, which Apache's static files would miss (#6449)
        with open(os.path.join(HERE, folder, ".htaccess"), encoding="utf-8") as f:
            pages.append((f"{REMOTE_ROOT}/{folder}/.htaccess", f.read()))
    # and for the /team/<slug>/ redirect stubs
    pages.append((f"{REMOTE_ROOT}/team/.htaccess", static_headers.htaccess("team")))
    if dry:
        print(f"static pages: would upload {len(pages)} files (people/, team/, community/); would remove the old static experts/ folder")
        return 0
    up = Uploader(ftp)
    for remote, html in pages:
        up.put(html.encode("utf-8"), remote)
    print(f"static pages: {len(pages)} files uploaded")
    remove_static_experts(ftp)
    remove_static_companies(ftp)
    # /people/ was a static list (index.html); an index.html would win over the index.php above
    try:
        ftp.delete(f"{REMOTE_ROOT}/people/index.html")
        print(f"  removed {REMOTE_ROOT}/people/index.html")
    except ftplib.error_perm:
        pass  # already gone
    return len(pages)


def build_number(sha):
    """The number of commits up to `sha`, as text, or "" when it can't be known (pure of the network).

    This is the number the board stores on a card as "merged in version" (186 for 71d3d85), so it can
    compare the two. A shallow clone would count 1 and look older than every card: then no number."""
    def git(*args):
        r = subprocess.run(["git", "-C", REPO, *args], capture_output=True, text=True)
        return r.stdout.strip() if r.returncode == 0 else ""
    if git("rev-parse", "--is-shallow-repository") != "false":
        return ""
    count = git("rev-list", "--count", sha, "--")
    return count if count.isdigit() else ""


def version_info(now=None):
    """What /version.json says about this deploy (card #7145). The board compares "version" with the
    number on a card ("needs >= 186") to see which merged work the site runs, and moves cards to
    testing by itself; a commit hash there read as "running unknown" and left them all waiting.
    "commit" is the full hash, for people and for prod_gate.py."""
    sha = commit_sha()
    branch = os.environ.get("GITHUB_REF_NAME") or subprocess.run(
        ["git", "-C", REPO, "rev-parse", "--abbrev-ref", "HEAD"], capture_output=True, text=True).stdout.strip()
    run = None
    if os.environ.get("GITHUB_RUN_ID") and os.environ.get("GITHUB_REPOSITORY"):
        run = f"{os.environ.get('GITHUB_SERVER_URL', 'https://github.com')}/{os.environ['GITHUB_REPOSITORY']}/actions/runs/{os.environ['GITHUB_RUN_ID']}"
    when = (now or datetime.datetime.now(datetime.timezone.utc)).strftime("%Y-%m-%dT%H:%M:%SZ")
    return {"version": build_number(sha) or sha, "commit": sha, "branch": branch or "unknown", "deployed_at": when, "theme": THEME_SLUG, "run": run}


def publish_version(ftp, dry, restored=False):
    """Write /version.json last, once everything else is up: it says what the site now runs.
    A restore from a backup (--theme-dir) is not this checkout's commit, so it marks the file as such."""
    info = version_info()
    if restored:
        info.update({"version": "restored-backup", "commit": "restored-backup", "branch": "restored-backup"})
    if dry:
        print(f"version: would write {VERSION_FILE} ({info['commit'][:12]})")
        return info
    Uploader(ftp).put((json.dumps(info, indent=2) + "\n").encode("utf-8"), VERSION_FILE)
    print(f"version: {VERSION_FILE} -> {info['commit'][:12]}")
    return info


def connect():
    # CI (GitHub Actions, .github/workflows/deploy-test.yml) passes the FTPS login as
    # environment variables from repository secrets; on Martien's machine it comes from the vault.
    if os.environ.get("PG_FTP_USER") and os.environ.get("PG_FTP_PASSWORD"):
        cred = {"username": os.environ["PG_FTP_USER"], "password": os.environ["PG_FTP_PASSWORD"]}
    else:
        cred = vault_cred(VAULT_PROJECT, VAULT_CRED,
                          f"deploy prospergenics-2026 thema + profielpagina's naar {REMOTE_ROOT.split('/')[1] if '/' in REMOTE_ROOT else REMOTE_ROOT}")
    if os.environ.get("PG_FTP_PLAIN") == "1":
        if FTP_HOST not in ("127.0.0.1", "localhost", "::1"):
            sys.exit("PG_FTP_PLAIN is for a local test server only")
        ftp = ftplib.FTP()
        ftp.connect(FTP_HOST, FTP_PORT, timeout=60)
        ftp.login(cred["username"], cred["password"])
    else:
        ftp = FTPS()
        ftp.connect(FTP_HOST, FTP_PORT, timeout=60)
        ftp.login(cred["username"], cred["password"])
        ftp.prot_p()
        ftp._cred = cred
    return ftp


def production_gate(confirm, allow_older):
    """The production gate for this checkout's commit: in GitHub Actions the result of the workflow's
    gate job (PG_PRODUCTION_GATE=<sha>), by hand prod_gate.py run here. A list of problems."""
    sha = commit_sha()
    if os.environ.get("GITHUB_ACTIONS"):
        gate = os.environ.get("PG_PRODUCTION_GATE", "")
        head = subprocess.run(["git", "-C", REPO, "rev-parse", "HEAD"], capture_output=True, text=True).stdout.strip()
        if gate and gate == sha == head:
            return []
        return [f"the production gate did not pass for this checkout ({head[:12] or '?'}, recorded as {sha[:12]}; "
                f"PG_PRODUCTION_GATE={gate[:12] or 'unset'}): deploy to production through the \"Deploy to production\" workflow"]
    import prod_gate  # by hand: the same checks as the workflow's gate job
    token = os.environ.get("GH_TOKEN") or os.environ.get("GITHUB_TOKEN")
    try:
        data = prod_gate.gather(os.environ.get("PG_GITHUB_REPO", "martiendejong/prospergenics-theme"), sha, token)
    except Exception as e:  # noqa: BLE001
        return [f"could not check the production gate ({e}); log in with `gh auth login` or set GH_TOKEN"]
    return prod_gate.problems(confirm, data["sha"], data["test_version"], data["ci_runs"], data["deploy_runs"],
                              data["jobs_by_run"], data["on_branch"], data["older"], allow_older)


def main():
    ap = argparse.ArgumentParser(description="Deploy the prospergenics-2026 theme and static pages to test.prospergenics.com (or, with --target production, prospergenics.com).")
    ap.add_argument("--dry-run", action="store_true", help="connect and log the plan (uploads, backups, deletions); change nothing")
    ap.add_argument("--switch", action="store_true", help="upload to a new folder and switch by rename (see the docstring)")
    ap.add_argument("--no-build", action="store_true", help="skip build-profiles.py and build-wp-theme.py")
    ap.add_argument("--theme-dir", default=THEME, help="theme folder to deploy (default: the built wp-theme/prospergenics-2026; a backup folder to restore)")
    ap.add_argument("--theme-only", action="store_true", help="skip the static people/team/experts/community pages")
    ap.add_argument("--backup-dir", default=os.environ.get("PG_DEPLOY_BACKUP_DIR") or os.path.join(REPO, ".deploy-backups"),
                    help="where the remote theme is downloaded before it is overwritten")
    ap.add_argument("--no-backup", action="store_true", help="skip the backup download")
    ap.add_argument("--allow-older", action="store_true", help="deploy even if this checkout is older than what the server runs (deliberate rollback; see deploy_guard.py)")
    ap.add_argument("--prune-unlisted", action="store_true", help="also delete theme files on the server that are not in the build and were never in a manifest")
    ap.add_argument("--target", choices=("test", "production"), default="test", help="test (default) or production, with the production checks (card #7232)")
    ap.add_argument("--confirm", default="", help="with --target production: type prospergenics.com")
    args = ap.parse_args()

    restoring = os.path.abspath(args.theme_dir) != os.path.abspath(THEME)
    if args.target == "production" and not os.environ.get("PG_FTP_ROOT"):
        configure(PRODUCTION_ROOT)
    dirty = bool(subprocess.run(["git", "-C", REPO, "status", "--porcelain"], capture_output=True, text=True).stdout.strip())
    found = target_problems(args.target, REMOTE_ROOT, args.confirm, args.no_backup, args.prune_unlisted,
                            dirty and not os.environ.get("GITHUB_ACTIONS"), restoring)
    if args.target == "production" and not found and not restoring:
        found = production_gate(args.confirm, args.allow_older)
    if found:
        for p in found:
            print("STOP: " + p, file=sys.stderr)
        sys.exit("Nothing was uploaded.")

    if not args.no_build:
        subprocess.run([sys.executable, os.path.join(PEOPLE, "build-profiles.py")], check=True)
        subprocess.run([sys.executable, os.path.join(HERE, "build-wp-theme.py")], check=True)

    theme_dir = os.path.abspath(args.theme_dir)
    files = local_files(theme_dir)
    if "functions.php" not in files or "style.css" not in files:
        sys.exit(f"{theme_dir} does not look like the theme (no functions.php/style.css)")
    stamp = datetime.datetime.now(datetime.timezone.utc).strftime("%Y%m%dT%H%M%SZ")
    log_dir = os.path.join(args.backup_dir, stamp)

    ftp = connect()
    print(f"connected to {FTP_HOST}:{FTP_PORT}, theme folder {REMOTE_THEME}" + (" (dry run)" if args.dry_run else ""))
    # never replace a newer site with an older build (4 Nov 2026: the 24 Oct theme overwrote everything)
    previous = read_remote_json(ftp, MANIFEST) or {}
    if args.target == "production":
        # production gets the commit that passed on test, not necessarily the branch's newest one
        deploy_guard.require_not_older(REPO, previous.get("commit"), args.allow_older or restoring)
    else:
        deploy_guard.require_current(REPO, previous.get("commit"), args.allow_older or args.theme_dir != THEME)
    deploy_theme(ftp, args, theme_dir, files, log_dir)
    count = len(files)
    if not args.theme_only:
        count += deploy_static(ftp, args.dry_run)
    publish_version(ftp, args.dry_run, restored=os.path.abspath(args.theme_dir) != os.path.abspath(THEME))
    ftp.quit()
    print(f"deploy {'dry run ' if args.dry_run else ''}klaar: {count} bestanden naar {FTP_HOST}")


if __name__ == "__main__":
    main()
