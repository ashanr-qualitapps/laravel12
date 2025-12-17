#!/bin/bash

# Send notification via API
echo "Sending notification..."

curl -X POST "http://localhost:8000/api/v1/notifications/send" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "user_id": 1,
    "title": "Welcome!",
    "message": "Your notification system is working with database storage!",
    "type": "success"
  }'

echo ""
echo "Done!"
