FROM alpine:3.24@sha256:28bd5fe8b56d1bd048e5babf5b10710ebe0bae67db86916198a6eec434943f8b

LABEL maintainer="Pere Orga pere@orga.cat"

RUN apk --no-cache --update add \
    apache2 \
    php85-apache2 \
    php85-intl \
    php85-mbstring \
    php85-pdo_sqlite

WORKDIR /srv/app

COPY database.sqlite /srv/app/database.sqlite
COPY public/ /srv/app/public/
COPY .docker/vhost.conf /etc/apache2/conf.d/vhost.conf

CMD ["httpd", "-D", "FOREGROUND"]
