# {{name}}

Website built on [ProcessWire](https://processwire.com/).

## Install the website on a server

The server needs Apache or LiteSpeed, and PHP 8.1 or newer. No database is needed.

### 1. Package

Run this in the project folder:

```bash
ddev start
./package.sh
```

It creates `site.zip` and `install.php` in `.package/build/` and prints an install link. Copy the link, it is not saved anywhere.

### 2. Upload

Upload `site.zip` and `install.php` to the web root of the domain, often called `public_html`. Don't unzip `site.zip`. There must be no other website in the folder.

### 3. Install

1. Open the install link with your domain in it: `https://example.com/install.php#<install code>`
2. Choose the admin password and click **Install website**.
3. Log in at `https://example.com/admin/` with the user name `admin`.

The installer deletes both files when it is done. More details: [docs/package.md](docs/package.md)
