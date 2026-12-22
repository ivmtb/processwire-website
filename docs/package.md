# Installing a site on a client's server

`package.sh` turns the site into two files that a client can upload to their hosting and install in the browser. No database details are needed, because the site uses SQLite.

```bash
./package.sh
```

It creates `.package/build/site.zip` and `.package/build/install.php`, and prints an install link.

## What to send to the client

Send the two files, and the install link separately, with the client's domain filled in. The client then:

1. Uploads `site.zip` and `install.php` to the web root of the domain (often `public_html/`).
2. Opens the link, `https://<domain>/install.php#<install code>`.
3. Chooses a password for the user `admin`. The page only asks for the install code when it is missing in the link.

The installer deletes both files when it is done.

Browsers don't send the part after the `#` to the server, so the code doesn't end up in its log files. The code is the password of `site.zip`, which is encrypted (AES-256). Nobody can install the site or read the zip without it. It isn't saved anywhere: if it gets lost, run `package.sh` again and send both new files.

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

## Testing the installer

**Design only:** open `/install-preview.php` on the DDEV site. It shows the page of `.package/install.php` with simulated answers, and links at the bottom to switch between success, errors and warnings. Nothing gets installed. Styles and texts are edited in `.package/install.php`; reload to see them.

**A real installation**, in an empty DDEV project that plays the client's server:

```bash
./package.sh
mkdir ../install-test
cp .package/build/site.zip .package/build/install.php ../install-test/
cd ../install-test
ddev config --project-type=php --webserver-type=apache-fpm --php-version=8.4 --omit-containers=db
ddev start
```

Open the link that `package.sh` printed, with `install-test.ddev.site` as the domain. To start over, run `ddev delete -O` in that folder, delete the folder and repeat the steps.
