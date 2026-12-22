#!/bin/bash
# Runs every time the codespace starts: turns on the website and checks that it answers.
# If the website is ever down, run this in the terminal: bash .devcontainer/start.sh

works() {
    curl -s -f -o /dev/null --max-time 10 http://127.0.0.1:8080/login.php
}

if ! works; then
    # A codespace that stopped suddenly can leave this file behind, which stops Apache from starting.
    sudo pkill -x apache2
    sudo rm -f /var/run/apache2/apache2.pid
    sudo apache2ctl start
fi

for attempt in {1..30}; do
    if works; then
        echo "NSU Student App is running. Open it from the Ports tab, port 8080."
        exit 0
    fi
    sleep 1
done

echo "NSU Student App did not start. The last messages from Apache are:"
sudo tail -n 20 /var/log/apache2/error.log
exit 1
