# Installing a site on a client's server

`package.sh` turns the site into two files that a client can upload to their hosting and install in the browser. No database details are needed, because the site uses SQLite.

```bash
./package.sh
```

It creates `.package/build/site.zip` and `.package/build/install.php`, and prints an install code.

## What to send to the client

Send the two files, and the install code separately. The client then:

1. Uploads `site.zip` and `install.php` to the web root of the domain (often `public_html/`).
2. Opens `https://<domain>/install.php`.
3. Enters the install code and a new password for the user `admin`.

The installer deletes both files when it is done.

The code is the password of `site.zip`, which is encrypted (AES-256). Nobody can install the site or read the zip without it. It isn't saved anywhere: if it gets lost, run `package.sh` again and send both new files.

## Server requirements

- Apache or LiteSpeed, with `.htaccess` and `mod_rewrite` turned on. nginx does not work.
- PHP 8.1 or newer with `pdo_sqlite`, `gd`, `zip`, `mbstring`, `dom` and `fileinfo`.
- SQLite 3.35 or newer.

The installer checks all of this first. It also tests in the browser that the server blocks access to the database, and installs nothing if it doesn't.

## What is in the package

The site as it is in this folder, including uncommitted changes, with its database and uploaded files. Development files, logs, caches, sessions and backups are left out.

- Only the password of `admin` changes. Other users keep theirs.
- API keys in module settings are included. `package.sh` lists the ones it recognizes by name.
- The salts in `site/config.php` stay the same, because the other users' passwords depend on them.

## Good to know

- The installer writes `site/config.prod.php` with debug turned off, TracyDebugger in production mode and the domain it was opened at. Add other domains to `httpHosts` there.
- It never overwrites a website, so it can't be used for updates. The client's database has their content: update the code by hand and leave `site/assets/` and `site/config.prod.php` alone.
- When a step fails, it removes what it installed, so the client can try again.
- An existing `.htaccess` is renamed to `.htaccess.before-install`. Lines that choose the PHP version are copied to the new one.

The template of the installer is `.package/install.php`.
