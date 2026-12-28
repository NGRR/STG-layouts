FROM debian:trixie-slim
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends git ca-certificates curl unzip openssl python3 mariadb-server mariadb-client php-cli php-mysql php-xml php-mbstring php-zip php-curl php-gd && rm -rf /var/lib/apt/lists/*
RUN curl -fsSL 'https://downloads.joomla.org/cms/joomla5/5-4-12/Joomla_5-4-12-Stable-Full_Package.zip?format=zip' -o /opt/joomla.zip && echo 'd810c9f98449517d0cd6ffc377fe844a63951fdeea3204686e3430cec3968432  /opt/joomla.zip' | sha256sum -c -
