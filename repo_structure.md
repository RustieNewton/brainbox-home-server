home-server/
├── install.sh
├── UN-install.sh
├── README.md
├── LICENCE
├── apps/                      # Production-ready modular webapps (copied to frontend/apps/)
│   ├── app1/
│   │   ├── lib/
│   │   ├── logs/
│   │   ├── icons/
│   │   ├── index.php
│   │   ├── app.js
│   │   ├── manifest.json
│   │   ├── app.css
│   │   ├── README.md
│   └── app2/ ...
│
├── cgi-endpoints/             # Public PHP device APIs (installed to web root /var/www/hs)
│   ├── endpoint1/
│   │   ├── status.php
│   │   ├── config.php
│   │   └── receive.php
│   ├── endpoint2/
│   │   └── control.php
│   └── ...
│
├── daemons/                    # Production-ready modular daemons (installed to /usr/local/hs)
│   ├── watcher/
│   │   ├── watcher.py
│   │   ├── lib/
│   │   │   ├── libWatcher.py
│   │   │   ├── alerts.py
│   │   │   └── db_interface.py
│   │   ├── watcher1.service
│   │   ├── watcher1.conf
│   │   ├── watcher-logrotate.conf
│   │   ├── README.md
│   │   ├── LICENSE  
│   │   └── install.sh 			# opt script for dependancies install, compiling etc
│   └── backup_daemon/
│       ...
├── docs/
│   ├── README.md                   # What this folder is about
│   ├── server-admin.md             # Sysadmin tasks, updates, logs
│   ├── database-setup.md           # MariaDB setup, schema, backups
│   ├── install-notes.md            # Manual install steps, caveats
│   ├── developer-notes.md          # Dev environment, workflow tips
│   └── troubleshooting.md          # Common issues + fixes│   ├── server-admin.md
│   └── todo.md
├── frontend/
│   ├── index.php # main UI
│   ├── index.js  # main UI 
│   ├── ...other php, xml,ico, png, js files
│   ├── manifest.json # main webApp
│   ├── sw.js  # service worker for main webApp
│   ├── apps/
│   ├── auth/
│   ├── backup/
│   ├── images/
│   ├── lib/
│   ├── logs/
│   ├── setup/
│   ├── sharing/
│   ├── sounds/
│   ├── tweak/
│   ├── users/
│
├── setup/                      # Setup helpers to configure a production server
│   ├── install.sh 				# iterates subdir and runs install in each
│   ├── 3P-service1/           	# third party services (apache, mariadb, )
│   │   └── install.sh
│   │   └── service1-polkit.rules
│   │   └── service1.conf
│   │   └── service1-db-user.sql
│   │   └── service1-schema.sql
│   │   └── any relevant flat files (keys, certs, scripts,)
│
├── wip/                        # ← Only exists on `wip` branch
│   ├── apps/
│   │   └── inprogress-app/
│   ├── daemons/
│   │   └── beta-daemon/
│   └── notes/                 # all apps - any design notes, staging config, etc.
│       └── architecture.md
│
└── 
