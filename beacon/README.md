# The beacon

Reports to the centre (the Plugin Monitor plugin) which of our plugins a site has. The same folder goes into every plugin, unchanged.

## Adding it to a plugin

1. Copy this folder into the plugin as `beacon/`.
2. In the plugin's main file, before its own code:

   ```php
   require_once __DIR__ . '/beacon/load.php';
   Relevant_Beacon_Loader::plugin( 'my-plugin', __FILE__, 'My Plugin', 'capability_that_lets_one_use_it', 'Owner/repository' );
   ```
3. In `uninstall.php`, after the plugin's own cleaning (in a multisite: for every site):

   ```php
   require_once __DIR__ . '/beacon/load.php';
   Relevant_Beacon_Loader::uninstall( 'my-plugin' );
   ```
4. In `readme.txt` and `README.md`: say what is sent (see Success Screens). The plugin needs no settings page for the beacon.

The latest GitHub release must have the plugin as `my-plugin.zip`: that is what "Update" in the centre installs.

## Good to know

- The centre can ask for two things, each signed: report now, update one of our plugins. After an update the site is checked; if it fails, the former version is put back.
- A folder with `.git` in it is never updated.
- Several plugins on one site: only the newest copy runs, for all of them. After a change here, raise the version in `load.php`.
- `class-relevant-beacon-loader.php` may come from an older copy: keep its public methods and the files it loads. `class-relevant-beacon-setting.php` is there only for plugins with beacon 1.0.0.
- Of the person who did something only the role is sent, never a name.
- With each plugin go (since 1.2.0): its description and author from its main file, as on Plugins; the newer version WordPress on the site offers to update to, from which the centre shows which sites need an update; its repository; and from its `readme.txt` "Requires at least", "Requires PHP", "Tested up to" and the latest three versions of the changelog; and the pictures of its `README.md` (`![caption](docs/picture.png)`, at most six, paths within the plugin only), which the centre shows from GitHub. A new update offered is sent at once.
- Nothing runs on the site's own pages. Signals go out from the admin (after the page is sent) and from WP-Cron; where WP-Cron does not run, an overdue one goes out with the next visit to the admin.
- Without a public key in `config.php` the beacon does nothing.
- Stored in options named `relevant_beacon_…`, removed with the last of our plugins.
