# Dockerfile para Moodle Cybilla com Sistema de Token
FROM php:8.3-apache

# Instalar dependências necessárias
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    libldap2-dev \
    libpq-dev \
    mariadb-client \
    unzip \
    curl \
    git \
    cron \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        mysqli \
        pdo \
        pdo_mysql \
        zip \
        intl \
        soap \
        opcache \
        exif \
        xmlrpc \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# Configurar Apache
RUN a2enmod rewrite expires headers
RUN sed -i 's/DocumentRoot \/var\/www\/html/DocumentRoot \/var\/www\/html\/public/g' /etc/apache2/sites-available/000-default.conf

# Configurar PHP
RUN echo "memory_limit = 256M" > /usr/local/etc/php/conf.d/moodle.ini \
    && echo "upload_max_filesize = 100M" >> /usr/local/etc/php/conf.d/moodle.ini \
    && echo "post_max_size = 100M" >> /usr/local/etc/php/conf.d/moodle.ini \
    && echo "max_execution_time = 300" >> /usr/local/etc/php/conf.d/moodle.ini \
    && echo "max_input_time = 300" >> /usr/local/etc/php/conf.d/moodle.ini \
    && echo "max_input_vars = 5000" >> /usr/local/etc/php/conf.d/moodle.ini

# Criar diretórios necessários
RUN mkdir -p /var/www/moodledata && \
    chown -R www-data:www-data /var/www/moodledata && \
    chmod 777 /var/www/moodledata

# Copiar código do Moodle
WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html/

# Copiar apenas nossos arquivos customizados
COPY --chown=www-data:www-data auth/urltoken/ /var/www/html/auth/urltoken/
COPY --chown=www-data:www-data public/tokenlogin.php /var/www/html/public/tokenlogin.php
COPY --chown=www-data:www-data public/api/generate_token.php /var/www/html/public/api/generate_token.php
COPY --chown=www-data:www-data generate_login_token.php /var/www/html/generate_login_token.php

# Copiar scripts SSH para /usr/local/bin
COPY --chown=root:root ssh/*.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/*.sh

# Variáveis de ambiente (podem ser sobrescritas)
ENV MOODLE_DB_HOST=moodle.cybilla.com.br \
    MOODLE_DB_NAME=moodle \
    MOODLE_DB_USER=moodle \
    MOODLE_DB_PASS=BusQu3C0nhec!Mento \
    MOODLE_WWW_ROOT=https://moodle.cybilla.com.br \
    MOODLE_DATA_ROOT=/var/www/moodledata \
    MOODLE_LANG=pt_br

# Script de entrada
RUN echo '#!/bin/bash\n\
if [ ! -f /var/www/html/config.php ]; then\n\
    echo "Criando config.php..."\n\
    cat > /var/www/html/config.php << EOF\n\
<?php\n\
unset(\$CFG);\n\
global \$CFG;\n\
\$CFG = new stdClass();\n\
\n\
\$CFG->dbtype    = "mysqli";\n\
\$CFG->dblibrary = "native";\n\
\$CFG->dbhost    = getenv("MOODLE_DB_HOST") ?: "localhost";\n\
\$CFG->dbname    = getenv("MOODLE_DB_NAME") ?: "moodle";\n\
\$CFG->dbuser    = getenv("MOODLE_DB_USER") ?: "moodle";\n\
\$CFG->dbpass    = getenv("MOODLE_DB_PASS") ?: "moodle";\n\
\$CFG->prefix    = "mdl_";\n\
\$CFG->dboptions = array (\n\
  "dbpersist" => 0,\n\
  "dbport" => 3306,\n\
  "dbsocket" => "",\n\
  "dbcollation" => "utf8mb4_unicode_ci",\n\
);\n\
\n\
\$CFG->wwwroot   = getenv("MOODLE_WWW_ROOT") ?: "http://localhost";\n\
\$CFG->dataroot  = getenv("MOODLE_DATA_ROOT") ?: "/var/www/moodledata";\n\
\$CFG->admin     = "admin";\n\
\$CFG->directorypermissions = 0777;\n\
\$CFG->allowframembedding = true;\n\
\$CFG->lang = getenv("MOODLE_LANG") ?: "pt_br";\n\
\n\
require_once(__DIR__ . "/lib/setup.php");\n\
EOF\n\
fi\n\
\n\
# Ajustar permissões\n\
chown -R www-data:www-data /var/www/html\n\
chown -R www-data:www-data /var/www/moodledata\n\
\n\
# Iniciar Apache\n\
apache2-foreground' > /usr/local/bin/docker-entrypoint.sh

RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Expor porta
EXPOSE 80

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Comando de entrada
CMD ["/usr/local/bin/docker-entrypoint.sh"]