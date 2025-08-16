postfix conf files

master.cf  should contain ...
hook    unix  -       n       n       -       -       pipe
  flags= user=postfix argv=/usr/bin/php /opt/postfix-hooks/postfix.php
