# repo structure for daemons is modular
├── daemons/                    # Production-ready modular daemons (installed to /usr/local/hs)
│   ├── watcher1/
│   │   ├── watcher.py
│   │   ├── lib/
│   │   │   ├── fs_watcher.py
│   │   │   ├── alerts.py
│   │   │   └── db_interface.py
│   │   ├── watcher1.service
│   │   ├── watcher1.conf
│   │   ├── logrotate.conf
│   │   ├── README.md
│   │   ├── LICENSE
│   │   └── install.sh
│   └── backup_daemon/
│       ├── backup_daemon.php
│       ├── backup_daemon.service
│       ├── backup_daemon.conf
│       ├── README.md
│       └── install.sh

# the installed system structure is
├── /usr/local/hs 
│   ├── watcher1/	# main program
│   │   ├── watcher.py
│   │   ├── lib/		# also other python modules
│   │   │   ├── lib_watcher.py
│   │   ├── logs/
│   │   │   ├── watcher.log
│   │   ├── conf/		# any daemon conf files
│   │   │   ├── watcher.conf
│   │   ├── README.md
│   │   ├── LICENSE