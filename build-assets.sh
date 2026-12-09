#!/bin/bash

# Create the public/js directory if it doesn't exist
mkdir -p public/js

# Copy the activity graph script to the public directory
cp resources/js/activity-graph.js public/js/

echo "Activity graph script copied to public/js directory."