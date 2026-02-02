#!/bin/bash

# Script to stop and restart all Docker containers with the build flag

# Stop all running containers
echo "Stopping all running containers..."
docker stop $(docker ps -q)

echo "Restarting all containers with the build flag..."
docker-compose up --build -d

echo "All services have been restarted successfully!"