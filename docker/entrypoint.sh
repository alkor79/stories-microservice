#!/bin/bash

# Start Nginx Unit in the background
unitd --no-daemon --control unix:/var/run/control.unit.sock &

# Wait for Unit to be ready
while ! curl -s --unix-socket /var/run/control.unit.sock http://localhost/; do
  sleep 1
done

# Apply configuration
curl -s -X PUT --data-binary @/etc/unit/config.json \
  --unix-socket /var/run/control.unit.sock \
  http://localhost/config/

# Keep the container running
wait