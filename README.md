# agora-project-webdav - Webdav connector for Agora-Project

## Overview

agora-project-webdav is a plugin for [Agora-Project](https://www.agora-project.net) to implement webdav protocol for access files ressources in **read mode only** over [webdav](https://en.wikipedia.org/wiki/WebDAV) protocol.

This php project use [SabreDAV](https://en.wikipedia.org/wiki/SabreDAV).

### Compatibility

| Agora-Project | Plugin |
|---------------|--------|
| 24.11.1 to **26.11.3** (tested 2026-12-02) | this version (`master`) |
| 24.8.3 | `b740f3e` |
| 3.4.4 | `b828e10` |
| 2.15.2 | `v2.15.2` |

The plugin reads Agora's `DATAS/config.inc.php` (`db_host`, `db_name`,
`db_login`, `db_password`, `AGORA_SALT`) and its tables (`ap_user`,
`ap_space`, `ap_joinSpaceUser`, `ap_fileFolder`, `ap_file`,
`ap_fileVersion`, `ap_objectTarget`, `ap_userGroup`); it does not load
Agora's PHP classes.

### Installation

On your root folder Agora-Project installation (where contains this files and folder : `app`  `DATAS`  `docs`  `index.php`) type this command :

git clone https://github.com/paulgoulpie/agora-project-webdav.git webdav

### Usage

After install use webdav client : as Windows Explorer or Nautilus or [cadaver](http://www.webdav.org/cadaver/) command line tools and use with this url : 

 * http://*your_base_url_agora_project*/webdav/index.php

or

 * dav://*your_base_url_agora_project*/webdav/index.php    -  (for Nautilus)

### Nextcloud clients

Clients that only know Nextcloud (for instance
[MobileSheets](https://www.zubersoft.com/mobilesheets/) sync) can use the
same read-only tree. Give them, as server address, either

 * https://*your_base_url_agora_project*/webdav

or, when the web server maps `/remote.php` and `/status.php` of Agora's root
to the plugin (Apache: `Alias /remote.php /path/to/agora/webdav/remote.php`
and `Alias /status.php /path/to/agora/webdav/status.php`),

 * https://*your_base_url_agora_project*

with your Agora login and password. The plugin answers `status.php`,
`remote.php/dav/files/<login>/` and the legacy `remote.php/webdav/`, with the
properties sync clients rely on: ETags (a folder's changes when anything
below it changes), `oc:fileid` and read-only `oc:permissions`.

## Issues And Bug Reports

To report a bug or make a request for new features, use the Issues Page in the agora-project-webdav Github project:

  * https://github.com/paulgoulpie/agora-project-webdav/issues

