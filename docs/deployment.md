# Deployment

Production runs on **Hostinger shared hosting**. There is no CI/CD — deploys are a manual `git pull` over SSH.

## Server

| | |
|---|---|
| Live URL | https://soft.tmebd.com |
| Host | `89.116.192.114` |
| SSH port | `65002` (port 22 is closed) |
| SSH user | `u582684567` |
| Auth | SSH key (add public keys in hPanel → Advanced → SSH Access → SSH Keys) |
| Host key (ED25519) | `SHA256:lSdehQqyE4PORl3LLVTYmAx3R5HcRLERJCxqHR2eqJ0` |
| Site folder | `~/domains/tmebd.com/public_html/soft` |

```bash
ssh -p 65002 u582684567@89.116.192.114
```

Optional `~/.ssh/config` entry so you can just type `ssh tmebd`:

```
Host tmebd
    HostName 89.116.192.114
    Port 65002
    User u582684567
```

### Other installs on the same account

The same Hostinger account hosts other copies of this ERP. **Do not deploy to them unless that is the intent:**

- `~/domains/tmebd.com/public_html/erp/`
- `~/domains/tmebd.com/public_html/arvex/`

## Deploy steps

The site folder is a git checkout of `main` (`origin` = `git@github.com:raihan-uddin/ripon_enterprise.git`).

1. Merge the PR into `main` on GitHub (see Git Workflow in `CLAUDE.md`).
2. Pull on the server:

   ```bash
   ssh -p 65002 u582684567@89.116.192.114 \
     'cd ~/domains/tmebd.com/public_html/soft && git status -sb && git pull --ff-only origin main'
   ```

   - `git status -sb` must be clean first. If it shows local edits on the server, find out why before pulling — someone hot-fixed in place.
   - `--ff-only` refuses to create a merge commit on the server; if it fails, the server has diverged and needs a look, not a force.
3. Syntax-check the files that changed:

   ```bash
   ssh -p 65002 u582684567@89.116.192.114 \
     'cd ~/domains/tmebd.com/public_html/soft && git diff --name-only HEAD@{1} HEAD -- "*.php" | xargs -r -n1 php -l'
   ```
4. Open the affected pages on https://soft.tmebd.com and check them.

## Database migrations

`git pull` does **not** touch the database. If the release adds a file under `db/migrations/`, run it against the production DB separately (hPanel → Databases → phpMyAdmin, or `mysql` over SSH). DB credentials live in `protected/config/db.php` on the server — never commit production credentials.

## Rollback

```bash
ssh -p 65002 u582684567@89.116.192.114 \
  'cd ~/domains/tmebd.com/public_html/soft && git log --oneline -5'
# then reset to the previous good merge commit:
ssh -p 65002 u582684567@89.116.192.114 \
  'cd ~/domains/tmebd.com/public_html/soft && git reset --hard <good-commit>'
```

Afterwards, revert the bad change on GitHub too (`git revert` + PR), otherwise the next pull brings it back. Rolling back code does not undo a migration that was already run.
