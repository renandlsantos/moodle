<?php
/**
 * Configuração Moodle para Produção - Cybilla
 * 
 * IMPORTANTE: Renomear este arquivo para config.php no servidor
 */

unset($CFG);
global $CFG;
$CFG = new stdClass();

// Configuração do Banco de Dados
$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'moodle.cybilla.com.br';
$CFG->dbname    = 'moodle';
$CFG->dbuser    = 'moodle';
$CFG->dbpass    = 'BusQu3C0nhec!Mento';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => 3306,
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_unicode_ci',
);

// URL do Site
$CFG->wwwroot   = 'https://moodle.cybilla.com.br';

// Diretório de Dados (ajustar conforme estrutura do servidor)
$CFG->dataroot  = '/var/www/moodledata';
$CFG->admin     = 'admin';

// Permissões
$CFG->directorypermissions = 0777;

// Permitir embedding em iframe (para integração)
$CFG->allowframembedding = true;

// Configurar idioma padrão para português brasileiro
$CFG->lang = 'pt_br';

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Debug (desativar em produção)
@error_reporting(0);
@ini_set('display_errors', '0');
$CFG->debug = 0;
$CFG->debugdisplay = 0;

// Configurações de Performance
$CFG->cachejs = true;
$CFG->slasharguments = 1;

require_once(__DIR__ . '/lib/setup.php');