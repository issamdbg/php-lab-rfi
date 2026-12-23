FROM php:8.4-cli

WORKDIR /app

# Production-like PHP settings for the lab (no stack traces in responses).
# INTENTIONALLY INSECURE: this php.ini also enables allow_url_include for the lab.
COPY php.ini /usr/local/etc/php/conf.d/zz-lab.ini

COPY . .
RUN mkdir -p storage \
    && chown -R www-data:www-data storage \
    && chmod 750 storage

USER www-data

EXPOSE 8080

# The server binds to all interfaces inside the container; compose.yaml only
# publishes it on 127.0.0.1 of the host. The RFI directives are passed with -d
# so the lab works even if the mounted php.ini is ever replaced.
CMD ["php", "-d", "allow_url_include=1", "-d", "allow_url_fopen=1", "-d", "opcache.enable=0", "-d", "display_errors=0", "-d", "log_errors=1", "-S", "0.0.0.0:8080", "-t", "public"]
