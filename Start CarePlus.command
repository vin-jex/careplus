#!/bin/zsh
# Double-click this file to start the CarePlus WordPress site.
# Keep the window open while working; press Ctrl+C or close it to stop.

/opt/homebrew/bin/brew services start mysql
cd "$(dirname "$0")"
( sleep 2 && open "http://localhost:8000/wp-admin" ) &
/opt/homebrew/bin/php -d memory_limit=512M /opt/homebrew/bin/wp server --host=localhost --port=8000
