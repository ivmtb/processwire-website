# Starting a new project

Needs [DDEV](https://ddev.com/get-started/) and a running Docker.

```bash
git clone git@github.com:ivmtb/processwire-website.git my-client
cd my-client
./setup.sh
```

The script asks for the admin password. After that the site runs at `https://my-client.ddev.site/`, with the admin at `/admin/` and the user name `admin`. The project gets its name from the folder.

## What it does

1. Sets the project name in `.ddev/config.yaml` and starts DDEV.
2. Copies `.setup/starter.sqlite` to `site/assets/database/`.
3. Writes new salts, the database file name, the host name and the install date to `site/config.php`.
4. Sets the admin password and runs the migrations.
5. Checks that `/` and `/admin/` load.

It stops when the project already has a database. When a step fails it removes the new database, so you can run it again.

## Afterwards

The clone still points to the starter repository. Give the project its own before you push:

```bash
git remote set-url origin <new repository>
```

Commit the changes to `.ddev/config.yaml` and `site/config.php`. The config contains the project's salts, so keep the repository private.

## Updating the starter database

Fields and templates from `migrations/` need no update, because setup runs the migrations. After installing a module or changing pages or module settings that new projects should have, run this in the starter project and commit the result:

```bash
.setup/save-starter.sh
```

It leaves out passwords, email addresses, caches and the login log. Everything else is copied, including API keys saved in module settings. Uploaded files are not copied.
