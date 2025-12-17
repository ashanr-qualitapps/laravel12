#!/bin/bash

# Test script for live notifications
# Usage: ./test-notification.sh

API_URL="http://localhost:8000/api/v1/notifications/send"

echo "🔔 Testing Live Notifications"
echo "================================"
echo ""
echo "Sending test notification to User ID: 1"
echo ""

curl -X POST "$API_URL" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "user_id": 1,
    "title": "Welcome!",
    "message": "Your live notification system is working perfectly! 🎉",
    "type": "success"
  }' | json_pp

echo ""
echo "✅ Notification sent!"
echo ""
echo "Check your Vue app at http://localhost:5173"
