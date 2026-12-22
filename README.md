# ProcessWire website starter

A starting point for client websites, built on [ProcessWire](https://processwire.com/) 3 with a SQLite database, Bootstrap 6 and Sass. One script sets up a new project on your computer, another packages the finished site so that it can be installed on a hosting server from the browser. No database server is needed.

## Requirements

**Your computer**

- [DDEV](https://ddev.com/get-started/) and a running Docker
- Git

**The hosting server**

- Apache or LiteSpeed with `.htaccess` and `mod_rewrite` turned on (nginx does not work)
- PHP 8.1 or newer with `pdo_sqlite`, `gd`, `zip`, `mbstring`, `dom` and `fileinfo`
- SQLite 3.35 or newer

The installer checks the server before it installs anything.

## Install on your computer

```bash
git clone git@github.com:ivmtb/processwire-website.git my-client
cd my-client
./setup.sh
```

Choose the folder name with care: it becomes the project name and the address. The script asks for an admin password and does the rest. When it is done:

- Website: `https://my-client.ddev.site/`
- Admin: `https://my-client.ddev.site/admin/`, user name `admin`

The script also replaces the starter's git history with a new repository and removes the setup files. Connect it to a **private** repository, because `site/config.php` contains the project's secret salts:

```bash
git remote add origin <new repository>
git push -u origin main
```

The database and uploaded files are not in git. Back up `site/assets/database/` and `site/assets/files/` separately.

## Install on a hosting server

### 1. Create the package

Finish the site on your computer, then run this in the project folder while DDEV is running:

```bash
./package.sh
```

It creates two files in `.package/build/`:

- `site.zip`: the whole site with its database and uploads, encrypted
- `install.php`: the installer

It also prints an **install link** that ends with the install code. Copy it now, because the code is not saved anywhere. If you lose it, run `./package.sh` again and use the new files.

### 2. Prepare the hosting

In the control panel of the hosting:

1. Point the domain to the server and turn on its SSL certificate.
2. Choose PHP 8.1 or newer.
3. Open the web root of the domain, often called `public_html`. If another website is in it, back it up and remove it. The installer stops when it finds `index.php`, `wire` or `site`.

### 3. Upload the two files

Upload `site.zip` and `install.php` to the web root with the file manager of the hosting or with SFTP. **Don't unzip `site.zip`**, the installer does that. With FTP, set the transfer type to "binary".

### 4. Run the installer

1. Put the real domain in the install link and open it: `https://example.com/install.php#<install code>`
2. Enter a new password for the user `admin`, twice.
3. Click **Install website** and keep the page open until it says that the website is installed.

If something is missing on the server, the page says what to change. Nothing stays installed when a step fails, so you can fix it and try again.

### 5. Check the result

- Open the website and log in at `https://example.com/admin/`.
- Make sure that `install.php` and `site.zip` are gone. The installer deletes them, or asks you to do it.
- If the site has more domains, add them to `httpHosts` in `site/config.prod.php` on the server.

Debug mode is off on the server.

### If the client installs it

Send them `site.zip` and `install.php`, and the install link in a separate message with their domain filled in. They follow steps 2 to 5.

### Later updates

The installer is only for the first installation and never overwrites a website. To update a live site, upload the changed code by hand. Leave `site/assets/` and `site/config.prod.php` on the server alone: they contain the client's content and the server's settings.

## Documentation

- [Packaging and installer](docs/package.md): what is in the package, how to test the installer
- [Site documentation](docs/README.md): layouts, components, styles, forms and menus
- [ProcessWire documentation](https://processwire.com/docs/)

## License

ProcessWire is licensed under the [MPL 2.0](LICENSE.TXT), with some parts under the MIT license.
