# Znuny for the integration suite: the official release tarball on Debian with Apache and
# mod_perl, in the directory, under the system user and at the URL path the release itself
# defaults to: /opt/otrs, otrs and /otrs/ for Znuny 6; /opt/znuny, znuny and /znuny/ for
# Znuny 7. A test fixture, not an image to run Znuny with.
#
# The recipe follows CygnusNetworks/docker-znuny (MIT), whose images the suite used before.
FROM debian:trixie-slim

ARG ZNUNY_VERSION
# "otrs" for Znuny 6, "znuny" for Znuny 7; setup.sh derives it from the version.
ARG ZNUNY_NAME=znuny
ENV LANG=C.UTF-8

RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        apache2 \
        libapache2-mod-perl2 \
        libapache2-reload-perl \
        ca-certificates \
        curl \
        procps \
        libarchive-zip-perl \
        libauthen-ntlm-perl \
        libauthen-sasl-perl \
        libcrypt-eksblowfish-perl \
        libcss-minifier-xs-perl \
        libdata-uuid-perl \
        libdatetime-perl \
        libdatetime-timezone-perl \
        libdbd-mysql-perl \
        libdbi-perl \
        libencode-hanextra-perl \
        libgd-graph-perl \
        libgd-text-perl \
        libhash-merge-perl \
        libical-parser-perl \
        libio-socket-ssl-perl \
        libjavascript-minifier-xs-perl \
        libjson-xs-perl \
        libmail-imapclient-perl \
        libmoo-perl \
        libnamespace-clean-perl \
        libnet-dns-perl \
        libnet-ldap-perl \
        libspreadsheet-xlsx-perl \
        libtemplate-perl \
        libtext-csv-xs-perl \
        libtimedate-perl \
        libxml-libxml-perl \
        libxml-libxslt-perl \
        libxml-parser-perl \
        libyaml-libyaml-perl \
    && rm -rf /var/lib/apt/lists/*

# The release tarball, checked against the checksum Znuny publishes next to it. The build
# fails when the release does not default to the directory setup.sh expects.
RUN set -eu; \
    test -n "$ZNUNY_VERSION"; \
    cd /tmp; \
    curl -fsSLO "https://download.znuny.org/releases/znuny-$ZNUNY_VERSION.tar.gz"; \
    curl -fsSLO "https://download.znuny.org/releases/znuny-$ZNUNY_VERSION.tar.gz.sha256"; \
    sha256sum -c "znuny-$ZNUNY_VERSION.tar.gz.sha256"; \
    tar -xzf "znuny-$ZNUNY_VERSION.tar.gz" -C /opt; \
    rm "znuny-$ZNUNY_VERSION.tar.gz" "znuny-$ZNUNY_VERSION.tar.gz.sha256"; \
    mv "/opt/znuny-$ZNUNY_VERSION" "/opt/$ZNUNY_NAME"; \
    grep -q "{Home} = '/opt/$ZNUNY_NAME'" "/opt/$ZNUNY_NAME/Kernel/Config.pm.dist" \
        || { echo "Znuny $ZNUNY_VERSION does not default to /opt/$ZNUNY_NAME." >&2; exit 1; }; \
    useradd -d "/opt/$ZNUNY_NAME" -c 'Znuny user' -s /bin/bash -G www-data "$ZNUNY_NAME"

COPY Config.pm /tmp/Config.pm
RUN sed "s|/opt/znuny|/opt/$ZNUNY_NAME|g" /tmp/Config.pm > "/opt/$ZNUNY_NAME/Kernel/Config.pm" \
    && rm /tmp/Config.pm

# Znuny's scripts are bin/otrs.*.pl up to 7.3 and bin/znuny.*.pl from 7.5. The wrappers hide
# that: "znuny-console <command>" runs the console as Znuny's system user.
RUN set -eu; \
    cd "/opt/$ZNUNY_NAME"; \
    prefix=otrs; \
    if [ -f bin/znuny.Console.pl ]; then prefix=znuny; fi; \
    for script in Console Daemon; do \
        name=$(echo "$script" | tr '[:upper:]' '[:lower:]'); \
        printf '#!/bin/sh\ncd %s && exec runuser -u %s -- bin/%s.%s.pl "$@"\n' \
            "/opt/$ZNUNY_NAME" "$ZNUNY_NAME" "$prefix" "$script" > "/usr/local/bin/znuny-$name"; \
        chmod 755 "/usr/local/bin/znuny-$name"; \
    done; \
    "bin/$prefix.CheckModules.pl" | tee /tmp/modules.txt; \
    if grep -E 'Not installed!.*required' /tmp/modules.txt; then exit 1; fi; \
    rm /tmp/modules.txt; \
    "bin/$prefix.SetPermissions.pl" --web-group=www-data

# mod_perl needs the prefork MPM; the release ships its own Apache configuration.
RUN a2dismod -q mpm_event \
    && a2enmod -q mpm_prefork headers \
    && ln -s "/opt/$ZNUNY_NAME/scripts/apache2-httpd.include.conf" /etc/apache2/conf-enabled/zzz_znuny.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf \
    && rm -f /etc/apache2/sites-enabled/000-default.conf \
    && ln -sf /dev/stdout /var/log/apache2/access.log \
    && ln -sf /dev/stderr /var/log/apache2/error.log

COPY entrypoint.sh /entrypoint.sh
RUN chmod 755 /entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
