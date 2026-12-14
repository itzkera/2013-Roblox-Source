#!/bin/bash

export VELOCITY_DB_PASSWORD="velocityisbestrev"
php -S 0.0.0.0:8888 -t Frontend/vvelo.city Backend/server.php
